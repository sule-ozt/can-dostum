<?php
/**
 * Can Dostum - Kimlik doğrulama fonksiyonları
 */

require_once __DIR__ . '/functions.php';

/**
 * Kullanıcı oturum açmış mı?
 */
function isLoggedIn()
{
    return !empty($_SESSION['user_id']);
}

/**
 * Kullanıcı admin mi?
 */
function isAdmin()
{
    return isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'admin';
}

/**
 * Mevcut kullanıcı bilgisi
 */
function currentUser()
{
    global $pdo;
    if (!isLoggedIn()) return null;
    static $user = null;
    if ($user === null) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
    return $user;
}

/**
 * Giriş yapma zorunluluğu
 */
function requireLogin()
{
    if (!isLoggedIn()) {
        setFlash('error', 'Bu sayfayı görüntülemek için giriş yapmalısınız.');
        redirect(url('login.php'));
    }
}

/**
 * Admin giriş zorunluluğu
 */
function requireAdmin()
{
    requireLogin();
    if (!isAdmin()) {
        setFlash('error', 'Bu sayfaya erişim yetkiniz yok.');
        redirect(url('index.php'));
    }
}

/**
 * Giriş işlemi
 */
function attemptLogin($email, $password)
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $upd->execute([$newHash, $user['id']]);
        }
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        return true;
    }
    return false;
}

/**
 * Çıkış
 */
function logout()
{
    $_SESSION = [];
    session_destroy();
}

/**
 * Kayıt işlemi
 */
function registerUser($name, $email, $password)
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'error' => 'Bu e-posta adresi zaten kayıtlı.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, "user")');
    $stmt->execute([$name, $email, $hash]);

    return ['success' => true, 'id' => (int)$pdo->lastInsertId()];
}