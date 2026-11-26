<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

$specStmt = $pdo->query("
    SELECT id, name
    FROM doctor_specialties
    WHERE status = 'active'
    ORDER BY name ASC
");
$specialties = $specStmt->fetchAll(PDO::FETCH_ASSOC);

$id = $_GET['id'] ?? null;

$data = [
  'full_name' => '',
  'specialty_id' => '',
  'phones' => ''
];

if ($id) {

    // Fetch doctor info
    $stmt = $pdo->prepare("SELECT * FROM doctor_contacts WHERE id = ?");
    $stmt->execute([$id]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($doctor) {
        $data['full_name'] = $doctor['full_name'];
        $data['specialty_id'] = $doctor['specialty_id'];
    }

    // Fetch doctor phone numbers
    $phoneStmt = $pdo->prepare("
        SELECT phone_number, type
        FROM doctor_phones
        WHERE doctor_id = ?
    ");
    $phoneStmt->execute([$id]);
    $data['phones'] = $phoneStmt->fetchAll(PDO::FETCH_ASSOC);
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $pdo->beginTransaction();

    try {

        if ($id) {

            // Update doctor basic info
            $stmt = $pdo->prepare("
                UPDATE doctor_contacts
                SET full_name=?, specialty_id=?
                WHERE id=?
            ");
            $stmt->execute([
                $_POST['full_name'],
                $_POST['specialty_id'],
                $id
            ]);

            // Delete old phone numbers
            $pdo->prepare("DELETE FROM doctor_phones WHERE doctor_id=?")
                ->execute([$id]);

        } else {

            // Insert new doctor
            $stmt = $pdo->prepare("
                INSERT INTO doctor_contacts (full_name, specialty_id)
                VALUES (?,?)
            ");
            $stmt->execute([
                $_POST['full_name'],
                $_POST['specialty_id']
            ]);

            $id = $pdo->lastInsertId();
        }

        // Insert phone numbers
        if (!empty($_POST['phone_number'])) {
            foreach ($_POST['phone_number'] as $index => $phone) {

                $clean = trim($phone);
                if (!$clean) continue;

                $pdo->prepare("
                    INSERT INTO doctor_phones (doctor_id, phone_number, type)
                    VALUES (?,?,?)
                ")->execute([
                    $id,
                    $clean,
                    $_POST['phone_type'][$index] ?? 'office'
                ]);
            }
        }

        $pdo->commit();
        header('Location: doctors.php');
        exit;

    } catch (Exception $e) {
    $pdo->rollBack();
    die("Database Error: " . $e->getMessage());
    }
}

?>
<div class="admin-form">
  <link rel="stylesheet" href="/assets/css/style.css">
  <a href="doctors.php" class="admin-back-btn">← Back to Doctors</a>

  <h2><?= $id ? 'Edit' : 'Add' ?> Doctor / Affiliate</h2>

  <form method="post">

    <div class="form-group">
      <label>Full Name</label>
      <input name="full_name" value="<?= htmlspecialchars($data['full_name']) ?>" required>
    </div>

    <div class="form-group">
      <label>Specialty</label>
      <select name="specialty_id" required>
  <option value="">Select Specialty</option>
  <?php foreach ($specialties as $spec): ?>
    <option value="<?= $spec['id'] ?>"
      <?= ($data['specialty_id'] == $spec['id']) ? 'selected' : '' ?>>
      <?= htmlspecialchars($spec['name']) ?>
    </option>
  <?php endforeach; ?>
</select>

    </div>

    <div class="form-group">
  <label>Phone Numbers</label>

  <div id="phoneContainer">

    <?php if (!empty($data['phones'])): ?>
        <?php foreach ($data['phones'] as $phone): ?>
            <div class="phone-group">
                <input name="phone_number[]" 
                       value="<?= htmlspecialchars($phone['phone_number']) ?>" 
                       required>
                <select name="phone_type[]">
                    <option value="office" <?= $phone['type']=='office'?'selected':'' ?>>Office</option>
                    <option value="mobile" <?= $phone['type']=='mobile'?'selected':'' ?>>Mobile</option>
                </select>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="phone-group">
            <input name="phone_number[]" required>
            <select name="phone_type[]">
                <option value="office">Office</option>
                <option value="mobile">Mobile</option>
            </select>
        </div>
    <?php endif; ?>

  </div>

  <button type="button" onclick="addPhone()">+ Add Another Number</button>
</div>


    <div class="form-actions">
      <button type="submit" class="btn-save">Save</button>
      <a href="doctors.php" class="btn-cancel">Cancel</a>
    </div>

  </form>

</div>

<script>
function addPhone() {
    const container = document.getElementById('phoneContainer');
    container.innerHTML += `
        <div class="phone-group">
            <input name="phone_number[]" required>
            <select name="phone_type[]">
                <option value="office">Office</option>
                <option value="mobile">Mobile</option>
            </select>
        </div>
    `;
}
</script>
