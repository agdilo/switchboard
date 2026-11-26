<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;
$search = trim($_GET['search'] ?? '');

$where = '';
$params = [];

if ($search) {
    $where = "WHERE dc.full_name LIKE ?
              OR ds.name LIKE ?
              OR dc.phone_number LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
} else {
    $where = "WHERE dc.status = 'active'";
}

$totalStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM doctor_contacts dc
    LEFT JOIN doctor_specialties ds
        ON dc.specialty_id = ds.id
    $where
");
$totalStmt->execute($params);
$total = $totalStmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT dc.id,
           dc.full_name,
           ds.name AS specialty,
           GROUP_CONCAT(dp.phone_number SEPARATOR ', ') AS phone_numbers
    FROM doctor_contacts dc
    LEFT JOIN doctor_specialties ds
        ON dc.specialty_id = ds.id
    LEFT JOIN doctor_phones dp
        ON dc.id = dp.doctor_id
    WHERE dc.status = 'active'
    GROUP BY dc.id
    ORDER BY dc.full_name ASC
    LIMIT $limit OFFSET $offset
");

$stmt->execute($params);

echo json_encode([
    'data'  => $stmt->fetchAll(PDO::FETCH_ASSOC),
    'total' => (int)$total,
    'limit' => $limit,
    'page'  => $page
]);
