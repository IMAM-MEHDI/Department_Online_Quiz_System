<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role(['admin', 'teacher']);

// Delete quiz
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $delId = (int) ($_POST['quiz_id'] ?? 0);
    $check = $pdo->prepare('SELECT title FROM quizzes WHERE id = ? LIMIT 1');
    $check->execute([$delId]);
    $row = $check->fetch();
    if ($row) {
        $pdo->prepare('DELETE FROM quizzes WHERE id = ?')->execute([$delId]);
        audit_log($pdo, $user['id'], 'delete_quiz', 'quiz', $delId, $row['title']);
        flash_set('success', 'Deleted quiz "' . $row['title'] . '".');
    }
    header('Location: manage_quizzes.php');
    exit;
}

// Toggle publish/draft
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    verify_csrf();
    $togId = (int) ($_POST['quiz_id'] ?? 0);
    $check = $pdo->prepare('SELECT id, title, status FROM quizzes WHERE id = ? LIMIT 1');
    $check->execute([$togId]);
    $row = $check->fetch();
    if ($row) {
        $newStatus = $row['status'] === 'published' ? 'draft' : 'published';
        $pdo->prepare('UPDATE quizzes SET status = ? WHERE id = ?')->execute([$newStatus, $togId]);
        audit_log($pdo, $user['id'], 'toggle_quiz_status', 'quiz', $togId, $row['title'] . ' → ' . $newStatus);
        flash_set('success', '"' . $row['title'] . '" is now ' . $newStatus . '.');
    }
    header('Location: manage_quizzes.php');
    exit;
}

// Create quiz
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    verify_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? ''));
    $instructions = trim((string) ($_POST['instructions'] ?? ''));
    $duration = max(1, (int) ($_POST['duration'] ?? 5));
    $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';

    if ($title === '' || $category === '') {
        flash_set('error', 'Quiz title and category are required.');
        header('Location: manage_quizzes.php');
        exit;
    }

    $ins = $pdo->prepare(
        'INSERT INTO quizzes (title, category, instructions, duration_minutes, status, created_by) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([$title, $category, $instructions, $duration, $status, $user['id']]);
    $newId = (int) $pdo->lastInsertId();
    audit_log($pdo, $user['id'], 'create_quiz', 'quiz', $newId, $title);
    flash_set('success', 'Quiz "' . $title . '" created. Add questions now.');
    header('Location: edit_questions.php?quiz_id=' . $newId);
    exit;
}

$quizzes = $pdo->query(
    "SELECT q.id, q.title, q.category, q.duration_minutes, q.status, q.created_at,
            u.full_name AS creator_name,
            (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS question_count,
            (SELECT COUNT(*) FROM attempts WHERE quiz_id = q.id AND status = 'submitted') AS attempt_count
     FROM quizzes q
     JOIN users u ON u.id = q.created_by
     ORDER BY q.id DESC"
)->fetchAll();

render_header('Manage Quizzes', 'manage_quizzes', $user);
?>
<section class="view">
    <div class="formbox" style="margin-bottom:24px">
        <h3>Create a new quiz</h3>
        <p>Fill in the details and add questions in the next step.</p>
        <form method="post" action="manage_quizzes.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">
            <label>Quiz title <span class="req">*</span>
                <input name="title" required placeholder="e.g., Genetics Basics">
            </label>
            <label>Category / Subject <span class="req">*</span>
                <input name="category" required placeholder="Zoology, Ecology, etc.">
            </label>
            <label>Instructions
                <textarea name="instructions" rows="2" placeholder="Brief description or instructions for students"></textarea>
            </label>
            <div class="options">
                <label>Duration (minutes) <span class="req">*</span>
                    <input name="duration" type="number" min="1" max="180" value="10" required>
                </label>
                <label>Status
                    <select name="status">
                        <option value="draft">Draft</option>
                        <option value="published">Published</option>
                    </select>
                </label>
            </div>
            <button type="submit" class="primary" style="margin-top:12px">Create quiz →</button>
        </form>
    </div>

    <div class="heading">
        <div>
            <h3>All quizzes (<?= count($quizzes) ?>)</h3>
            <p>Manage, edit questions, publish or delete.</p>
        </div>
    </div>

    <?php if (!$quizzes): ?>
        <div class="empty">No quizzes created yet.</div>
    <?php else: ?>
        <?php foreach ($quizzes as $q): ?>
            <div class="result">
                <div>
                    <b><?= e($q['title']) ?></b>
                    <span class="<?= $q['status'] === 'published' ? 'badge-active' : 'badge-inactive' ?>">
                        <?= e(strtoupper($q['status'])) ?>
                    </span>
                    <p>
                        <?= e($q['category']) ?> · <?= (int) $q['question_count'] ?> question<?= (int) $q['question_count'] === 1 ? '' : 's' ?>
                        · <?= (int) $q['duration_minutes'] ?> min
                        · <?= (int) $q['attempt_count'] ?> attempt<?= (int) $q['attempt_count'] === 1 ? '' : 's' ?>
                        · by <?= e($q['creator_name']) ?>
                    </p>
                </div>
                <div class="btn-group">
                    <a href="edit_questions.php?quiz_id=<?= (int) $q['id'] ?>" class="secondary" style="text-decoration:none">Questions</a>
                    <form method="post" action="manage_quizzes.php" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="quiz_id" value="<?= (int) $q['id'] ?>">
                        <button type="submit" class="secondary"><?= $q['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
                    </form>
                    <form method="post" action="manage_quizzes.php" style="display:inline"
                          onsubmit="return confirm('Delete quiz &quot;<?= e($q['title']) ?>&quot;? This removes all questions and attempts.')">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="quiz_id" value="<?= (int) $q['id'] ?>">
                        <button type="submit" class="outline">Delete</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
