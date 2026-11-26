<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

$logs = $pdo->query("
    SELECT *
    FROM company_audit_log
    ORDER BY created_at DESC
    LIMIT 200
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
  <title>Company Audit Log</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<a href="companies.php" class="logout-btn">← Back</a>

<div class="admin-center">
  <div class="glass admin-box">

    <h2>Company Audit Log</h2>

    <table class="admin-table">
      <thead>
        <tr>
          <th>User</th>
          <th>Action</th>
          <th>Company ID</th>
          <th>IP</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td><?= htmlspecialchars($log['username']) ?></td>
            <td><?= htmlspecialchars($log['action']) ?></td>
            <td><?= htmlspecialchars($log['company_id']) ?></td>
            <td><?= htmlspecialchars($log['ip_address']) ?></td>
            <td><?= htmlspecialchars($log['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

  </div>
</div>

</body>
</html>
