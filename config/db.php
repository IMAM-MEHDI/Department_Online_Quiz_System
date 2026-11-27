<?php
declare(strict_types=1);

$dbHost = getenv('QUIZ_DB_HOST') ?: '127.0.0.1';
$dbName = getenv('QUIZ_DB_NAME') ?: 'department_quiz_db';
$dbUser = getenv('QUIZ_DB_USER') ?: 'root';
$dbPass = getenv('QUIZ_DB_PASS') ?: '';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Ensure MySQL is running in XAMPP and department_quiz_db is imported.');
}
