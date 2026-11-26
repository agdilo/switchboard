<?php
require __DIR__ . '/../includes/auth.php';
requireRole('admin');
?>
<h1>Admin Dashboard</h1>
<p>Welcome, Admin.</p>
<a href="users.php" class="card">
    Manage Users
</a>
