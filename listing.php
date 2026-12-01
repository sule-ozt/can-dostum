<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$listingId = (int)($_GET['id'] ?? 0);
if (!$listingId) {
    setFlash('error', 'Geçersiz ilan.');
    redirect(url('listings.php'));
}

$stmt = $pdo->prepare("
    SELECT l.*, c.name AS category_name, c.icon AS category_icon, ci.name AS city_name, u.name AS user_name, u.phone AS user_phone, u.id AS owner_id
    FROM listings l
    JOIN categories c ON l.category_id = c.id
    JOIN cities ci ON l.city_id = ci.id
    JOIN users u ON l.user_id = u.id
    WHERE l.id = ?
");
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing) {
    setFlash('error', 'İlan bulunamadı.');
    redirect(url('listings.php'));
}

// Resimler
$imgStmt = $pdo->prepare("SELECT * FROM listing_images WHERE listing_id = ? ORDER BY is_primary DESC, id ASC");
$imgStmt->execute([$listingId]);
$images = $imgStmt->fetchAll();

// Favori kontrolü
$isFav = false;
if (isLoggedIn()) {
    $favStmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND listing_id = ?");
    $favStmt->execute([$_SESSION['user_id'], $listingId]);
    $isFav = (bool)$favStmt->fetch();
}

$isOwner = isLoggedIn() && $_SESSION['user_id'] == $listing['owner_id'];
$canManage = $isOwner || isAdmin();

// İletişim bilgilerini hazırla
$phone = trim($listing['user_phone'] ?? '');
$phoneForCall = preg_replace('/[^0-9+]/', '', $phone);
$whatsappPhone = preg_replace('/\D+/', '', $phone);

// Türkiye telefon numarasını WhatsApp formatına dönüştür
if (strlen($whatsappPhone) === 11 && $whatsappPhone[0] === '0') {
    $whatsappPhone = '90' . substr($whatsappPhone, 1);
} elseif (strlen($whatsappPhone) === 10) {
    $whatsappPhone = '90' . $whatsappPhone;
}

