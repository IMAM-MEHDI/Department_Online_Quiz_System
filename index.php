<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$role = $user['role'];

$publishedCount = (int) $pdo->query("SELECT COUNT(*) FROM quizzes WHERE status = 'published'")->fetchColumn();
$totalQuizzes = (int) $pdo->query('SELECT COUNT(*) FROM quizzes')->fetchColumn();
$totalQuestions = (int) $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();
$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

$studentAttemptsStmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(ROUND(AVG(percentage)), 0) AS avg_pct FROM attempts WHERE student_id = ? AND status = 'submitted'");
$studentAttemptsStmt->execute([$user['id']]);
$studentStats = $studentAttemptsStmt->fetch();

$totalSubmitted = (int) $pdo->query("SELECT COUNT(*) FROM attempts WHERE status = 'submitted'")->fetchColumn();

$featuredStmt = $pdo->query(
    "SELECT q.id, q.title, q.category, q.instructions, q.duration_minutes,
            (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS question_count
     FROM quizzes q
     WHERE q.status = 'published'
     ORDER BY q.id DESC
     LIMIT 3"
);
$featuredQuizzes = $featuredStmt->fetchAll();

render_header('Dashboard', 'dashboard', $user);
?>
<section class="view">
    <div class="hero">
        <?php if ($role === 'admin'): ?>
            <small>ADMINISTRATION</small>
            <h2>Manage. Oversee. Maintain.</h2>
            <p>Manage department accounts, quizzes, and centralized records.</p>
            <a href="admin_users.php" class="lightbtn" style="display:inline-block;text-decoration:none">Manage users →</a>
        <?php elseif ($role === 'teacher'): ?>
            <small>TEACHER WORKSPACE</small>
            <h2>Create. Publish. Review.</h2>
            <p>Author quizzes, edit MCQ questions, and review student results.</p>
            <a href="manage_quizzes.php" class="lightbtn" style="display:inline-block;text-decoration:none">Manage quizzes →</a>
        <?php else: ?>
            <small>WELCOME BACK</small>
            <h2>Learn. Practice. Improve.</h2>
            <p>Browse published quizzes and track your server-saved progress.</p>
            <a href="quizzes.php" class="lightbtn" style="display:inline-block;text-decoration:none">Explore quizzes →</a>
        <?php endif; ?>
    </div>

    <div class="stats">
        <?php if ($role === 'admin'): ?>
            <div><small>Total Users</small><b><?= $totalUsers ?></b></div>
            <div><small>Total Quizzes</small><b><?= $totalQuizzes ?></b></div>
            <div><small>Submitted Attempts</small><b><?= $totalSubmitted ?></b></div>
        <?php elseif ($role === 'teacher'): ?>
            <div><small>Total Quizzes</small><b><?= $totalQuizzes ?></b></div>
            <div><small>Total Questions</small><b><?= $totalQuestions ?></b></div>
            <div><small>Submitted Attempts</small><b><?= $totalSubmitted ?></b></div>
        <?php else: ?>
            <div><small>Published Quizzes</small><b><?= $publishedCount ?></b></div>
            <div><small>Quizzes Completed</small><b><?= (int) $studentStats['cnt'] ?></b></div>
            <div><small>Average Score</small><b><?= (int) $studentStats['avg_pct'] ?>%</b></div>
        <?php endif; ?>
    </div>

    <div class="heading">
        <div>
            <h3>Featured published quizzes</h3>
            <p>Available across the department LAN.</p>
        </div>
        <a href="quizzes.php" class="link" style="text-decoration:none">View all →</a>
    </div>

    <div class="cards">
        <?php if (!$featuredQuizzes): ?>
            <div class="empty">No published quizzes yet.</div>
        <?php else: ?>
            <?php foreach ($featuredQuizzes as $quiz): ?>
                <div class="card">
                    <span class="tag"><?= e($quiz['category']) ?></span>
                    <h4><?= e($quiz['title']) ?></h4>
                    <p><?= e($quiz['instructions'] ?: 'Practice and check your knowledge.') ?></p>
                    <div class="meta">◷ <?= (int) $quiz['duration_minutes'] ?> min &nbsp; · &nbsp; <?= (int) $quiz['question_count'] ?> question<?= (int) $quiz['question_count'] === 1 ? '' : 's' ?></div>
                    <a href="take_quiz.php?quiz_id=<?= (int) $quiz['id'] ?>" class="primary" style="display:block;text-align:center;text-decoration:none">Start quiz →</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<?php render_footer(); ?>
