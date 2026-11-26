<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

$id = $_GET['id'] ?? null;

$data = [
  'name' => '',
  'phone_number' => '',
  'priority' => 'normal'
];

if ($id) {
  $stmt = $pdo->prepare("SELECT * FROM emergency_numbers WHERE id = ?");
  $stmt->execute([$id]);
  $data = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($id) {
    $stmt = $pdo->prepare("
      UPDATE emergency_numbers
      SET name=?, phone_number=?, priority=?
      WHERE id=?
    ");
    $stmt->execute([
      $_POST['name'],
      $_POST['phone_number'],
      $_POST['priority'],
      $id
    ]);
  } else {
    $stmt = $pdo->prepare("
      INSERT INTO emergency_numbers (name, phone_number, priority)
      VALUES (?,?,?)
    ");
    $stmt->execute([
      $_POST['name'],
      $_POST['phone_number'],
      $_POST['priority']
    ]);
  }
  header('Location: emergency.php');
  exit;
}
?>
<div class="admin-form">
  <link rel="stylesheet" href="/assets/css/style.css">
  <a href="emergency.php" class="admin-back-btn">← Back to Emergency</a>

  <h2><?= $id ? 'Edit' : 'Add' ?> Emergency Number</h2>

  <form method="post">

    <div class="form-group">
      <label>Name</label>
      <input name="name" value="<?= htmlspecialchars($data['name']) ?>" required>
    </div>

    <div class="form-group">
      <label>Phone Number</label>
      <input name="phone_number" value="<?= htmlspecialchars($data['phone_number']) ?>" required>
    </div>

    <div class="form-group">
      <label>Priority</label>
      <select name="priority">
        <option value="high" <?= $data['priority']=='high'?'selected':'' ?>>High</option>
        <option value="normal" <?= $data['priority']=='normal'?'selected':'' ?>>Normal</option>
      </select>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn-save">Save</button>
      <a href="emergency.php" class="btn-cancel">Cancel</a>
    </div>

  </form>

</div>

