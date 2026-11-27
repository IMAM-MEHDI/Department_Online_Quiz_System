<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$search = trim((string) ($_GET['q'] ?? ''));

$sql = "SELECT q.id, q.title, q.category, q.instructions, q.duration_minutes,
               (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS question_count
        FROM quizzes q
        WHERE q.status = 'published'";
$params = [];

if ($search !== '') {
    $sql .= ' AND (q.title LIKE ? OR q.category LIKE ? OR q.instructions LIKE ?)';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}
$sql .= ' ORDER BY q.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$quizzes = $stmt->fetchAll();

render_header('Quiz Catalogue', 'quizzes', $user);
?>
<section class="view">
    <div class="heading">
        <div>
            <h3>Published quizzes</h3>
            <p>Choose a quiz and test your knowledge.</p>
        </div>
        <form method="get" action="quizzes.php" style="display:flex;gap:8px;align-items:center">
            <input name="q" type="search" value="<?= e($search) ?>" placeholder="Search quizzes..." aria-label="Search quizzes">
            <button type="submit" class="secondary">Search</button>
        </form>
    </div>

    <div class="cards">
        <?php if (!$quizzes): ?>
            <div class="empty">No matching published quizzes found.</div>
        <?php else: ?>
            <?php foreach ($quizzes as $quiz): ?>
                <div class="card">
                    <span class="tag"><?= e($quiz['category']) ?></span>
                    <h4><?= e($quiz['title']) ?></h4>
                    <p><?= e($quiz['instructions'] ?: 'Practice and check your knowledge.') ?></p>
                    <div class="meta">◷ <?= (int) $quiz['duration_minutes'] ?> min &nbsp; · &nbsp; <?= (int) $quiz['question_count'] ?> question<?= (int) $quiz['question_count'] === 1 ? '' : 's' ?></div>
                    <?php if ((int) $quiz['question_count'] > 0): ?>
                        <a href="take_quiz.php?quiz_id=<?= (int) $quiz['id'] ?>" class="primary" style="display:block;text-align:center;text-decoration:none">Start quiz →</a>
                    <?php else: ?>
                        <button type="button" class="primary" disabled>No questions yet</button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<?php render_footer(); ?>
