<?php
header('Content-Type: application/json');

$allowedExtensions = array('jpg', 'jpeg', 'png', 'gif', 'pdf', 'txt', 'md', 'zip', 'doc', 'docx', 'xls', 'xlsx');
$uploadDir = __DIR__ . '/../upload/';
// Maximale Dateigröße in Bytes (0 = keine eigene Grenze). upload_max_filesize und post_max_size gelten zusätzlich.
$maxFileSize = 50 * 1024 * 1024;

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
