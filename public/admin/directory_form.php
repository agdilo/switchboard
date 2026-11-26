<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

$id = $_GET['id'] ?? null;

$centers = $pdo->query("SELECT id, center_name FROM centers ORDER BY center_name")->fetchAll();
$departments = $pdo->query("SELECT id, department_name FROM departments ORDER BY department_name")->fetchAll();

$data = [
  'center_id' => '',
  'department_id' => '',
  'description' => '',
  'extension' => ''
];

if ($id) {
  $stmt = $pdo->prepare("SELECT * FROM directory_entries WHERE id = ?");
  $stmt->execute([$id]);
  $data = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($id) {
    $stmt = $pdo->prepare("
      UPDATE directory_entries
      SET center_id=?, department_id=?, description=?, extension=?
      WHERE id=?
    ");
    $stmt->execute([
      $_POST['center_id'],
      $_POST['department_id'],
      $_POST['description'],
      $_POST['extension'],
      $id
    ]);
  } else {
    $stmt = $pdo->prepare("
      INSERT INTO directory_entries (center_id, department_id, description, extension)
      VALUES (?,?,?,?)
    ");
    $stmt->execute([
      $_POST['center_id'],
      $_POST['department_id'],
      $_POST['description'],
      $_POST['extension']
    ]);
  }
  header('Location: directory.php');
  exit;
}
?>
<div class="admin-form">
  <link rel="stylesheet" href="/assets/css/style.css">
  <a href="directory.php" class="admin-back-btn">← Back to Directory</a>

  <h2><?= $id ? 'Edit' : 'Add' ?> Directory Entry</h2>

  <form method="post">

    <div class="form-group">
      <label>Center</label>
      <select name="center_id" required>
        <?php foreach ($centers as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $data['center_id']==$c['id']?'selected':'' ?>>
            <?= htmlspecialchars($c['center_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label>Department</label>
      <select name="department_id" required>
        <?php foreach ($departments as $d): ?>
          <option value="<?= $d['id'] ?>" <?= $data['department_id']==$d['id']?'selected':'' ?>>
            <?= htmlspecialchars($d['department_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label>Description</label>
      <input name="description" value="<?= htmlspecialchars($data['description']) ?>" required>
    </div>

    <div class="form-group">
      <label>Extension</label>
      <input name="extension" value="<?= htmlspecialchars($data['extension']) ?>" required>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn-save">Save</button>
      <a href="directory.php" class="btn-cancel">Cancel</a>
    </div>

  </form>

</div>

