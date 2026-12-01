<?php
require_once __DIR__ . '/includes/header.php';

if (isLoggedIn()) {
    redirect(url('index.php'));
}

$errors = [];
$old = ['email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $old['email'] = $email;

    if (empty($email) || empty($password)) {
        $errors[] = 'E-posta ve şifre alanları zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Geçerli bir e-posta adresi girin.';
    }

    if (empty($errors)) {
        if (attemptLogin($email, $password)) {
            setFlash('success', 'Giriş başarılı! Hoş geldiniz.');
            redirect(url(isAdmin() ? 'admin/dashboard.php' : 'index.php'));
        } else {
            $errors[] = 'E-posta veya şifre hatalı.';
        }
    }
}
?>

<div class="form-card">
    <h2>Giriş Yap</h2>
    <p class="subtitle">Hesabınıza giriş yaparak ilan verebilir ve favorilere ekleyebilirsiniz.</p>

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
            <label>E-posta <span class="required">*</span></label>
            <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required autofocus>
        </div>
        <div class="form-group">
            <label>Şifre <span class="required">*</span></label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn-primary btn-block">Giriş Yap</button>
    </form>

    <div class="form-footer">
        Hesabınız yok mu? <a href="<?= e(url('register.php')) ?>">Kayıt Ol</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
