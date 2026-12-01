<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$current_page = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title ?? APP_NAME . ' - Sahiplen, Sev') ?></title>
    <meta name="description" content="Can Dostum - Hayvan sahiplenme platformu. Sokak hayvanlarını sahiplendirin veya sahiplenin.">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
    <!-- Header -->
    <header class="site-header">
        <nav class="nav-container">
            <a href="<?= e(url('index.php')) ?>" class="logo">
                <i class="fa-solid fa-paw"></i>
                <span>Can Dostum</span>
            </a>

            <button class="nav-toggle" id="navToggle" aria-label="Menü">
                <i class="fa-solid fa-bars"></i>
            </button>

            <ul class="nav-menu" id="navMenu">
                <li><a href="<?= e(url('index.php')) ?>" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Anasayfa</a></li>
                <li><a href="<?= e(url('listings.php')) ?>" class="<?= $current_page === 'listings.php' ? 'active' : '' ?>">İlanlar</a></li>
                <?php if (isLoggedIn()): ?>
                    <li><a href="<?= e(url('create-listing.php')) ?>" class="<?= $current_page === 'create-listing.php' ? 'active' : '' ?>">İlan Ver</a></li>
                    <li><a href="<?= e(url('my-listings.php')) ?>" class="<?= $current_page === 'my-listings.php' ? 'active' : '' ?>">İlanlarım</a></li>
                    <li><a href="<?= e(url('favorites.php')) ?>" class="<?= $current_page === 'favorites.php' ? 'active' : '' ?>"><i class="fa-regular fa-heart"></i></a></li>
                    <?php if (isAdmin()): ?>
                        <li><a href="<?= e(url('admin/dashboard.php')) ?>" class="<?= str_starts_with($current_page, 'admin/') ? 'active' : '' ?>"><i class="fa-solid fa-shield-halved"></i> Yönetim</a></li>
                    <?php endif; ?>
                    <li class="nav-user">
                        <a href="<?= e(url('profile.php')) ?>" class="user-badge">
                            <i class="fa-solid fa-user-circle"></i> <?= e($_SESSION['user_name'] ?? 'Hesabım') ?>
                        </a>
                    </li>
                    <li>
                        <form action="<?= e(url('logout.php')) ?>" method="post" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <button type="submit" class="btn-logout">Çıkış</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="<?= e(url('login.php')) ?>" class="btn-link <?= $current_page === 'login.php' ? 'active' : '' ?>">Giriş Yap</a></li>
                    <li><a href="<?= e(url('register.php')) ?>" class="btn-primary nav-cta <?= $current_page === 'register.php' ? 'active' : '' ?>">Kayıt Ol</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <!-- Flash mesajları -->
    <?php if ($flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>" id="flashMsg">
            <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : ($flash['type'] === 'error' ? 'fa-circle-exclamation' : 'fa-circle-info') ?>"></i>
            <span><?= e($flash['message']) ?></span>
            <button class="flash-close" onclick="document.getElementById('flashMsg').remove()"><i class="fa-solid fa-xmark"></i></button>
        </div>
    <?php endif; ?>

    <main class="main-content">
