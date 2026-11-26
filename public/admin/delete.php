<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

$type = $_GET['type'] ?? '';
$id   = (int)($_GET['id'] ?? 0);

$map = [
  'directory' => 'directory_entries',
  'doctor'    => 'doctor_contacts',
  'emergency' => 'emergency_numbers'
];

if ($type === 'staff') {

    if ($id <= 0) {
        die('Invalid request');
    }

    // Start transaction
    $pdo->beginTransaction();

    try {
        // Delete child phone records first
        $stmt = $pdo->prepare("DELETE FROM staff_phones WHERE staff_id = ?");
        $stmt->execute([$id]);

        // Then delete staff record
        $stmt = $pdo->prepare("DELETE FROM staff WHERE id = ?");
        $stmt->execute([$id]);

        $pdo->commit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Delete failed: " . $e->getMessage());
    }

} else {

    if (!isset($map[$type]) || $id <= 0) {
        die('Invalid request');
    }

    $stmt = $pdo->prepare("DELETE FROM {$map[$type]} WHERE id = ?");
    $stmt->execute([$id]);
}


header("Location: " . $_SERVER['HTTP_REFERER']);
exit;
