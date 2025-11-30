<?php
require_once '../includes/auth.php';

if (!Auth::isLoggedIn()) {
    header('Location: ../login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

Auth::requireStudent();

require_once '../config/database.php';
require_once '../includes/schema_migrations.php';

$db = getDB();
SchemaMigrations::ensureExamShareCode($db);

$code = trim($_GET['code'] ?? '');
if ($code === '') {
    header('Location: dashboard.php?error=' . urlencode('Invalid exam link.'));
    exit;
}

$stmt = $db->prepare("SELECT id FROM exams WHERE share_code = :code AND status = 'published'");
$stmt->execute(['code' => $code]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: dashboard.php?error=' . urlencode('Exam link is invalid or not published.'));
    exit;
}

$examId = $exam['id'];
$studentId = Auth::getUserId();

// Ensure the student has access to this exam
$accessStmt = $db->prepare("
    INSERT INTO exam_access (exam_id, student_id)
    VALUES (:exam_id, :student_id)
    ON DUPLICATE KEY UPDATE granted_at = granted_at
");
$accessStmt->execute(['exam_id' => $examId, 'student_id' => $studentId]);

header('Location: take_exam.php?exam_id=' . $examId);
exit;

