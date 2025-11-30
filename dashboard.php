<?php
require_once '../includes/auth.php';
Auth::requireStudent();

require_once '../config/database.php';
require_once '../includes/schema_migrations.php';

$db = getDB();
SchemaMigrations::ensureExamSubmissionSecurityColumns($db);
$userId = Auth::getUserId();

// Get available exams for this student
$stmt = $db->prepare("
    SELECT e.*, ea.granted_at,
           es.id as submission_id,
           es.status as submission_status,
           es.security_terminated,
           es.security_reason,
           es.auto_corrected,
           es.manually_reviewed,
           es.total_marks_obtained,
           es.submitted_at
    FROM exams e
    JOIN exam_access ea ON e.id = ea.exam_id
    LEFT JOIN exam_submissions es ON e.id = es.exam_id AND es.student_id = :user_id1
    WHERE ea.student_id = :user_id2 AND e.status = 'published'
    ORDER BY e.start_date DESC
");
$stmt->execute([
    'user_id1' => $userId,
    'user_id2' => $userId
]);
$exams = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - SES</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="dashboard-header">
            <h1>Student Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
        </div>
        
        <?php
            $alertError = isset($_GET['error']) ? trim($_GET['error']) : '';
            $alertInfo = isset($_GET['info']) ? trim($_GET['info']) : '';
            $alertSuccess = isset($_GET['success']) ? trim($_GET['success']) : '';
        ?>

        <?php if ($alertError): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($alertError); ?></div>
        <?php endif; ?>

        <?php if ($alertInfo): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($alertInfo); ?></div>
        <?php endif; ?>

        <?php if ($alertSuccess): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($alertSuccess); ?></div>
        <?php endif; ?>

        <div class="card">
            <h2>Available Exams</h2>
            <?php if (empty($exams)): ?>
                <p>No exams available at the moment.</p>
            <?php else: ?>
                <div class="exams-grid">
                    <?php foreach ($exams as $exam): ?>
                        <?php
                        $now = new DateTime();
                        $startDate = new DateTime($exam['start_date']);
                        $endDate = new DateTime($exam['end_date']);
                        $canTake = ($now >= $startDate && $now <= $endDate);
                        $isPast = ($now > $endDate);
                        $hasSubmission = !empty($exam['submission_id']);
                        $submissionStatus = $exam['submission_status'] ?? null;
                        $securityTerminated = !empty($exam['security_terminated']);
                        $submissionComplete = $hasSubmission && $submissionStatus && $submissionStatus !== 'in_progress';
                        ?>
                        <div class="exam-card">
                            <h3><?php echo htmlspecialchars($exam['exam_title']); ?></h3>
                            <p><?php echo htmlspecialchars($exam['exam_description']); ?></p>
                            
                            <?php if ($hasSubmission || $securityTerminated): ?>
                                <div class="exam-status-tags">
                                    <?php if ($securityTerminated): ?>
                                        <span class="badge badge-security">Security Closed</span>
                                    <?php endif; ?>
                                    
                                    <?php if ($submissionStatus): ?>
                                        <span class="badge badge-<?php echo htmlspecialchars($submissionStatus); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $submissionStatus)); ?>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($exam['auto_corrected'])): ?>
                                        <span class="badge badge-auto">Auto-Corrected</span>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($exam['manually_reviewed'])): ?>
                                        <span class="badge badge-manual">Manual Review Complete</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <div class="exam-info">
                                <p><strong>Start:</strong> <?php echo date('Y-m-d H:i', strtotime($exam['start_date'])); ?></p>
                                <p><strong>End:</strong> <?php echo date('Y-m-d H:i', strtotime($exam['end_date'])); ?></p>
                                <p><strong>Duration:</strong> <?php echo $exam['duration_minutes']; ?> minutes</p>
                                <p><strong>Total Marks:</strong> <?php echo $exam['total_marks']; ?></p>
                            </div>
                            
                            <div class="exam-actions">
                                <?php if ($submissionComplete): ?>
                                    <a href="view_result.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-success">View Result</a>
                                <?php elseif ($submissionStatus === 'in_progress'): ?>
                                    <a href="take_exam.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-primary">Continue Exam</a>
                                <?php elseif ($canTake && !$securityTerminated): ?>
                                    <a href="take_exam.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-primary">Start Exam</a>
                                <?php elseif ($isPast): ?>
                                    <span class="btn btn-disabled">Exam Ended</span>
                                <?php else: ?>
                                    <span class="btn btn-disabled">Exam Not Started</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>

