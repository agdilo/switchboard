<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

?>
<!DOCTYPE html>
<html>
<head>
  <title>Doctors / Affiliates</title>
  <link rel="icon" href="/assets/images/favicon.ico">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="admin-page">

  <div class="admin-header">

    <div class="header-left">
        <a href="doctor_upload.php" class="admin-add-btn">CSV Upload</a>
        <a href="/admin/index.php" class="admin-back-btn">← Back to Dashboard</a>
    </div>

    <div class="header-right">
        <a href="doctor_form.php" class="admin-add-btn">+ Add Doctor</a>

        <div class="search-form">
            <input type="text"
                   id="searchInput"
                   placeholder="Search name, specialty or phone...">
        </div>
    </div>

</div>


  <table class="admin-table">
    <thead>
        <tr>
            <th>Name</th>
            <th>Specialty</th>
            <th>Phone</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody id="tableBody"></tbody>
</table>

<div id="pagination" class="pagination"></div>



</div>
<script>
const searchInput = document.getElementById('searchInput');
const tableBody = document.getElementById('tableBody');
const paginationDiv = document.getElementById('pagination');

function fetchData(page = 1, search = '') {
    fetch(`doctor_fetch.php?page=${page}&search=${encodeURIComponent(search)}`)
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
                            <td>${row.specialty ?? ''}</td>
                            <td>
  ${(row.phone_numbers ?? '')
    .split(', ')
    .map(num => `<div>${num}</div>`)
    .join('')}
</td>

                            <td class="admin-actions">
                                <a href="doctor_form.php?id=${row.id}" class="btn-edit">Edit</a>
                                <a href="delete.php?type=doctor&id=${row.id}"
                                   class="btn-delete"
                                   onclick="return confirm('Delete doctor contact?')">
                                   Delete
                                </a>
                            </td>
                        </tr>
                    `;
                });
            }

            renderPagination(result.total, result.limit, result.page);
        })
        .catch(error => console.error(error));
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

