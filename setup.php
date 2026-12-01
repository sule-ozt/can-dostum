<?php
/**
 * Can Dostum - Kurulum / Test Hesapları Oluşturma Betiği
 * ------------------------------------------------------------------
 * Bu betik şu işlemleri yapar:
 *   1. Test kullanıcı hesaplarını (admin ve user) oluşturur.
 *   2. Parolaları PHP password_hash() ile güvenli şekilde hash'ler.
 *   3. Zaten kayıtlı hesaplar varsa, parolalarını günceller (tekrar çalıştırılabilir).
 *   4. Kategori ve şehir verileri yoksa ekler.
 *
 * Kullanım:
 *   Tarayıcıdan: http://localhost/can-dostum/setup.php
 *   Komut satırı: php setup.php
 *
 * Güvenlik:
 *   Bu betik herkese açıktır. Kurulumdan sonra silmeniz önerilir.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// Test hesap bilgileri
$testAccounts = [
    [
        'name'     => 'Yönetici',
        'email'    => 'admin@candostum.com',
        'password' => 'Admin123!',
        'role'     => 'admin',
        'phone'    => null,
    ],
    [
        'name'     => 'Kullanıcı',
        'email'    => 'user@candostum.com',
        'password' => 'User123!',
        'role'     => 'user',
        'phone'    => null,
    ],
];

// Çıktı için HTML veya CLI modu
$isCli = php_sapi_name() === 'cli';

function output($msg, $type = 'info')
{
    global $isCli;
    if ($isCli) {
        echo $msg . PHP_EOL;
    } else {
        $colors = [
            'info'    => '#3b82f6',
            'success' => '#10b981',
            'error'   => '#ef4444',
            'warning' => '#f59e0b',
        ];
        $color = $colors[$type] ?? '#3b82f6';
        echo '<div style="padding:8px 16px;border-left:4px solid ' . $color . ';background:#f9fafb;margin:4px 0;border-radius:4px;font-family:monospace;">' . htmlspecialchars($msg) . '</div>';
    }
}

// --- Başlangıç ---
if (!$isCli) {
    echo '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><title>Can Dostum Kurulum</title>';
    echo '<style>body{font-family:Poppins,Arial,sans-serif;max-width:700px;margin:40px auto;padding:20px;background:#f9fafb;}h1{color:#2563eb;}</style>';
    echo '</head><body>';
    echo '<h1>🐾 Can Dostum - Kurulum</h1>';
    echo '<div style="margin:20px 0;">';
}

output('Kurulum başlatılıyor...', 'info');
output('', 'info');

// --- Kategori ve şehir kontrolü ---
$catCount = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
if ($catCount === 0) {
    output('Kategoriler ekleniyor...', 'info');
    $pdo->exec("INSERT INTO categories (name, icon) VALUES
        ('Köpek', 'fa-dog'),
        ('Kedi', 'fa-cat'),
        ('Kuş', 'fa-dove'),
        ('Kemirgen', 'fa-otter'),
        ('Balık', 'fa-fish'),
        ('Sürüngen', 'fa-frog'),
        ('Diğer', 'fa-paw')");
    output('  7 kategori eklendi.', 'success');
} else {
    output("Kategoriler zaten mevcut ($catCount adet).", 'info');
}

$cityCount = (int)$pdo->query("SELECT COUNT(*) FROM cities")->fetchColumn();
if ($cityCount === 0) {
    output('Şehirler ekleniyor...', 'info');
    $pdo->exec("INSERT INTO cities (name) VALUES
        ('İstanbul'), ('Ankara'), ('İzmir'), ('Bursa'), ('Antalya'),
        ('Adana'), ('Konya'), ('Gaziantep'), ('Mersin'), ('Diyarbakır'),
        ('Kayseri'), ('Eskişehir'), ('Samsun'), ('Trabzon'), ('Manisa'),
        ('Sakarya'), ('Balıkesir'), ('Aydın'), ('Denizli'), ('Muğla')");
    output('  20 şehir eklendi.', 'success');
} else {
    output("Şehirler zaten mevcut ($cityCount adet).", 'info');
}

output('', 'info');

// --- Test hesapları ---
output('Test hesapları oluşturuluyor / güncelleniyor...', 'info');

foreach ($testAccounts as $account) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$account['email']]);
    $existing = $stmt->fetch();

    $hash = password_hash($account['password'], PASSWORD_DEFAULT);

    if ($existing) {
        // Hesap mevcut - parolayı ve rolü güncelle
        $upd = $pdo->prepare("UPDATE users SET name = ?, password = ?, role = ? WHERE email = ?");
        $upd->execute([$account['name'], $hash, $account['role'], $account['email']]);
        output("  ✓ Güncellendi: {$account['email']} ({$account['role']})", 'success');
    } else {
        // Yeni hesap oluştur
        $ins = $pdo->prepare("INSERT INTO users (name, email, password, role, phone) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$account['name'], $account['email'], $hash, $account['role'], $account['phone']]);
        output("  ✓ Oluşturuldu: {$account['email']} ({$account['role']})", 'success');
    }
}

output('', 'info');

// --- Parola doğrulama testi ---
output('Parola doğrulama testi...', 'info');
foreach ($testAccounts as $account) {
    $stmt = $pdo->prepare("SELECT password FROM users WHERE email = ?");
    $stmt->execute([$account['email']]);
    $row = $stmt->fetch();
    if ($row && password_verify($account['password'], $row['password'])) {
        output("  ✓ Doğrulandı: {$account['email']} - parola doğru", 'success');
    } else {
        output("  ✗ HATA: {$account['email']} - parola doğrulanamadı!", 'error');
    }
}

output('', 'info');

// --- Örnek ilanlar ---
$listingCount = (int)$pdo->query("SELECT COUNT(*) FROM listings")->fetchColumn();
if ($listingCount === 0) {
    output('Örnek ilanlar ekleniyor...', 'info');
    $adminId = $pdo->query("SELECT id FROM users WHERE email = 'admin@candostum.com'")->fetchColumn();
    $userId = $pdo->query("SELECT id FROM users WHERE email = 'user@candostum.com'")->fetchColumn();
    $dogCat = $pdo->query("SELECT id FROM categories WHERE name = 'Köpek'")->fetchColumn();
    $catCat = $pdo->query("SELECT id FROM categories WHERE name = 'Kedi'")->fetchColumn();
    $birdCat = $pdo->query("SELECT id FROM categories WHERE name = 'Kuş'")->fetchColumn();
    $istCity = $pdo->query("SELECT id FROM cities WHERE name = 'İstanbul'")->fetchColumn();
    $ankCity = $pdo->query("SELECT id FROM cities WHERE name = 'Ankara'")->fetchColumn();
    $izmCity = $pdo->query("SELECT id FROM cities WHERE name = 'İzmir'")->fetchColumn();

    $ins = $pdo->prepare("INSERT INTO listings (user_id, title, description, category_id, city_id, age_years, gender, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'available')");
    $ins->execute([$adminId, 'Sahiplenmesi gereken sevimli yavru köpek', 'İki aylık sevimli yavrumuzu sıcak bir yuva arıyor. Tüm aşıları tamamdır, çok oyuncu ve sevecendir.', $dogCat, $istCity, 1, 'male']);
    $ins->execute([$adminId, 'Tatlı kedi yavruları sahiplendirilir', 'Sokakta bulunan anne kedinin yavruları sıcak bir yuva arıyor. Üç adet yavru var.', $catCat, $ankCity, 1, 'female']);
    $ins->execute([$userId, 'Muhabbet kuşu sahiplenme', 'Eve taşındığım için kuşumu sahiplendirmek zorundayım. Kafesi ile birlikte verilecektir.', $birdCat, $izmCity, 2, 'female']);
    output('  3 örnek ilan eklendi.', 'success');
} else {
    output("İlanlar zaten mevcut ($listingCount adet).", 'info');
}

output('', 'info');
output('Kurulum tamamlandı!', 'success');
output('', 'info');
output('Test hesapları:', 'info');
output('  Yönetici: admin@candostum.com / Admin123!', 'info');
output('  Kullanıcı: user@candostum.com / User123!', 'info');
output('', 'info');
output('Güvenlik uyarısı: Kurulumdan sonra bu setup.php dosyasını silin.', 'warning');

if (!$isCli) {
    echo '</div>';
    echo '<a href="' . htmlspecialchars(BASE_URL) . '/index.php" style="display:inline-block;padding:12px 24px;background:#2563eb;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;">Siteye Git</a>';
    echo '</body></html>';
}
