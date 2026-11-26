<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

/* ===============================
   CONFIRM IMPORT
================================= */
if (isset($_POST['confirm_import']) && !empty($_POST['import_data'])) {

    $rows = json_decode($_POST['import_data'], true);

    $pdo->beginTransaction();

    try {

        foreach ($rows as $row) {

            $full_name = trim($row[0] ?? '');
            $specialtyName = trim($row[1] ?? '');
            $phonesRaw = trim($row[2] ?? '');

            if (!$full_name || !$specialtyName || !$phonesRaw) continue;

            // Find specialty_id
            $specStmt = $pdo->prepare("
                SELECT id FROM doctor_specialties
                WHERE name = ? AND status = 'active'
            ");
            $specStmt->execute([$specialtyName]);
            $spec = $specStmt->fetch(PDO::FETCH_ASSOC);

            if (!$spec) continue;

            $specialty_id = $spec['id'];

            // Check if doctor exists
            $check = $pdo->prepare("
                SELECT id FROM doctor_contacts
                WHERE full_name = ?
            ");
            $check->execute([$full_name]);
            $existing = $check->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $doctor_id = $existing['id'];
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO doctor_contacts (full_name, specialty_id)
                    VALUES (?,?)
                ");
                $stmt->execute([$full_name, $specialty_id]);
                $doctor_id = $pdo->lastInsertId();
            }

            // Split multiple numbers
            $phones = preg_split('/[\/,]/', $phonesRaw);

            foreach ($phones as $p) {

                $clean = trim($p);
                if (!$clean) continue;

                // Prevent duplicates
                $checkPhone = $pdo->prepare("
                    SELECT id FROM doctor_phones
                    WHERE doctor_id = ? AND phone_number = ?
                ");
                $checkPhone->execute([$doctor_id, $clean]);

                if (!$checkPhone->fetch()) {

                    $pdo->prepare("
                        INSERT INTO doctor_phones
                        (doctor_id, phone_number, type)
                        VALUES (?,?, 'office')
                    ")->execute([$doctor_id, $clean]);
                }
            }
        }

        $pdo->commit();

        header("Location: doctors.php?import=success");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Import failed.");
    }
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
        echo "<tr><th>Full Name</th><th>Specialty</th><th>Phone</th></tr>";

        foreach ($rows as $r) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($r[0] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($r[1] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($r[2] ?? '') . "</td>";
            echo "</tr>";
        }

        echo "</table><br>";

        echo "<form method='post'>";
        echo "<input type='hidden' name='import_data' value='" . htmlspecialchars(json_encode($rows), ENT_QUOTES) . "'>";
        echo "<button type='submit' name='confirm_import' class='btn-save'>Confirm Import</button>";
        echo "</form>";

        echo "<br><a href='doctor_upload.php' class='btn-cancel'>Cancel</a>";
        echo "</div>";

        exit;
    }

    die("Unable to read file.");
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Bulk Upload – Doctors / Affiliates</title>
  <link rel="icon" href="/assets/images/favicon.ico">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="admin-form">

  <a href="doctors.php" class="admin-back-btn">← Back to Doctors</a>

  <h2>Bulk Upload – Doctors / Affiliates</h2>

  <form method="post" enctype="multipart/form-data">

    <div class="form-group">
      <label>Select CSV File</label>
      <input type="file" name="csv_file" accept=".csv" required>
    </div>

    <div class="form-group">
      <label>Expected CSV Format</label>
      <small>
        full_name, specialty, phone_numbers
      </small>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn-save">Upload & Preview</button>
      <a href="doctors.php" class="btn-cancel">Cancel</a>
    </div>

  </form>

</div>

</body>
</html>
