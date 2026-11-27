<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role(['admin', 'teacher']);
$quizId = (int) ($_GET['quiz_id'] ?? $_POST['quiz_id'] ?? 0);

$quizStmt = $pdo->prepare('SELECT * FROM quizzes WHERE id = ? LIMIT 1');
$quizStmt->execute([$quizId]);
$quiz = $quizStmt->fetch();

if (!$quiz) {
    flash_set('error', 'Quiz not found.');
    header('Location: manage_quizzes.php');
    exit;
}

// Add question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_question') {
    verify_csrf();
    $qText = trim((string) ($_POST['question_text'] ?? ''));
    $opts = [];
    for ($i = 0; $i < 4; $i++) {
        $opts[$i] = trim((string) ($_POST['option_' . $i] ?? ''));
    }
    $correctIdx = (int) ($_POST['correct_option'] ?? 0);
    $points = max(1, (int) ($_POST['points'] ?? 1));

    if ($qText === '' || in_array('', $opts, true)) {
        flash_set('error', 'Question text and all four options are required.');
        header('Location: edit_questions.php?quiz_id=' . $quizId);
        exit;
    }

    $maxOrder = (int) $pdo->prepare('SELECT COALESCE(MAX(order_no), 0) FROM questions WHERE quiz_id = ?');
    $maxOrderStmt = $pdo->prepare('SELECT COALESCE(MAX(order_no), 0) FROM questions WHERE quiz_id = ?');
    $maxOrderStmt->execute([$quizId]);
    $nextOrder = (int) $maxOrderStmt->fetchColumn() + 1;

    $pdo->beginTransaction();
    try {
        $qIns = $pdo->prepare('INSERT INTO questions (quiz_id, question_text, points, order_no) VALUES (?, ?, ?, ?)');
        $qIns->execute([$quizId, $qText, $points, $nextOrder]);
        $qId = (int) $pdo->lastInsertId();

        $oIns = $pdo->prepare('INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)');
        foreach ($opts as $idx => $optText) {
            $oIns->execute([$qId, $optText, $idx === $correctIdx ? 1 : 0]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    audit_log($pdo, $user['id'], 'add_question', 'question', $qId, 'Quiz #' . $quizId);
    flash_set('success', 'Question added.');
    header('Location: edit_questions.php?quiz_id=' . $quizId);
    exit;
}

// Delete question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_question') {
    verify_csrf();
    $dqId = (int) ($_POST['question_id'] ?? 0);
    $pdo->prepare('DELETE FROM questions WHERE id = ? AND quiz_id = ?')->execute([$dqId, $quizId]);
    audit_log($pdo, $user['id'], 'delete_question', 'question', $dqId, 'Quiz #' . $quizId);
    flash_set('success', 'Question removed.');
    header('Location: edit_questions.php?quiz_id=' . $quizId);
    exit;
}

$questions = $pdo->prepare(
    'SELECT q.id, q.question_text, q.points, q.order_no FROM questions q WHERE q.quiz_id = ? ORDER BY q.order_no ASC, q.id ASC'
);
$questions->execute([$quizId]);
$questions = $questions->fetchAll();

$questionIds = array_column($questions, 'id');
$optionsByQuestion = [];
if ($questionIds) {
    $ph = implode(',', array_fill(0, count($questionIds), '?'));
    $optStmt = $pdo->prepare("SELECT id, question_id, option_text, is_correct FROM options WHERE question_id IN ($ph) ORDER BY id ASC");
    $optStmt->execute($questionIds);
    foreach ($optStmt->fetchAll() as $opt) {
        $optionsByQuestion[(int) $opt['question_id']][] = $opt;
    }
}

render_header('Questions — ' . $quiz['title'], 'manage_quizzes', $user);
?>
<section class="view">
    <div class="heading">
        <div>
            <h3><?= e($quiz['title']) ?></h3>
            <p><?= e($quiz['category']) ?> · <?= (int) $quiz['duration_minutes'] ?> min ·
                <span class="<?= $quiz['status'] === 'published' ? 'badge-active' : 'badge-inactive' ?>">
                    <?= e(strtoupper($quiz['status'])) ?>
                </span>
            </p>
        </div>
        <a href="manage_quizzes.php" class="secondary" style="text-decoration:none">← Back to quizzes</a>
    </div>

    <?php if ($questions): ?>
        <?php foreach ($questions as $idx => $q): ?>
            <div class="question-block">
                <div class="question-block-head">
                    <strong>Q<?= $idx + 1 ?>. <?= e($q['question_text']) ?> (<?= (int) $q['points'] ?> pt)</strong>
                    <form method="post" action="edit_questions.php" style="display:inline"
                          onsubmit="return confirm('Delete this question?')">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="quiz_id" value="<?= $quizId ?>">
                        <input type="hidden" name="action" value="delete_question">
                        <input type="hidden" name="question_id" value="<?= (int) $q['id'] ?>">
                        <button type="submit" class="outline">Remove</button>
                    </form>
                </div>
                <?php foreach ($optionsByQuestion[(int) $q['id']] ?? [] as $oIdx => $opt): ?>
                    <div style="padding:6px 0;font-size:14px;color:<?= (int) $opt['is_correct'] ? '#239b66' : 'var(--ink)' ?>">
                        <?= 'ABCD'[$oIdx] ?? '' ?>. <?= e($opt['option_text']) ?>
                        <?php if ((int) $opt['is_correct']): ?> <b>✓ correct</b><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty" style="margin-bottom:20px">No questions added yet. Use the form below to add MCQ questions.</div>
    <?php endif; ?>

    <div class="formbox">
        <h3>Add a question</h3>
        <form method="post" action="edit_questions.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="quiz_id" value="<?= $quizId ?>">
            <input type="hidden" name="action" value="add_question">

            <label>Question text <span class="req">*</span>
                <textarea name="question_text" rows="2" required placeholder="Enter the multiple-choice question"></textarea>
            </label>
            <div class="options">
                <label>Option A <span class="req">*</span> <input name="option_0" required></label>
                <label>Option B <span class="req">*</span> <input name="option_1" required></label>
                <label>Option C <span class="req">*</span> <input name="option_2" required></label>
                <label>Option D <span class="req">*</span> <input name="option_3" required></label>
            </div>
            <div class="options">
                <label>Correct answer
                    <select name="correct_option">
                        <option value="0">Option A</option>
                        <option value="1">Option B</option>
                        <option value="2">Option C</option>
                        <option value="3">Option D</option>
                    </select>
                </label>
                <label>Points
                    <input name="points" type="number" min="1" value="1">
                </label>
            </div>
            <button type="submit" class="primary" style="margin-top:12px">Add question</button>
        </form>
    </div>
</section>
<?php render_footer(); ?>
