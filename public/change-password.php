<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/audit.php';

requireLogin();

$error = '';
$success = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $error = 'Invalid request. Please refresh and try again.';
    } else {

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        try {
            $stmt = $pdo->prepare("
                SELECT id, username, role, password_hash
                FROM users
                WHERE id = ? AND status = 'active'
            ");

            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
                throw new RuntimeException('Current password is incorrect.');
            }

            if (strlen($newPassword) < 12 || strlen($newPassword) > 4096) {
                throw new RuntimeException('New password must contain between 12 and 4096 characters.');
            }

            if ($newPassword !== $confirmPassword) {
                throw new RuntimeException('New passwords do not match.');
            }

            if (password_verify($newPassword, $user['password_hash'])) {
                throw new RuntimeException('New password must be different from the current password.');
            }

            $hash = password_hash($newPassword, PASSWORD_DEFAULT);

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE users
                SET password_hash = ?, must_change_password = 0
                WHERE id = ?
            ");

            $stmt->execute([$hash, $user['id']]);

            logUserAction(
                $pdo,
                'PASSWORD_CHANGED',
                (int)$user['id'],
                $user['username'],
                'User successfully changed their password.'
            );

            $pdo->commit();

            $_SESSION['must_change_password'] = 0;
            session_regenerate_id(true);

            unset($_SESSION['csrf_token']);

            if ($user['role'] === 'admin') {
                header('Location: /admin/index.php');
            } elseif ($user['role'] === 'manager') {
                header('Location: /manager/index.php');
            } else {
                unset(
                    $_SESSION['facility_id'],
                    $_SESSION['facility_name'],
                    $_SESSION['duty_session_id']
                );
                header('Location: /select-facility.php');
            }

            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e instanceof PDOException
                ? 'Unable to change password. Please try again.'
                : $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password – Aga Khan Hospital Kisumu</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body class="login-page">

<div class="login-card">

    <h2>Change Your Password</h2>

    <p class="login-subtitle">
        Your administrator has reset your password.
        Please choose a new password to continue.
    </p>

    <?php if ($error): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <input
            type="password"
            name="current_password"
            placeholder="Temporary / Current Password"
            autocomplete="current-password"
            required
        >

        <input
            type="password"
            name="new_password"
            placeholder="New Password (minimum 12 characters)"
            minlength="12"
            maxlength="4096"
            autocomplete="new-password"
            required
        >

        <input
            type="password"
            name="confirm_password"
            placeholder="Confirm New Password"
            minlength="12"
            maxlength="4096"
            autocomplete="new-password"
            required
        >

        <button type="submit">Change Password</button>

    </form>

</div>

</body>
</html>
