<?php
/**
 * Can Dostum - Database Configuration
 * Hem yerel XAMPP hem de Docker ortamlarıyla uyumlu çalışır.
 */

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3307');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_NAME', getenv('DB_NAME') ?: 'can_dostum');
define('DB_CHARSET', 'utf8mb4');

$dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_PERSISTENT         => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    http_response_code(500);
    die(
        '<div style="font-family:Arial,sans-serif;max-width:600px;margin:50px auto;padding:30px;border:1px solid #e0e0e0;border-radius:8px;text-align:center;">'
        . '<h2 style="color:#e74c3c;">Veritabanı Bağlantı Hatası</h2>'
        . '<p>Veritabanına bağlanılamadı. Lütfen servislerin çalıştığından emin olun.</p>'
        . '<p style="color:#999;font-size:13px;margin-top:20px;">Hata detayı: ' . htmlspecialchars($e->getMessage()) . '</p>'
        . '</div>'
    );
}