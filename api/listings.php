<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

$categoryFilter = $_GET['category'] ?? '';
$cityFilter     = $_GET['city'] ?? '';
$searchQuery    = trim($_GET['q'] ?? '');
$statusFilter   = $_GET['status'] ?? 'available';

// SQL Koşulları
$where = [];
$params = [];

if ($statusFilter !== 'all') {
    $where[] = 'l.status = ?';
    $params[] = $statusFilter;
}

if (!empty($categoryFilter)) {
    $where[] = 'l.category_id = ?';
    $params[] = $categoryFilter;
}

if (!empty($cityFilter)) {
    $where[] = 'l.city_id = ?';
    $params[] = $cityFilter;
}

if (!empty($searchQuery)) {
    $where[] = '(l.title LIKE ? OR l.description LIKE ?)';
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
    SELECT l.*, c.name AS category_name, c.icon AS category_icon, ci.name AS city_name, u.name AS user_name
    FROM listings l
    JOIN categories c ON l.category_id = c.id
    JOIN cities ci ON l.city_id = ci.id
    JOIN users u ON l.user_id = u.id
    $whereClause
    ORDER BY l.is_featured DESC, l.created_at DESC
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $listings = $stmt->fetchAll();

    // Resimleri çek
    $images = [];
    if (!empty($listings)) {
        $ids = array_column($listings, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $imgStmt = $pdo->prepare("SELECT listing_id, file_path FROM listing_images WHERE is_primary = 1 AND listing_id IN ($placeholders)");
        $imgStmt->execute($ids);
        foreach ($imgStmt->fetchAll() as $img) {
            $images[$img['listing_id']] = $img['file_path'];
        }
    }

    // JSON Çıktısı için veriyi hazırla
    $response = [];
    foreach ($listings as $item) {
        $response[] = [
            'id'             => (int)$item['id'],
            'title'          => e($item['title']),
            'description'    => e(truncate($item['description'])),
            'status'         => $item['status'],
            'status_label'   => match($item['status']) { 'available' => 'Müsait', 'pending' => 'Beklemede', 'adopted' => 'Sahiplendi', default => 'Bilinmiyor' },
            'is_featured'    => (bool)$item['is_featured'],
            'category_name'  => e($item['category_name']),
            'category_icon'  => e($item['category_icon'] ?? 'fa-paw'),
            'city_name'      => e($item['city_name']),
            'age_years'      => $item['age_years'],
            'created_at_human' => timeAgo($item['created_at']),
            'user_name'      => e($item['user_name']),
            'image'          => isset($images[$item['id']]) ? url('uploads/listings/' . $images[$item['id']]) : null,
            'url'            => url('listing.php?id=' . $item['id'])
        ];
    }

    echo json_encode([
        'success' => true,
        'count'   => count($response),
        'data'    => $response
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}