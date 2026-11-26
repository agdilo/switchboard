<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';

requireRole('admin');

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$search = trim($_GET['search'] ?? '');
$action = trim($_GET['action'] ?? '');
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(actor_username LIKE ? OR target_username LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($action !== '') {
    $where[] = "action = ?";
    $params[] = $action;
}

if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $where[] = "created_at >= ?";
    $params[] = $from . ' 00:00:00';
}

if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $where[] = "created_at <= ?";
    $params[] = $to . ' 23:59:59';
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM user_audit_log $whereSQL"
);
$countStmt->execute($params);
$totalRecords = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalRecords / $limit));

$stmt = $pdo->prepare("
    SELECT *
    FROM user_audit_log
    $whereSQL
    ORDER BY created_at DESC, id DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

$actions = $pdo->query("
    SELECT DISTINCT action
    FROM user_audit_log
    ORDER BY action
")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Audit Logs – Aga Khan Hospital Kisumu</title>
    <link rel="stylesheet" href="/assets/css/style.css">

    <style>
        .audit-container {
            max-width: 1450px;
            width: calc(100% - 40px);
            margin: 35px auto;
            padding: 30px;
            box-sizing: border-box;
            background: rgba(255,255,255,0.88);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255,255,255,0.65);
            border-radius: 18px;
            box-shadow: 0 12px 35px rgba(0,0,0,0.18);
        }

        .audit-container h2 {
            color: #0b4fa2;
            font-size: 27px;
            margin: 12px 0;
        }

        .audit-container p {
            color: #475569;
        }

        .audit-back {
            display: inline-block;
            padding: 10px 16px;
            margin-bottom: 15px;
            border-radius: 8px;
            background: #0b4fa2;
            color: white;
            text-decoration: none;
            font-weight: 600;
        }

        .audit-back:hover {
            background: #083c7a;
        }

        .audit-filters {
            display: grid;
            grid-template-columns: minmax(180px, 2fr) repeat(3, minmax(130px, 1fr)) auto auto;
            gap: 12px;
            align-items: center;
            padding: 18px;
            margin: 22px 0;
            background: rgba(255,255,255,0.75);
            border: 1px solid #dbe3ef;
            border-radius: 12px;
        }

        .audit-filters input,
        .audit-filters select {
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #fff;
            color: #243447;
            font-size: 14px;
        }

        .audit-filters input:focus,
        .audit-filters select:focus {
            outline: 2px solid rgba(37,99,235,0.2);
            border-color: #2563eb;
        }

        .audit-button {
            padding: 12px 19px;
            border: none;
            border-radius: 8px;
            background: #2563eb;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }

        .audit-button:hover {
            background: #1d4ed8;
        }

        .audit-clear {
            color: #475569;
            text-decoration: none;
            font-weight: 600;
        }

        .audit-table-wrap {
            overflow-x: auto;
            margin-top: 15px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: white;
        }

        .audit-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .audit-table th {
            padding: 15px 13px;
            background: #eaf1fb;
            color: #17477f;
            text-align: left;
            font-size: 13px;
            white-space: nowrap;
        }

        .audit-table td {
            padding: 14px 13px;
            border-bottom: 1px solid #edf0f5;
            color: #334155;
            text-align: left;
            font-size: 13px;
        }

        .audit-table tbody tr:hover {
            background: #f5f8fd;
        }

        .audit-table tbody tr:last-child td {
            border-bottom: none;
        }

        .audit-action {
            color: #174f96 !important;
            font-weight: 700;
            white-space: nowrap;
        }

        .audit-pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-top: 22px;
            color: #475569;
        }

        .audit-pagination a {
            display: inline-block;
            padding: 9px 16px;
            margin-left: 5px;
            border-radius: 7px;
            background: #245b9e;
            color: white;
            text-decoration: none;
        }

        @media (max-width: 900px) {
            .audit-filters {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .audit-container {
                width: calc(100% - 20px);
                padding: 16px;
                margin: 15px auto;
            }

            .audit-filters {
                grid-template-columns: 1fr;
            }

            .audit-pagination {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>

</head>
<body>

<div class="audit-container">

    <a href="/admin/index.php" class="audit-back">← Admin Dashboard</a>

    <h2>User Management Audit Logs</h2>
    <p>Review administrative and user account security activities.</p>

    <form method="GET" class="audit-filters">

        <input
            type="text"
            name="search"
            placeholder="Search username"
            value="<?= h($search) ?>"
        >

        <select name="action">
            <option value="">All Actions</option>
            <?php foreach ($actions as $item): ?>
                <option value="<?= h($item) ?>"
                    <?= $action === $item ? 'selected' : '' ?>>
                    <?= h($item) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="date" name="from" value="<?= h($from) ?>">
        <input type="date" name="to" value="<?= h($to) ?>">

        <button class="audit-button" type="submit">Filter</button>
        <a href="audit_logs.php" class="audit-clear">Clear</a>

    </form>

    <p>
        Total matching records: <strong><?= $totalRecords ?></strong>
    </p>

    <div class="audit-table-wrap">

        <table class="audit-table">
            <thead>
                <tr>
                    <th>Date / Time</th>
                    <th>Performed By</th>
                    <th>Target User</th>
                    <th>Action</th>
                    <th>Details</th>
                    <th>IP Address</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$logs): ?>
                    <tr>
                        <td colspan="6">No audit records found.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= h($log['created_at']) ?></td>
                        <td><?= h($log['actor_username']) ?></td>
                        <td><?= h($log['target_username'] ?? '-') ?></td>
                        <td class="audit-action"><?= h($log['action']) ?></td>
                        <td><?= h($log['details'] ?? '-') ?></td>
                        <td><?= h($log['ip_address'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </div>

    <div class="audit-pagination">
        <span>Page <?= $page ?> of <?= $totalPages ?></span>

        <div>
            <?php
            $query = $_GET;
            ?>

            <?php if ($page > 1): ?>
                <?php $query['page'] = $page - 1; ?>
                <a href="?<?= h(http_build_query($query)) ?>">Previous</a>
            <?php endif; ?>

            <?php if ($page < $totalPages): ?>
                <?php $query['page'] = $page + 1; ?>
                <a href="?<?= h(http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>">Next</a>
            <?php endif; ?>
        </div>
    </div>

</div>

</body>
</html>
