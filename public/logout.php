<?php

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/db.php';

// Close the operator's active duty session, if one exists.
if (
    isset($_SESSION['user_id']) &&
    ($_SESSION['role'] ?? '') === 'switchboard' &&
    !empty($_SESSION['duty_session_id'])
) {
    try {
        $stmt = $pdo->prepare("
            UPDATE operator_duty_sessions
            SET ended_at = NOW(),
                end_ip = ?
            WHERE id = ?
              AND operator_id = ?
              AND ended_at IS NULL
        ");

        $stmt->execute([
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SESSION['duty_session_id'],
            $_SESSION['user_id']
        ]);

    } catch (PDOException $e) {
        error_log('Duty session closure failed during logout: ' . $e->getMessage());
    }
}

// Destroy the authenticated PHP session.
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: /login.php');
exit;
