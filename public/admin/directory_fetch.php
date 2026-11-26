<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

$search = trim($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;

$params = [];
$where  = "";

if ($search !== '') {
    $where = "WHERE c.center_name LIKE :search
              OR dp.department_name LIKE :search
              OR d.description LIKE :search
              OR d.extension LIKE :search";
    $params[':search'] = "%{$search}%";
}

/* Count total rows */
$countSql = "
    SELECT COUNT(*)
    FROM directory_entries d
    JOIN centers c ON d.center_id = c.id
    JOIN departments dp ON d.department_id = dp.id
    $where
";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows = $countStmt->fetchColumn();

/* Fetch paginated rows */
$sql = "
    SELECT d.id,
           c.center_name,
           dp.department_name,
           d.description,
           d.extension
    FROM directory_entries d
    JOIN centers c ON d.center_id = c.id
    JOIN departments dp ON d.department_id = dp.id
    $where
    ORDER BY c.center_name ASC
    LIMIT $limit OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'data'  => $data,
    'total' => $totalRows,
    'limit' => $limit,
    'page'  => $page
]);
