<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');
?>
<!DOCTYPE html>
<html>
<head>
  <title>Admin Dashboard – Aga Khan Hospital Kisumu</title>
  <link rel="icon" href="/assets/images/favicon.ico">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<a href="/logout.php" class="logout-btn">Logout</a>

<div class="admin-center">
  <div class="admin-grid">
    <div class="admin-card">
      <a href="directory.php">Public Phone Directory</a>
    </div>

    <div class="admin-card">
      <a href="staff.php">Staff Numbers</a>
    </div>

    <div class="admin-card">
      <a href="companies.php">Companies</a>
    </div>

    <div class="admin-card">
      <a href="doctors.php">Doctors / Affiliates</a>
    </div>

    <div class="admin-card">
      <a href="emergency.php">Emergency Numbers</a>
    </div>

    <div class="admin-card">
      <a href="users.php">User Management</a>
    </div>

    <div class="admin-card">
      <a href="audit_logs.php">User Audit Logs</a>
    </div>
  </div>
</div>

</body>
</html>

