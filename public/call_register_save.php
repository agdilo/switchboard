
<?php

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/db.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (($_SESSION['role'] ?? '') !== 'switchboard') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

// Verify CSRF token.
$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($submittedToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Security validation failed. Refresh the page and try again.'
    ]);
    exit;
}

$extension = trim($_POST['requesting_extension'] ?? '');
$caller = trim($_POST['caller_name'] ?? '');
$recipient = trim($_POST['recipient_name'] ?? '');
$didRing = $_POST['did_ring'] ?? '';
$number = trim($_POST['number_called'] ?? '');

if (
    $extension === '' ||
    $caller === '' ||
    $recipient === '' ||
    $number === '' ||
    !in_array($didRing, ['yes', 'no'], true)
) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Please complete all required fields.'
    ]);
    exit;
}

if (
    strlen($extension) > 20 ||
    mb_strlen($caller) > 150 ||
    mb_strlen($recipient) > 150 ||
    strlen($number) > 30
) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'One or more fields exceed the allowed length.'
    ]);
    exit;
}

try {
    $pdo->beginTransaction();

    // Verify and lock the operator's active duty session.
    $dutyStmt = $pdo->prepare("
        SELECT ds.id, ds.facility_id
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
        FOR UPDATE
    ");

    $dutyStmt->execute([
        $_SESSION['duty_session_id'] ?? 0,
        $_SESSION['user_id']
    ]);

    $duty = $dutyStmt->fetch();

    if (!$duty) {
        $pdo->rollBack();

        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Your duty session is no longer active. Please select your duty station again.'
        ]);
        exit;
    }

    // Facility and duty session are obtained exclusively from the database.
    $stmt = $pdo->prepare("
        INSERT INTO outgoing_call_register (
            requesting_extension,
            caller_name,
            recipient_name,
            did_ring,
            number_called,
            operator_id,
            facility_id,
            duty_session_id
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $extension,
        $caller,
        $recipient,
        $didRing,
        $number,
        $_SESSION['user_id'],
        $duty['facility_id'],
        $duty['id']
    ]);

    $id = $pdo->lastInsertId();

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Call record saved successfully.',
        'reference' => 'CALL-' . date('Ymd') . '-' . str_pad($id, 6, '0', STR_PAD_LEFT)
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Call register save failed: ' . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to save call record. Please try again.'
    ]);
}

