<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
}
logout();
setFlash('success', 'Başarıyla çıkış yaptınız.');
redirect(url('index.php'));
