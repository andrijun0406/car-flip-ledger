<?php
// Copy this file to config.php and fill in your local or Hostinger credentials.
define('DB_HOST', 'localhost');
define('DB_NAME', 'car_flip_db');
define('DB_USER', 'root');
define('DB_PASS', '');

function getDb(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
