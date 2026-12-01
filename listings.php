<?php
require_once __DIR__ . '/includes/header.php';

// İlk yükleme için filtre listeleri
$categories = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll();
$cities     = $pdo->query("SELECT * FROM cities ORDER BY name")->fetchAll();
?>

<div class="section">
    <div class="section-header">
        <h2>Sahiplenme İlanları</h2>
        <p id="listingCount">Yükleniyor...</p>
    </div>

    <!-- Filtreler -->
    <form id="filterForm" class="filter-bar" onsubmit="return false;">
        <div class="filter-group">
            <label>Ara</label>
            <input type="text" id="filterQuery" name="q" placeholder="Anahtar kelime..." class="form-control">
        </div>
        <div class="filter-group">
            <label>Kategori</label>
            <select id="filterCategory" name="category" class="form-control">
                <option value="">Tümü</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label>Şehir</label>
            <select id="filterCity" name="city" class="form-control">
                <option value="">Tümü</option>
                <?php foreach ($cities as $city): ?>
                    <option value="<?= $city['id'] ?>"><?= e($city['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label>Durum</label>
            <select id="filterStatus" name="status" class="form-control">
                <option value="available" selected>Müsait</option>
                <option value="pending">Beklemede</option>
                <option value="adopted">Sahiplendi</option>
                <option value="all">Tümü</option>
            </select>
        </div>
        <div class="filter-group" style="flex:0;">
            <button type="button" id="btnResetFilters" class="btn-primary" style="height:42px; background-color: var(--color-gray-600, #6c757d);">Temizle</button>
        </div>
    </form>

    <!-- İlan Grid Kapsayıcısı -->
    <div id="listingContainer">
        <!-- JS ile dinamik dolacak -->
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>