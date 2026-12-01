<?php
require_once __DIR__ . '/includes/header.php';
requireLogin();

$stmt = $pdo->prepare("
    SELECT l.*, c.name AS category_name, c.icon AS category_icon, ci.name AS city_name
    FROM listings l
    JOIN categories c ON l.category_id = c.id
    JOIN cities ci ON l.city_id = ci.id
    WHERE l.user_id = ?
    ORDER BY l.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$listings = $stmt->fetchAll();

// Resimler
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
    <div class="admin-header">
        <h1>İlanlarım</h1>
        <a href="<?= e(url('create-listing.php')) ?>" class="btn-primary"><i class="fa-solid fa-plus"></i> Yeni İlan</a>
    </div>

    <?php if ($listings): ?>
        <div class="listing-grid">
            <?php foreach ($listings as $listing): ?>
                <?php $img = $images[$listing['id']] ?? null; ?>
                <div class="listing-card">
                    <a href="<?= e(url('listing.php?id=' . $listing['id'])) ?>">
                        <div class="listing-image">
                            <?php if ($img): ?>
                                <img src="<?= e(url('uploads/listings/' . $img)) ?>" alt="<?= e($listing['title']) ?>">
                            <?php else: ?>
                                <div class="listing-image-placeholder"><i class="fa-solid <?= e($listing['category_icon'] ?? 'fa-paw') ?>"></i></div>
                            <?php endif; ?>
                            <span class="listing-badge badge-<?= e($listing['status']) ?>"><?= e(match($listing['status']) { 'available' => 'Müsait', 'pending' => 'Beklemede', 'adopted' => 'Sahiplendi' }) ?></span>
                        </div>
                    </a>
                    <div class="listing-body">
                        <h3><?= e($listing['title']) ?></h3>
                        <div class="listing-meta">
                            <span><i class="fa-solid <?= e($listing['category_icon'] ?? 'fa-paw') ?>"></i> <?= e($listing['category_name']) ?></span>
                            <span><i class="fa-solid fa-location-dot"></i> <?= e($listing['city_name']) ?></span>
                        </div>
                        <div class="listing-footer">
                            <span class="listing-date"><?= e(timeAgo($listing['created_at'])) ?></span>
                            <div class="row-actions">
                                <a href="<?= e(url('edit-listing.php?id=' . $listing['id'])) ?>" class="btn-outline btn-sm"><i class="fa-solid fa-pen"></i></a>
                                <form method="post" action="<?= e(url('delete-listing.php')) ?>" style="display:inline;" onsubmit="return confirm('Bu ilanı silmek istediğinizden emin misiniz?');">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="id" value="<?= $listing['id'] ?>">
                                    <button type="submit" class="btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fa-solid fa-box-open"></i>
            <h3>Henüz ilan vermediniz</h3>
            <p>İlk sahiplenme ilanınızı oluşturun!</p>
            <a href="<?= e(url('create-listing.php')) ?>" class="btn-primary">İlk İlanınızı Verin</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
