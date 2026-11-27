<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$attemptId = (int) ($_GET['attempt_id'] ?? 0);
$selectedAttempt = null;
$reviewRows = [];

if ($attemptId > 0) {
    $stmt = $pdo->prepare(
        "SELECT a.*, q.title AS quiz_title, q.category, u.full_name AS student_name
         FROM attempts a
         JOIN quizzes q ON q.id = a.quiz_id
         JOIN users u ON u.id = a.student_id
         WHERE a.id = ? AND a.status = 'submitted'
         LIMIT 1"
    );
    $stmt->execute([$attemptId]);
    $selectedAttempt = $stmt->fetch();

    if ($selectedAttempt && ($user['role'] !== 'student' || (int) $selectedAttempt['student_id'] === (int) $user['id'])) {
        $revStmt = $pdo->prepare(
            "SELECT qu.question_text, aa.is_correct,
                    sel.option_text AS selected_text,
                    cor.option_text AS correct_text
             FROM questions qu
             LEFT JOIN attempt_answers aa ON aa.question_id = qu.id AND aa.attempt_id = ?
             LEFT JOIN options sel ON sel.id = aa.selected_option_id
             LEFT JOIN options cor ON cor.question_id = qu.id AND cor.is_correct = 1
             WHERE qu.quiz_id = ?
             ORDER BY qu.order_no ASC, qu.id ASC"
        );
        $revStmt->execute([$attemptId, $selectedAttempt['quiz_id']]);
        $reviewRows = $revStmt->fetchAll();
    } else {
        $selectedAttempt = null;
    }
}

$histStmt = $pdo->prepare(
    "SELECT a.id, a.score, a.total_points, a.percentage, a.submitted_at, q.title AS quiz_title
     FROM attempts a
     JOIN quizzes q ON q.id = a.quiz_id
     WHERE a.student_id = ? AND a.status = 'submitted'
     ORDER BY a.submitted_at DESC"
);
$histStmt->execute([$user['id']]);
$history = $histStmt->fetchAll();

render_header('My Results', 'results', $user);
?>
<section class="view">
    <?php if ($selectedAttempt): ?>
        <div class="quiz-shell" style="margin-bottom:24px">
            <div style="text-align:center">
                <h2>Quiz completed</h2>
                <p><?= e($selectedAttempt['quiz_title']) ?> (<?= e($selectedAttempt['category']) ?>)</p>
                <h1 style="color:var(--purple);font-size:48px;margin:8px 0"><?= e((string) round((float) $selectedAttempt['percentage'])) ?>%</h1>
                <p><?= (int) $selectedAttempt['score'] ?> out of <?= (int) $selectedAttempt['total_points'] ?> points</p>
                <a href="quizzes.php" class="primary" style="display:inline-block;text-decoration:none">Browse quizzes</a>
            </div>
            <h3>Answer review</h3>
            <?php foreach ($reviewRows as $idx => $row): ?>
                <div class="review">
                    <b><?= $idx + 1 ?>. <?= e($row['question_text']) ?></b>
                    <p style="color:<?= (int) $row['is_correct'] === 1 ? '#239b66' : '#d45c5c' ?>">
                        Your answer: <?= e($row['selected_text'] ?: 'Not answered') ?>
                    </p>
                    <p style="color:#239b66">
                        Correct answer: <?= e($row['correct_text'] ?: '') ?>
                    </p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="heading">
        <div>
            <h3>Attempt history</h3>
            <p>All your submitted quizzes saved in MySQL.</p>
        </div>
    </div>

    <?php if (!$history): ?>
        <div class="empty">No submitted attempts yet.</div>
    <?php else: ?>
        <?php foreach ($history as $item): ?>
            <div class="result">
                <div>
                    <b><?= e($item['quiz_title']) ?></b>
                    <p><?= e($item['submitted_at']) ?> · <?= (int) $item['score'] ?>/<?= (int) $item['total_points'] ?> pts</p>
                </div>
                <div class="btn-group">
                    <span class="score"><?= e((string) round((float) $item['percentage'])) ?>%</span>
                    <a href="result.php?attempt_id=<?= (int) $item['id'] ?>" class="secondary" style="text-decoration:none">Review</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
