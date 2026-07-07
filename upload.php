<?php
header('Content-Type: application/json');

$allowedExtensions = array('jpg', 'jpeg', 'png', 'gif', 'pdf', 'txt', 'zip', 'doc', 'docx', 'xls', 'xlsx');
$uploadDir = __DIR__ . '/../upload/';

$uploaded = array();
$errors = array();

if (!empty($_FILES['file']['name'][0])) {
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        $errors[] = array('name' => '', 'error' => 'Upload-Verzeichnis konnte nicht angelegt werden');
    } else {
        foreach ($_FILES['file']['name'] as $position => $name) {
            $safeName = basename($name);
            $extension = strtolower(pathinfo($safeName, PATHINFO_EXTENSION));

            if ($_FILES['file']['error'][$position] !== UPLOAD_ERR_OK) {
                $errors[] = array('name' => $safeName, 'error' => 'Fehler beim Upload');
                continue;
            }

            if ($safeName === '' || !in_array($extension, $allowedExtensions, true)) {
                $errors[] = array('name' => $safeName, 'error' => 'Dateityp nicht erlaubt');
                continue;
            }

            $storedName = uniqid('', true) . '_' . $safeName;
            $destination = $uploadDir . $storedName;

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

echo json_encode(array('uploaded' => $uploaded, 'errors' => $errors));
