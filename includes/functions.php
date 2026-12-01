<?php
/**
 * Can Dostum - Yardımcı fonksiyonlar
 */

// Oturum başlatılmadıysa başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Yönlendirme yardımcısı
 */
function redirect($path)
{
    header('Location: ' . $path);
    exit;
}

/**
 * URL yardımcı - BASE_URL ile tam URL oluşturur
 */
function url($path = '')
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

/**
 * HTML escape
 */
function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Tarih formatla (Türkçe)
 */
function formatDate($dateString)
{
    $timestamp = strtotime($dateString);
    $months = [
        'Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz',
        'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'
    ];
    return date('j', $timestamp) . ' ' . $months[(int)date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp);
}

/**
 * Süre öncesi hesapla (örn: "2 saat önce")
 */
function timeAgo($dateString)
{
    $timestamp = strtotime($dateString);
    $diff = time() - $timestamp;

    if ($diff < 60) return 'az önce';
    if ($diff < 3600) return floor($diff / 60) . ' dk önce';
    if ($diff < 86400) return floor($diff / 3600) . ' saat önce';
    if ($diff < 2592000) return floor($diff / 86400) . ' gün önce';
    return formatDate($dateString);
}

/**
 * CSRF token üret
 */
function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF token kontrol et
 */
function csrfVerify()
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Geçersiz istek (CSRF token hatası).');
    }
}

/**
 * Flash mesajı ayarla
 */
function setFlash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Flash mesajı al ve temizle
 */
function getFlash()
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Kısa açıklama (truncate)
 */
function truncate($text, $length = 120)
{
    if (mb_strlen($text) <= $length) return $text;
    return mb_substr($text, 0, $length) . '...';
}

/**
 * Resim güvenli şekilde yükle
 * Dizideki her eleman $_FILES yapısındadır
 */
/**
 * Resim güvenli şekilde yükle, yeniden boyutlandır ve WebP formatına dönüştür
 */
function uploadImage($file)
{
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > MAX_IMAGE_SIZE) return null;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, ALLOWED_IMAGE_TYPES)) return null;

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0777, true);
    }

    // GD Kütüphanesi ve WebP desteği aktifse görseli optimize et
    if (function_exists('imagewebp') && function_exists('imagecreatefromstring')) {
        $rawData = file_get_contents($file['tmp_name']);
        $srcImage = @imagecreatefromstring($rawData);

        if ($srcImage !== false) {
            $origWidth = imagesx($srcImage);
            $origHeight = imagesy($srcImage);
            $maxWidth = 1200;

            // Genişlik 1200px'den büyükse oranını koruyarak küçült
            if ($origWidth > $maxWidth) {
                $newWidth = $maxWidth;
                $newHeight = (int)round(($origHeight / $origWidth) * $newWidth);
                $resizedImage = imagecreatetruecolor($newWidth, $newHeight);

                // PNG/WebP şeffaflığını (alpha channel) koru
                imagealphablending($resizedImage, false);
                imagesavealpha($resizedImage, true);

                imagecopyresampled($resizedImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
                imagedestroy($srcImage);
                $srcImage = $resizedImage;
            } else {
                imagepalettetotruecolor($srcImage);
                imagealphablending($srcImage, true);
                imagesavealpha($srcImage, true);
            }

            $filename = uniqid('img_', true) . '.webp';
            $destination = UPLOAD_DIR . '/' . $filename;

            // %82 kalite ile WebP olarak diske yaz
            $saved = imagewebp($srcImage, $destination, 82);
            imagedestroy($srcImage);

            if ($saved) {
                return $filename;
            }
        }
    }

    // Fallback: GD desteklemiyorsa standart yükleme yap
    $ext = match ($mime) {
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        default => 'jpg',
    };

    $filename = uniqid('img_', true) . '.' . $ext;
    $destination = UPLOAD_DIR . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $filename;
    }
    return null;
}
