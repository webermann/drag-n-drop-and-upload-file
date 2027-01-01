<?php
header('Content-Type: application/json');

$allowedExtensions = array('jpg', 'jpeg', 'png', 'gif', 'pdf', 'txt', 'md', 'zip', 'doc', 'docx', 'xls', 'xlsx');
$uploadDir = __DIR__ . '/../upload/';
// Hier wird drop-config.php gesucht, die erste gefundene Datei gilt. Am sichersten ist der Ort neben dem Web-Root.
// Im Ordner von upload.php sperrt die mitgelieferte .htaccess jeden Abruf von drop-config*, auch von
// Sicherungskopien wie drop-config.php~ oder .bak, die sonst als Text mit dem Token ausgeliefert würden.
$configFiles = array(
    'neben dem Web-Root' => __DIR__ . '/../../drop-config.php',
    'im Ordner von upload.php' => __DIR__ . '/drop-config.php',
);
$defaultMaxFileSize = 50 * 1024 * 1024;

function respond($statusCode, $uploaded, $errors)
{
    http_response_code($statusCode);
    echo json_encode(array('uploaded' => $uploaded, 'errors' => $errors));
    exit;
}

function fail($statusCode, $message)
{
    respond($statusCode, array(), array(array('name' => '', 'error' => $message)));
}

// Liefert die Konfiguration und, falls kein Token gefunden wurde, den Grund dafür.
// Der Grund geht an den Client, deshalb ohne Server-Pfade; die Pfade landen nur im error_log.
function loadConfig($configFiles)
{
    $config = array();
    $problem = '';

    // Eine Umgebungsvariable (z. B. per SetEnv in .htaccess) hat Vorrang vor der Datei.
    foreach (array(getenv('DROP_TOKEN'), $_SERVER['DROP_TOKEN'] ?? null, $_SERVER['REDIRECT_DROP_TOKEN'] ?? null) as $envToken) {
        if (is_string($envToken) && trim($envToken) !== '') {
            $envConfig = array('token' => $envToken);
            break;
        }
    }

    // "@" unterdrückt open_basedir-Warnungen, die sonst vor dem JSON ausgegeben würden.
    $configFile = null;
    foreach ($configFiles as $candidate) {
        if (@is_file($candidate)) {
            $configFile = $candidate;
            break;
        }
    }

    if ($configFile === null) {
        $problem = 'drop-config.php nicht gefunden (gesucht ' . implode(', ', array_keys($configFiles)) . ')';
        $openBasedir = (string) ini_get('open_basedir');
        if ($openBasedir !== '') {
            $problem .= '. PHP darf evtl. nicht überall lesen (open_basedir ist gesetzt)';
        }
        // Mit DROP_TOKEN ist die fehlende Datei kein Fehler, dann nicht bei jedem Upload loggen.
        if (!isset($envConfig)) {
            error_log('drop: drop-config.php nicht gefunden, gesucht: ' . implode(', ', $configFiles)
                . ($openBasedir !== '' ? ' (open_basedir: ' . $openBasedir . ')' : ''));
        }
    } elseif (!@is_readable($configFile)) {
        $problem = 'drop-config.php gefunden, aber nicht lesbar (Dateirechte prüfen)';
        error_log('drop: drop-config.php nicht lesbar: ' . $configFile);
    } else {
        $loaded = include $configFile;
        if (!is_array($loaded)) {
            $problem = 'drop-config.php gibt kein Array zurück (erwartet: return array(\'token\' => \'...\');)';
        } elseif (!isset($loaded['token']) || !is_string($loaded['token'])) {
            $config = $loaded;
            $problem = 'drop-config.php enthält keinen Eintrag \'token\'';
        } elseif (trim($loaded['token']) === '') {
            $config = $loaded;
            $problem = 'Token in drop-config.php ist leer';
        } else {
            $config = $loaded;
        }
    }

    if (isset($envConfig)) {
        $config = array_merge($config, $envConfig);
        $problem = '';
    }

    return array($config, $problem);
}

function iniBytes($value)
{
    $value = trim((string) $value);
    $number = (int) $value;
    // Die case-Zweige fallen absichtlich durch: g multipliziert dreimal, m zweimal, k einmal.
    switch (strtolower(substr($value, -1))) {
        case 'g': $number *= 1024;
        case 'm': $number *= 1024;
        case 'k': $number *= 1024;
    }
    return $number;
}

