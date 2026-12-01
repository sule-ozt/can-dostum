<?php
$page_title = 'Kullanıcı Yönetimi';
require_once __DIR__ . '/admin-header.php';

$search = trim($_GET['q'] ?? '');
$where = '1=1';
$params = [];
if ($search) {
    $where = 'name LIKE ? OR email LIKE ?';
    $params = ["%$search%", "%$search%"];
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE $where ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

// Rol değiştirme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    csrfVerify();
    $id = (int)$_POST['id'];
    $role = $_POST['role'] === 'admin' ? 'admin' : 'user';
    $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $id]);
    setFlash('success', 'Kullanıcı rolü güncellendi.');
    redirect(url('admin/users.php'));
}

// Kullanıcı silme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    csrfVerify();
    $id = (int)$_POST['id'];
    if ($id == $_SESSION['user_id']) {
        setFlash('error', 'Kendinizi silemezsiniz.');
    } else {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        setFlash('success', 'Kullanıcı silindi.');
    }
    redirect(url('admin/users.php'));
}
?>

<div class="admin-container">
    <div class="admin-header">
        <h1><i class="fa-solid fa-users"></i> Kullanıcı Yönetimi</h1>
    </div>

    <form method="get" action="" style="margin-bottom: var(--space-3);">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Kullanıcı ara..." class="form-control" style="max-width:400px;display:inline-block;">
        <button type="submit" class="btn-primary btn-sm">Ara</button>
        <?php if ($search): ?>
            <a href="<?= e(url('admin/users.php')) ?>" class="btn-outline btn-sm">Temizle</a>
        <?php endif; ?>
    </form>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Ad Soyad</th>
                    <th>E-posta</th>
                    <th>Telefon</th>
                    <th>Rol</th>
                    <th>Kayıt Tarihi</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users): ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <?= e($u['name']) ?>
                                <?php if ($u['id'] == $_SESSION['user_id']): ?>
                                    <span style="font-size:0.75rem;background:var(--primary-light);color:var(--primary);padding:2px 6px;border-radius:4px;margin-left:4px;">Siz</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= e($u['phone'] ?: '-') ?></td>
                            <td>
                                <form method="post" action="" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="update_role" value="1">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <select name="role" class="form-control" style="display:inline-block;width:auto;padding:4px 8px;font-size:0.85rem;" onchange="this.form.submit()" <?= $u['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>>
                                        <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>Kullanıcı</option>
                                        <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Yönetici</option>
                                    </select>
                                </form>
                            </td>
                            <td><?= e(formatDate($u['created_at'])) ?></td>
                            <td>
                                <div class="row-actions">
                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <form method="post" action="" style="display:inline;" onsubmit="return confirm('Bu kullanıcıyı silmek istediğinizden emin misiniz? Kullanıcının ilanları da silinecektir.');">
                                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                            <input type="hidden" name="delete_user" value="1">
                                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:var(--gray-400);font-size:0.85rem;">-</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;color:var(--gray-400);padding:var(--space-4);">Kullanıcı bulunamadı</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
