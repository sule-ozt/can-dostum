<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$categories = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll();
$cities = $pdo->query("SELECT * FROM cities ORDER BY name")->fetchAll();
$errors = [];
$old = ['title' => '', 'description' => '', 'category_id' => '', 'city_id' => '', 'age_years' => '', 'gender' => 'unknown'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $cityId = (int)($_POST['city_id'] ?? 0);
    $ageYears = $_POST['age_years'] !== '' ? (int)$_POST['age_years'] : null;
    $gender = $_POST['gender'] ?? 'unknown';

    $old = [
        'title'       => $title,
        'description' => $description,
        'category_id' => $categoryId,
        'city_id'     => $cityId,
        'age_years'   => $ageYears,
        'gender'      => $gender
    ];

    if (empty($title)) $errors[] = 'İlan başlığı zorunludur.';
    if (empty($description)) $errors[] = 'Açıklama zorunludur.';
    if (!$categoryId) $errors[] = 'Kategori seçiniz.';
    if (!$cityId) $errors[] = 'Şehir seçiniz.';
    if ($ageYears !== null && ($ageYears < 0 || $ageYears > 50)) $errors[] = 'Yaş 0-50 arasında olmalıdır.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO listings (user_id, title, description, category_id, city_id, age_years, gender, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'available')
            ");
            $stmt->execute([$_SESSION['user_id'], $title, $description, $categoryId, $cityId, $ageYears, $gender]);
            $listingId = (int)$pdo->lastInsertId();

            // Resim yükleme ve WebP optimizasyonu
            if (!empty($_FILES['images']['name'][0])) {
                $imageCount = 0;
                $fileCount = count($_FILES['images']['name']);
                for ($i = 0; $i < $fileCount && $imageCount < MAX_IMAGES_PER_LISTING; $i++) {
                    if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                        $file = [
                            'name'     => $_FILES['images']['name'][$i],
                            'tmp_name' => $_FILES['images']['tmp_name'][$i],
                            'size'     => $_FILES['images']['size'][$i],
                            'error'    => $_FILES['images']['error'][$i],
                        ];
                        $filename = uploadImage($file);
                        if ($filename) {
                            $isPrimary = $imageCount === 0 ? 1 : 0;
                            $imgStmt = $pdo->prepare("INSERT INTO listing_images (listing_id, file_path, is_primary) VALUES (?, ?, ?)");
                            $imgStmt->execute([$listingId, $filename, $isPrimary]);
                            $imageCount++;
                        }
                    }
                }
            }

            $pdo->commit();
            setFlash('success', 'İlanınız başarıyla oluşturuldu ve görseller optimize edildi.');
            redirect(url('listing.php?id=' . $listingId));
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'İlan kaydedilirken bir sistem hatası oluştu.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="form-card wide">
    <h2>Yeni İlan Ver</h2>
    <p class="subtitle">Sahiplendirmek istediğiniz hayvan için ilan oluşturun.</p>

    <?php if ($errors): ?>
        <div class="flash flash-error" style="margin-bottom: var(--space-3);">
            <ul style="margin-left: var(--space-2);">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
            <label>İlan Başlığı <span class="required">*</span></label>
            <input type="text" name="title" class="form-control" value="<?= e($old['title']) ?>" required maxlength="200">
        </div>
        <div class="form-group">
            <label>Açıklama <span class="required">*</span></label>
            <textarea name="description" class="form-control" required><?= e($old['description']) ?></textarea>
            <div class="form-hint">Hayvanın özelliklerini, sağlık durumunu ve sahiplenme şartlarını açıklayın.</div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Kategori <span class="required">*</span></label>
                <select name="category_id" class="form-control" required>
                    <option value="">Seçiniz</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $old['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Şehir <span class="required">*</span></label>
                <select name="city_id" class="form-control" required>
                    <option value="">Seçiniz</option>
                    <?php foreach ($cities as $city): ?>
                        <option value="<?= $city['id'] ?>" <?= $old['city_id'] == $city['id'] ? 'selected' : '' ?>><?= e($city['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Yaş (yıl)</label>
                <input type="number" name="age_years" class="form-control" value="<?= e($old['age_years']) ?>" min="0" max="50">
            </div>
            <div class="form-group">
                <label>Cinsiyet</label>
                <select name="gender" class="form-control">
                    <option value="unknown" <?= $old['gender'] === 'unknown' ? 'selected' : '' ?>>Bilinmiyor</option>
                    <option value="male" <?= $old['gender'] === 'male' ? 'selected' : '' ?>>Erkek</option>
                    <option value="female" <?= $old['gender'] === 'female' ? 'selected' : '' ?>>Dişi</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Resimler</label>
            <div class="upload-area" onclick="document.getElementById('images').click()">
                <i class="fa-solid fa-cloud-arrow-up"></i>
                <p>Resim yüklemek için tıklayın (en fazla <?= MAX_IMAGES_PER_LISTING ?> resim, maks. 5 MB - Otomatik WebP optimize edilir)</p>
            </div>
            <input type="file" name="images[]" id="images" multiple accept="image/jpeg,image/png,image/webp,image/gif" style="display:none;" data-max="<?= MAX_IMAGES_PER_LISTING ?>">
            <div id="imagePreview"></div>
        </div>
        <button type="submit" class="btn-primary btn-block">İlanı Yayınla</button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>