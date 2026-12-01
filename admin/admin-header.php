<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$currentAdminPage = basename($_SERVER['PHP_SELF'] ?? '');
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(($page_title ?? 'Yönetim') . ' - Can Dostum Admin') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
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
                <li><a href="<?= e(url('index.php')) ?>"><i class="fa-solid fa-house"></i> Siteye Dön</a></li>
                <li><a href="<?= e(url('admin/dashboard.php')) ?>" class="<?= $currentAdminPage === 'dashboard.php' ? 'active' : '' ?>"><i class="fa-solid fa-gauge"></i> Panel</a></li>
                <li><a href="<?= e(url('admin/listings.php')) ?>" class="<?= $currentAdminPage === 'listings.php' ? 'active' : '' ?>"><i class="fa-solid fa-list"></i> İlanlar</a></li>
                <li><a href="<?= e(url('admin/users.php')) ?>" class="<?= $currentAdminPage === 'users.php' ? 'active' : '' ?>"><i class="fa-solid fa-users"></i> Kullanıcılar</a></li>
                <li class="nav-user">
                    <a href="<?= e(url('profile.php')) ?>" class="user-badge">
                        <i class="fa-solid fa-user-circle"></i> <?= e($_SESSION['user_name'] ?? 'Yönetici') ?>
                    </a>
                </li>
                <li>
                    <form action="<?= e(url('logout.php')) ?>" method="post" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <button type="submit" class="btn-logout">Çıkış</button>
                    </form>
                </li>
            </ul>
        </nav>
    </header>

    <?php if ($flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>" id="flashMsg">
            <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : ($flash['type'] === 'error' ? 'fa-circle-exclamation' : 'fa-circle-info') ?>"></i>
            <span><?= e($flash['message']) ?></span>
            <button class="flash-close" onclick="document.getElementById('flashMsg').remove()"><i class="fa-solid fa-xmark"></i></button>
        </div>
    <?php endif; ?>

    <main class="main-content">
