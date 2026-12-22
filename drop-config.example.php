<?php
// Kopie dieser Datei als "drop-config.php" AUSSERHALB des Web-Roots ablegen
// (eine Ebene über dem Ordner, der /drop und /upload enthält) und das Token eintragen.
// Token erzeugen: openssl rand -hex 32
return array(
    'token' => '', // leer = Uploads werden abgelehnt
    // Optional: maximale Dateigröße in Bytes (Standard: 50 MB, 0 = keine eigene Grenze).
    // Die PHP-Grenzen upload_max_filesize und post_max_size gelten zusätzlich.
    'max_file_size' => 50 * 1024 * 1024,
);
