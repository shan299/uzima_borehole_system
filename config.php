<?php
declare(strict_types=1);
date_default_timezone_set('Africa/Nairobi');

const DB_HOST = '127.0.0.1';
const DB_NAME = 'uzima_borehole';
const DB_USER = 'root';
const DB_PASS = '';
const APP_NAME = 'Uzima Borehole Drilling System';
const VAT_RATE = 0.16;
const SESSION_TIMEOUT = 900; // 15 minutes

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true,
        'secure' => $secure, 'samesite' => 'Lax'
    ]);
    session_start();
}
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check config.php and confirm that MariaDB is running and schema.sql has been imported.');
}
