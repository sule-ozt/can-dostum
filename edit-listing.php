<?php
require_once __DIR__ . '/includes/header.php';
requireLogin();

$listingId = (int)($_GET['id'] ?? 0);
if (!$listingId) {
    setFlash('error', 'Geçersiz ilan.');
    redirect(url('my-listings.php'));
}

// İlanı çek
$stmt = $pdo->prepare("SELECT * FROM listings WHERE id = ?");
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing) {
    setFlash('error', 'İlan bulunamadı.');
    redirect(url('my-listings.php'));
}

// Yetki kontrolü
if ($listing['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
    setFlash('error', 'Bu ilanı düzenleme yetkiniz yok.');
    redirect(url('listings.php'));
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll();
$cities = $pdo->query("SELECT * FROM cities ORDER BY name")->fetchAll();

// Mevcut resimler
$imgStmt = $pdo->prepare("SELECT * FROM listing_images WHERE listing_id = ? ORDER BY is_primary DESC, id ASC");
$imgStmt->execute([$listingId]);
$images = $imgStmt->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    if (isset($_POST['delete_image'])) {
        // Resim sil
        $imgId = (int)$_POST['delete_image'];
        $imgStmt = $pdo->prepare("SELECT * FROM listing_images WHERE id = ? AND listing_id = ?");
        $imgStmt->execute([$imgId, $listingId]);
        $img = $imgStmt->fetch();
        if ($img) {
            $filePath = UPLOAD_DIR . '/' . $img['file_path'];
            if (file_exists($filePath)) unlink($filePath);
            $pdo->prepare("DELETE FROM listing_images WHERE id = ?")->execute([$imgId]);
            // Eğer ana resim silindiyse yeni ana resim ata
            if ($img['is_primary']) {
                $pdo->prepare("UPDATE listing_images SET is_primary = 1 WHERE listing_id = ? ORDER BY id ASC LIMIT 1")->execute([$listingId]);
            }
        }
        setFlash('success', 'Resim silindi.');
        redirect(url('edit-listing.php?id=' . $listingId));
    }

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $cityId = (int)($_POST['city_id'] ?? 0);
    $ageYears = $_POST['age_years'] !== '' ? (int)$_POST['age_years'] : null;
    $gender = $_POST['gender'] ?? 'unknown';
    $status = $_POST['status'] ?? 'available';

    if (empty($title)) $errors[] = 'İlan başlığı zorunludur.';
    if (empty($description)) $errors[] = 'Açıklama zorunludur.';
    if (!$categoryId) $errors[] = 'Kategori seçiniz.';
    if (!$cityId) $errors[] = 'Şehir seçiniz.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE listings SET title = ?, description = ?, category_id = ?, city_id = ?, age_years = ?, gender = ?, status = ?
            WHERE id = ?
        ");
        $stmt->execute([$title, $description, $categoryId, $cityId, $ageYears, $gender, $status, $listingId]);

        // Yeni resim yükleme
        if (!empty($_FILES['images']['name'][0])) {
            $currentCount = count($images);
            $imageCount = 0;
            $fileCount = count($_FILES['images']['name']);
            for ($i = 0; $i < $fileCount && ($currentCount + $imageCount) < MAX_IMAGES_PER_LISTING; $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                    $file = [
                        'tmp_name' => $_FILES['images']['tmp_name'][$i],
                        'size' => $_FILES['images']['size'][$i],
                        'error' => $_FILES['images']['error'][$i],
                    ];
                    $filename = uploadImage($file);
                    if ($filename) {
                        $isPrimary = ($currentCount === 0 && $imageCount === 0) ? 1 : 0;
                        $imgStmt = $pdo->prepare("INSERT INTO listing_images (listing_id, file_path, is_primary) VALUES (?, ?, ?)");
                        $imgStmt->execute([$listingId, $filename, $isPrimary]);
                        $imageCount++;
                    }
                }
            }
        }

        setFlash('success', 'İlan güncellendi.');
        redirect(url('listing.php?id=' . $listingId));
    }
}
?>

