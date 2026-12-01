<?php
require_once __DIR__ . '/includes/header.php';
requireLogin();

$user = currentUser();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $user['name'] = $name;
    $user['phone'] = $phone;

    if (strlen($phone) > 30 || !preg_match('/^[0-9+\s().-]*$/', $phone)) {
        $errors[] = 'Lütfen geçerli bir telefon numarası giriniz.';
    }
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $newPassword2 = $_POST['new_password2'] ?? '';

    if (empty($name)) {
        $errors[] = 'Ad soyad boş bırakılamaz.';
    }

    // Şifre değişikliği istendiyse
    $passwordChanged = false;
    if (!empty($newPassword) || !empty($currentPassword)) {
        if (empty($currentPassword) || !password_verify($currentPassword, $user['password'])) {
            $errors[] = 'Mevcut şifreniz hatalı.';
        } elseif (strlen($newPassword) < 6) {
            $errors[] = 'Yeni şifre en az 6 karakter olmalıdır.';
        } elseif ($newPassword !== $newPassword2) {
            $errors[] = 'Yeni şifreler eşleşmiyor.';
        } else {
            $passwordChanged = true;
        }
    }

    if (empty($errors)) {
        if ($passwordChanged) {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, password = ? WHERE id = ?');
            $stmt->execute([$name, $phone, $hash, $user['id']]);
            $newPassword = '';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
            $stmt->execute([$name, $phone, $user['id']]);
        }
        $_SESSION['user_name'] = $name;
        setFlash('success', 'Profil bilgileriniz güncellendi.');
        redirect(url('profile.php'));
    }
}
?>

<div class="form-card wide">
    <h2>Profilim</h2>
    <p class="subtitle">Hesap bilgilerinizi görüntüleyin ve güncelleyin.</p>

    <?php if ($errors): ?>
        <div class="flash flash-error" style="margin-bottom: var(--space-3);">
            <ul style="margin-left: var(--space-2);">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
            <label>Ad Soyad <span class="required">*</span></label>
            <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>E-posta</label>
                <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                <div class="form-hint">E-posta adresi değiştirilemez.</div>
            </div>
            <div class="form-group">
                <label>Telefon</label>
                <input
                    type="tel"
                    name="phone"
                    class="form-control"
                    value="<?= e($user['phone'] ?? '') ?>"
                    placeholder="Örn: 05XX XXX XX XX"
                    maxlength="30"
                >
                <div class="form-hint">
                    Telefon numaranız, ilanlarınızda yalnızca giriş yapmış ziyaretçilere gösterilecektir.
                </div>
            </div>
        </div>
        <div class="form-group">
            <label>Rol</label>
            <input type="text" class="form-control" value="<?= e($user['role'] === 'admin' ? 'Yönetici' : 'Kullanıcı') ?>" disabled>
        </div>

        <hr style="margin: var(--space-4) 0; border: none; border-top: 1px solid var(--gray-200);">

        <h3 style="font-size: 1.1rem; margin-bottom: var(--space-2);">Şifre Değiştir</h3>
        <p class="form-hint" style="margin-bottom: var(--space-2);">Şifrenizi değiştirmek istemiyorsanız aşağıdaki alanları boş bırakın.</p>
        <div class="form-row">
            <div class="form-group">
                <label>Mevcut Şifre</label>
                <input type="password" name="current_password" class="form-control">
            </div>
            <div class="form-group">
                <label>Yeni Şifre</label>
                <input type="password" name="new_password" class="form-control">
            </div>
        </div>
        <div class="form-group">
            <label>Yeni Şifre Tekrar</label>
            <input type="password" name="new_password2" class="form-control">
        </div>

        <button type="submit" class="btn-primary btn-block">Değişiklikleri Kaydet</button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
