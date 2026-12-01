<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Lütfen önce giriş yapın.']);
    exit;
}

// JSON veya Form POST gövdesini oku
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$token = $input['csrf_token'] ?? '';

if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Güvenlik doğrulaması (CSRF) başarısız.']);
    exit;
}

$listingId = (int)($input['listing_id'] ?? 0);
if (!$listingId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Geçersiz ilan ID.']);
    exit;
}

try {
    $userId = (int)$_SESSION['user_id'];

    // İlan var mı ve kendi ilanı mı kontrolü
    $checkStmt = $pdo->prepare("SELECT user_id FROM listings WHERE id = ?");
    $checkStmt->execute([$listingId]);
    $listing = $checkStmt->fetch();

    if (!$listing) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'İlan bulunamadı.']);
        exit;
    }

    if ((int)$listing['user_id'] === $userId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Kendi ilanınızı favorilere ekleyemezsiniz.']);
        exit;
    }

    // Favori durumu kontrolü
    $favStmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND listing_id = ?");
    $favStmt->execute([$userId, $listingId]);
    $existing = $favStmt->fetch();

    if ($existing) {
        $del = $pdo->prepare("DELETE FROM favorites WHERE id = ?");
        $del->execute([$existing['id']]);
        echo json_encode(['success' => true, 'favorited' => false, 'message' => 'Favorilerden çıkarıldı.']);
    } else {
        $ins = $pdo->prepare("INSERT INTO favorites (user_id, listing_id) VALUES (?, ?)");
        $ins->execute([$userId, $listingId]);
        echo json_encode(['success' => true, 'favorited' => true, 'message' => 'Favorilere eklendi.']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Sunucu hatası oluştu.']);
}