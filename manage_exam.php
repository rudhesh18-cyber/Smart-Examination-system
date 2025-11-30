<?php
require_once '../includes/auth.php';
Auth::requireStaff();

require_once '../config/database.php';
require_once '../includes/encryption.php';

$db = getDB();
$examId = intval($_GET['id'] ?? 0);

// Verify exam ownership
$stmt = $db->prepare("SELECT * FROM exams WHERE id = :id AND created_by = :user_id");
$stmt->execute(['id' => $examId, 'user_id' => Auth::getUserId()]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: dashboard.php');
    exit;
}

// Get questions
$stmt = $db->prepare("SELECT * FROM exam_questions WHERE exam_id = :exam_id ORDER BY display_order");
$stmt->execute(['exam_id' => $examId]);
$questions = $stmt->fetchAll();

// Handle delete question
if (isset($_GET['delete_question'])) {
    $questionId = intval($_GET['delete_question']);
    try {
        $db->beginTransaction();
        
        $stmt = $db->prepare("DELETE FROM exam_questions WHERE id = :id AND exam_id = :exam_id");
        $stmt->execute(['id' => $questionId, 'exam_id' => $examId]);
        
        // Update total marks
        $stmt = $db->prepare("
            UPDATE exams SET total_marks = (
                SELECT COALESCE(SUM(marks), 0) FROM exam_questions WHERE exam_id = :exam_id
            ) WHERE id = :exam_id
        ");
        $stmt->execute(['exam_id' => $examId]);
        
        // Reorder questions
        $stmt = $db->prepare("SELECT id FROM exam_questions WHERE exam_id = :exam_id ORDER BY display_order");
        $stmt->execute(['exam_id' => $examId]);
        $remainingQuestions = $stmt->fetchAll();
        
        $updateStmt = $db->prepare("UPDATE exam_questions SET display_order = :order WHERE id = :id");
        foreach ($remainingQuestions as $index => $q) {
            $updateStmt->execute(['order' => $index + 1, 'id' => $q['id']]);
        }
        
        $db->commit();
        header('Location: manage_exam.php?id=' . $examId);
        exit;
    } catch(PDOException $e) {
        $db->rollBack();
        $error = 'Error deleting question: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Exam - SES</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Manage Exam: <?php echo htmlspecialchars($exam['exam_title']); ?></h1>
            <div>
                <a href="add_questions.php?exam_id=<?php echo $examId; ?>" class="btn btn-primary">Add Questions</a>
                <?php if ($exam['status'] === 'draft'): ?>
                    <a href="publish_exam.php?exam_id=<?php echo $examId; ?>" class="btn btn-success">Publish Exam</a>
                <?php endif; ?>
                <a href="dashboard.php" class="btn btn-secondary">Back</a>
            </div>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h3>Exam Details</h3>
            <p><strong>Status:</strong> <span class="badge badge-<?php echo $exam['status']; ?>"><?php echo ucfirst($exam['status']); ?></span></p>
            <p><strong>Total Questions:</strong> <?php echo count($questions); ?></p>
            <p><strong>Total Marks:</strong> <?php echo $exam['total_marks']; ?></p>
            <p><strong>Duration:</strong> <?php echo $exam['duration_minutes']; ?> minutes</p>
            <p><strong>Start Date:</strong> <?php echo date('Y-m-d H:i', strtotime($exam['start_date'])); ?></p>
            <p><strong>End Date:</strong> <?php echo date('Y-m-d H:i', strtotime($exam['end_date'])); ?></p>
        </div>
        
        <div class="card">
            <h2>Questions</h2>
            <?php if (empty($questions)): ?>
                <p>No questions added yet. <a href="add_questions.php?exam_id=<?php echo $examId; ?>">Add questions</a></p>
            <?php else: ?>
                <?php foreach ($questions as $index => $q): ?>
                    <div class="question-item">
                        <div class="question-header">
                            <strong>Question <?php echo $index + 1; ?> - <?php echo $q['marks']; ?> Marks</strong>
                            <?php if ($exam['status'] === 'draft'): ?>
                                <a href="manage_exam.php?id=<?php echo $examId; ?>&delete_question=<?php echo $q['id']; ?>" 
                                   onclick="return confirm('Are you sure you want to delete this question?');"
                                   class="btn btn-sm" style="background-color: var(--error-color); color: white;">Delete</a>
                            <?php endif; ?>
                        </div>
                        <div class="question-content">
                            <?php echo Encryption::decrypt($q['question_text_encrypted']); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($questions) && $exam['status'] === 'draft'): ?>
            <div class="card">
                <a href="publish_exam.php?exam_id=<?php echo $examId; ?>" class="btn btn-success btn-block">Publish Exam</a>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



