<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

$rows = $pdo->query("
  SELECT id, name, phone_number, priority
  FROM emergency_numbers
  ORDER BY priority DESC, name
")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
  <title>Emergency Numbers</title>
  <link rel="icon" href="/assets/images/favicon.ico">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="admin-page">

  <div class="admin-header">
<a href="emergency_upload.php" class="admin-add-btn">CSV Upload</a>
    <div>
      <a href="/admin/index.php" class="admin-back-btn">← Back to Dashboard</a>
      <h2>Emergency Numbers</h2>
    </div>
    <a href="emergency_form.php" class="admin-add-btn">+ Add Emergency</a>
  </div>

  <table class="admin-table">
    <tr>
      <th>Name</th>
      <th>Phone</th>
      <th>Priority</th>
      <th>Action</th>
    </tr>

    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= htmlspecialchars($r['name']) ?></td>
      <td><?= htmlspecialchars($r['phone_number']) ?></td>
      <td><?= htmlspecialchars($r['priority']) ?></td>
      <td class="admin-actions">
        <a href="emergency_form.php?id=<?= $r['id'] ?>" class="btn-edit">Edit</a>
        <a href="delete.php?type=emergency&id=<?= $r['id'] ?>"
           class="btn-delete"
           onclick="return confirm('Delete emergency number?')">
           Delete
        </a>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>

</div>

</body>
</html>