function formatBytes($bytes)
{
    if ($bytes < 1024 * 1024) {
        return max(1, round($bytes / 1024)) . ' KB';
    }
    return round($bytes / (1024 * 1024), 1) . ' MB';
}

list($config, $configProblem) = loadConfig($configFiles);
$expectedToken = isset($config['token']) && is_string($config['token']) ? trim($config['token']) : '';
$maxFileSize = isset($config['max_file_size']) ? (int) $config['max_file_size'] : $defaultMaxFileSize;

// Ohne konfiguriertes Token niemals offen lassen.
if ($expectedToken === '') {
    fail(503, 'Upload auf dem Server nicht eingerichtet: ' . ($configProblem !== '' ? $configProblem : 'kein Token gefunden') . '. Alternativ DROP_TOKEN per SetEnv setzen.');
}

$givenToken = isset($_SERVER['HTTP_X_DROP_TOKEN']) ? trim($_SERVER['HTTP_X_DROP_TOKEN']) : '';
// Der Browser schickt das Token URL-kodiert (wegen Umlauten), curl meist unverändert: beides zulassen.
$tokenMatches = $givenToken !== ''
    && (hash_equals($expectedToken, $givenToken) || hash_equals($expectedToken, rawurldecode($givenToken)));
if (!$tokenMatches) {
    fail(401, 'Nicht autorisiert');
}

// Überschreitet der Request post_max_size, verwirft PHP alle Daten und $_FILES bleibt leer.
$postMaxSize = iniBytes(ini_get('post_max_size'));
if (empty($_FILES) && $postMaxSize > 0 && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > $postMaxSize) {
    fail(413, 'Datei zu groß (maximal ' . formatBytes($postMaxSize) . ' pro Upload)');
}

// "file=@x" statt "file[]=@x" liefert Strings statt Arrays: in die Array-Form überführen.
if (isset($_FILES['file']) && !is_array($_FILES['file']['name'])) {
    foreach ($_FILES['file'] as $key => $value) {
        $_FILES['file'][$key] = array($value);
    }
}

if (empty($_FILES['file']['name'][0]) && !empty($_SERVER['CONTENT_LENGTH'])) {
    fail(400, 'Keine Datei im Feld file[] gefunden');
}

$uploaded = array();
$errors = array();

if (!empty($_FILES['file']['name'][0])) {
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        $errors[] = array('name' => '', 'error' => 'Upload-Verzeichnis konnte nicht angelegt werden');
    } else {
        foreach ($_FILES['file']['name'] as $position => $name) {
            $safeName = basename($name);
            $extension = strtolower(pathinfo($safeName, PATHINFO_EXTENSION));
            $uploadError = $_FILES['file']['error'][$position];

            if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
                $errors[] = array('name' => $safeName, 'error' => 'Datei zu groß');
                continue;
            }

            if ($uploadError !== UPLOAD_ERR_OK) {
                $errors[] = array('name' => $safeName, 'error' => 'Fehler beim Upload');
                continue;
            }

            // Namen mit führendem Punkt (z. B. ".jpg" oder ".htaccess") würden als versteckte Datei abgelegt.
            if ($safeName === '' || $safeName[0] === '.') {
                $errors[] = array('name' => $safeName, 'error' => 'Dateiname darf nicht mit einem Punkt beginnen');
                continue;
            }

            if (!in_array($extension, $allowedExtensions, true)) {
                $errors[] = array('name' => $safeName, 'error' => 'Dateityp nicht erlaubt');
                continue;
            }

            if ($maxFileSize > 0 && $_FILES['file']['size'][$position] > $maxFileSize) {
                $errors[] = array('name' => $safeName, 'error' => 'Datei zu groß (maximal ' . formatBytes($maxFileSize) . ')');
                continue;
            }

            $storedName = $safeName;
            $destination = $uploadDir . $storedName;
            $baseName = pathinfo($safeName, PATHINFO_FILENAME);
            $counter = 1;
            while (file_exists($destination)) {
                $storedName = $baseName . '_' . $counter . ($extension !== '' ? '.' . $extension : '');
                $destination = $uploadDir . $storedName;
                $counter++;
            }

            if (move_uploaded_file($_FILES['file']['tmp_name'][$position], $destination)) {
                $uploaded[] = array(
                    'name' => $safeName,
                    'file' => '/upload/' . $storedName
                );
            } else {
                $errors[] = array('name' => $safeName, 'error' => 'Speichern fehlgeschlagen');
            }
        }
    }
}

respond(200, $uploaded, $errors);
