<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');


/* ===============================
   CONFIRM IMPORT
================================= */
if (isset($_POST['confirm_import']) && !empty($_POST['import_data'])) {

    $rows = json_decode($_POST['import_data'], true);

    foreach ($rows as $row) {

        $full_name  = trim($row[0] ?? '');
        $department = trim($row[1] ?? '');
        $phonesRaw  = trim($row[2] ?? '');

        if (!$full_name || !$department || !$phonesRaw) continue;

        $phones = preg_split('/[\/,]/', $phonesRaw);

        // Check if staff exists
        $check = $pdo->prepare("
            SELECT id FROM staff
            WHERE full_name = ? AND department = ?
        ");
        $check->execute([$full_name, $department]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $staff_id = $existing['id'];
        } else {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO staff (full_name, department)
                VALUES (?, ?)
            ");
            $stmt->execute([$full_name, $department]);
            $staff_id = $pdo->lastInsertId();

            if (!$staff_id) {
                $check->execute([$full_name, $department]);
                $existing = $check->fetch(PDO::FETCH_ASSOC);
                $staff_id = $existing['id'] ?? null;
            }
        }

        foreach ($phones as $p) {

            $clean = trim($p);
            if (!$clean) continue;

            $pdo->prepare("
                INSERT IGNORE INTO staff_phones (staff_id, phone_number, type)
                VALUES (?, ?, 'office')
            ")->execute([$staff_id, $clean]);
        }
    }

    header("Location: staff.php?import=success");
    exit;
}





/* ===============================
   PREVIEW CSV
================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {

    if ($_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        die("File upload failed.");
    }

    $rows = [];
    $fileTmpPath = $_FILES['csv_file']['tmp_name'];

    if (($handle = fopen($fileTmpPath, 'r')) !== false) {

        $rowNumber = 0;

        while (($row = fgetcsv($handle, 1000, ",")) !== false) {

            if ($rowNumber === 0) {
                $rowNumber++;
                continue; // skip header
            }

            $rows[] = $row;
            $rowNumber++;
        }

        fclose($handle);

        echo "<div class='admin-form'>";
        echo "<h3>Preview Data</h3>";
        echo "<table class='admin-table'>";
        echo "<tr><th>Full Name</th><th>Department</th><th>Phone</th></tr>";

        foreach ($rows as $r) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($r[0] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($r[1] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($r[2] ?? '') . "</td>";
            echo "</tr>";
        }

        echo "</table><br>";

        // 🔵 CONFIRM FORM
        echo "<form method='post'>";
        echo "<input type='hidden' name='import_data' value='" . htmlspecialchars(json_encode($rows), ENT_QUOTES) . "'>";
        echo "<button type='submit' name='confirm_import' class='btn-save'>Confirm Import</button>";
        echo "</form>";

        echo "<br><a href='staff_upload.php' class='btn-cancel'>Cancel</a>";
        echo "</div>";

        exit;
    }

    die("Unable to read file.");
}



?>


<!DOCTYPE html>
<html>
<head>
  <title>Bulk Upload – Staff Numbers</title>
  <link rel="icon" href="/assets/images/favicon.ico">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="admin-form">

  <a href="staff.php" class="admin-back-btn">← Back to Staff</a>

  <h2>Bulk Upload – Staff Numbers</h2>

  <form method="post" enctype="multipart/form-data">

    <div class="form-group">
      <label>Select CSV File</label>
      <input type="file" name="csv_file" accept=".csv" required>
    </div>

    <div class="form-group">
      <label>Expected CSV Format</label>
      <small>
        full_name, department, phone_number
      </small>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn-save">Upload & Preview</button>
      <a href="staff.php" class="btn-cancel">Cancel</a>
    </div>

  </form>

</div>

</body>
</html>
