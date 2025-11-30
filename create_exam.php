<?php
require_once '../includes/auth.php';
Auth::requireStaff();

require_once '../config/database.php';

$db = getDB();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_exam'])) {
    $exam_title = trim($_POST['exam_title'] ?? '');
    $exam_description = trim($_POST['exam_description'] ?? '');
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $duration = intval($_POST['duration_minutes'] ?? 0);
    
    if (empty($exam_title) || empty($start_date) || empty($end_date) || $duration <= 0) {
        $error = 'Please fill all required fields';
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO exams (exam_title, exam_description, created_by, start_date, end_date, duration_minutes, total_marks, status)
                VALUES (:title, :description, :user_id, :start_date, :end_date, :duration, 0, 'draft')
            ");
            $stmt->execute([
                'title' => $exam_title,
                'description' => $exam_description,
                'user_id' => Auth::getUserId(),
                'start_date' => $start_date,
                'end_date' => $end_date,
                'duration' => $duration
            ]);
            
            $examId = $db->lastInsertId();
            header('Location: add_questions.php?exam_id=' . $examId);
            exit;
        } catch(PDOException $e) {
            $error = 'Error creating exam: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Exam - SES</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Create New Exam</h1>
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="exam_title">Exam Title *</label>
                    <input type="text" id="exam_title" name="exam_title" required>
                </div>
                
                <div class="form-group">
                    <label for="exam_description">Exam Description</label>
                    <textarea id="exam_description" name="exam_description" rows="4"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="start_date">Start Date & Time *</label>
                        <input type="datetime-local" id="start_date" name="start_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="end_date">End Date & Time *</label>
                        <input type="datetime-local" id="end_date" name="end_date" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="duration_minutes">Duration (Minutes) *</label>
                    <input type="number" id="duration_minutes" name="duration_minutes" min="1" required>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="create_exam" class="btn btn-primary">Create Exam & Add Questions</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



