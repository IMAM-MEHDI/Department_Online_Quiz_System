<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$existingUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($existingUsers === 0) {
    $insertUser = $pdo->prepare(
        'INSERT INTO users (full_name, username, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insertUser->execute([
        'System Administrator',
        'admin',
        'admin@department.local',
        password_hash('Admin@123', PASSWORD_DEFAULT),
        'admin',
        'active',
    ]);
    $insertUser->execute([
        'Dr. Farhana Karim',
        'teacher1',
        'teacher1@department.local',
        password_hash('Teacher@123', PASSWORD_DEFAULT),
        'teacher',
        'active',
    ]);
    $insertUser->execute([
        'Imam Mehdi',
        'student1',
        'student1@department.local',
        password_hash('Student@123', PASSWORD_DEFAULT),
        'student',
        'active',
    ]);
    echo "Seeded default users (admin, teacher1, student1).\n";
}

$existingSubjects = (int) $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
if ($existingSubjects === 0) {
    $insertSubject = $pdo->prepare('INSERT INTO subjects (name, department) VALUES (?, ?)');
    $insertSubject->execute(['Zoology', 'Life Sciences']);
    $insertSubject->execute(['Ecology', 'Environmental Studies']);
    $insertSubject->execute(['Biology', 'Biological Sciences']);
    echo "Seeded default subjects.\n";
}

$existingQuizzes = (int) $pdo->query('SELECT COUNT(*) FROM quizzes')->fetchColumn();
if ($existingQuizzes === 0) {
    $teacherId = (int) $pdo->query("SELECT id FROM users WHERE username = 'teacher1' LIMIT 1")->fetchColumn();
    if ($teacherId <= 0) {
        $teacherId = (int) $pdo->query('SELECT id FROM users LIMIT 1')->fetchColumn();
    }

    $sampleQuizzes = [
        [
            'title' => 'Animal Taxonomy Basics',
            'category' => 'Zoology',
            'instructions' => 'Taxonomic hierarchy, nomenclature and classification.',
            'duration' => 8,
            'questions' => [
                ['Which is the basic unit of biological classification?', ['Kingdom', 'Species', 'Phylum', 'Family'], 1],
                ['Who introduced binomial nomenclature?', ['Darwin', 'Aristotle', 'Carolus Linnaeus', 'Mendel'], 2],
                ['Which rank is directly above species?', ['Genus', 'Family', 'Order', 'Class'], 0],
                ['The scientific name of humans is:', ['Homo erectus', 'Homo sapiens', 'Pan sapiens', 'Hominidae sapiens'], 1],
            ],
        ],
        [
            'title' => 'Ecology Fundamentals',
            'category' => 'Ecology',
            'instructions' => 'Ecosystem, population, community and ecological interactions.',
            'duration' => 7,
            'questions' => [
                ['Who coined the term ecology?', ['Ernst Haeckel', 'Charles Darwin', 'E. P. Odum', 'A. G. Tansley'], 0],
                ['Same-species individuals living in an area form a:', ['Community', 'Ecosystem', 'Population', 'Biome'], 2],
                ['Which is commonly used as an indicator of air pollution?', ['Earthworm', 'Lichen', 'Frog', 'Butterfly'], 1],
                ['A keystone species has:', ['No community impact', 'Disproportionately large ecological impact', 'Largest body size', 'Highest population density'], 1],
            ],
        ],
        [
            'title' => 'Cell Biology',
            'category' => 'Biology',
            'instructions' => 'Cell structures, organelles and fundamental cell processes.',
            'duration' => 6,
            'questions' => [
                ['Which organelle is called the powerhouse of the cell?', ['Ribosome', 'Golgi body', 'Mitochondrion', 'Lysosome'], 2],
                ['Cell membrane is mainly made of:', ['Cellulose', 'Phospholipid bilayer', 'DNA and RNA', 'Chitin'], 1],
                ['Most eukaryotic genetic material is housed in the:', ['Nucleus', 'Vacuole', 'Centrosome', 'Cell wall'], 0],
                ['Protein synthesis occurs at:', ['Lysosomes', 'Ribosomes', 'Peroxisomes', 'Vacuoles'], 1],
            ],
        ],
    ];

    $qStmt = $pdo->prepare(
        'INSERT INTO quizzes (title, category, instructions, duration_minutes, status, created_by) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $quesStmt = $pdo->prepare(
        'INSERT INTO questions (quiz_id, question_text, points, order_no) VALUES (?, ?, 1, ?)'
    );
    $optStmt = $pdo->prepare(
        'INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)'
    );

    foreach ($sampleQuizzes as $quiz) {
        $qStmt->execute([$quiz['title'], $quiz['category'], $quiz['instructions'], $quiz['duration'], 'published', $teacherId]);
        $quizId = (int) $pdo->lastInsertId();

        foreach ($quiz['questions'] as $idx => $qData) {
            $quesStmt->execute([$quizId, $qData[0], $idx + 1]);
            $questionId = (int) $pdo->lastInsertId();
            foreach ($qData[1] as $optIdx => $optText) {
                $optStmt->execute([$questionId, $optText, $optIdx === $qData[2] ? 1 : 0]);
            }
        }
    }
    echo "Seeded 3 sample published quizzes.\n";
}

echo "Database seed complete.\n";
