<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name, username, password_hash, role, status FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid username or password.';
        } elseif ($user['status'] !== 'active') {
            $error = 'This account is inactive. Contact an administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'full_name' => $user['full_name'],
                'username' => $user['username'],
                'role' => $user['role'],
            ];
            audit_log($pdo, (int) $user['id'], 'login', 'user', (int) $user['id'], 'User logged in');
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — Department Online Quiz System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body style="display:grid;place-items:center;padding:24px;min-height:100vh">
    <div class="formbox" style="width:100%;max-width:440px">
        <div class="brand" style="padding:0 0 18px">
            <div class="logo">DQ</div>
            <div>
                <b>Department Quiz Portal</b>
                <small>PHP + MySQL | Department LAN</small>
            </div>
        </div>
        <h3>Sign in</h3>
        <p>Enter your department account credentials to continue.</p>
        <?php if ($error !== ''): ?>
            <div class="notice error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label>Username <span class="req">*</span>
                <input name="username" required autofocus placeholder="e.g., student1" value="<?= e($_POST['username'] ?? '') ?>">
            </label>
            <label>Password <span class="req">*</span>
                <input name="password" type="password" required placeholder="Enter password">
            </label>
            <button type="submit" class="primary" style="width:100%;margin-top:8px">Sign in →</button>
        </form>
        <div class="review" style="margin-top:18px;font-size:12px;color:var(--muted)">
            <b>Default XAMPP demo accounts:</b><br>
            Admin: <code>admin</code> / <code>Admin@123</code><br>
            Teacher: <code>teacher1</code> / <code>Teacher@123</code><br>
            Student: <code>student1</code> / <code>Student@123</code>
        </div>
    </div>
</body>
</html>
