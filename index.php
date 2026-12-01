<?php
require_once __DIR__ . '/includes/header.php';

// İstatistikler
$totalListings = (int)$pdo->query("SELECT COUNT(*) FROM listings")->fetchColumn();
$adoptedCount = (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE status = 'adopted'")->fetchColumn();
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$categories = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll();

// Öne çıkan ilanlar
$stmt = $pdo->query("
    SELECT l.*, c.name AS category_name, c.icon AS category_icon, ci.name AS city_name, u.name AS user_name
    FROM listings l
    JOIN categories c ON l.category_id = c.id
    JOIN cities ci ON l.city_id = ci.id
    JOIN users u ON l.user_id = u.id
    WHERE l.status = 'available'
    ORDER BY l.is_featured DESC, l.created_at DESC
    LIMIT 6
");
$listings = $stmt->fetchAll();

// İlan resimleri
$images = [];
if ($listings) {
    $ids = array_column($listings, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $imgStmt = $pdo->prepare("SELECT listing_id, file_path FROM listing_images WHERE is_primary = 1 AND listing_id IN ($placeholders)");
    $imgStmt->execute($ids);
    foreach ($imgStmt->fetchAll() as $img) {
        $images[$img['listing_id']] = $img['file_path'];
    }
}

// Giriş yapmış kullanıcının favorileri
$userFavs = [];
$currentUserId = isLoggedIn() ? (int)$_SESSION['user_id'] : 0;
if ($currentUserId > 0) {
    $favStmt = $pdo->prepare("SELECT listing_id FROM favorites WHERE user_id = ?");
    $favStmt->execute([$currentUserId]);
    $userFavs = array_flip($favStmt->fetchAll(PDO::FETCH_COLUMN));
}
?>

<!-- Hero -->
<section class="hero">
    <div class="hero-content">
        <h1>Her Can Bir Yuva Hak Eder</h1>
        <p>Sokak hayvanlarını sahiplendirin veya sahiplenin. Birlikte daha güzel bir dünya için.</p>
        <div class="hero-cta">
            <a href="<?= e(url('listings.php')) ?>" class="btn-secondary">İlanları Gör <i class="fa-solid fa-arrow-right"></i></a>
            <?php if (isLoggedIn()): ?>
                <a href="<?= e(url('create-listing.php')) ?>" class="btn-primary">İlan Ver</a>
            <?php else: ?>
                <a href="<?= e(url('register.php')) ?>" class="btn-primary">Kayıt Ol</a>
            <?php endif; ?>
        </div>
        <div class="hero-stats">
            <div class="hero-stat">
                <div class="num"><?= $totalListings ?></div>
                <div class="label">Toplam İlan</div>
            </div>
            <div class="hero-stat">
                <div class="num"><?= $adoptedCount ?></div>
                <div class="label">Sahiplenilen</div>
            </div>
            <div class="hero-stat">
                <div class="num"><?= $totalUsers ?></div>
                <div class="label">Üye</div>
            </div>
        </div>
    </div>
</section>

<!-- Kategoriler -->
<section class="section">
    <div class="section-header">
        <h2>Kategoriler</h2>
        <p>Dilediğiniz kategorideki dostlarımızı keşfedin</p>
    </div>
    <div class="category-grid">
        <?php foreach ($categories as $cat): ?>
            <a href="<?= e(url('listings.php?category=' . $cat['id'])) ?>" class="category-card">
                <i class="fa-solid <?= e($cat['icon']) ?>"></i>
                <span><?= e($cat['name']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Son İlanlar -->
<section class="section">
    <div class="section-header">
        <h2>Son İlanlar</h2>
        <p>Yeni eklenen sahiplenme ilanları</p>
    </div>
    <?php if ($listings): ?>
        <div class="listing-grid">
            <?php foreach ($listings as $listing): ?>
                <?php 
                    $img = $images[$listing['id']] ?? null; 
                    $canFav = ($currentUserId > 0 && (int)$listing['user_id'] !== $currentUserId);
                    $isFav = isset($userFavs[$listing['id']]);
                    $detailUrl = e(url('listing.php?id=' . $listing['id']));
                ?>
                <div class="listing-card" style="display:flex; flex-direction:column;">
                    <a href="<?= $detailUrl ?>" class="listing-image" style="display:block; text-decoration:none; color:inherit;">
                        <?php if ($img): ?>
                            <img src="<?= e(url('uploads/listings/' . $img)) ?>" alt="<?= e($listing['title']) ?>">
                        <?php else: ?>
                            <div class="listing-image-placeholder"><i class="fa-solid <?= e($listing['category_icon'] ?? 'fa-paw') ?>"></i></div>
                        <?php endif; ?>
                        <?php if ($listing['is_featured']): ?>
                            <span class="listing-badge badge-featured"><i class="fa-solid fa-star"></i> Öne Çıkan</span>
                        <?php endif; ?>
                        <span class="listing-badge badge-<?= e($listing['status']) ?>"><?= e(match($listing['status']) { 'available' => 'Müsait', 'pending' => 'Beklemede', 'adopted' => 'Sahiplendi' }) ?></span>
                    </a>
                    <div class="listing-body" style="flex:1; display:flex; flex-direction:column;">
                        <a href="<?= $detailUrl ?>" style="text-decoration:none; color:inherit;">
                            <h3><?= e($listing['title']) ?></h3>
                            <div class="listing-meta">
                                <span><i class="fa-solid <?= e($listing['category_icon'] ?? 'fa-paw') ?>"></i> <?= e($listing['category_name']) ?></span>
                                <span><i class="fa-solid fa-location-dot"></i> <?= e($listing['city_name']) ?></span>
                                <?php if ($listing['age_years'] !== null): ?>
                                    <span><i class="fa-solid fa-cake-candles"></i> <?= e($listing['age_years']) ?> yaşında</span>
                                <?php endif; ?>
                            </div>
                            <p class="listing-desc"><?= e(truncate($listing['description'])) ?></p>
                        </a>
                        <div class="listing-footer" style="margin-top:auto; display:flex; justify-content:space-between; align-items:center;">
                            <span class="listing-date"><?= e(timeAgo($listing['created_at'])) ?></span>
                            <?php if ($canFav): ?>
                                <button type="button" class="fav-card-btn" data-listing-id="<?= $listing['id'] ?>" data-csrf="<?= csrfToken() ?>" title="Favorilere Ekle/Çıkar" style="background:none; border:none; cursor:pointer; font-size:1.15rem; padding:4px 8px; z-index:2;">
                                    <i class="fa-<?= $isFav ? 'solid' : 'regular' ?> fa-heart" style="color:<?= $isFav ? 'var(--error, #e74c3c)' : 'var(--gray-500, #6c757d)' ?>;"></i>
                                </button>
                            <?php else: ?>
                                <span><?= e($listing['user_name']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="text-align:center; margin-top: var(--space-4);">
            <a href="<?= e(url('listings.php')) ?>" class="btn-outline">Tüm İlanları Gör</a>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fa-solid fa-box-open"></i>
            <h3>Henüz ilan yok</h3>
            <p>İlk sahiplenme ilanını siz verin!</p>
            <?php if (isLoggedIn()): ?>
                <a href="<?= e(url('create-listing.php')) ?>" class="btn-primary">İlan Ver</a>
            <?php else: ?>
                <a href="<?= e(url('register.php')) ?>" class="btn-primary">Kayıt Ol</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>