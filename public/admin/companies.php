<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
require __DIR__ . '/../../includes/audit.php';
requireRole('admin');

$message = "";

/* =========================
   CREATE COMPANY
========================= */
if (isset($_POST['create_company'])) {

    $companyName = trim($_POST['company_name']);
    $numbers = $_POST['phone_numbers'];

    if ($companyName && !empty($numbers)) {

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("INSERT INTO companies (company_name) VALUES (?)");
            $stmt->execute([$companyName]);

            $companyId = $pdo->lastInsertId();

            $insertNumber = $pdo->prepare("
                INSERT INTO company_numbers (company_id, phone_number)
                VALUES (?, ?)
            ");

            foreach ($numbers as $number) {
                $clean = trim($number);
                if ($clean) {
                    $insertNumber->execute([$companyId, $clean]);
                }
            }

            $pdo->commit();
	    logCompanyAction($pdo, 'CREATE', $companyId);
            $message = "Company created successfully.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error creating company.";
        }
    }
}

/* =========================
   DELETE COMPANY
========================= */
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    $stmt = $pdo->prepare("DELETE FROM companies WHERE id = ?");
    $stmt->execute([$id]);
    logCompanyAction($pdo, 'DELETE', $id);
    header("Location: companies.php");
    exit;
}


/* =========================
   SEARCH
========================= */

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchParam = "%$search%";

/* =========================
   SORTING
========================= */

$allowedSort = ['company_name', 'created_at'];
$sort = isset($_GET['sort']) && in_array($_GET['sort'], $allowedSort)
    ? $_GET['sort']
    : 'company_name';

$order = (isset($_GET['order']) && $_GET['order'] === 'desc')
    ? 'DESC'
    : 'ASC';



/* =========================
   PAGINATION SETUP
========================= */

$limit = 25; // rows per page
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$page = max($page, 1);

$offset = ($page - 1) * $limit;

/* Count total records */
if ($search) {
    $totalStmt = $pdo->prepare("
        SELECT COUNT(DISTINCT c.id)
        FROM companies c
        LEFT JOIN company_numbers cn ON c.id = cn.company_id
        WHERE c.company_name LIKE :search
           OR cn.phone_number LIKE :search
    ");
    $totalStmt->bindValue(':search', $searchParam);
    $totalStmt->execute();
} else {
    $totalStmt = $pdo->query("SELECT COUNT(*) FROM companies");
}

$totalRows = $totalStmt->fetchColumn();
$totalPages = ceil($totalRows / $limit);


/* =========================
   FETCH COMPANIES
========================= */
if ($search) {

    $companiesStmt = $pdo->prepare("
        SELECT c.id, c.company_name, c.status, c.created_at,
       GROUP_CONCAT(cn.phone_number SEPARATOR ', ') AS phones
        FROM companies c
        LEFT JOIN company_numbers cn ON c.id = cn.company_id
        WHERE c.company_name LIKE :search
           OR cn.phone_number LIKE :search
        GROUP BY c.id
        ORDER BY c.$sort $order
        LIMIT :limit OFFSET :offset
    ");

    $companiesStmt->bindValue(':search', $searchParam);
} else {

    $companiesStmt = $pdo->prepare("
        SELECT c.id, c.company_name, c.status, c.created_at,
       GROUP_CONCAT(cn.phone_number SEPARATOR ', ') AS phones
        FROM companies c
        LEFT JOIN company_numbers cn ON c.id = cn.company_id
        GROUP BY c.id
        ORDER BY c.$sort $order
        LIMIT :limit OFFSET :offset
    ");
}

$companiesStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$companiesStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$companiesStmt->execute();

$companies = $companiesStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
  <title>Manage Companies</title>
  <link rel="stylesheet" href="/assets/css/style.css">
 <link rel="icon" type="image/x-icon" href="/assets/images/favicon.ico">

</head>

<body>

<a href="index.php" class="logout-btn">← Back</a>

<div class="admin-center">
  <div class="glass admin-box">

    <h2 class="page-title">Company Management</h2>
<div style="text-align:right; margin-bottom:15px;">
   <a href="company_audit.php" class="btn-audit">
    📋 View Audit Log
</a>
</div>
    <!-- CREATE FORM -->
    <form method="POST" class="admin-form">

      <input type="text" name="company_name"
             placeholder="Company Name" required>

      <div id="numbers">
        <input type="text" name="phone_numbers[]"
               placeholder="Phone Number" required>
      </div>

      <button type="button" class="secondary-btn"
              onclick="addNumber()">+ Add Another Number</button>

      <button type="submit" name="create_company"
              class="primary-btn">
        Create Company
      </button>
    </form>

    <hr class="divider">

    <h3>Existing Companies</h3>

    <div class="table-wrapper">

<input type="text"
       id="companySearch"
       placeholder="Search company or phone..."
       value="<?= htmlspecialchars($search) ?>"
       class="search-box">

      <table class="admin-table">
        <thead>
          <tr>
            <th>
  <a href="?sort=company_name&order=<?= $order === 'ASC' ? 'desc' : 'asc' ?>&search=<?= urlencode($search) ?>&page=<?= $page ?>">
    Name <?= $sort === 'company_name' ? ($order === 'ASC' ? '↑' : '↓') : '' ?>
  </a>
</th>

<th>Numbers</th>

<th>
  <a href="?sort=created_at&order=<?= $order === 'ASC' ? 'desc' : 'asc' ?>&search=<?= urlencode($search) ?>&page=<?= $page ?>">
    Created <?= $sort === 'created_at' ? ($order === 'ASC' ? '↑' : '↓') : '' ?>
  </a>
</th>

<th>Action</th>
          </tr>
        </thead>
        <tbody>
<?php foreach ($companies as $c): ?>
<tr>
    <td><?= htmlspecialchars($c['company_name']) ?></td>

    <td><?= htmlspecialchars($c['phones']) ?></td>

    <td><?= htmlspecialchars($c['created_at'] ?? '') ?></td>

    <td>
        <a href="edit_company.php?id=<?= $c['id'] ?>"
           class="btn-edit">
           Edit
        </a>

        <a href="?delete=<?= $c['id'] ?>"
           class="btn-delete"
           onclick="return confirm('Delete this company?')">
           Delete
        </a>
    </td>
</tr>
<?php endforeach; ?>
</tbody>

      </table>

<div class="pagination">
<?php for ($i = 1; $i <= $totalPages; $i++): ?>
    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&sort=<?= $sort ?>&order=<?= $order ?>"
       class="page-btn <?= $i == $page ? 'active-page' : '' ?>">
       <?= $i ?>
    </a>
<?php endfor; ?>
</div>
    </div>

  </div>
</div>

<script>
let searchTimeout;

document.getElementById('companySearch').addEventListener('input', function() {

    clearTimeout(searchTimeout);

    const value = this.value;

    searchTimeout = setTimeout(() => {
        const url = new URL(window.location);
        url.searchParams.set('search', value);
        url.searchParams.set('page', 1);
        window.location = url.toString();
    }, 300);

});
</script>


</body>



</html>
