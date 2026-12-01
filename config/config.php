<?php
/**
 * Can Dostum - Uygulama yapılandırması
 * Hem yerel XAMPP (/can-dostum) hem de Docker (/) ortamlarıyla uyumludur.
 */

define('APP_NAME', 'Can Dostum');

// Ortam değişkeni varsa onu kullan, yoksa sunucu dizinine göre otomatik belirle
$detectedBaseUrl = getenv('APP_BASE_URL');
if ($detectedBaseUrl === false) {$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));$appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $detectedBaseUrl = ($docRoot && strpos($appRoot,$docRoot) === 0)
        ? substr($appRoot, strlen($docRoot))
        : '/can-dostum';
}
define('BASE_URL', rtrim($detectedBaseUrl, '/'));

// Yükleme dizini (sunucu dosya yolu)
define('UPLOAD_DIR', __DIR__ . '/../uploads/listings');
define('UPLOAD_URL', BASE_URL . '/uploads/listings');

// İzin verilen resim formatları
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024); // 5 MB
define('MAX_IMAGES_PER_LISTING', 6);

// Oturum
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}