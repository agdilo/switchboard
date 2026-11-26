<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/db.php';

requireLogin();

if (($_SESSION['role'] ?? '') !== 'switchboard') {
    http_response_code(403);
    exit('Access denied');
}

$error = '';

if (empty($_SESSION['facility_csrf_token'])) {
    $_SESSION['facility_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $facilityId = filter_input(INPUT_POST, 'facility_id', FILTER_VALIDATE_INT);

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['facility_csrf_token'], $token)
    ) {
        $error = 'Your request could not be verified. Please try again.';
    } elseif (!$facilityId || $facilityId < 1) {
        $error = 'Please select a valid duty station.';
    } else {
        try {
            $pdo->beginTransaction();

            // Confirm that the selected facility is active.
            $facilityStmt = $pdo->prepare(
                "SELECT id, facility_code, facility_name
                 FROM facilities
                 WHERE id = ? AND status = 'active'
                 LIMIT 1
                 FOR UPDATE"
            );

            $facilityStmt->execute([$facilityId]);
            $facility = $facilityStmt->fetch();

            if (!$facility) {
                throw new RuntimeException('The selected facility is unavailable.');
            }

            // Close any previous active duty session for this operator.
            $closeStmt = $pdo->prepare(
                "UPDATE operator_duty_sessions
                 SET ended_at = NOW(), end_ip = ?
                 WHERE operator_id = ? AND ended_at IS NULL"
            );

            $closeStmt->execute([
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SESSION['user_id']
            ]);

            // Create the new duty session.
            $insertStmt = $pdo->prepare(
                "INSERT INTO operator_duty_sessions
                    (operator_id, facility_id, start_ip)
                 VALUES (?, ?, ?)"
            );

            $insertStmt->execute([
                $_SESSION['user_id'],
                $facility['id'],
                $_SERVER['REMOTE_ADDR'] ?? null
            ]);

            $dutySessionId = (int) $pdo->lastInsertId();

            $pdo->commit();

            // Store server-validated duty information in the session.
            session_regenerate_id(true);

            $_SESSION['facility_id'] = (int) $facility['id'];
            $_SESSION['facility_name'] = $facility['facility_name'];
            $_SESSION['duty_session_id'] = $dutySessionId;

            unset($_SESSION['facility_csrf_token']);

            header('Location: /switchboard.php');
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Duty station selection failed: ' . $e->getMessage());
            $error = 'Unable to start your duty session. Please try again.';
        }
    }
}

// Load currently active facilities.
$stmt = $pdo->query(
    "SELECT id, facility_code, facility_name
     FROM facilities
     WHERE status = 'active'
     ORDER BY facility_name"
);

$facilities = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Duty Station | Hospital Phone Directory</title>
    <link rel="stylesheet" href="/assets/css/style.css">

    <style>
        .facility-selection {
            max-width: 520px;
            margin: 70px auto;
            padding: 30px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.10);
        }

        .facility-selection h2 {
            margin-top: 0;
        }

        .facility-selection select {
            width: 100%;
            padding: 13px;
            margin: 16px 0;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-size: 15px;
        }

        .facility-selection button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 7px;
            background: #0755a5;
            color: white;
            font-size: 15px;
            cursor: pointer;
        }

        .facility-selection button:hover {
            background: #063f7c;
        }

        .facility-error {
            color: #b42318;
            background: #fef3f2;
            padding: 10px;
            border-radius: 6px;
        }

        .facility-user {
            color: #555;
            margin-bottom: 22px;
        }
    </style>
</head>

<body class="login-page">

<div class="facility-selection">

    <h2>Select Your Duty Station</h2>

    <p class="facility-user">
        Signed in as:
        <strong>
            <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>
        </strong>
    </p>

    <p>
        Select the hospital or facility where you are currently operating
        the switchboard.
    </p>

    <?php if ($error): ?>
        <p class="facility-error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <?php if (empty($facilities)): ?>
        <p>No active facilities are currently available. Contact the administrator.</p>
    <?php else: ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['facility_csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <select name="facility_id" required>
                <option value="">Choose duty station</option>

                <?php foreach ($facilities as $facility): ?>
                    <option value="<?= (int) $facility['id'] ?>">
                        <?= htmlspecialchars(
                            $facility['facility_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <button type="submit">Start Duty Session</button>

        </form>

    <?php endif; ?>

    <p style="margin-top: 20px; text-align: center;">
        <a href="/logout.php">Logout</a>
    </p>

</div>

</body>
</html>
