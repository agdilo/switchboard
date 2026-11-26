<?php
require __DIR__ . '/../includes/db.php';

$stmt = $pdo->query("
    SELECT
        c.center_name,
        d.department_name,
        e.description,
        e.extension
    FROM directory_entries e
    JOIN centers c ON e.center_id = c.id
    JOIN departments d ON e.department_id = d.id
    ORDER BY c.center_name, e.extension
");
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Aga Khan Hospital Kisumu – Phone Directory</title>
  <link rel="icon" href="/assets/images/favicon.ico">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="container">
  <div class="glass">
    <div class="page-header">
  <svg width="36" height="36" viewBox="0 0 24 24" fill="none"
       xmlns="http://www.w3.org/2000/svg">
    <path d="M6.6 10.8c1.4 2.7 3.9 5.2 6.6 6.6l2.2-2.2c.3-.3.7-.4 1.1-.3
             1.2.4 2.5.6 3.8.6.6 0 1 .4 1 1V20
             c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4
             c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1
             0 1.3.2 2.6.6 3.8.1.4 0 .8-.3 1.1L6.6 10.8z"
          fill="#0b4fa2"/>
  </svg>

  <h1>Aga Khan Hospital Kisumu</h1>
</div>

    <p>Public Phone Directory</p>

    <div class="filter-bar">
  <input type="text" id="search" placeholder="Quick search…">

  <select id="centerFilter">
    <option value="">All Centers</option>
  </select>

  <select id="departmentFilter">
    <option value="">All Departments</option>
  </select>
</div>


    <table width="100%" cellpadding="8" cellspacing="0" id="directoryTable">
      <thead>
        <tr class="table-header">
          <th>Center</th>
          <th>Department</th>
          <th>Description</th>
          <th>Extension</th>
        </tr>
      </thead>
      <tbody>
<?php
$currentCenter = '';
foreach ($rows as $row):
  if ($currentCenter !== $row['center_name']):
    $currentCenter = $row['center_name'];
?>
   <tr class="center-row">
  <td colspan="4">
      <?= htmlspecialchars($currentCenter) ?>
    </td>
  </tr>
<?php endif; ?>
  <tr
data-center="<?= htmlspecialchars($row['center_name']) ?>"
  data-department="<?= htmlspecialchars($row['department_name']) ?>"
>
    <td></td>
    <td><?= htmlspecialchars($row['department_name']) ?></td>
    <td><?= htmlspecialchars($row['description']) ?></td>
    <td><strong><?= htmlspecialchars($row['extension']) ?></strong></td>
  </tr>
<?php endforeach; ?>
</tbody>

    </table>

  </div>
</div>

<script>
document.getElementById('search').addEventListener('keyup', function () {
  const value = this.value.toLowerCase();
  document.querySelectorAll('#directoryTable tbody tr').forEach(row => {
    row.style.display = row.innerText.toLowerCase().includes(value) ? '' : 'none';
  });
});
</script>

</body>
</html>

