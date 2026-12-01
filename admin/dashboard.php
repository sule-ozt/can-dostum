<?php
$page_title = 'Yönetim Paneli';
require_once __DIR__ . '/admin-header.php';

// İstatistikler
$stats = [
    'listings' => (int)$pdo->query("SELECT COUNT(*) FROM listings")->fetchColumn(),
    'available' => (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE status = 'available'")->fetchColumn(),
    'adopted' => (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE status = 'adopted'")->fetchColumn(),
    'users' => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'admins' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn(),
    'images' => (int)$pdo->query("SELECT COUNT(*) FROM listing_images")->fetchColumn(),
];

// Son ilanlar
$recentListings = $pdo->query("
    SELECT l.*, c.name AS category_name, ci.name AS city_name, u.name AS user_name
    FROM listings l
    JOIN categories c ON l.category_id = c.id
    JOIN cities ci ON l.city_id = ci.id
    JOIN users u ON l.user_id = u.id
    ORDER BY l.created_at DESC
    LIMIT 5
")->fetchAll();

// Son kullanıcılar
$recentUsers = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>

<div class="admin-container">
    <div class="admin-header">
        <h1><i class="fa-solid fa-gauge"></i> Yönetim Paneli</h1>
    </div>

    <!-- İstatistik kartları -->
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-icon bg-primary"><i class="fa-solid fa-list"></i></div>
            <div class="stat-value"><?= $stats['listings'] ?></div>
            <div class="stat-label">Toplam İlan</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon bg-success"><i class="fa-solid fa-circle-check"></i></div>
            <div class="stat-value"><?= $stats['available'] ?></div>
            <div class="stat-label">Müsait İlan</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon bg-warning"><i class="fa-solid fa-handshake"></i></div>
            <div class="stat-value"><?= $stats['adopted'] ?></div>
            <div class="stat-label">Sahiplenilen</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon bg-error"><i class="fa-solid fa-users"></i></div>
            <div class="stat-value"><?= $stats['users'] ?></div>
            <div class="stat-label">Kullanıcı</div>
        </div>
    </div>

    <!-- Son ilanlar -->
    <div style="margin-bottom: var(--space-4);">
        <div class="admin-header">
            <h2 style="font-size:1.2rem;">Son İlanlar</h2>
            <a href="<?= e(url('admin/listings.php')) ?>" class="btn-outline btn-sm">Tümü</a>
        </div>
        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Başlık</th>
                        <th>Kategori</th>
                        <th>Şehir</th>
                        <th>Kullanıcı</th>
                        <th>Durum</th>
                        <th>Tarih</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recentListings): ?>
                        <?php foreach ($recentListings as $l): ?>
                            <tr>
                                <td><a href="<?= e(url('listing.php?id=' . $l['id'])) ?>" style="color:var(--primary);font-weight:500;"><?= e($l['title']) ?></a></td>
                                <td><?= e($l['category_name']) ?></td>
                                <td><?= e($l['city_name']) ?></td>
                                <td><?= e($l['user_name']) ?></td>
                                <td><span class="badge badge-<?= e($l['status']) ?>" style="padding:3px 10px;border-radius:20px;font-size:0.8rem;font-weight:600;color:<?= e(match($l['status']){ 'available'=>'#059669','pending'=>'#d97706','adopted'=>'#6b7280' }) ?>;background:<?= e(match($l['status']){ 'available'=>'#d1fae5','pending'=>'#fef3c7','adopted'=>'#f3f4f6' }) ?>;"><?= e(match($l['status']) { 'available' => 'Müsait', 'pending' => 'Beklemede', 'adopted' => 'Sahiplendi' }) ?></span></td>
                                <td><?= e(formatDate($l['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;color:var(--gray-400);">İlan yok</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Son kullanıcılar -->
    <div>
        <div class="admin-header">
            <h2 style="font-size:1.2rem;">Son Kullanıcılar</h2>
            <a href="<?= e(url('admin/users.php')) ?>" class="btn-outline btn-sm">Tümü</a>
        </div>
        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Ad Soyad</th>
                        <th>E-posta</th>
                        <th>Rol</th>
                        <th>Tarih</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recentUsers): ?>
                        <?php foreach ($recentUsers as $u): ?>
                            <tr>
                                <td><?= e($u['name']) ?></td>
                                <td><?= e($u['email']) ?></td>
                                <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : 'badge-user' ?>"><?= e($u['role'] === 'admin' ? 'Yönetici' : 'Kullanıcı') ?></span></td>
                                <td><?= e(formatDate($u['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;color:var(--gray-400);">Kullanıcı yok</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
