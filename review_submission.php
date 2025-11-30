<?php
require_once '../includes/auth.php';
Auth::requireStaff();

require_once '../config/database.php';
require_once '../includes/encryption.php';
require_once '../includes/auto_correction.php';
require_once '../includes/schema_migrations.php';

$db = getDB();
SchemaMigrations::ensureExamSubmissionSecurityColumns($db);
$examId = intval($_GET['exam_id'] ?? 0);
$studentId = intval($_GET['student_id'] ?? 0);

// Verify exam ownership
$stmt = $db->prepare("SELECT * FROM exams WHERE id = :id AND created_by = :user_id");
$stmt->execute(['id' => $examId, 'user_id' => Auth::getUserId()]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: dashboard.php');
    exit;
}

// Get student info
$stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $studentId]);
$student = $stmt->fetch();

// Get all questions and answers
$stmt = $db->prepare("
    SELECT eq.*, sa.id as answer_id, sa.answer_text_encrypted, sa.submitted_at,
           ae.auto_marks, ae.manual_marks, ae.final_marks, ae.keyword_match_score, 
           ae.similarity_score, ae.evaluation_notes
    FROM exam_questions eq
    LEFT JOIN student_answers sa ON eq.id = sa.question_id AND sa.student_id = :student_id
    LEFT JOIN answer_evaluations ae ON sa.id = ae.answer_id
    WHERE eq.exam_id = :exam_id
    ORDER BY eq.display_order
");
$stmt->execute(['exam_id' => $examId, 'student_id' => $studentId]);
$questions = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['run_auto_correction'])) {
        $result = AutoCorrection::autoCorrectSubmission($examId, $studentId);
        if ($result['success']) {
            $success = 'Auto-correction completed successfully.';
        } else {
            $error = $result['message'];
        }
        
        $stmt = $db->prepare("
            SELECT eq.*, sa.id as answer_id, sa.answer_text_encrypted, sa.submitted_at,
                   ae.auto_marks, ae.manual_marks, ae.final_marks, ae.keyword_match_score, 
                   ae.similarity_score, ae.evaluation_notes
            FROM exam_questions eq
            LEFT JOIN student_answers sa ON eq.id = sa.question_id AND sa.student_id = :student_id
            LEFT JOIN answer_evaluations ae ON sa.id = ae.answer_id
            WHERE eq.exam_id = :exam_id
            ORDER BY eq.display_order
        ");
        $stmt->execute(['exam_id' => $examId, 'student_id' => $studentId]);
        $questions = $stmt->fetchAll();
        
    } elseif (isset($_POST['update_marks'])) {
        try {
            $db->beginTransaction();
            
            foreach ($questions as $q) {
                if ($q['answer_id'] && isset($_POST['marks_' . $q['id']])) {
                    $manualMarks = floatval($_POST['marks_' . $q['id']]);
                    $notes = trim($_POST['notes_' . $q['id']] ?? '');
                    
                    // Use manual marks if provided, otherwise use auto marks
                    $finalMarks = $manualMarks >= 0 ? $manualMarks : ($q['final_marks'] ?? 0);
                    
                    // Check if evaluation exists
                    $evalStmt = $db->prepare("SELECT id FROM answer_evaluations WHERE answer_id = :answer_id");
                    $evalStmt->execute(['answer_id' => $q['answer_id']]);
                    $existing = $evalStmt->fetch();
                    
                    if ($existing) {
                        $updateStmt = $db->prepare("
                            UPDATE answer_evaluations 
                            SET manual_marks = ?, final_marks = ?, 
                                evaluation_notes = ?, manually_evaluated_at = NOW(),
                                evaluated_by = ?
                            WHERE answer_id = ?
                        ");
                        $updateStmt->execute([
                            $manualMarks >= 0 ? $manualMarks : null,
                            $finalMarks,
                            $notes,
                            Auth::getUserId(),
                            $q['answer_id']
                        ]);
                    } else {
                        $insertStmt = $db->prepare("
                            INSERT INTO answer_evaluations 
                            (answer_id, manual_marks, final_marks, evaluation_notes, manually_evaluated_at, evaluated_by)
                            VALUES (?, ?, ?, ?, NOW(), ?)
                        ");
                        $insertStmt->execute([
                            $q['answer_id'],
                            $manualMarks >= 0 ? $manualMarks : null,
                            $finalMarks,
                            $notes,
                            Auth::getUserId()
                        ]);
                    }
                }
            }
            
            // Update submission total
            $stmt = $db->prepare("
                UPDATE exam_submissions 
                SET total_marks_obtained = (
                    SELECT COALESCE(SUM(ae.final_marks), 0) 
                    FROM answer_evaluations ae
                    JOIN student_answers sa ON ae.answer_id = sa.id
                    WHERE sa.exam_id = :exam_id AND sa.student_id = :student_id
                ),
                manually_reviewed = 1,
                status = 'manually_reviewed'
                WHERE exam_id = :exam_id AND student_id = :student_id
            ");
            $stmt->execute(['exam_id' => $examId, 'student_id' => $studentId]);
            
            $db->commit();
            $success = 'Marks updated successfully!';
            
            // Reload questions
            $stmt = $db->prepare("
                SELECT eq.*, sa.id as answer_id, sa.answer_text_encrypted, sa.submitted_at,
                       ae.auto_marks, ae.manual_marks, ae.final_marks, ae.keyword_match_score, 
                       ae.similarity_score, ae.evaluation_notes
                FROM exam_questions eq
                LEFT JOIN student_answers sa ON eq.id = sa.question_id AND sa.student_id = :student_id
                LEFT JOIN answer_evaluations ae ON sa.id = ae.answer_id
                WHERE eq.exam_id = :exam_id
                ORDER BY eq.display_order
            ");
            $stmt->execute(['exam_id' => $examId, 'student_id' => $studentId]);
            $questions = $stmt->fetchAll();
            
        } catch(PDOException $e) {
            $db->rollBack();
            $error = 'Error updating marks: ' . $e->getMessage();
        }
    }
}

// Get submission info
$stmt = $db->prepare("SELECT * FROM exam_submissions WHERE exam_id = :exam_id AND student_id = :student_id");
$stmt->execute(['exam_id' => $examId, 'student_id' => $studentId]);
$submission = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Submission - SES</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Review Submission: <?php echo htmlspecialchars($student['full_name']); ?></h1>
            <div class="form-actions">
                <a href="view_submissions.php?exam_id=<?php echo $examId; ?>" class="btn btn-secondary">Back</a>
                <form method="POST" action="" style="margin:0;">
                    <input type="hidden" name="run_auto_correction" value="1">
                    <button type="submit" class="btn btn-success">Run Auto-Correction</button>
                </form>
            </div>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h3>Exam: <?php echo htmlspecialchars($exam['exam_title']); ?></h3>
            <p><strong>Student:</strong> <?php echo htmlspecialchars($student['full_name'] . ' (' . $student['username'] . ')'); ?></p>
            <?php if ($submission): ?>
                <p><strong>Total Marks Obtained:</strong> <?php echo number_format($submission['total_marks_obtained'], 2); ?> / <?php echo $exam['total_marks']; ?></p>
                <?php if (!empty($submission['security_terminated'])): ?>
                    <p class="text-muted"><strong>Security Status:</strong> Attempt auto-closed (<?php echo htmlspecialchars($submission['security_reason'] ?? 'Policy Violation'); ?>)</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <form method="POST" action="">
            <?php foreach ($questions as $index => $q): ?>
                <div class="card question-review">
                    <div class="question-header">
                        <h3>Question <?php echo $index + 1; ?> (<?php echo $q['marks']; ?> Marks)</h3>
                    </div>
                    
                    <div class="question-content">
                        <strong>Question:</strong>
                        <div class="content-box">
                            <?php echo Encryption::decrypt($q['question_text_encrypted']); ?>
                        </div>
                    </div>
                    
                    <?php if ($q['answer_id']): ?>
                        <div class="answer-content">
                            <strong>Student Answer:</strong>
                            <div class="content-box">
                                <?php echo Encryption::decrypt($q['answer_text_encrypted']); ?>
                            </div>
                        </div>
                        
                        <div class="evaluation-section">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Auto Marks:</label>
                                    <input type="text" value="<?php echo $q['auto_marks'] ?? '0'; ?>" readonly class="readonly-input">
                                </div>
                                
                                <div class="form-group">
                                    <label>Manual Marks:</label>
                                    <input type="number" name="marks_<?php echo $q['id']; ?>" 
                                           value="<?php echo $q['manual_marks'] ?? ''; ?>" 
                                           min="0" max="<?php echo $q['marks']; ?>" step="0.5">
                                </div>
                                
                                <div class="form-group">
                                    <label>Final Marks:</label>
                                    <input type="text" value="<?php echo $q['final_marks'] ?? '0'; ?>" readonly class="readonly-input">
                                </div>
                            </div>
                            
                            <?php if ($q['keyword_match_score']): ?>
                                <p><small>Keyword Match: <?php echo $q['keyword_match_score']; ?>% | 
                                         Similarity: <?php echo $q['similarity_score']; ?>%</small></p>
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <label>Evaluation Notes:</label>
                                <textarea name="notes_<?php echo $q['id']; ?>" rows="3"><?php echo htmlspecialchars($q['evaluation_notes'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No answer submitted</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <div class="form-actions">
                <button type="submit" name="update_marks" class="btn btn-primary">Update Marks</button>
                <a href="view_submissions.php?exam_id=<?php echo $examId; ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



