<?php
require __DIR__ . '/../includes/db.php';
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    $allowedRoles = ['admin', 'switchboard', 'manager'];

    if (!in_array($role, $allowedRoles, true)) {
        $error = 'Please select a valid access role.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT * FROM users
             WHERE username = ? AND role = ?"
        );

        $stmt->execute([$username, $role]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {

            if (($user['status'] ?? '') !== 'active') {
                $error = 'Your account has been disabled. Please contact the System Administrator for assistance.';
            } else {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['must_change_password'] = (int)$user['must_change_password'];

            // Require a password change before normal application access.
            if ($_SESSION['must_change_password'] === 1) {
                header('Location: /change-password.php');
                exit;
            }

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
            }
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login – Aga Khan Hospital Kisumu</title>
    <link rel="icon" type="image/x-icon" href="/assets/images/favicon.ico">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body class="login-page">

<div class="login-card">

    <h2>Hospital Phone Directory System</h2>
    <p class="login-subtitle">Secure system access</p>

    <?php if ($error): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="post">

        <input
            name="username"
            placeholder="Username"
            autocomplete="username"
            required
        >

        <input
            name="password"
            type="password"
            placeholder="Password"
            autocomplete="current-password"
            required
        >

        <select name="role" required>
            <option value="" selected disabled>Select access role</option>
            <option value="admin">Administrator</option>
            <option value="switchboard">Switchboard Operator</option>
            <option value="manager">Manager</option>
        </select>

        <button type="submit">Login</button>

    </form>

</div>

</body>
</html>
