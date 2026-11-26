<?php

// Existing company audit functionality
function logCompanyAction($pdo, $action, $companyId) {

    if (!isset($_SESSION['user_id'])) {
        return;
    }

    $stmt = $pdo->prepare("
        INSERT INTO company_audit_log
        (user_id, username, action, company_id, ip_address)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $_SESSION['user_id'],
        $_SESSION['username'],
        $action,
        $companyId,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
}


// New user management audit functionality
function logUserAction(
    PDO $pdo,
    string $action,
    ?int $targetUserId = null,
    ?string $targetUsername = null,
    ?string $details = null
) {

    if (!isset($_SESSION['user_id'])) {
        return;
    }

    $stmt = $pdo->prepare("
        INSERT INTO user_audit_log (
            actor_user_id,
            actor_username,
            target_user_id,
            target_username,
            action,
            details,
            ip_address
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $_SESSION['user_id'],
        $_SESSION['username'] ?? 'unknown',
        $targetUserId,
        $targetUsername,
        $action,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
}
