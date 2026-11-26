<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

$errors = [];
$rows = [];
$headers = [];
$valid = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {

  if ($_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    $errors[] = "File upload failed.";
  } else {
    $file = fopen($_FILES['csv_file']['tmp_name'], 'r');

    if ($file === false) {
      $errors[] = "Unable to read uploaded file.";
    } else {
      $headers = array_map('trim', fgetcsv($file));

      $expected = ['center','department','description','extension'];

      if ($headers !== $expected) {
        $errors[] = "Invalid CSV header. Expected: center, department, description, extension";
      } else {
        while (($data = fgetcsv($file)) !== false) {
          if (count(array_filter($data)) === 0) continue; // skip empty rows

          $rows[] = array_combine($headers, array_map('trim', $data));
        }

        if (empty($rows)) {
          $errors[] = "CSV file contains no data rows.";
        } else {
          $valid = true;
        }
      }

      fclose($file);
    }
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Directory CSV Preview</title>
  <link rel="icon" href="/assets/images/favicon.ico">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="admin-page">

  <a href="directory.php" class="admin-back-btn">← Back to Directory</a>

  <h2>CSV Upload – Preview</h2>

  <?php if ($errors): ?>
    <div style="color:#c62828;">
      <ul>
        <?php foreach ($errors as $e): ?>
          <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($valid): ?>
    <p><strong><?= count($rows) ?></strong> rows ready for import.</p>

    <table class="admin-table">
      <tr>
        <th>Center</th>
        <th>Department</th>
        <th>Description</th>
        <th>Extension</th>
      </tr>

      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['center']) ?></td>
          <td><?= htmlspecialchars($r['department']) ?></td>
          <td><?= htmlspecialchars($r['description']) ?></td>
          <td><?= htmlspecialchars($r['extension']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>

    <form method="post" action="directory_import.php">
      <input type="hidden" name="payload" value="<?= htmlspecialchars(json_encode($rows)) ?>">
      <div class="form-actions">
        <button type="submit" class="btn-save">Confirm Import</button>
        <a href="directory_upload.php" class="btn-cancel">Cancel</a>
      </div>
    </form>
  <?php endif; ?>

</div>

</body>
</html>

