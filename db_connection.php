<?php
// Defaults preserve the original local setup; Compose supplies container settings.
$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbPort = (int) (getenv('DB_PORT') ?: 3306);
$dbName = getenv('DB_NAME') ?: 'lms';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPassword = getenv('DB_PASSWORD');
if ($dbPassword === false) {
    $dbPassword = '';
}

$link = mysqli_connect($dbHost, $dbUser, $dbPassword, $dbName, $dbPort);
mysqli_set_charset($link, 'utf8mb4');
