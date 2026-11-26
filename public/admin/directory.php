<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $stmt = $pdo->prepare("
        SELECT d.id,
               c.center_name,
               dp.department_name,
               d.description,
               d.extension
        FROM directory_entries d
        JOIN centers c ON d.center_id = c.id
        JOIN departments dp ON d.department_id = dp.id
        WHERE c.center_name LIKE :search
           OR dp.department_name LIKE :search
           OR d.description LIKE :search
           OR d.extension LIKE :search
        ORDER BY c.center_name ASC
    ");

    $stmt->execute([
        ':search' => "%{$search}%"
    ]);

} else {

    $stmt = $pdo->query("
        SELECT d.id,
               c.center_name,
               dp.department_name,
               d.description,
               d.extension
        FROM directory_entries d
        JOIN centers c ON d.center_id = c.id
        JOIN departments dp ON d.department_id = dp.id
        ORDER BY c.center_name ASC
    ");
}

?>
<!DOCTYPE html>
<html>
<head>
  <title>Manage Public Directory</title>
  <link rel="icon" href="/assets/images/favicon.ico">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>



<div class="admin-page">

  <div class="admin-header">

    <div class="header-left">
        <a href="import-public.php" class="admin-add-btn">CSV Upload</a>
        <a href="index.php" class="admin-back-btn">← Back to Dashboard</a>
    </div>

    <div class="header-right">
        <a href="directory_form.php" class="admin-add-btn">+ Add New Entry</a>

        <form method="GET" class="search-form">
            <input type="text"
                   name="search"
                   placeholder="Search center, department, description or extension..."
                   value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">

            <button type="submit">Search</button>
        </form>
    </div>
</div>

  <table class="admin-table">
  <thead>
    <tr>
      <th>Center</th>
      <th>Department</th>
      <th>Description</th>
      <th>Extension</th>
      <th>Action</th>
    </tr>
  </thead>

  <tbody id="directory-body">
    <!-- AJAX will inject rows here -->
  </tbody>
</table>

<div id="pagination" class="pagination"></div>


</div>

<script>
let currentPage = 1;
let currentSearch = "";

function loadData(page = 1, search = "") {
    fetch(`directory_fetch.php?page=${page}&search=${encodeURIComponent(search)}`)
        .then(res => res.json())
        .then(response => {

            const tbody = document.getElementById("directory-body");
            const pagination = document.getElementById("pagination");

            tbody.innerHTML = "";

            response.data.forEach(row => {
                tbody.innerHTML += `
                    <tr>
                        <td>${row.center_name}</td>
                        <td>${row.department_name}</td>
                        <td>${row.description}</td>
                        <td>${row.extension}</td>
                        <td class="admin-actions">
                            <a href="directory_form.php?id=${row.id}" class="btn-edit">Edit</a>
                            <a href="delete.php?type=directory&id=${row.id}"
                               class="btn-delete"
                               onclick="return confirm('Delete this entry?')">
                               Delete
                            </a>
                        </td>
                    </tr>
                `;
            });

            /* Pagination */
            pagination.innerHTML = "";
            const totalPages = Math.ceil(response.total / response.limit);

            for (let i = 1; i <= totalPages; i++) {
                pagination.innerHTML += `
                    <button onclick="loadData(${i}, currentSearch)"
                            class="${i === response.page ? 'active-page' : ''}">
                        ${i}
                    </button>
                `;
            }
        });
}

/* Live Search */
document.querySelector("input[name='search']")
    .addEventListener("keyup", function() {
        currentSearch = this.value;
        loadData(1, currentSearch);
    });

/* Initial Load */
loadData();
</script>


</body>
</html>

