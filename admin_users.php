<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role(['admin']);

// Create user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_user') {
    verify_csrf();
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $role = in_array($_POST['role'] ?? '', ['admin', 'teacher', 'student'], true) ? $_POST['role'] : 'student';

    if ($fullName === '' || $username === '' || strlen($password) < 6) {
        flash_set('error', 'Full name, username, and a password of at least 6 characters are required.');
        header('Location: admin_users.php');
        exit;
    }

    $dup = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $dup->execute([$username]);
    if ($dup->fetch()) {
        flash_set('error', 'Username "' . $username . '" is already taken.');
        header('Location: admin_users.php');
        exit;
    }

    $ins = $pdo->prepare(
        'INSERT INTO users (full_name, username, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([$fullName, $username, $email ?: null, password_hash($password, PASSWORD_DEFAULT), $role, 'active']);
    $newUid = (int) $pdo->lastInsertId();
    audit_log($pdo, $user['id'], 'create_user', 'user', $newUid, $fullName . ' (' . $role . ')');
    flash_set('success', 'User "' . $username . '" created as ' . $role . '.');
    header('Location: admin_users.php');
    exit;
}

// Toggle active/inactive
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    verify_csrf();
    $uid = (int) ($_POST['user_id'] ?? 0);
    $check = $pdo->prepare('SELECT id, full_name, status FROM users WHERE id = ? LIMIT 1');
    $check->execute([$uid]);
    $row = $check->fetch();
    if ($row && $uid !== $user['id']) {
        $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newStatus, $uid]);
        audit_log($pdo, $user['id'], 'toggle_user_status', 'user', $uid, $row['full_name'] . ' → ' . $newStatus);
        flash_set('success', '"' . $row['full_name'] . '" is now ' . $newStatus . '.');
    }
    header('Location: admin_users.php');
    exit;
}

// Reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_password') {
    verify_csrf();
    $uid = (int) ($_POST['user_id'] ?? 0);
    $newPw = (string) ($_POST['new_password'] ?? '');
    if (strlen($newPw) < 6) {
        flash_set('error', 'New password must be at least 6 characters.');
        header('Location: admin_users.php');
        exit;
    }
    $check = $pdo->prepare('SELECT id, full_name FROM users WHERE id = ? LIMIT 1');
    $check->execute([$uid]);
    $row = $check->fetch();
    if ($row) {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($newPw, PASSWORD_DEFAULT), $uid]);
        audit_log($pdo, $user['id'], 'reset_password', 'user', $uid, $row['full_name']);
        flash_set('success', 'Password reset for "' . $row['full_name'] . '".');
    }
    header('Location: admin_users.php');
    exit;
}

$users = $pdo->query('SELECT id, full_name, username, email, role, status, created_at FROM users ORDER BY id ASC')->fetchAll();

$recentLogs = $pdo->query(
    "SELECT al.action, al.entity_type, al.entity_id, al.details, al.created_at, u.full_name AS actor_name
     FROM audit_logs al
     LEFT JOIN users u ON u.id = al.actor_user_id
     ORDER BY al.id DESC
     LIMIT 20"
)->fetchAll();

render_header('Users & Audit', 'admin_users', $user);
?>
<section class="view">
    <div class="formbox" style="margin-bottom:24px">
        <h3>Create a department account</h3>
        <p>Admin-only: assign student, teacher, or admin roles.</p>
        <form method="post" action="admin_users.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create_user">
            <div class="options">
                <label>Full name <span class="req">*</span>
                    <input name="full_name" required placeholder="e.g., Amina Rahman">
                </label>
                <label>Username <span class="req">*</span>
                    <input name="username" required placeholder="e.g., student2">
                </label>
            </div>
            <div class="options">
                <label>Email
                    <input name="email" type="email" placeholder="optional@department.local">
                </label>
                <label>Password <span class="req">*</span>
                    <input name="password" type="password" required minlength="6" placeholder="Min 6 characters">
                </label>
            </div>
            <label>Role
                <select name="role">
                    <option value="student">Student</option>
                    <option value="teacher">Teacher</option>
                    <option value="admin">Admin</option>
                </select>
            </label>
            <button type="submit" class="primary" style="margin-top:8px">Create account</button>
        </form>
    </div>

    <div class="heading">
        <div>
            <h3>All users (<?= count($users) ?>)</h3>
            <p>Activate, deactivate, or reset passwords.</p>
        </div>
    </div>

    <?php foreach ($users as $u): ?>
        <div class="result">
            <div>
                <b><?= e($u['full_name']) ?></b>
                <span class="tag"><?= e(strtoupper($u['role'])) ?></span>
                <span class="<?= $u['status'] === 'active' ? 'badge-active' : 'badge-inactive' ?>">
                    <?= e(strtoupper($u['status'])) ?>
                </span>
                <p>@<?= e($u['username']) ?><?= $u['email'] ? ' · ' . e($u['email']) : '' ?> · Joined <?= e($u['created_at']) ?></p>
            </div>
            <div class="btn-group">
                <?php if ((int) $u['id'] !== $user['id']): ?>
                    <form method="post" action="admin_users.php" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                        <button type="submit" class="secondary"><?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                    <form method="post" action="admin_users.php" style="display:inline"
                          onsubmit="var pw=prompt('New password for <?= e($u['username']) ?> (min 6 chars):');if(!pw||pw.length<6){alert('Cancelled or too short.');return false;}this.querySelector('[name=new_password]').value=pw;">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="reset_password">
                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                        <input type="hidden" name="new_password" value="">
                        <button type="submit" class="secondary">Reset password</button>
                    </form>
                <?php else: ?>
                    <span style="color:var(--muted);font-size:12px">Current user</span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="heading" style="margin-top:32px">
        <div>
            <h3>Audit log (last 20 actions)</h3>
            <p>Recorded administrative and login events.</p>
        </div>
    </div>

    <?php if (!$recentLogs): ?>
        <div class="empty">No audit entries yet.</div>
    <?php else: ?>
        <?php foreach ($recentLogs as $log): ?>
            <div class="result">
                <div>
                    <b><?= e($log['action']) ?></b> on <?= e($log['entity_type']) ?> #<?= (int) $log['entity_id'] ?>
                    <p><?= e($log['details'] ?: '') ?> · by <?= e($log['actor_name'] ?: 'System') ?> · <?= e($log['created_at']) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
