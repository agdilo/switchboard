
<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/db.php';

requireRole('switchboard');

date_default_timezone_set('Africa/Nairobi');

$operatorId = (int) $_SESSION['user_id'];
$timezone = new DateTimeZone('Africa/Nairobi');

// Retrieve the authenticated operator's full name.
$operatorStmt = $pdo->prepare("
    SELECT full_name, username
    FROM users
    WHERE id = ?
    LIMIT 1
");

$operatorStmt->execute([$operatorId]);
$operator = $operatorStmt->fetch(PDO::FETCH_ASSOC);

if (!$operator) {
    http_response_code(403);
    exit('Operator account not found.');
}

$operatorName = $operator['full_name'] ?: $operator['username'];

$period = $_GET['period'] ?? 'today';
$search = trim($_GET['search'] ?? '');

$today = new DateTimeImmutable('today', $timezone);

switch ($period) {
    case 'yesterday':
        $start = $today->modify('-1 day');
        $end = $start;
        break;

    case 'week':
        $start = $today->modify('monday this week');
        $end = $start->modify('+6 days');
        break;

    case 'month':
        $start = $today->modify('first day of this month');
        $end = $today->modify('last day of this month');
        break;

    case 'year':
        $start = $today->setDate((int)$today->format('Y'), 1, 1);
        $end = $today->setDate((int)$today->format('Y'), 12, 31);
        break;

    case 'custom':
        $from = $_GET['from'] ?? $today->format('Y-m-d');
        $to = $_GET['to'] ?? $from;

        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $from, $timezone);
        $endDate = DateTimeImmutable::createFromFormat('!Y-m-d', $to, $timezone);

        if (!$startDate || !$endDate || $startDate > $endDate) {
            http_response_code(400);
            exit('Invalid date range.');
        }

        $start = $startDate;
        $end = $endDate;
        break;

    default:
        $period = 'today';
        $start = $today;
        $end = $today;
}

$startDate = $start->format('Y-m-d');
$endDate = $end->format('Y-m-d');

$where = "
    WHERE operator_id = ?
      AND created_at >= ?
      AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
";

$params = [$operatorId, $startDate, $endDate];

if ($search !== '') {
    $where .= "
        AND (
            requesting_extension LIKE ?
            OR caller_name LIKE ?
            OR recipient_name LIKE ?
            OR number_called LIKE ?
        )
    ";

    $term = '%' . $search . '%';

    $params = array_merge($params, [
        $term, $term, $term, $term
    ]);
}

$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM outgoing_call_register
    $where
");

$countStmt->execute($params);
$totalRecords = (int) $countStmt->fetchColumn();

$yesStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM outgoing_call_register
    $where
      AND did_ring = 'yes'
");

$yesStmt->execute($params);
$ringCount = (int) $yesStmt->fetchColumn();

$noStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM outgoing_call_register
    $where
      AND did_ring = 'no'
");

$noStmt->execute($params);
$noRingCount = (int) $noStmt->fetchColumn();

/* CSV export: exports all matching records, not just one page. */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {

    $exportStmt = $pdo->prepare("
        SELECT
            requesting_extension,
            caller_name,
            recipient_name,
            did_ring,
            number_called,
            created_at
        FROM outgoing_call_register
        $where
        ORDER BY created_at DESC
    ");

    $exportStmt->execute($params);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=my-call-records-' . $startDate . '-to-' . $endDate . '.csv');

    $output = fopen('php://output', 'w');

    // Excel UTF-8 compatibility
    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, [
    'Operator Name',
    'Date and Time',
    'Requesting Extension',
    'Caller',
    'Person Called',
    'Did It Ring?',
    'Number Called'
]);

    while ($row = $exportStmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
    $operatorName,
    $row['created_at'],
    $row['requesting_extension'],
    $row['caller_name'],
    $row['recipient_name'],
    strtoupper($row['did_ring']),
    $row['number_called']
]);
    }

    fclose($output);
    exit;
}

/* Pagination */
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;
$totalPages = max(1, (int)ceil($totalRecords / $perPage));

$stmt = $pdo->prepare("
    SELECT
        requesting_extension,
        caller_name,
        recipient_name,
        did_ring,
        number_called,
        created_at
    FROM outgoing_call_register
    $where
    ORDER BY created_at DESC
    LIMIT $perPage OFFSET $offset
");

$stmt->execute($params);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$query = $_GET;
unset($query['page'], $query['export']);

$queryString = http_build_query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>My Call Records - Aga Khan Hospital Kisumu</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #172033;
}

