<?php
require_once __DIR__ . '/includes/header.php';
requireLogin();

$stmt = $pdo->prepare("
    SELECT l.*, c.name AS category_name, c.icon AS category_icon, ci.name AS city_name
    FROM favorites f
    JOIN listings l ON f.listing_id = l.id
    JOIN categories c ON l.category_id = c.id
    JOIN cities ci ON l.city_id = ci.id
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$listings = $stmt->fetchAll();

if ($listings) {
    $ids = array_column($listings, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $imgStmt = $pdo->prepare("SELECT listing_id, file_path FROM listing_images WHERE is_primary = 1 AND listing_id IN ($placeholders)");
    $imgStmt->execute($ids);
    $images = [];
    foreach ($imgStmt->fetchAll() as $img) {
        $images[$img['listing_id']] = $img['file_path'];
    }
}
?>

<div class="section">
    <div class="section-header">
        <h2>Favorilerim</h2>
        <p><?= count($listings) ?> favori ilan</p>
    </div>

    <?php if (!empty($listings) && count($listings) > 0): ?>
        <div class="listing-grid">
            <?php foreach ($listings as $listing): ?>
                <?php $img = $images[$listing['id']] ?? null; ?>
                <a href="<?= e(url('listing.php?id=' . $listing['id'])) ?>" class="listing-card">
                    <div class="listing-image">
                        <?php if ($img): ?>
                            <img src="<?= e(url('uploads/listings/' . $img)) ?>" alt="<?= e($listing['title']) ?>">
                        <?php else: ?>
                            <div class="listing-image-placeholder"><i class="fa-solid <?= e($listing['category_icon'] ?? 'fa-paw') ?>"></i></div>
                        <?php endif; ?>
                        <span class="listing-badge badge-<?= e($listing['status']) ?>"><?= e(match($listing['status']) { 'available' => 'Müsait', 'pending' => 'Beklemede', 'adopted' => 'Sahiplendi' }) ?></span>
                    </div>
                    <div class="listing-body">
                        <h3><?= e($listing['title']) ?></h3>
                        <div class="listing-meta">
                            <span><i class="fa-solid <?= e($listing['category_icon'] ?? 'fa-paw') ?>"></i> <?= e($listing['category_name']) ?></span>
                            <span><i class="fa-solid fa-location-dot"></i> <?= e($listing['city_name']) ?></span>
                        </div>
                        <div class="listing-footer">
                            <span><i class="fa-solid fa-heart" style="color:var(--error);"></i></span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fa-regular fa-heart"></i>
            <h3>Henüz favori ilanınız yok</h3>
            <p>Beğendiğiniz ilanları favorilere ekleyerek buradan takip edebilirsiniz.</p>
            <a href="<?= e(url('listings.php')) ?>" class="btn-primary">İlanlara Göz At</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
