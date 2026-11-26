<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

header('Content-Type: application/json');

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;
$search = trim($_GET['search'] ?? '');

$params = [];
$where  = '';

if ($search !== '') {
    $where = "WHERE s.full_name LIKE :search
              OR s.department LIKE :search
              OR sp.phone_number LIKE :search";
    $params[':search'] = "%{$search}%";
}

# Count total records
$countSql = "
    SELECT COUNT(DISTINCT s.id)
    FROM staff s
    LEFT JOIN staff_phones sp ON s.id = sp.staff_id
    $where
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetchColumn();

# Fetch paginated data
$sql = "
    SELECT 
        s.id,
        s.full_name,
        s.department,
        GROUP_CONCAT(sp.phone_number SEPARATOR ', ') AS phone_numbers
    FROM staff s
    LEFT JOIN staff_phones sp ON s.id = sp.staff_id
    $where
    GROUP BY s.id
    ORDER BY s.full_name ASC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, PDO::PARAM_STR);
}

$stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'data'  => $data,
    'total' => (int)$total,
    'limit' => $limit,
    'page'  => $page
]);

