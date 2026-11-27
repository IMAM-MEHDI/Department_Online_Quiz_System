<?php
declare(strict_types=1);

function render_header(string $title, string $activeNav, array $user): void
{
    $role = $user['role'];
    $flash = flash_get();
    $navItems = [
        ['href' => 'index.php', 'key' => 'dashboard', 'icon' => '⌂', 'label' => 'Dashboard', 'roles' => ['admin', 'teacher', 'student']],
        ['href' => 'quizzes.php', 'key' => 'quizzes', 'icon' => '▣', 'label' => 'Quiz Catalogue', 'roles' => ['admin', 'teacher', 'student']],
        ['href' => 'result.php', 'key' => 'results', 'icon' => '◷', 'label' => 'My Results', 'roles' => ['student']],
        ['href' => 'manage_quizzes.php', 'key' => 'manage_quizzes', 'icon' => '☰', 'label' => 'Manage Quizzes', 'roles' => ['admin', 'teacher']],
        ['href' => 'admin_users.php', 'key' => 'admin_users', 'icon' => '👥', 'label' => 'Users & Audit', 'roles' => ['admin']],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — Department Online Quiz System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <div class="logo">DQ</div>
            <div>
                <b>Quiz Portal</b>
                <small>Department LAN</small>
            </div>
        </div>
        <nav aria-label="Primary navigation">
            <?php foreach ($navItems as $item): ?>
                <?php if (in_array($role, $item['roles'], true)): ?>
                    <a href="<?= e($item['href']) ?>"
                       class="nav <?= $activeNav === $item['key'] ? 'active' : '' ?>"
                       style="text-decoration:none"
                       title="<?= e($item['label']) ?>">
                        <span class="nav-icon" aria-hidden="true"><?= $item['icon'] ?></span>
                        <span class="nav-label"><?= e($item['label']) ?></span>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidefoot">
            PHP + MySQL System<br>
            <small><a href="logout.php" style="color:var(--purple);font-weight:700;text-decoration:none">Sign out →</a></small>
        </div>
    </aside>

    <main>
        <header>
            <div>
                <small>DEPARTMENT PORTAL</small>
                <h1><?= e($title) ?></h1>
            </div>
            <div class="role-box">
                <span aria-hidden="true">👤</span>
                <span><?= e($user['full_name']) ?></span>
                <span class="tag"><?= e(strtoupper($role)) ?></span>
            </div>
        </header>
        <?php if ($flash): ?>
            <div class="notice <?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="status">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>
    <?php
}

function render_footer(): void
{
    ?>
    </main>
</body>
</html>
    <?php
}
