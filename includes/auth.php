<?php
session_start();

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }

    // Force password change when required.
    if (
        !empty($_SESSION['must_change_password']) &&
        basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'change-password.php'
    ) {
        header('Location: /change-password.php');
        exit;
    }
}

function requireRole(string $role) {
    requireLogin();

    if (($_SESSION['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('Access denied');
    }
}
