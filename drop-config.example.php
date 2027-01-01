<?php
// Kopie dieser Datei als "drop-config.php" ablegen und das Token eintragen. Gesucht wird in dieser Reihenfolge:
// neben dem Web-Root (am sichersten), im Ordner von upload.php (dort schützt die mitgelieferte .htaccess).
// Das Token darf ein merkbarer Text sein; zufällig z. B. mit: openssl rand -hex 32
return array(
    'token' => '', // leer = Uploads werden abgelehnt
    // Optional: maximale Dateigröße in Bytes (Standard: 50 MB, 0 = keine eigene Grenze).
    // Die PHP-Grenzen upload_max_filesize und post_max_size gelten zusätzlich.
    'max_file_size' => 50 * 1024 * 1024,
);
