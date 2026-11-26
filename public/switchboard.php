<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/db.php';

requireRole('switchboard');

// Verify that this operator has a valid active duty session.
$dutyCheck = $pdo->prepare("
    SELECT ds.id, ds.facility_id, f.facility_name
    FROM operator_duty_sessions ds
    INNER JOIN facilities f ON f.id = ds.facility_id
    INNER JOIN users u ON u.id = ds.operator_id
    WHERE ds.id = ?
      AND ds.operator_id = ?
      AND ds.ended_at IS NULL
      AND f.status = 'active'
      AND u.status = 'active'
      AND u.role = 'switchboard'
    LIMIT 1
");

$dutyCheck->execute([
    $_SESSION['duty_session_id'] ?? 0,
    $_SESSION['user_id']
]);

$activeDuty = $dutyCheck->fetch();

if (!$activeDuty) {
    unset(
        $_SESSION['facility_id'],
        $_SESSION['facility_name'],
        $_SESSION['duty_session_id']
    );

    header('Location: /select-facility.php');
    exit;
}

// Refresh facility details from the database.
$_SESSION['facility_id'] = (int) $activeDuty['facility_id'];
$_SESSION['facility_name'] = $activeDuty['facility_name'];

// Generate security token for call-register submissions.
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

/* Fetch data */
$extensions = $pdo->query("
  SELECT c.center_name, d.department_name, e.description, e.extension
  FROM directory_entries e
  JOIN centers c ON e.center_id = c.id
  JOIN departments d ON e.department_id = d.id
  ORDER BY e.extension
")->fetchAll();

$staff = $pdo->query("
    SELECT 
        s.full_name,
        s.department,
        GROUP_CONCAT(sp.phone_number SEPARATOR ', ') AS phone_numbers
    FROM staff s
    LEFT JOIN staff_phones sp ON s.id = sp.staff_id
    GROUP BY s.id
    ORDER BY s.full_name ASC
")->fetchAll(PDO::FETCH_ASSOC);


$doctors = $pdo->query("
  SELECT dc.full_name,
       ds.name AS specialty,
       GROUP_CONCAT(dp.phone_number SEPARATOR ', ') AS phone_numbers
FROM doctor_contacts dc
LEFT JOIN doctor_specialties ds
    ON dc.specialty_id = ds.id
LEFT JOIN doctor_phones dp
    ON dc.id = dp.doctor_id
WHERE dc.status = 'active'
GROUP BY dc.id
ORDER BY dc.full_name ASC
")->fetchAll();

$emergency = $pdo->query("
  SELECT name, phone_number, priority
  FROM emergency_numbers
  ORDER BY priority DESC, name
")->fetchAll();
?>

<?php
$companyStmt = $pdo->query("
    SELECT c.company_name, cn.phone_number
    FROM companies c
    JOIN company_numbers cn ON c.id = cn.company_id
    WHERE c.status = 'active'
    ORDER BY c.company_name
");

$companyData = [];

while ($row = $companyStmt->fetch(PDO::FETCH_ASSOC)) {
    $companyData[$row['company_name']][] = $row['phone_number'];
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Switchboard – Aga Khan Hospital Kisumu</title>
 <link rel="icon" type="image/x-icon" href="/assets/images/favicon.ico">
  <link rel="stylesheet" href="/assets/css/style.css">
  <style>
.board {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 16px;
  height: 100vh;
  padding: 16px;
}

/* Column panels */
.panel {
  background: rgba(255, 255, 255, 0.78);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  border-radius: 18px;
  padding: 14px 16px;
  overflow-y: auto;
  box-shadow: 0 10px 30px rgba(0,0,0,0.15);
  display: flex;
  flex-direction: column;
}

/* Panel headers */
.panel h3 {
  margin: 0 0 10px;
  font-size: 16px;
  font-weight: 700;
  color: #0b4fa2;
  text-align: center;
  border-bottom: 1px solid rgba(0,0,0,0.15);
  padding-bottom: 6px;
}

/* Search inputs */
.panel input {
  width: 100%;
  padding: 10px 12px;
  margin-bottom: 12px;
  font-size: 14px;
  border-radius: 10px;
  border: 1px solid #ccc;
}

/* Rows */
.entry {
  padding: 10px 8px;
  margin-bottom: 6px;
  border-radius: 10px;
  background: rgba(255,255,255,0.85);
  border-left: 4px solid #0b4fa2;
  cursor: default;
}

/* Hover for quick scan */
.entry:hover {
  background: rgba(230,240,255,0.95);
}

/* Primary text */
.entry strong,
.entry .ext {
  font-size: 18px;
  font-weight: 700;
  color: #0b4fa2;
}

/* Secondary text */
.entry small {
  display: block;
  font-size: 13px;
  color: #555;
  margin-top: 2px;
}

/* Make extension stand out */
.ext {
  margin-top: 4px;
}

.logout-btn {
  position: fixed;
  top: 18px;
  right: 20px;
  padding: 10px 18px;
  background: #c62828;
  color: #fff;
  font-weight: 600;
  text-decoration: none;
  border-radius: 12px;
  box-shadow: 0 6px 20px rgba(0,0,0,0.25);
  z-index: 999;
}

.logout-btn:hover {
  background: #b71c1c;
}

.facility-change-btn {
  position: fixed;
  top: 18px;
  right: 125px;
  padding: 10px 18px;
  background: #0755a5;
  color: #fff;
  font-weight: 600;
  text-decoration: none;
  border-radius: 12px;
  box-shadow: 0 6px 20px rgba(0,0,0,0.20);
  z-index: 1001;
}

.facility-change-btn:hover {
  background: #063f7c;
}

/* ===== Emergency Column Styling ===== */
.emergency-panel {
  background: rgba(255, 235, 235, 0.9);
  border: 2px solid #c62828;
}

.emergency-panel h3 {
  color: #b71c1c;
  border-bottom: 1px solid rgba(183, 28, 28, 0.4);
}

.emergency-panel .entry {
  border-left: 4px solid #c62828;
}

.emergency-panel .entry:hover {
  background: rgba(255, 220, 220, 0.95);
}

.emergency-panel .ext {
  color: #b71c1c;
}

.highlight {
  background: #ffeb3b;
  color: #000;
  font-weight: 700;
  padding: 0 2px;
  border-radius: 4px;
}

.panel .entry small.ext {
  display: block;
  margin-top: 4px;
  font-size: 15px;
  font-weight: 600;
  color: #0b4fa2;
}    



/* External Call Register Button */
.call-register-btn {
    position: fixed !important;
    top: 10px !important;
    right: 115px !important;

    padding: 12px 20px !important;

    background: #ffb000 !important;
    background-image: none !important;
    color: #172033 !important;

    font-size: 14px !important;
    font-weight: 800 !important;
    letter-spacing: 0.3px;

    border: 2px solid #ffffff !important;
    border-radius: 12px !important;

    cursor: pointer !important;
    opacity: 1 !important;
    z-index: 1001 !important;

    box-shadow: 0 4px 16px rgba(0,0,0,0.4) !important;

    transition: all 0.25s ease !important;
}

/* Hover */
.call-register-btn:hover {
    background: #e08b00 !important;
    background-image: none !important;
    color: #ffffff !important;

    transform: translateY(-3px) scale(1.04);

    box-shadow: 0 8px 22px rgba(0,0,0,0.45) !important;
}

/* Reserve space above the directory for action buttons */
.board {
    margin-top: 66px !important;
    height: calc(100vh - 66px) !important;
    box-sizing: border-box;
}

/* Move the first three columns upwards and extend them downwards */
.board > .panel:nth-child(-n+3) {
    transform: translateY(-66px);
    height: calc(100% + 66px);
    box-sizing: border-box;
}

/* Keep action buttons above the directory */
.call-history-btn,
.call-register-btn,
.logout-btn {
    z-index: 1001 !important;
}
/* Click */
.call-register-btn:active {
    transform: scale(0.97);
}

.call-history-btn {
    position: fixed;
    top: 18px;
    right: 390px;
    padding: 12px 18px;
    background: #087443;
    color: white;
    font-size: 14px;
    font-weight: 800;
    text-decoration: none;
    border: 2px solid white;
    border-radius: 12px;
    z-index: 1001;
    box-shadow: 0 4px 16px rgba(0,0,0,0.4);
}

.call-history-btn:hover {
    background: #065c35;
    transform: translateY(-2px);
}

  </style>
</head>
<body>
<a href="/my_call_records.php" class="call-history-btn">
    📋 My Call Records
</a>

<button type="button" id="openCallRegister" class="call-register-btn">
    ☎ Record External Call
</button>



<a href="/logout.php" class="logout-btn">Logout</a>

<div class="board">

  <!-- Extensions -->
  <div class="panel">
    <h3>Extensions</h3>
    <input placeholder="Search extensions…">
    <?php foreach ($extensions as $e): ?>
      <div class="entry">
  <strong><?= htmlspecialchars($e['description']) ?></strong>
  <small><?= htmlspecialchars($e['center_name']) ?> · <?= htmlspecialchars($e['department_name']) ?></small>
  <div class="ext"><?= htmlspecialchars($e['extension']) ?></div>
</div>
    <?php endforeach; ?>
  </div>

   <!-- Companies -->
<div class="panel">
  <h3>Companies</h3>
  <input placeholder="Search companies…">

  <?php foreach ($companyData as $company => $numbers): ?>
    <div class="entry">
  <strong><?= htmlspecialchars($company) ?></strong>

  <?php foreach ($numbers as $number): ?>
    <small class="ext"><?= htmlspecialchars($number) ?></small>
  <?php endforeach; ?>

</div>
  <?php endforeach; ?>

</div>

  <!-- Staff Numbers -->
  <div class="panel">
    <h3>Staff Numbers</h3>
    <input placeholder="Search staff…">
    <?php foreach ($staff as $s): ?>
      <div class="entry">
  <strong><?= htmlspecialchars($s['full_name']) ?></strong>
  <small><?= htmlspecialchars($s['department']) ?> </small>
  <div class="ext"><?= htmlspecialchars($s['phone_numbers']) ?></div>
</div>
    <?php endforeach; ?>
  </div>

  <!-- Doctors -->
  <div class="panel">
    <h3>Doctors / Affiliates</h3>
    <input placeholder="Search doctors…">
    <?php foreach ($doctors as $d): ?>
      <div class="entry">
  <strong><?= htmlspecialchars($d['full_name']) ?></strong>
  <small><?= htmlspecialchars($d['specialty']) ?></small>
  <div class="ext"><?= htmlspecialchars($d['phone_numbers']) ?></div>
</div>

    <?php endforeach; ?>
  </div>

  <!-- Emergency -->
  <div class="panel emergency-panel">
    <h3>Emergency</h3>
    <input placeholder="Search emergency…">
    <?php foreach ($emergency as $em): ?>
      <div class="entry">
  <strong><?= htmlspecialchars($em['name']) ?></strong>
  <small><?= htmlspecialchars($em['phone_number']) ?> </small>
  <div class="ext"><?= htmlspecialchars($em['priority']) ?></div>
</div>

    <?php endforeach; ?>
  </div>

</div>

<script>
function setupFastSearch(panel) {

    const input = panel.querySelector('input');
    const entries = Array.from(panel.querySelectorAll('.entry'));

    let timeout = null;

    input.addEventListener('input', function () {

        clearTimeout(timeout);

        timeout = setTimeout(() => {

            const term = input.value.toLowerCase();

            entries.forEach(entry => {

                const original = entry.getAttribute('data-original');

                if (!original) {
                    entry.setAttribute('data-original', entry.innerHTML);
                }

                const content = entry.textContent.toLowerCase();

                if (!term) {
                    entry.style.display = '';
                    entry.innerHTML = entry.getAttribute('data-original');
                    return;
                }

                if (content.includes(term)) {

                    entry.style.display = '';

                    const regex = new RegExp(`(${term})`, 'gi');
                    entry.innerHTML = entry.getAttribute('data-original')
                        .replace(regex, '<span class="highlight">$1</span>');

                } else {
                    entry.style.display = 'none';
                }

            });

        }, 100);

    });
}

document.querySelectorAll('.panel').forEach(setupFastSearch);
</script>


<style>
.call-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.72);
    z-index: 2000;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.call-modal {
    background: #ffffff;
    color: #172033;
    width: 100%;
    max-width: 520px;
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 14px;
    padding: 25px;
    box-shadow: 0 15px 45px rgba(0,0,0,0.4);
}

.call-modal h2 {
    margin: 0 0 8px;
    color: #172033;
}

.call-modal .modal-description {
    color: #64748b;
    font-size: 13px;
    margin-bottom: 20px;
}

.call-form-group {
    margin-bottom: 15px;
}

.call-form-group label {
    display: block;
    font-weight: 700;
    font-size: 13px;
    margin-bottom: 6px;
}

.call-form-group input:not([type="radio"]) {
    width: 100%;
    box-sizing: border-box;
    padding: 11px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 14px;
}

.call-ring-options {
    display: flex;
    gap: 25px;
    padding: 8px 0;
}

.call-ring-options label {
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 7px;
}

.call-modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 22px;
}

.call-modal-actions button {
    border: none;
    padding: 11px 18px;
    border-radius: 7px;
    font-weight: 700;
    cursor: pointer;
}

.call-cancel {
    background: #e2e8f0;
    color: #172033;
}

.call-save {
    background: #087443;
    color: white;
}

.call-save:disabled {
    opacity: 0.6;
    cursor: wait;
}

.call-message {
    display: none;
    padding: 11px;
    margin-top: 15px;
    border-radius: 7px;
    font-size: 13px;
}

.call-message.success {
    display: block;
    background: #dcfce7;
    color: #166534;
}

.call-message.error {
    display: block;
    background: #fee2e2;
    color: #991b1b;
}

.call-recording-note {
    background: #f1f5f9;
    padding: 10px;
    border-radius: 7px;
    color: #475569;
    font-size: 12px;
}
</style>

<div class="call-modal-overlay" id="callModalOverlay">
    <div class="call-modal" role="dialog" aria-modal="true"
         aria-labelledby="callModalTitle">

        <h2 id="callModalTitle">☎ External Call Register</h2>

        <div class="modal-description">
            Record details of an outgoing external call.
        </div>

        <form id="callRegisterForm">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <div class="call-form-group">
                <label for="requesting_extension">Extension that requested the call *</label>
                <input type="text" id="requesting_extension"
                       name="requesting_extension" maxlength="20"
                       placeholder="e.g. 1201" required>
            </div>

            <div class="call-form-group">
                <label for="caller_name">Name of caller on the extension *</label>
                <input type="text" id="caller_name" name="caller_name"
                       maxlength="150" placeholder="Enter caller's name" required>
            </div>

            <div class="call-form-group">
                <label for="recipient_name">Person being called *</label>
                <input type="text" id="recipient_name" name="recipient_name"
                       maxlength="150" placeholder="Enter recipient's name" required>
            </div>

            <div class="call-form-group">
                <label>Did the external number ring? *</label>

                <div class="call-ring-options">
                    <label>
                        <input type="radio" name="did_ring" value="yes" required>
                        Yes
                    </label>

                    <label>
                        <input type="radio" name="did_ring" value="no" required>
                        No
                    </label>
                </div>
            </div>

            <div class="call-form-group">
                <label for="number_called">External number called *</label>
                <input type="tel" id="number_called" name="number_called"
                       maxlength="30" placeholder="Enter telephone number" required>
            </div>

            <div class="call-recording-note">
                Date, time and operator identity will be recorded automatically
                when the call record is submitted.
            </div>

            <div id="callRegisterMessage" class="call-message"
                 role="status" aria-live="polite"></div>

            <div class="call-modal-actions">
                <button type="button" class="call-cancel"
                        id="closeCallRegister">Cancel</button>

                <button type="submit" class="call-save" id="saveCallRegister">
                    Save Call Record
                </button>
            </div>

        </form>
    </div>
</div>

<script>
(function () {
    const openButton = document.getElementById('openCallRegister');
    const closeButton = document.getElementById('closeCallRegister');
    const overlay = document.getElementById('callModalOverlay');
    const form = document.getElementById('callRegisterForm');
    const saveButton = document.getElementById('saveCallRegister');
    const message = document.getElementById('callRegisterMessage');

    function openModal() {
        overlay.style.display = 'flex';
        message.className = 'call-message';
        message.textContent = '';
        document.getElementById('requesting_extension').focus();
    }

    function closeModal() {
        overlay.style.display = 'none';
    }

    openButton.addEventListener('click', openModal);
    closeButton.addEventListener('click', closeModal);

    overlay.addEventListener('click', function (event) {
        if (event.target === overlay) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && overlay.style.display === 'flex') {
            closeModal();
        }
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!form.reportValidity()) {
            return;
        }

        saveButton.disabled = true;
        saveButton.textContent = 'Saving...';
        message.className = 'call-message';
        message.textContent = '';

        try {
            const response = await fetch('/call_register_save.php', {
                method: 'POST',
                body: new FormData(form)
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to save call record.');
            }

            message.className = 'call-message success';
            message.textContent = result.message + ' Reference: ' + result.reference;

            form.reset();

            setTimeout(function () {
                closeModal();
                message.className = 'call-message';
                message.textContent = '';
            }, 1800);

        } catch (error) {
            message.className = 'call-message error';
            message.textContent = error.message;
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = 'Save Call Record';
        }
    });
})();
</script>


</body>
</html>

