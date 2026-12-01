<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('my-listings.php'));
}
csrfVerify();

$listingId = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
if (!$listingId) {
    setFlash('error', 'Geçersiz ilan.');
    redirect(url('my-listings.php'));
}

$stmt = $pdo->prepare("SELECT * FROM listings WHERE id = ?");
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing) {
    setFlash('error', 'İlan bulunamadı.');
    redirect(url('my-listings.php'));
}

if ($listing['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
    setFlash('error', 'Bu ilanı silme yetkiniz yok.');
    redirect(url('listings.php'));
}

// Resimleri diskten sil
$imgStmt = $pdo->prepare("SELECT file_path FROM listing_images WHERE listing_id = ?");
$imgStmt->execute([$listingId]);
foreach ($imgStmt->fetchAll() as $img) {
    $filePath = UPLOAD_DIR . '/' . $img['file_path'];
    if (file_exists($filePath)) unlink($filePath);
}

// İlanı sil (cascade ile resimler ve favoriler de silinir)
$pdo->prepare("DELETE FROM listings WHERE id = ?")->execute([$listingId]);

setFlash('success', 'İlan silindi.');
redirect(url('my-listings.php'));
