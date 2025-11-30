<?php
require_once '../includes/auth.php';
Auth::requireStaff();

require_once '../config/database.php';

$db = getDB();
$examId = intval($_GET['exam_id'] ?? 0);

// Verify exam ownership
$stmt = $db->prepare("SELECT * FROM exams WHERE id = :id AND created_by = :user_id");
$stmt->execute(['id' => $examId, 'user_id' => Auth::getUserId()]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: dashboard.php');
    exit;
}

// Check if exam has questions
$stmt = $db->prepare("SELECT COUNT(*) as count FROM exam_questions WHERE exam_id = :exam_id");
$stmt->execute(['exam_id' => $examId]);
$questionCount = $stmt->fetch()['count'];

if ($questionCount == 0) {
    header('Location: add_questions.php?exam_id=' . $examId . '&error=Please add at least one question before publishing');
    exit;
}

// Get all students
$stmt = $db->prepare("SELECT id, username, full_name FROM users WHERE user_type = 'student' AND status = 'active'");
$stmt->execute();
$students = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publish'])) {
    try {
        $db->beginTransaction();
        
        // Update exam status
        $stmt = $db->prepare("UPDATE exams SET status = 'published' WHERE id = :exam_id");
        $stmt->execute(['exam_id' => $examId]);
        
        // Grant access to selected students
        if (isset($_POST['student_ids']) && is_array($_POST['student_ids'])) {
            $stmt = $db->prepare("INSERT INTO exam_access (exam_id, student_id) VALUES (:exam_id, :student_id) ON DUPLICATE KEY UPDATE exam_id=exam_id");
            
            foreach ($_POST['student_ids'] as $studentId) {
                $stmt->execute(['exam_id' => $examId, 'student_id' => intval($studentId)]);
            }
        } else {
            // Grant access to all students
            $stmt = $db->prepare("
                INSERT INTO exam_access (exam_id, student_id)
                SELECT :exam_id, id FROM users WHERE user_type = 'student' AND status = 'active'
                ON DUPLICATE KEY UPDATE exam_id=exam_id
            ");
            $stmt->execute(['exam_id' => $examId]);
        }
        
        $db->commit();
        header('Location: dashboard.php?success=Exam published successfully');
        exit;
    } catch(PDOException $e) {
        $db->rollBack();
        $error = 'Error publishing exam: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publish Exam - SES</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Publish Exam: <?php echo htmlspecialchars($exam['exam_title']); ?></h1>
            <a href="add_questions.php?exam_id=<?php echo $examId; ?>" class="btn btn-secondary">Back</a>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <p><strong>Total Questions:</strong> <?php echo $questionCount; ?></p>
            <p><strong>Total Marks:</strong> <?php echo $exam['total_marks']; ?></p>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Grant Access To Students</label>
                    <div class="checkbox-group">
                        <label>
                            <input type="checkbox" id="select_all"> Select All
                        </label>
                        <?php foreach ($students as $student): ?>
                            <label>
                                <input type="checkbox" name="student_ids[]" value="<?php echo $student['id']; ?>" class="student-checkbox">
                                <?php echo htmlspecialchars($student['full_name'] . ' (' . $student['username'] . ')'); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <button type="submit" name="publish" class="btn btn-success">Publish Exam</button>
            </form>
        </div>
    </div>
    
    <script>
        document.getElementById('select_all').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.student-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
        });
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



