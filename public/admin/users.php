
<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';
require __DIR__ . '/../../includes/audit.php';

requireRole('admin');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];
$currentUserId = (int) $_SESSION['user_id'];

$roles = [
    'admin',
    'switchboard',
    'manager'
];

$message = '';
$messageType = 'success';

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function validRole($role, $roles): bool {
    return in_array($role, $roles, true);
}

function activeAdminCount(PDO $pdo): int {
    return (int)$pdo->query("
        SELECT COUNT(*)
        FROM users
        WHERE role = 'admin'
        AND status = 'active'
    ")->fetchColumn();
}

function setMessage(&$message, &$messageType, $text, $type = 'success'): void {
    $message = $text;
    $messageType = $type;
}

// ========================================
// HANDLE ADMINISTRATIVE ACTIONS
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($csrfToken, $_POST['csrf_token'])
        ) {
            throw new RuntimeException('Security validation failed. Refresh the page and try again.');
        }

        $action = $_POST['action'] ?? '';

        // ====================================
        // CREATE USER
        // ====================================

        if ($action === 'create') {

            $fullName = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? '';

            if (!$fullName || !$username || !$password || !$role) {
                throw new RuntimeException('All fields are required.');
            }

            if (!validRole($role, $roles)) {
                throw new RuntimeException('Invalid user role.');
            }

            if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
                throw new RuntimeException('Username must be 3–50 characters and contain only letters, numbers, dots, underscores or hyphens.');
            }

            if (strlen($password) < 12) {
                throw new RuntimeException('Password must contain at least 12 characters.');
            }

            if (strlen($password) > 4096) {
                throw new RuntimeException('Password is too long.');
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO users
                (full_name, username, password_hash, role)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $fullName,
                $username,
                $hash,
                $role
            ]);

            $newUserId = (int)$pdo->lastInsertId();

            logUserAction(
                $pdo,
                'USER_CREATED',
                $newUserId,
                $username,
                'New account created with role: ' . $role
            );

            $pdo->commit();

            setMessage($message, $messageType, 'User created successfully.');
        }

        // ====================================
        // EDIT USER
        // ====================================

        elseif ($action === 'edit') {

            $id = (int)($_POST['user_id'] ?? 0);
            $fullName = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $role = $_POST['role'] ?? '';

            if ($id <= 0 || !$fullName || !$username) {
                throw new RuntimeException('Please provide all required user details.');
            }

            if (!validRole($role, $roles)) {
                throw new RuntimeException('Invalid user role.');
            }

            if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
                throw new RuntimeException('Invalid username format.');
            }

            $pdo->beginTransaction();

            // Serialize user-management changes to protect administrator count.
            $pdo->query("
                SELECT id FROM users
                ORDER BY id
                FOR UPDATE
            ")->fetchAll();

            $stmt = $pdo->prepare("
                SELECT id, username, role, status
                FROM users
                WHERE id = ?
            ");
            $stmt->execute([$id]);
            $target = $stmt->fetch();

            if (!$target) {
                throw new RuntimeException('User account not found.');
            }

            if ($id === $currentUserId && $role !== $target['role']) {
                throw new RuntimeException('You cannot change your own administrator role.');
            }

            if (
                $target['role'] === 'admin' &&
                $target['status'] === 'active' &&
                $role !== 'admin' &&
                activeAdminCount($pdo) <= 1
            ) {
                throw new RuntimeException('Cannot demote the last active administrator.');
            }

            $stmt = $pdo->prepare("
                UPDATE users
                SET full_name = ?, username = ?, role = ?
                WHERE id = ?
            ");
            $stmt->execute([$fullName, $username, $role, $id]);

            logUserAction(
                $pdo,
                'USER_UPDATED',
                $id,
                $username,
                'User details or assigned role updated.'
            );

            $pdo->commit();

            if ($id === $currentUserId) {
                $_SESSION['username'] = $username;
            }

            setMessage($message, $messageType, 'User details updated successfully.');
        }

        elseif ($action === 'toggle_status') {

            $id = (int)($_POST['user_id'] ?? 0);

            if ($id <= 0) {
                throw new RuntimeException('Invalid user account.');
            }

            if ($id === $currentUserId) {
                throw new RuntimeException('You cannot disable your own account.');
            }

            $pdo->beginTransaction();

            // Serialize user-management changes to protect administrator count.
            $pdo->query("
                SELECT id FROM users
                ORDER BY id
                FOR UPDATE
            ")->fetchAll();

            $stmt = $pdo->prepare("
                SELECT id, username, role, status
                FROM users
                WHERE id = ?
            ");
            $stmt->execute([$id]);
            $target = $stmt->fetch();

            if (!$target) {
                throw new RuntimeException('User account not found.');
            }

            $newStatus = $target['status'] === 'active'
                ? 'disabled'
                : 'active';

            if (
                $newStatus === 'disabled' &&
                $target['role'] === 'admin' &&
                activeAdminCount($pdo) <= 1
            ) {
                throw new RuntimeException('Cannot disable the last active administrator.');
            }

            $stmt = $pdo->prepare("
                UPDATE users
                SET status = ?
                WHERE id = ?
            ");
            $stmt->execute([$newStatus, $id]);

            logUserAction(
                $pdo,
                $newStatus === 'active' ? 'USER_ENABLED' : 'USER_DISABLED',
                $id,
                $target['username'],
                'Account status changed to ' . $newStatus
            );

            $pdo->commit();

            setMessage(
                $message,
                $messageType,
                'Account successfully ' . $newStatus . '.'
            );
        }

        // ====================================
        // RESET USER PASSWORD
        // ====================================

        elseif ($action === 'reset_password') {

            $id = (int)($_POST['user_id'] ?? 0);
            $password = $_POST['new_password'] ?? '';

            if ($id <= 0) {
                throw new RuntimeException('Invalid user account.');
            }

            if ($id === $currentUserId) {
                throw new RuntimeException('Use your own password-change procedure to change your password.');
            }

            if (strlen($password) < 12 || strlen($password) > 4096) {
                throw new RuntimeException('New password must contain between 12 and 4096 characters.');
            }

            $stmt = $pdo->prepare("
                SELECT id, username
                FROM users
                WHERE id = ?
            ");

            $stmt->execute([$id]);
            $target = $stmt->fetch();

            if (!$target) {
                throw new RuntimeException('User account not found.');
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE users
                SET password_hash = ?, must_change_password = 1
                WHERE id = ?
            ");

            $stmt->execute([$hash, $id]);

            logUserAction(
                $pdo,
                'PASSWORD_RESET',
                $id,
                $target['username'],
                'Administrator reset the account password.'
            );

            $pdo->commit();

            setMessage($message, $messageType, 'Password reset successfully.');
        }

        else {
            throw new RuntimeException('Invalid administrative action.');
        }

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($e instanceof PDOException && $e->getCode() === '23000') {
            setMessage($message, $messageType, 'That username is already in use.', 'error');
        } else {
            setMessage($message, $messageType, $e->getMessage(), 'error');
        }
    }
}

// ========================================
// FETCH USERS
// ========================================

$stmt = $pdo->query("
    SELECT id, full_name, username, role, status, created_at
    FROM users
    ORDER BY created_at DESC
");

$users = $stmt->fetchAll();

$totalUsers = count($users);
$activeUsers = count(array_filter($users, fn($u) => $u['status'] === 'active'));
$disabledUsers = count(array_filter($users, fn($u) => $u['status'] === 'disabled'));


// ========================================
// FETCH USER SELECTED FOR EDITING
// ========================================

$editUser = null;
$resetUser = null;

$editId = (int)($_GET['edit'] ?? 0);
$resetId = (int)($_GET['reset'] ?? 0);

if ($editId > 0) {
    $stmt = $pdo->prepare("
        SELECT id, full_name, username, role
        FROM users
        WHERE id = ?
    ");
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch();
}

if ($resetId > 0) {
    $stmt = $pdo->prepare("
        SELECT id, full_name, username
        FROM users
        WHERE id = ?
    ");
    $stmt->execute([$resetId]);
    $resetUser = $stmt->fetch();

    if ($resetId === $currentUserId) {
        $resetUser = null;
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>User Management – Aga Khan Hospital Kisumu</title>
    <link rel="icon" href="/assets/images/favicon.ico">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>

<a href="index.php" class="logout-btn">← Back</a>

<div class="admin-center">
<div class="glass">

    <h2>User Management</h2>

    <?php if ($message): ?>
        <p class="<?= $messageType ?>">
            <?= h($message) ?>
        </p>
    <?php endif; ?>

    <!-- CREATE USER -->

    <h3>Create New User</h3>

    <form method="POST" class="admin-form">

        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
        <input type="hidden" name="action" value="create">

        <input
            type="text"
            name="full_name"
            placeholder="Full Name"
            maxlength="150"
            required
        >

        <input
            type="text"
            name="username"
            placeholder="Username"
            maxlength="50"
            pattern="[a-zA-Z0-9._-]{3,50}"
            required
        >

        <input
            type="password"
            name="password"
            placeholder="Initial Password (minimum 12 characters)"
            minlength="12"
            maxlength="4096"
            autocomplete="new-password"
            required
        >

        <select name="role" required>
    <option value="admin">Administrator</option>
    <option value="switchboard">Switchboard Operator</option>
    <option value="manager">Manager</option>
	</select>

        <button type="submit" class="glass-btn">
            Create User
        </button>

    </form>

    <hr style="margin:30px 0;">

    <!-- EDIT USER -->

    <?php if ($editUser): ?>

        <h3>Edit User: <?= h($editUser['full_name']) ?></h3>

        <form method="POST" class="admin-form">

            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="user_id" value="<?= (int)$editUser['id'] ?>">

            <input
                type="text"
                name="full_name"
                value="<?= h($editUser['full_name']) ?>"
                maxlength="150"
                required
            >

            <input
                type="text"
                name="username"
                value="<?= h($editUser['username']) ?>"
                maxlength="50"
                required
            >

            <select name="role" required>
                <option value="admin" <?= $editUser['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                <option value="switchboard" <?= $editUser['role'] === 'switchboard' ? 'selected' : '' ?>>Switchboard Operator</option>
                <option value="manager" <?= $editUser['role'] === 'manager' ? 'selected' : '' ?>>Manager</option>
            </select>

            <button type="submit" class="glass-btn">
                Save Changes
            </button>

            <a href="users.php">Cancel</a>

        </form>

        <hr style="margin:30px 0;">

    <?php endif; ?>

    <!-- PASSWORD RESET -->

    <?php if ($resetUser): ?>

        <h3>Reset Password: <?= h($resetUser['full_name']) ?></h3>

        <form method="POST" class="admin-form">

            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="user_id" value="<?= (int)$resetUser['id'] ?>">

            <input
                type="password"
                name="new_password"
                placeholder="New Password (minimum 12 characters)"
                minlength="12"
                maxlength="4096"
                autocomplete="new-password"
                required
            >

            <button type="submit" class="glass-btn">
                Reset Password
            </button>

            <a href="users.php">Cancel</a>

        </form>

        <hr style="margin:30px 0;">

    <?php endif; ?>

    <!-- EXISTING USERS -->

    <h3>Existing Users (<?= count($users) ?>)</h3>

    <!-- USER ACCOUNT SUMMARY -->

    <div class="user-summary">

        <div class="summary-card total-card">
            <span class="summary-icon">👥</span>
            <div>
                <strong><?= $totalUsers ?></strong>
                <span>Total Users</span>
            </div>
        </div>

        <div class="summary-card active-card">
            <span class="summary-icon">✓</span>
            <div>
                <strong><?= $activeUsers ?></strong>
                <span>Active Accounts</span>
            </div>
        </div>

        <div class="summary-card disabled-card">
            <span class="summary-icon">⊗</span>
            <div>
                <strong><?= $disabledUsers ?></strong>
                <span>Disabled Accounts</span>
            </div>
        </div>

    </div>

    <!-- USER SEARCH AND ROLE FILTER -->

    <div class="user-filter-bar">

        <input
            type="text"
            id="userSearch"
            placeholder="Search by name or username..."
            autocomplete="off"
        >

        <select id="roleFilter">
            <option value="">All Roles</option>
            <option value="admin">Administrators</option>
            <option value="switchboard">Switchboard Operators</option>
            <option value="manager">Managers</option>
        </select>

    </div>

    <div style="overflow-x:auto;">

    <table class="admin-table">

        <thead>
            <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Role</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php foreach ($users as $user): ?>

            <tr>

                <td><?= h($user['full_name']) ?></td>

                <td><?= h($user['username']) ?></td>

                <td><?= h(ucfirst($user['role'])) ?></td>

                <td>
                    <span class="status-badge <?= $user['status'] === 'active' ? 'status-active' : 'status-disabled' ?>">
                        <?= h(ucfirst($user['status'])) ?>
                    </span>
                </td>

                <td><?= h($user['created_at']) ?></td>

                <td class="user-actions">

                    <a class="action-btn edit-btn"
                       href="users.php?edit=<?= (int)$user['id'] ?>">
                        Edit
                    </a>

                    <?php if ((int)$user['id'] !== $currentUserId): ?>

                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">

                            <button type="submit"
                                    class="action-btn <?= $user['status'] === 'active' ? 'disable-btn' : 'enable-btn' ?>">
                                <?= $user['status'] === 'active' ? 'Disable' : 'Enable' ?>
                            </button>
                        </form>

                        <a class="action-btn reset-btn"
                           href="users.php?reset=<?= (int)$user['id'] ?>">
                            Reset Password
                        </a>

                    <?php else: ?>
                        <span class="current-account">Current Account</span>
                    <?php endif; ?>

                </td>

            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

    </div>

</div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('userSearch');
    const roleFilter = document.getElementById('roleFilter');

    const rows = document.querySelectorAll('.admin-table tbody tr');

    function filterUsers() {

        const search = searchInput.value.toLowerCase().trim();
        const selectedRole = roleFilter.value.toLowerCase();

        rows.forEach(function (row) {

            const name = row.cells[0].textContent.toLowerCase();
            const username = row.cells[1].textContent.toLowerCase();
            const role = row.cells[2].textContent.toLowerCase();

            const matchesSearch =
                name.includes(search) || username.includes(search);

            const matchesRole =
                !selectedRole || role.includes(selectedRole);

            row.style.display =
                matchesSearch && matchesRole ? '' : 'none';
        });
    }

    searchInput.addEventListener('input', filterUsers);
    roleFilter.addEventListener('change', filterUsers);

});
</script>
\n</body>
</html>

