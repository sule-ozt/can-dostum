<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Zaten giriş yapmışsa yönlendir (HTML çıktısı başlamadan önce)
if (isLoggedIn()) {
    redirect(url('index.php'));
    exit;
}

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phoneInput = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    $old['name'] = $name;
    $old['email'] = $email;
    $old['phone'] = $phoneInput;

    // Telefon numarasını sadece rakamlardan oluşacak şekilde temizle ve başındaki 0'ı kaldır
    $cleanPhone = preg_replace('/\D/', '', $phoneInput);
    if (str_starts_with($cleanPhone, '0')) {
        $cleanPhone = substr($cleanPhone, 1);
    }

    // --- ALAN DOĞRULAMALARI (VALIDATION) ---
    if (empty($name)) {
        $errors[] = 'Ad soyad zorunludur.';
    }

    if (empty($email)) {
        $errors[] = 'E-posta zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Geçerli bir e-posta adresi girin.';
    }

    // Telefon doğrulaması: Zorunlu ve 5 ile başlayan 10 haneli cep numarası formatında olmalı
    if (empty($phoneInput)) {
        $errors[] = 'Telefon numarası zorunludur.';
    } elseif (!preg_match('/^5[0-9]{9}$/', $cleanPhone)) {
        $errors[] = 'Lütfen geçerli bir telefon numarası girin (Örn: 05XX XXX XX XX veya 5XXXXXXXXX).';
    }

    if (empty($password)) {
        $errors[] = 'Şifre zorunludur.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Şifre en az 6 karakter olmalıdır.';
    }

    if ($password !== $password2) {
        $errors[] = 'Şifreler eşleşmiyor.';
    }

    // Hata yoksa temizlenmiş standart telefon numarası ile kayıt yap
    if (empty($errors)) {
        $result = registerUser($name, $email, $password, $cleanPhone);
        if ($result['success']) {
            $_SESSION['user_id'] = $result['id'];
            $_SESSION['user_name'] = $name;
            $_SESSION['user_role'] = 'user';
            setFlash('success', 'Kayıt başarılı! Hoş geldiniz.');
            redirect(url('index.php'));
            exit;
        } else {
            $errors[] = $result['error'];
        }
    }
}

// Görsel tasarım (HTML Header) şimdi yüklenebilir
require_once __DIR__ . '/includes/header.php';
?>

<div class="form-card">
    <h2>Kayıt Ol</h2>
    <p class="subtitle">Hesap oluşturarak sahiplenme ilanları verebilirsiniz.</p>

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
            <input type="text" name="name" class="form-control" value="<?= e($old['name']) ?>" required autofocus>
        </div>
        <div class="form-group">
            <label>E-posta <span class="required">*</span></label>
            <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
        </div>
        <div class="form-group">
            <label>Telefon <span class="required">*</span></label>
            <input type="tel" name="phone" class="form-control" value="<?= e($old['phone']) ?>" placeholder="05XX XXX XX XX" required>
            <div class="form-hint">Örnek: 0555 123 45 67</div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Şifre <span class="required">*</span></label>
                <input type="password" name="password" class="form-control" required>
                <div class="form-hint">En az 6 karakter</div>
            </div>
            <div class="form-group">
                <label>Şifre Tekrar <span class="required">*</span></label>
                <input type="password" name="password2" class="form-control" required>
            </div>
        </div>
        <button type="submit" class="btn-primary btn-block">Kayıt Ol</button>
    </form>

    <div class="form-footer">
        Zaten hesabınız var mı? <a href="<?= e(url('login.php')) ?>">Giriş Yap</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>