<div class="form-card wide">
    <h2>İlan Düzenle</h2>
    <p class="subtitle">İlan bilgilerinizi güncelleyin.</p>

    <?php if ($errors): ?>
        <div class="flash flash-error" style="margin-bottom: var(--space-3);">
            <ul style="margin-left: var(--space-2);">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Mevcut resimler -->
    <?php if ($images): ?>
        <div class="form-group">
            <label>Mevcut Resimler</label>
            <div style="display:flex;gap:var(--space-1);flex-wrap:wrap;">
                <?php foreach ($images as $img): ?>
                    <div style="position:relative;width:100px;height:100px;border-radius:var(--radius-sm);overflow:hidden;">
                        <img src="<?= e(url('uploads/listings/' . $img['file_path'])) ?>" style="width:100%;height:100%;object-fit:cover;">
                        <form method="post" action="" style="position:absolute;top:2px;right:2px;">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="delete_image" value="<?= $img['id'] ?>">
                            <button type="submit" class="remove-btn" style="background:rgba(0,0,0,0.6);color:#fff;border:none;border-radius:50%;width:22px;height:22px;cursor:pointer;font-size:0.7rem;"><i class="fa-solid fa-xmark"></i></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" action="" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
            <label>İlan Başlığı <span class="required">*</span></label>
            <input type="text" name="title" class="form-control" value="<?= e($listing['title']) ?>" required>
        </div>
        <div class="form-group">
            <label>Açıklama <span class="required">*</span></label>
            <textarea name="description" class="form-control" required><?= e($listing['description']) ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Kategori <span class="required">*</span></label>
                <select name="category_id" class="form-control" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $listing['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Şehir <span class="required">*</span></label>
                <select name="city_id" class="form-control" required>
                    <?php foreach ($cities as $city): ?>
                        <option value="<?= $city['id'] ?>" <?= $listing['city_id'] == $city['id'] ? 'selected' : '' ?>><?= e($city['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Yaş (yıl)</label>
                <input type="number" name="age_years" class="form-control" value="<?= e($listing['age_years']) ?>" min="0" max="50">
            </div>
            <div class="form-group">
                <label>Cinsiyet</label>
                <select name="gender" class="form-control">
                    <option value="unknown" <?= $listing['gender'] === 'unknown' ? 'selected' : '' ?>>Bilinmiyor</option>
                    <option value="male" <?= $listing['gender'] === 'male' ? 'selected' : '' ?>>Erkek</option>
                    <option value="female" <?= $listing['gender'] === 'female' ? 'selected' : '' ?>>Dişi</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Durum</label>
            <select name="status" class="form-control">
                <option value="available" <?= $listing['status'] === 'available' ? 'selected' : '' ?>>Müsait</option>
                <option value="pending" <?= $listing['status'] === 'pending' ? 'selected' : '' ?>>Beklemede</option>
                <option value="adopted" <?= $listing['status'] === 'adopted' ? 'selected' : '' ?>>Sahiplendi</option>
            </select>
        </div>
        <div class="form-group">
            <label>Yeni Resim Ekle</label>
            <div class="upload-area" onclick="document.getElementById('images').click()">
                <i class="fa-solid fa-cloud-arrow-up"></i>
                <p>Ek resim yüklemek için tıklayın</p>
            </div>
            <input type="file" name="images[]" id="images" multiple accept="image/jpeg,image/png,image/webp,image/gif" style="display:none;" data-max="<?= MAX_IMAGES_PER_LISTING ?>">
            <div id="imagePreview"></div>
        </div>
        <button type="submit" class="btn-primary btn-block">Değişiklikleri Kaydet</button>
        <a href="<?= e(url('listing.php?id=' . $listing['id'])) ?>" class="btn-outline btn-block" style="margin-top:var(--space-1);">İptal</a>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
