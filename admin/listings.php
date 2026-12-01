<?php
$page_title = 'İlan Yönetimi';
require_once __DIR__ . '/admin-header.php';

// Arama
$search = trim($_GET['q'] ?? '');
$where = '1=1';
$params = [];
if ($search) {
    $where = 'l.title LIKE ? OR l.description LIKE ?';
    $params = ["%$search%", "%$search%"];
}

$stmt = $pdo->prepare("
    SELECT l.*, c.name AS category_name, ci.name AS city_name, u.name AS user_name, u.email AS user_email
    FROM listings l
    JOIN categories c ON l.category_id = c.id
    JOIN cities ci ON l.city_id = ci.id
    JOIN users u ON l.user_id = u.id
    WHERE $where
    ORDER BY l.created_at DESC
");
$stmt->execute($params);
$listings = $stmt->fetchAll();

// Durum güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    csrfVerify();
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $featured = isset($_POST['is_featured']) ? 1 : 0;
    if (in_array($status, ['available', 'pending', 'adopted'])) {
        $pdo->prepare("UPDATE listings SET status = ?, is_featured = ? WHERE id = ?")->execute([$status, $featured, $id]);
        setFlash('success', 'İlan durumu güncellendi.');
    }
    redirect(url('admin/listings.php'));
}

// İlan silme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_listing'])) {
    csrfVerify();
    $id = (int)$_POST['id'];
    $imgStmt = $pdo->prepare("SELECT file_path FROM listing_images WHERE listing_id = ?");
    $imgStmt->execute([$id]);
    foreach ($imgStmt->fetchAll() as $img) {
        $filePath = UPLOAD_DIR . '/' . $img['file_path'];
        if (file_exists($filePath)) unlink($filePath);
    }
    $pdo->prepare("DELETE FROM listings WHERE id = ?")->execute([$id]);
    setFlash('success', 'İlan silindi.');
    redirect(url('admin/listings.php'));
}
?>

<div class="admin-container">
    <div class="admin-header">
        <h1><i class="fa-solid fa-list"></i> İlan Yönetimi</h1>
    </div>

    <form method="get" action="" style="margin-bottom: var(--space-3);">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="İlan ara..." class="form-control" style="max-width:400px;display:inline-block;">
        <button type="submit" class="btn-primary btn-sm">Ara</button>
        <?php if ($search): ?>
            <a href="<?= e(url('admin/listings.php')) ?>" class="btn-outline btn-sm">Temizle</a>
        <?php endif; ?>
    </form>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Başlık</th>
                    <th>Kategori</th>
                    <th>Şehir</th>
                    <th>Sahibi</th>
                    <th>Durum</th>
                    <th>Öne Çıkan</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($listings): ?>
                    <?php foreach ($listings as $l): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('listing.php?id=' . $l['id'])) ?>" style="color:var(--primary);font-weight:500;"><?= e($l['title']) ?></a>
                                <div style="font-size:0.8rem;color:var(--gray-400);"><?= e(formatDate($l['created_at'])) ?></div>
                            </td>
                            <td><?= e($l['category_name']) ?></td>
                            <td><?= e($l['city_name']) ?></td>
                            <td><?= e($l['user_name']) ?><div style="font-size:0.8rem;color:var(--gray-400);"><?= e($l['user_email']) ?></div></td>
                            <td>
                                <form method="post" action="" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="update_status" value="1">
                                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                    <select name="status" class="form-control" style="display:inline-block;width:auto;padding:4px 8px;font-size:0.85rem;" onchange="this.form.submit()">
                                        <option value="available" <?= $l['status'] === 'available' ? 'selected' : '' ?>>Müsait</option>
                                        <option value="pending" <?= $l['status'] === 'pending' ? 'selected' : '' ?>>Beklemede</option>
                                        <option value="adopted" <?= $l['status'] === 'adopted' ? 'selected' : '' ?>>Sahiplendi</option>
                                    </select>
                            </td>
                            <td style="text-align:center;">
                                    <input type="checkbox" name="is_featured" value="1" <?= $l['is_featured'] ? 'checked' : '' ?> onchange="this.form.submit()" style="cursor:pointer;">
                                </form>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a href="<?= e(url('edit-listing.php?id=' . $l['id'])) ?>" class="btn-outline btn-sm"><i class="fa-solid fa-pen"></i></a>
                                    <form method="post" action="" style="display:inline;" onsubmit="return confirm('Bu ilanı silmek istediğinizden emin misiniz?');">
                                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                        <input type="hidden" name="delete_listing" value="1">
                                        <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                        <button type="submit" class="btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--gray-400);padding:var(--space-4);">İlan bulunamadı</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
