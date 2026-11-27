<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$quizId = (int) ($_GET['quiz_id'] ?? $_POST['quiz_id'] ?? 0);

$quizStmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ? AND status = 'published' LIMIT 1");
$quizStmt->execute([$quizId]);
$quiz = $quizStmt->fetch();

if (!$quiz) {
    flash_set('error', 'Published quiz not found.');
    header('Location: quizzes.php');
    exit;
}

$qStmt = $pdo->prepare('SELECT id, question_text, points, order_no FROM questions WHERE quiz_id = ? ORDER BY order_no ASC, id ASC');
$qStmt->execute([$quizId]);
$questions = $qStmt->fetchAll();

if (!$questions) {
    flash_set('error', 'This quiz has no questions yet.');
    header('Location: quizzes.php');
    exit;
}

$questionIds = array_column($questions, 'id');
$placeholders = implode(',', array_fill(0, count($questionIds), '?'));
$optStmt = $pdo->prepare("SELECT id, question_id, option_text, is_correct FROM options WHERE question_id IN ($placeholders) ORDER BY id ASC");
$optStmt->execute($questionIds);
$optionsByQuestion = [];
foreach ($optStmt->fetchAll() as $opt) {
    $optionsByQuestion[(int) $opt['question_id']][] = $opt;
}

// Find or create an in-progress attempt for this user & quiz.
$attemptStmt = $pdo->prepare("SELECT * FROM attempts WHERE quiz_id = ? AND student_id = ? AND status = 'in_progress' ORDER BY id DESC LIMIT 1");
$attemptStmt->execute([$quizId, $user['id']]);
$attempt = $attemptStmt->fetch();

if (!$attempt && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $now = new DateTimeImmutable('now');
    $deadline = $now->modify('+' . max(1, (int) $quiz['duration_minutes']) . ' minutes');
    $totalPoints = array_sum(array_map(fn($q) => (int) $q['points'], $questions));

    $insertAttempt = $pdo->prepare(
        "INSERT INTO attempts (quiz_id, student_id, started_at, deadline_at, total_points, status) VALUES (?, ?, ?, ?, ?, 'in_progress')"
    );
    $insertAttempt->execute([
        $quizId,
        $user['id'],
        $now->format('Y-m-d H:i:s'),
        $deadline->format('Y-m-d H:i:s'),
        $totalPoints,
    ]);
    $attemptId = (int) $pdo->lastInsertId();
    $attemptStmt->execute([$quizId, $user['id']]);
    $attempt = $attemptStmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $attemptId = (int) ($_POST['attempt_id'] ?? 0);

    $checkAttempt = $pdo->prepare("SELECT * FROM attempts WHERE id = ? AND quiz_id = ? AND student_id = ? AND status = 'in_progress' LIMIT 1");
    $checkAttempt->execute([$attemptId, $quizId, $user['id']]);
    $attempt = $checkAttempt->fetch();

    if (!$attempt) {
        flash_set('error', 'Quiz attempt not found or already submitted.');
        header('Location: quizzes.php');
        exit;
    }

    $submittedAnswers = $_POST['answers'] ?? [];
    $score = 0;
    $totalPoints = 0;

    $pdo->beginTransaction();
    try {
        $ansInsert = $pdo->prepare(
            'INSERT INTO attempt_answers (attempt_id, question_id, selected_option_id, is_correct, points_awarded)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE selected_option_id = VALUES(selected_option_id), is_correct = VALUES(is_correct), points_awarded = VALUES(points_awarded)'
        );

        foreach ($questions as $q) {
            $qId = (int) $q['id'];
            $pts = (int) $q['points'];
            $totalPoints += $pts;

            $selectedOptId = isset($submittedAnswers[$qId]) ? (int) $submittedAnswers[$qId] : null;
            $isCorrect = 0;
            $validOptionId = null;

            foreach ($optionsByQuestion[$qId] ?? [] as $opt) {
                if ((int) $opt['id'] === $selectedOptId) {
                    $validOptionId = $selectedOptId;
                    if ((int) $opt['is_correct'] === 1) {
                        $isCorrect = 1;
                    }
                    break;
                }
            }

            $awarded = $isCorrect ? $pts : 0;
            $score += $awarded;
            $ansInsert->execute([$attemptId, $qId, $validOptionId, $isCorrect, $awarded]);
        }

        $percentage = $totalPoints > 0 ? round(($score / $totalPoints) * 100, 2) : 0.0;
        $updateAttempt = $pdo->prepare(
            "UPDATE attempts SET submitted_at = NOW(), score = ?, total_points = ?, percentage = ?, status = 'submitted' WHERE id = ?"
        );
        $updateAttempt->execute([$score, $totalPoints, $percentage, $attemptId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    header('Location: result.php?attempt_id=' . $attemptId);
    exit;
}

$remainingSeconds = max(0, strtotime($attempt['deadline_at']) - time());

render_header($quiz['title'], 'quizzes', $user);
?>
<section class="view">
    <div class="quiz-shell">
        <div class="quiztop">
            <div>
                <span class="tag"><?= e($quiz['category']) ?></span>
                <h3 style="margin:8px 0 4px"><?= e($quiz['title']) ?></h3>
                <p style="margin:0;color:var(--muted);font-size:13px"><?= e($quiz['instructions'] ?: '') ?></p>
            </div>
            <span class="timer" id="quizTimer">--:--</span>
        </div>

        <form method="post" action="take_quiz.php" id="quizForm">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="quiz_id" value="<?= (int) $quizId ?>">
            <input type="hidden" name="attempt_id" value="<?= (int) $attempt['id'] ?>">

            <?php foreach ($questions as $idx => $q): ?>
                <div class="question-block">
                    <div class="question-block-head">
                        <strong>Question <?= $idx + 1 ?> of <?= count($questions) ?> (<?= (int) $q['points'] ?> pt)</strong>
                    </div>
                    <div class="qtitle" style="font-size:17px;margin:8px 0 12px"><?= e($q['question_text']) ?></div>
                    <?php foreach ($optionsByQuestion[(int) $q['id']] ?? [] as $optIdx => $opt): ?>
                        <label class="answer" style="display:flex;align-items:center;gap:10px;font-weight:400">
                            <input type="radio"
                                   name="answers[<?= (int) $q['id'] ?>]"
                                   value="<?= (int) $opt['id'] ?>"
                                   style="width:auto;margin:0">
                            <span><?= 'ABCD'[$optIdx] ?? '' ?>. <?= e($opt['option_text']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <div class="actions">
                <a href="quizzes.php" class="outline" style="text-decoration:none">Cancel</a>
                <button type="submit" class="primary">Submit quiz</button>
            </div>
        </form>
    </div>
</section>
<script>
(function () {
    let remaining = <?= (int) $remainingSeconds ?>;
    const timerEl = document.getElementById('quizTimer');
    const formEl = document.getElementById('quizForm');

    function fmt(sec) {
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    }

    function tick() {
        timerEl.textContent = fmt(Math.max(0, remaining));
        timerEl.classList.toggle('low', remaining <= 60);
        if (remaining <= 0) {
            clearInterval(id);
            formEl.submit();
            return;
        }
        remaining--;
    }

    tick();
    const id = setInterval(tick, 1000);
})();
</script>
<?php render_footer(); ?>