if (strlen($whatsappPhone) < 12 || strlen($whatsappPhone) > 15) {
    $whatsappPhone = '';
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="detail-container">
    <div class="detail-grid">
        <!-- Galeri -->
        <div class="detail-gallery">
            <div class="detail-main-image">
                <?php if ($images): ?>
                    <img src="<?= e(url('uploads/listings/' . $images[0]['file_path'])) ?>" alt="<?= e($listing['title']) ?>" id="mainImage">
                <?php else: ?>
                    <div class="placeholder"><i class="fa-solid <?= e($listing['category_icon']) ?>"></i></div>
                <?php endif; ?>
            </div>
            <?php if (count($images) > 1): ?>
                <div class="detail-thumbs">
                    <?php foreach ($images as $i => $img): ?>
                        <div class="detail-thumb <?= $i === 0 ? 'active' : '' ?>" data-src="<?= e(url('uploads/listings/' . $img['file_path'])) ?>">
                            <img src="<?= e(url('uploads/listings/' . $img['file_path'])) ?>" alt="">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Bilgiler -->
        <div class="detail-info">
            <h1><?= e($listing['title']) ?></h1>
            <div class="detail-meta">
                <span class="detail-meta-item"><i class="fa-solid <?= e($listing['category_icon']) ?>"></i> <?= e($listing['category_name']) ?></span>
                <span class="detail-meta-item"><i class="fa-solid fa-location-dot"></i> <?= e($listing['city_name']) ?></span>
                <?php if ($listing['age_years'] !== null): ?>
                    <span class="detail-meta-item"><i class="fa-solid fa-cake-candles"></i> <?= e($listing['age_years']) ?> yaşında</span>
                <?php endif; ?>
                <span class="detail-meta-item">
                    <i class="fa-solid <?= $listing['gender'] === 'male' ? 'fa-mars' : ($listing['gender'] === 'female' ? 'fa-venus' : 'fa-circle-question') ?>"></i>
                    <?= e(match($listing['gender']) { 'male' => 'Erkek', 'female' => 'Dişi', 'unknown' => 'Bilinmiyor' }) ?>
                </span>
                <span class="detail-meta-item badge-<?= e($listing['status']) ?>" style="padding:3px 12px;border-radius:20px;font-weight:600;">
                    <?= e(match($listing['status']) { 'available' => 'Müsait', 'pending' => 'Beklemede', 'adopted' => 'Sahiplendi' }) ?>
                </span>
            </div>

            <div class="detail-desc">
                <h3 style="margin-bottom: var(--space-2); font-size: 1.1rem;">Açıklama</h3>
                <?= nl2br(e($listing['description'])) ?>
            </div>

            <div class="detail-contact">
                <h3><i class="fa-solid fa-user"></i> İlan Sahibi</h3>

                <div class="contact-row">
                    <i class="fa-solid fa-user"></i>
                    <?= e($listing['user_name']) ?>
                </div>

                <div class="contact-row">
                    <i class="fa-solid fa-calendar"></i>
                    <?= e(formatDate($listing['created_at'])) ?>
                </div>

                <?php if (isLoggedIn()): ?>
                    <?php if ($phone): ?>
                        <div class="contact-row">
                            <i class="fa-solid fa-phone"></i>
                            <?= e($phone) ?>
                        </div>
                    <?php else: ?>
                        <div class="contact-row">
                            <i class="fa-solid fa-circle-info"></i>
                            İlan sahibi henüz telefon numarası eklememiş.
                        </div>
                    <?php endif; ?>

                    <?php if (!$isOwner && $phone): ?>
                        <div class="contact-buttons">
                            <a href="tel:<?= e($phoneForCall) ?>" class="btn-primary">
                                <i class="fa-solid fa-phone"></i>
                                Telefonla Ara
                            </a>

                            <?php if ($whatsappPhone): ?>
                                <a
                                    href="https://wa.me/<?= e($whatsappPhone) ?>?text=<?= rawurlencode('Merhaba, Can Dostum sitesindeki ' . $listing['title'] . ' ilanınız hakkında bilgi almak istiyorum.') ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn-outline"
                                >
                                    <i class="fa-brands fa-whatsapp"></i>
                                    WhatsApp
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($isOwner): ?>
                        <p class="form-hint">Bu ilan sizin hesabınıza ait.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="form-hint">
                        İlan sahibinin telefon bilgilerini görmek ve iletişim kurmak için giriş yapmalısınız.
                    </p>
                    <a href="<?= e(url('login.php')) ?>" class="btn-primary">
                        <i class="fa-solid fa-right-to-bracket"></i>
                        Giriş Yap ve İletişime Geç
                    </a>
                <?php endif; ?>
            </div>

            <div class="detail-actions">
                <?php if (isLoggedIn() && !$isOwner): ?>
                    <button
                        type="button"
                        id="btnToggleFav"
                        class="btn-outline"
                        data-listing-id="<?= $listing['id'] ?>"
                        data-csrf="<?= csrfToken() ?>"
                    >
                        <i class="fa-<?= $isFav ? 'solid' : 'regular' ?> fa-heart" style="<?= $isFav ? 'color:var(--error);' : '' ?>"></i>
                        <span><?= $isFav ? 'Favorilerden Çıkar' : 'Favorilere Ekle' ?></span>
                    </button>
                <?php endif; ?>

                <?php if ($canManage): ?>
                    <a href="<?= e(url('edit-listing.php?id=' . $listing['id'])) ?>" class="btn-outline"><i class="fa-solid fa-pen"></i> Düzenle</a>
                    <?php if ($isOwner): ?>
                        <a href="<?= e(url('delete-listing.php?id=' . $listing['id'])) ?>" class="btn-danger confirm-delete"><i class="fa-solid fa-trash"></i> Sil</a>
                    <?php endif; ?>
                    <?php if (isAdmin()): ?>
                        <a href="<?= e(url('admin/listings.php')) ?>" class="btn-outline"><i class="fa-solid fa-shield-halved"></i> Yönetim</a>
                    <?php endif; ?>
                <?php elseif (isLoggedIn()): ?>
                    <p style="color:var(--gray-500);font-size:0.9rem;">Bu ilan için iletişim bilgilerini görebilirsiniz.</p>
                <?php else: ?>
                    <p style="color:var(--gray-500);font-size:0.9rem;">
                        İlan sahibiyle iletişim kurmak için yukarıdaki giriş bağlantısını kullanabilirsiniz.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>