.container {
    max-width: 1250px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.header h1 {
    margin: 0;
    color: #0b4fa2;
}

.actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn {
    display: inline-block;
    padding: 11px 16px;
    border-radius: 7px;
    text-decoration: none;
    border: none;
    cursor: pointer;
    font-weight: bold;
    font-size: 13px;
}

.back {
    background: #334155;
    color: white;
}

.export {
    background: #087443;
    color: white;
}

.filter-box,
.summary,
.table-box {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.filters {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: end;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.field label {
    font-size: 12px;
    font-weight: bold;
}

input, select {
    padding: 10px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    min-width: 145px;
}

.filter-button {
    background: #0b4fa2;
    color: white;
}

.summary {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.stat {
    flex: 1;
    min-width: 150px;
    background: #f1f5f9;
    padding: 16px;
    border-radius: 8px;
}

.stat strong {
    display: block;
    font-size: 25px;
    color: #0b4fa2;
    margin-top: 7px;
}

.table-box {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 13px 11px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
    font-size: 13px;
}

th {
    background: #0b4fa2;
    color: white;
}

.yes {
    color: #087443;
    font-weight: bold;
}

.no {
    color: #c62828;
    font-weight: bold;
}

.pagination {
    margin-top: 20px;
    display: flex;
    justify-content: space-between;
}

.pagination a {
    color: #0b4fa2;
    font-weight: bold;
}

.empty {
    padding: 30px;
    text-align: center;
    color: #64748b;
}

@media print {
    body {
        background: white;
        padding: 0;
    }

    .no-print,
    .pagination {
        display: none !important;
    }

    .filter-box,
    .summary,
    .table-box {
        box-shadow: none;
        border: 1px solid #ddd;
    }

    table {
        min-width: 0;
    }

    th, td {
        font-size: 10px;
        padding: 7px;
    }

    th {
        background: #ddd !important;
        color: black !important;
    }

.operator-name {
    margin: 7px 0 0;
    color: #475569;
    font-size: 14px;
}

.operator-name strong {
    color: #0b4fa2;
}

}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
    <h1>My Call Records</h1>
    <p class="operator-name">
        Operator: <strong><?= h($operatorName) ?></strong>
    </p>
</div>

        <div class="actions no-print">
            <a href="/switchboard.php" class="btn back">
                Back to Switchboard
            </a>

            <button onclick="window.print()" class="btn back">
                Print Register
            </button>

            <a href="?<?= h($queryString) ?>&export=csv"
               class="btn export">
                Export to Excel (CSV)
            </a>
        </div>
    </div>

    <div class="filter-box no-print">

        <form method="GET" action="/my_call_records.php">
            <div class="filters">

                <div class="field">
                    <label>Period</label>
                    <select name="period" id="period">
                        <option value="today" <?= $period === 'today' ? 'selected' : '' ?>>Today</option>
                        <option value="yesterday" <?= $period === 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
                        <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>This Week</option>
                        <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>This Month</option>
                        <option value="year" <?= $period === 'year' ? 'selected' : '' ?>>This Year</option>
                        <option value="custom" <?= $period === 'custom' ? 'selected' : '' ?>>Custom Dates</option>
                    </select>
                </div>

                <div class="field">
                    <label>From</label>
                    <input type="date" name="from"
                           value="<?= h($startDate) ?>">
                </div>

                <div class="field">
                    <label>To</label>
                    <input type="date" name="to"
                           value="<?= h($endDate) ?>">
                </div>

                <div class="field">
                    <label>Search</label>
                    <input type="search" name="search"
                           placeholder="Extension, name or number"
                           value="<?= h($search) ?>">
                </div>

                <button class="btn filter-button" type="submit">
                    Apply Filters
                </button>

            </div>
        </form>
    </div>

    <div class="summary">

        <div class="stat">
            Total Calls
            <strong><?= $totalRecords ?></strong>
        </div>

        <div class="stat">
            Number Rang
            <strong><?= $ringCount ?></strong>
        </div>

        <div class="stat">
            Number Did Not Ring
            <strong><?= $noRingCount ?></strong>
        </div>

    </div>

    <div class="table-box">

        <h3>
            Call Register:
            <?= h($startDate) ?> to <?= h($endDate) ?>
        </h3>

        <table>
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>Extension</th>
                    <th>Caller</th>
                    <th>Person Called</th>
                    <th>Rang?</th>
                    <th>Number Called</th>
                </tr>
            </thead>

            <tbody>

            <?php if (!$records): ?>

                <tr>
                    <td colspan="6" class="empty">
                        No call records found for the selected period.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($records as $record): ?>
                    <tr>
                        <td><?= h($record['created_at']) ?></td>
                        <td><?= h($record['requesting_extension']) ?></td>
                        <td><?= h($record['caller_name']) ?></td>
                        <td><?= h($record['recipient_name']) ?></td>
                        <td class="<?= $record['did_ring'] === 'yes' ? 'yes' : 'no' ?>">
                            <?= strtoupper(h($record['did_ring'])) ?>
                        </td>
                        <td><?= h($record['number_called']) ?></td>
                    </tr>
                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>
        </table>

        <div class="pagination no-print">

            <span>
                Page <?= $page ?> of <?= $totalPages ?>
                (<?= $totalRecords ?> records)
            </span>

            <span>
                <?php if ($page > 1): ?>
                    <a href="?<?= h($queryString) ?>&page=<?= $page - 1 ?>">
                        Previous
                    </a>
                <?php endif; ?>

                &nbsp;&nbsp;

                <?php if ($page < $totalPages): ?>
                    <a href="?<?= h($queryString) ?>&page=<?= $page + 1 ?>">
                        Next
                    </a>
                <?php endif; ?>
            </span>

        </div>

    </div>

</div>

</body>
</html>
