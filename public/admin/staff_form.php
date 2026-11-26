<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

$id = $_GET['id'] ?? null;

/* ===============================
   FETCH DEPARTMENTS
================================= */
$deptStmt = $pdo->query("
    SELECT department_name
    FROM departments
    WHERE status = 'active'
    ORDER BY department_name ASC
");
$departments = $deptStmt->fetchAll(PDO::FETCH_ASSOC);

/* ===============================
   DEFAULT DATA
================================= */
$data = [
    'full_name' => '',
    'department' => '',
    'phones' => []
];

/* ===============================
   IF EDITING
================================= */
if ($id) {

    // Get staff info
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
    $stmt->execute([$id]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($staff) {
        $data['full_name'] = $staff['full_name'];
        $data['department'] = $staff['department'];
    }

    // Get staff phone numbers
    $phoneStmt = $pdo->prepare("
        SELECT phone_number, type
        FROM staff_phones
        WHERE staff_id = ?
    ");
    $phoneStmt->execute([$id]);
    $data['phones'] = $phoneStmt->fetchAll(PDO::FETCH_ASSOC);
}

/* ===============================
   SAVE FORM
================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($id) {

        // Update staff
        $stmt = $pdo->prepare("
            UPDATE staff
            SET full_name=?, department=?
            WHERE id=?
        ");
        $stmt->execute([
            $_POST['full_name'],
            $_POST['department'],
            $id
        ]);

        // Delete old phone numbers
        $pdo->prepare("DELETE FROM staff_phones WHERE staff_id=?")
            ->execute([$id]);

    } else {

        // Insert new staff
        $stmt = $pdo->prepare("
            INSERT INTO staff (full_name, department)
            VALUES (?,?)
        ");
        $stmt->execute([
            $_POST['full_name'],
            $_POST['department']
        ]);

        $id = $pdo->lastInsertId();
    }

    // Insert phone numbers
    if (!empty($_POST['phone_number'])) {
        foreach ($_POST['phone_number'] as $index => $phone) {

            if (!empty($phone)) {

                $pdo->prepare("
                    INSERT INTO staff_phones (staff_id, phone_number, type)
                    VALUES (?,?,?)
                ")->execute([
                    $id,
                    $phone,
                    $_POST['phone_type'][$index] ?? 'office'
                ]);
            }
        }
    }

    header('Location: staff.php');
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= $id ? 'Edit Staff' : 'Add Staff' ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="admin-form">

    <a href="staff.php" class="admin-back-btn">← Back to Staff</a>

    <h2><?= $id ? 'Edit Staff' : 'Add Staff' ?></h2>

    <form method="post">

        <!-- Full Name -->
        <div class="form-group">
            <label>Full Name</label>
            <input name="full_name"
                   value="<?= htmlspecialchars($data['full_name']) ?>"
                   required>
        </div>

        <!-- Department -->
        <div class="form-group">
            <label>Department</label>
            <select name="department" required>
                <option value="">-- Select Department --</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= htmlspecialchars($dept['department_name']) ?>"
                        <?= $data['department'] == $dept['department_name'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dept['department_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Phone Numbers -->
        <div class="form-group">
            <label>Phone Numbers</label>

            <div id="phone-container">

                <?php if (!empty($data['phones'])): ?>
                    <?php foreach ($data['phones'] as $phone): ?>
                        <div class="phone-row">
                            <input name="phone_number[]"
                                   value="<?= htmlspecialchars($phone['phone_number']) ?>"
                                   required>

                            <select name="phone_type[]">
                                <option value="mobile" <?= $phone['type']=='mobile'?'selected':'' ?>>Mobile</option>
                                <option value="office" <?= $phone['type']=='office'?'selected':'' ?>>Office</option>
                                <option value="extension" <?= $phone['type']=='extension'?'selected':'' ?>>Extension</option>
                            </select>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="phone-row">
                        <input name="phone_number[]" required>
                        <select name="phone_type[]">
                            <option value="mobile">Mobile</option>
                            <option value="office">Office</option>
                            <option value="extension">Extension</option>
                        </select>
                    </div>
                <?php endif; ?>

            </div>

            <button type="button" onclick="addPhone()">+ Add Another Number</button>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-save">Save</button>
            <a href="staff.php" class="btn-cancel">Cancel</a>
        </div>

    </form>
</div>

<script>

function addPhone() {
    const container = document.getElementById('phone-container');

    const div = document.createElement('div');
    div.classList.add('phone-row');

    div.innerHTML = `
        <input name="phone_number[]" required>
        <select name="phone_type[]">
            <option value="mobile">Mobile</option>
            <option value="office">Office</option>
            <option value="extension">Extension</option>
        </select>
        <button type="button" onclick="this.parentElement.remove()">✕</button>
    `;

    container.appendChild(div);
}
</script>

</body>
</html>
