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

// Verify exam ownership
$stmt = $db->prepare("SELECT * FROM exams WHERE id = :id AND created_by = :user_id");
$stmt->execute(['id' => $examId, 'user_id' => Auth::getUserId()]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: dashboard.php');
    exit;
}

// Auto-correct all submissions if requested
if (isset($_GET['auto_correct_all'])) {
    $stmt = $db->prepare("SELECT DISTINCT student_id FROM exam_submissions WHERE exam_id = :exam_id AND status IN ('submitted', 'auto_corrected')");
    $stmt->execute(['exam_id' => $examId]);
    $submissions = $stmt->fetchAll();
    
    foreach ($submissions as $sub) {
        AutoCorrection::autoCorrectSubmission($examId, $sub['student_id']);
    }
    
    header('Location: view_submissions.php?exam_id=' . $examId . '&success=' . urlencode('Auto-correction triggered for all submissions.'));
    exit;
}

if (isset($_GET['auto_correct_student'])) {
    $studentToCorrect = intval($_GET['auto_correct_student']);
    $result = AutoCorrection::autoCorrectSubmission($examId, $studentToCorrect);
    $redirectParam = $result['success'] 
        ? 'success=' . urlencode('Auto-correction completed for the selected student.')
        : 'error=' . urlencode($result['message']);
    header('Location: view_submissions.php?exam_id=' . $examId . '&' . $redirectParam);
    exit;
}

// Get all submissions
$stmt = $db->prepare("
    SELECT es.*, u.full_name, u.username
    FROM exam_submissions es
    JOIN users u ON es.student_id = u.id
    WHERE es.exam_id = :exam_id
    ORDER BY es.submitted_at DESC
");
$stmt->execute(['exam_id' => $examId]);
$submissions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Submissions - SES</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Submissions: <?php echo htmlspecialchars($exam['exam_title']); ?></h1>
            <div>
                <a href="view_submissions.php?exam_id=<?php echo $examId; ?>&auto_correct_all=1" class="btn btn-success">Auto-Correct All</a>
                <a href="dashboard.php" class="btn btn-secondary">Back</a>
            </div>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($_GET['error']); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Submitted At</th>
                        <th>Status</th>
                        <th>Evaluation</th>
                        <th>Marks Obtained</th>
                        <th>Security</th>
                        <th>Total Marks</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($submissions as $sub): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($sub['full_name'] . ' (' . $sub['username'] . ')'); ?></td>
                            <td><?php echo $sub['submitted_at'] ? date('Y-m-d H:i', strtotime($sub['submitted_at'])) : 'Not submitted'; ?></td>
                            <td>
                                <span class="badge badge-<?php echo $sub['status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $sub['status'])); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($sub['manually_reviewed']): ?>
                                    <span class="badge badge-manual">Manual</span>
                                <?php elseif ($sub['auto_corrected']): ?>
                                    <span class="badge badge-auto">Auto</span>
                                <?php else: ?>
                                    <span class="badge badge-in_progress">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo number_format($sub['total_marks_obtained'], 2); ?></td>
                            <td>
                                <?php if ($sub['security_terminated']): ?>
                                    <span class="badge badge-security">Closed</span>
                                <?php else: ?>
                                    <span class="badge badge-success">Clear</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $exam['total_marks']; ?></td>
                            <td>
                                <a href="review_submission.php?exam_id=<?php echo $examId; ?>&student_id=<?php echo $sub['student_id']; ?>" class="btn btn-sm btn-primary">Review</a>
                                <a href="view_submissions.php?exam_id=<?php echo $examId; ?>&auto_correct_student=<?php echo $sub['student_id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Run auto-correction for this submission?');">Auto-Correct</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($submissions)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No submissions yet</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



