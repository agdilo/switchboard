<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
requireRole('admin');

if (!isset($_GET['id'])) {
    header("Location: companies.php");
    exit;
}

$id = (int) $_GET['id'];

/* =========================
   FETCH COMPANY
========================= */
$stmt = $pdo->prepare("SELECT * FROM companies WHERE id=?");
$stmt->execute([$id]);
$company = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$company) {
    die("Company not found.");
}

/* =========================
   FETCH NUMBERS
========================= */
$numStmt = $pdo->prepare("
    SELECT id, phone_number
    FROM company_numbers
    WHERE company_id=?
");
$numStmt->execute([$id]);
$numbers = $numStmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   UPDATE COMPANY
========================= */
if (isset($_POST['update_company'])) {

    $companyName = trim($_POST['company_name']);

    $pdo->beginTransaction();

    try {
        $pdo->prepare("
            UPDATE companies SET company_name=? WHERE id=?
        ")->execute([$companyName, $id]);

        // Delete old numbers
        $pdo->prepare("
            DELETE FROM company_numbers WHERE company_id=?
        ")->execute([$id]);

        // Insert new numbers
        $insert = $pdo->prepare("
            INSERT INTO company_numbers (company_id, phone_number)
            VALUES (?, ?)
        ");

        foreach ($_POST['phone_numbers'] as $num) {
            $clean = trim($num);
            if ($clean) {
                $insert->execute([$id, $clean]);
            }
        }

        $pdo->commit();
        header("Location: companies.php");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Update failed.");
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Edit Company</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<a href="companies.php" class="logout-btn">← Back</a>

<div class="admin-center">
  <div class="glass admin-box">

    <h2>Edit Company</h2>

    <form method="POST" class="admin-form">

      <input type="text"
             name="company_name"
             value="<?= htmlspecialchars($company['company_name']) ?>"
             required>

      <div id="numbers">
        <?php foreach ($numbers as $n): ?>
          <input type="text"
                 name="phone_numbers[]"
                 value="<?= htmlspecialchars($n['phone_number']) ?>">
        <?php endforeach; ?>
      </div>

      <button type="button"
              class="secondary-btn"
              onclick="addNumber()">+ Add Number</button>

      <button type="submit"
              name="update_company"
              class="primary-btn">
        Update Company
      </button>

    </form>

  </div>
</div>

<script>
function addNumber() {
    const container = document.getElementById('numbers');
    const input = document.createElement('input');
    input.type = 'text';
    input.name = 'phone_numbers[]';
    input.placeholder = 'Phone Number';
    container.appendChild(input);
}
</script>

</body>
</html>
