<?php
require_once '../includes/auth.php';
Auth::requireStudent();

require_once '../config/database.php';
require_once '../includes/schema_migrations.php';
require_once '../includes/encryption.php';

$db = getDB();
SchemaMigrations::ensureExamSubmissionSecurityColumns($db);
$examId = intval($_GET['exam_id'] ?? 0);
$userId = Auth::getUserId();

// Check access
$stmt = $db->prepare("
    SELECT e.*, es.*
    FROM exams e
    JOIN exam_submissions es ON e.id = es.exam_id
    WHERE e.id = :exam_id AND es.student_id = :user_id
");
$stmt->execute(['exam_id' => $examId, 'user_id' => $userId]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: dashboard.php');
    exit;
}

// Get questions and answers with evaluations
$stmt = $db->prepare("
    SELECT eq.*, sa.answer_text_encrypted, 
           ae.auto_marks, ae.manual_marks, ae.final_marks, ae.evaluation_notes
    FROM exam_questions eq
    LEFT JOIN student_answers sa ON eq.id = sa.question_id AND sa.student_id = :user_id
    LEFT JOIN answer_evaluations ae ON sa.id = ae.answer_id
    WHERE eq.exam_id = :exam_id
    ORDER BY eq.display_order
");
$stmt->execute(['exam_id' => $examId, 'user_id' => $userId]);
$questions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Result - SES</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Exam Result</h1>
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
        
        <?php if (!empty($_GET['info'])): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($_GET['info']); ?></div>
        <?php endif; ?>

        <?php if (!empty($exam['security_terminated'])): ?>
            <div class="alert alert-warning">
                This attempt was automatically closed due to the secure exam policy<?php echo $exam['security_reason'] ? ' (Reason: ' . htmlspecialchars($exam['security_reason']) . ')' : ''; ?>.
            </div>
        <?php endif; ?>

        <?php
            $totalMarks = (float)($exam['total_marks'] ?? 0);
            $obtainedMarks = (float)($exam['total_marks_obtained'] ?? 0);
            $percentage = $totalMarks > 0 ? ($obtainedMarks / $totalMarks) * 100 : 0;
        ?>

        <div class="card result-summary">
            <h2><?php echo htmlspecialchars($exam['exam_title']); ?></h2>
            <div class="result-stats">
                <div class="stat-item">
                    <strong>Total Marks Obtained:</strong>
                    <span class="score"><?php echo number_format($obtainedMarks, 2); ?> / <?php echo number_format($totalMarks, 2); ?></span>
                </div>
                <div class="stat-item">
                    <strong>Percentage:</strong>
                    <span class="score"><?php echo $totalMarks > 0 ? number_format($percentage, 2) . '%' : 'N/A'; ?></span>
                </div>
                <div class="stat-item">
                    <strong>Status:</strong>
                    <span class="badge badge-<?php echo $exam['status']; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $exam['status'])); ?>
                    </span>
                </div>
                <div class="stat-item">
                    <strong>Evaluation Mode:</strong>
                    <?php
                        if (!empty($exam['manually_reviewed'])) {
                            $evaluationMode = 'Manual Review Completed';
                            $badgeClass = 'badge-manual';
                        } elseif (!empty($exam['auto_corrected'])) {
                            $evaluationMode = 'Auto-Corrected';
                            $badgeClass = 'badge-auto';
                        } else {
                            $evaluationMode = 'Pending Review';
                            $badgeClass = 'badge-in_progress';
                        }
                    ?>
                    <span class="badge <?php echo $badgeClass; ?>"><?php echo $evaluationMode; ?></span>
                </div>
            </div>
        </div>
        
        <?php foreach ($questions as $index => $q): ?>
            <div class="card result-question">
                <div class="question-header">
                    <h3>Question <?php echo $index + 1; ?> (<?php echo $q['marks']; ?> Marks)</h3>
                    <div class="marks-display">
                        <strong>Marks Obtained: <?php echo number_format($q['final_marks'] ?? 0, 2); ?> / <?php echo $q['marks']; ?></strong>
                        <?php if (!is_null($q['manual_marks'])): ?>
                            <span class="badge badge-manual">Manual</span>
                        <?php elseif (!is_null($q['auto_marks'])): ?>
                            <span class="badge badge-auto">Auto</span>
                        <?php else: ?>
                            <span class="badge badge-in_progress">Pending</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="question-content">
                    <strong>Question:</strong>
                    <div class="content-box">
                        <?php echo Encryption::decrypt($q['question_text_encrypted']); ?>
                    </div>
                </div>
                
                <?php if ($q['answer_text_encrypted']): ?>
                    <div class="answer-content">
                        <strong>Your Answer:</strong>
                        <div class="content-box">
                            <?php echo Encryption::decrypt($q['answer_text_encrypted']); ?>
                        </div>
                    </div>
                    
                    <?php if ($q['evaluation_notes']): ?>
                        <div class="evaluation-notes">
                            <strong>Evaluation Notes:</strong>
                            <p><?php echo htmlspecialchars($q['evaluation_notes']); ?></p>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted">No answer submitted</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



