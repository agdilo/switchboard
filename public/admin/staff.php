<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

?>

<?php if (isset($_GET['import']) && $_GET['import'] === 'success'): ?>
    <div class="success-msg">
        CSV import completed successfully.
    </div>
<?php endif; ?>

<!DOCTYPE html>
<html>
<head>
  <title>Staff Numbers</title>
  <link rel="icon" href="/assets/images/favicon.ico">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="admin-page">

 <div class="admin-header">

    <div class="header-left">
        <a href="staff_upload.php" class="admin-add-btn">CSV Upload</a>
        <a href="index.php" class="admin-back-btn">← Back to Dashboard</a>
    </div>

    <div class="header-right">
        <a href="staff_form.php" class="admin-add-btn">+ Add Staff</a>

        <div class="search-form">
    <input type="text"
           id="searchInput"
           placeholder="Search name, department or phone...">
</div>

    </div> 



  <table class="admin-table">
    <thead>
        <tr>
            <th>Name</th>
            <th>Department</th>
            <th>Phone</th>
            <th>Action</th>
        </tr>
    </thead>

    <tbody id="tableBody">
        <!-- AJAX WILL LOAD ROWS HERE -->
    </tbody>
</table>


<div id="pagination" class="pagination"></div>



</div>

<script>
const searchInput = document.getElementById('searchInput');
const tableBody = document.getElementById('tableBody');
const paginationDiv = document.getElementById('pagination');

function fetchData(page = 1, search = '') {
    fetch(`staff_fetch.php?page=${page}&search=${encodeURIComponent(search)}`)
        .then(response => response.json())
        .then(result => {

            tableBody.innerHTML = '';

            if (!result.data || result.data.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="4" style="text-align:center; padding:20px;">
                            No results found
                        </td>
                    </tr>
                `;
            } else {
                result.data.forEach(row => {
                    tableBody.innerHTML += `
                        <tr>
                            <td>${row.full_name}</td>
                            <td>${row.department ?? ''}</td>
                    	   <td>${row.phone_numbers ?? ''}</td>
                            <td class="action-buttons">
                                <a href="staff_form.php?id=${row.id}" class="btn-edit">Edit</a>
                                <a href="delete.php?type=staff&id=${row.id}"
                                   class="btn-delete"
                                   onclick="return confirm('Delete this entry?')">
                                   Delete
                                </a>
                            </td>
                        </tr>
                    `;
                });
            }

            renderPagination(result.total, result.limit, result.page);
        })
        .catch(error => {
            console.error('Fetch error:', error);
        });
}

function renderPagination(total, limit, currentPage) {
    paginationDiv.innerHTML = '';
    const totalPages = Math.ceil(total / limit);

    if (totalPages <= 1) return;

    for (let i = 1; i <= totalPages; i++) {
        paginationDiv.innerHTML += `
            <button onclick="fetchData(${i}, searchInput.value)"
                ${i === currentPage ? 'style="font-weight:bold"' : ''}>
                ${i}
            </button>
        `;
    }
}

searchInput.addEventListener('keyup', () => {
    fetchData(1, searchInput.value);
});

fetchData();
</script>




</body>
</html>

