<?php
require_once '../includes/auth.php';
Auth::requireStudent();

require_once '../config/database.php';
require_once '../includes/schema_migrations.php';
require_once '../includes/encryption.php';
require_once '../includes/auto_correction.php';

function parseMcqAnswer(?string $encryptedPayload): array
{
    if (empty($encryptedPayload)) {
        return [];
    }

    $decoded = Encryption::decrypt($encryptedPayload);
    if (!$decoded) {
        return [];
    }

    $json = json_decode($decoded, true);
    if (isset($json['selected']) && is_array($json['selected'])) {
        return array_map('intval', $json['selected']);
    }

    if (is_array($json)) {
        return array_map('intval', $json);
    }

    return [];
}

$db = getDB();
SchemaMigrations::ensureExamSubmissionSecurityColumns($db);
SchemaMigrations::ensureMcqSupport($db);
$examId = intval($_GET['exam_id'] ?? 0);
$userId = Auth::getUserId();

// Check if student has access
$stmt = $db->prepare("
    SELECT e.*, ea.granted_at
    FROM exams e
    JOIN exam_access ea ON e.id = ea.exam_id
    WHERE e.id = :exam_id AND ea.student_id = :user_id AND e.status = 'published'
");
$stmt->execute(['exam_id' => $examId, 'user_id' => $userId]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: dashboard.php');
    exit;
}

// Check exam timing
$now = new DateTime();
$startDate = new DateTime($exam['start_date']);
$endDate = new DateTime($exam['end_date']);

if ($now < $startDate) {
    header('Location: dashboard.php?error=Exam has not started yet');
    exit;
}

if ($now > $endDate) {
    header('Location: dashboard.php?error=Exam has ended');
    exit;
}

// Initialize or get submission
$stmt = $db->prepare("SELECT * FROM exam_submissions WHERE exam_id = :exam_id AND student_id = :user_id");
$stmt->execute(['exam_id' => $examId, 'user_id' => $userId]);
$submission = $stmt->fetch();

$startTime = null;
if ($submission) {
    // Calculate remaining time
    $submittedAt = new DateTime($submission['submitted_at'] ?? 'now');
    $endTime = clone $submittedAt;
    $endTime->modify('+' . $exam['duration_minutes'] . ' minutes');
    
    if ($now > $endTime) {
        // Time expired
        $stmt = $db->prepare("
            UPDATE exam_submissions SET status = 'submitted', submitted_at = NOW()
            WHERE exam_id = :exam_id AND student_id = :user_id
        ");
        $stmt->execute(['exam_id' => $examId, 'user_id' => $userId]);
        header('Location: view_result.php?exam_id=' . $examId);
        exit;
    }
    
    $startTime = $submittedAt;
} else {
    // Create new submission
    $stmt = $db->prepare("
        INSERT INTO exam_submissions (exam_id, student_id, status)
        VALUES (:exam_id, :student_id, 'in_progress')
    ");
    $stmt->execute(['exam_id' => $examId, 'student_id' => $userId]);
    $startTime = new DateTime();
}

// Get questions
$stmt = $db->prepare("
    SELECT eq.*, sa.answer_text_encrypted
    FROM exam_questions eq
    LEFT JOIN student_answers sa ON eq.id = sa.question_id AND sa.student_id = :user_id
    WHERE eq.exam_id = :exam_id
    ORDER BY eq.display_order
");
$stmt->execute(['exam_id' => $examId, 'user_id' => $userId]);
$questions = $stmt->fetchAll();

$mcqQuestionIds = array_column(array_filter($questions, fn($q) => $q['question_type'] === 'mcq'), 'id');
$mcqOptionsMap = [];
if (!empty($mcqQuestionIds)) {
    $placeholders = implode(',', array_fill(0, count($mcqQuestionIds), '?'));
    $optStmt = $db->prepare("
        SELECT * FROM exam_question_options 
        WHERE question_id IN ($placeholders)
        ORDER BY display_order, id
    ");
    $optStmt->execute($mcqQuestionIds);
    while ($option = $optStmt->fetch()) {
        $mcqOptionsMap[$option['question_id']][] = $option;
    }
}

foreach ($questions as &$question) {
    if ($question['question_type'] === 'mcq') {
        $question['options'] = $mcqOptionsMap[$question['id']] ?? [];
    }
}
unset($question);


// Save answers
$autoSubmissionReason = '';
$securityTerminatedRequest = false;
$securityReasonRequest = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $autoSubmissionReason = trim($_POST['auto_submission_reason'] ?? '');
    $securityTerminatedRequest = isset($_POST['security_terminated']) && $_POST['security_terminated'] === '1';
    $securityReasonRequest = trim($_POST['security_reason'] ?? '');

    if (isset($_POST['save_answers'])) {
        try {
            $db->beginTransaction();
            
            foreach ($questions as $q) {
                $answerPayload = '';
                if ($q['question_type'] === 'mcq') {
                    $selectedOption = $_POST['mcq_answer_' . $q['id']] ?? null;
                    if ($selectedOption !== null && $selectedOption !== '') {
                        $answerPayload = json_encode(['selected' => [(int)$selectedOption]]);
                    }
                } else {
                    $answerPayload = $_POST['answer_' . $q['id']] ?? '';
                }
                
                if ($answerPayload !== '') {
                    $answerEncrypted = Encryption::encrypt($answerPayload);
                    
                    $stmt = $db->prepare("
                        INSERT INTO student_answers (exam_id, question_id, student_id, answer_text_encrypted, is_submitted)
                        VALUES (:exam_id, :question_id, :student_id, :answer, 0)
                        ON DUPLICATE KEY UPDATE answer_text_encrypted = :answer
                    ");
                    $stmt->execute([
                        'exam_id' => $examId,
                        'question_id' => $q['id'],
                        'student_id' => $userId,
                        'answer' => $answerEncrypted
                    ]);
                }
            }
            
            $db->commit();
            $success = 'Answers saved successfully!';
            
            // Reload questions
            $stmt = $db->prepare("
                SELECT eq.*, sa.answer_text_encrypted
                FROM exam_questions eq
                LEFT JOIN student_answers sa ON eq.id = sa.question_id AND sa.student_id = :user_id
                WHERE eq.exam_id = :exam_id
                ORDER BY eq.display_order
            ");
            $stmt->execute(['exam_id' => $examId, 'user_id' => $userId]);
            $questions = $stmt->fetchAll();
            
        } catch(PDOException $e) {
            $db->rollBack();
            $error = 'Error saving answers: ' . $e->getMessage();
        }
    } elseif (isset($_POST['submit_exam'])) {
        try {
            $db->beginTransaction();
            
            // Mark all answers as submitted
            foreach ($questions as $q) {
                $answerPayload = '';
                if ($q['question_type'] === 'mcq') {
                    $selectedOption = $_POST['mcq_answer_' . $q['id']] ?? null;
                    if ($selectedOption !== null && $selectedOption !== '') {
                        $answerPayload = json_encode(['selected' => [(int)$selectedOption]]);
                    }
                } else {
                    $answerPayload = $_POST['answer_' . $q['id']] ?? '';
                }
                
                if ($answerPayload !== '') {
                    $answerEncrypted = Encryption::encrypt($answerPayload);
                    
                    $stmt = $db->prepare("
                        INSERT INTO student_answers (exam_id, question_id, student_id, answer_text_encrypted, is_submitted)
                        VALUES (:exam_id, :question_id, :student_id, :answer, 1)
                        ON DUPLICATE KEY UPDATE answer_text_encrypted = :answer, is_submitted = 1
                    ");
                    $stmt->execute([
                        'exam_id' => $examId,
                        'question_id' => $q['id'],
                        'student_id' => $userId,
                        'answer' => $answerEncrypted
                    ]);
                }
            }
            
            // Update submission
            $timeTaken = (time() - $startTime->getTimestamp()) / 60; // minutes
            $stmt = $db->prepare("
                UPDATE exam_submissions 
                SET submitted_at = NOW(), time_taken_minutes = :time_taken, status = 'submitted',
                    security_terminated = :security_terminated, security_reason = :security_reason
                WHERE exam_id = :exam_id AND student_id = :user_id
            ");
            $stmt->execute([
                'exam_id' => $examId,
                'user_id' => $userId,
                'time_taken' => round($timeTaken),
                'security_terminated' => $securityTerminatedRequest ? 1 : 0,
                'security_reason' => $securityTerminatedRequest ? ($securityReasonRequest ?: $autoSubmissionReason ?: 'SECURITY_POLICY') : null
            ]);
            
            $db->commit();
            
            // Trigger auto-correction so marks are ready immediately
            $autoResult = AutoCorrection::autoCorrectSubmission($examId, $userId);
            if (!$autoResult['success']) {
                error_log('Auto-correction failed on submit: ' . $autoResult['message']);
            }

            if ($securityTerminatedRequest) {
                header('Location: dashboard.php?error=' . urlencode('Exam closed due to security policy. Please contact staff.'));
            } elseif ($autoSubmissionReason === 'TIMER_EXPIRED') {
                header('Location: dashboard.php?info=' . urlencode('Time limit reached. Your answers were submitted automatically.'));
            } else {
                header('Location: view_result.php?exam_id=' . $examId);
            }
            exit;
            
        } catch(PDOException $e) {
            $db->rollBack();
            $error = 'Error submitting exam: ' . $e->getMessage();
        }
    }
}

// Calculate remaining time
$endTime = clone $startTime;
$endTime->modify('+' . $exam['duration_minutes'] . ' minutes');
$remainingSeconds = max(0, $endTime->getTimestamp() - time());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Exam - SES</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="<?php echo SES_EDITOR_CDN; ?>" referrerpolicy="origin"></script>
    <script src="../assets/js/editor.js"></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="exam-header">
            <h1><?php echo htmlspecialchars($exam['exam_title']); ?></h1>
            <div class="timer" id="timer">Time Remaining: <span id="timer-display"></span></div>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="security-banner">
            <strong>Secure Exam Mode</strong>
            Leaving or switching the browser tab automatically submits and closes the exam. Keep this tab in focus until you finish.
        </div>
        
        <form method="POST" action="" id="exam-form">
            <input type="hidden" name="security_terminated" id="security_terminated" value="0">
            <input type="hidden" name="security_reason" id="security_reason" value="">
            <input type="hidden" name="auto_submission_reason" id="auto_submission_reason" value="">
            <?php foreach ($questions as $index => $q): ?>
                <div class="card question-card">
                    <div class="question-header">
                        <h3>Question <?php echo $index + 1; ?> (<?php echo $q['marks']; ?> Marks)</h3>
                    </div>
                    
                    <div class="question-content">
                        <?php echo Encryption::decrypt($q['question_text_encrypted']); ?>
                    </div>
                    
                    <div class="form-group">
                        <label>Your Answer:</label>
                        <?php if ($q['question_type'] === 'mcq'): ?>
                            <?php $selectedMcq = parseMcqAnswer($q['answer_text_encrypted'] ?? null); ?>
                            <div class="mcq-option-group">
                                <?php foreach ($q['options'] ?? [] as $option): ?>
                                    <label class="mcq-option-item">
                                        <input type="radio" name="mcq_answer_<?php echo $q['id']; ?>" value="<?php echo $option['id']; ?>" <?php echo in_array((int)$option['id'], $selectedMcq, true) ? 'checked' : ''; ?>>
                                        <span><?php echo htmlspecialchars($option['option_text']); ?></span>
                                    </label>
                                <?php endforeach; ?>

                                <?php if (empty($q['options'])): ?>
                                    <p class="text-muted">No options configured for this question.</p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <textarea id="answer_<?php echo $q['id']; ?>" class="answer-editor" name="answer_<?php echo $q['id']; ?>"><?php echo $q['answer_text_encrypted'] ? Encryption::decrypt($q['answer_text_encrypted']) : ''; ?></textarea>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div class="form-actions">
                <button type="submit" name="save_answers" class="btn btn-secondary">Save Answers</button>
                <button type="submit" name="submit_exam" value="1" id="submit_exam_button" class="btn btn-primary">Submit Exam</button>
            </div>
        </form>
    </div>
    
    <script>
        let autoSubmitInProgress = false;

        document.addEventListener('DOMContentLoaded', function() {
            if (typeof initSesEditor === 'function') {
                initSesEditor('.answer-editor', { height: 320 });
            }

            const examForm = document.getElementById('exam-form');
            if (examForm) {
                examForm.addEventListener('submit', function() {
                    if (window.tinymce) {
                        tinymce.triggerSave();
                    }
                });
            }

            const submitBtn = document.getElementById('submit_exam_button');
            if (submitBtn) {
                submitBtn.addEventListener('click', function(event) {
                    if (!confirm('Are you sure you want to submit? You cannot change answers after submission.')) {
                        event.preventDefault();
                    }
                });
            }
        });

        function submitExamAutomatically(reason, isSecurity) {
            if (autoSubmitInProgress) {
                return;
            }
            autoSubmitInProgress = true;

            if (window.tinymce) {
                tinymce.triggerSave();
            }

            const form = document.getElementById('exam-form');
            if (!form) {
                return;
            }

            document.getElementById('auto_submission_reason').value = reason || '';
            document.getElementById('security_terminated').value = isSecurity ? '1' : '0';
            document.getElementById('security_reason').value = isSecurity ? reason : '';

            const submitInput = document.createElement('input');
            submitInput.type = 'hidden';
            submitInput.name = 'submit_exam';
            submitInput.value = '1';
            form.appendChild(submitInput);

            form.submit();
        }
        
        // Timer
        let remainingSeconds = <?php echo $remainingSeconds; ?>;
        
        function updateTimer() {
            if (remainingSeconds <= 0) {
                document.getElementById('timer-display').textContent = 'Time Up!';
                if (!autoSubmitInProgress) {
                    alert('Time is up! Your exam will be submitted automatically.');
                    submitExamAutomatically('TIMER_EXPIRED', false);
                }
                return;
            }
            
            const hours = Math.floor(remainingSeconds / 3600);
            const minutes = Math.floor((remainingSeconds % 3600) / 60);
            const seconds = remainingSeconds % 60;
            
            const display = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
            document.getElementById('timer-display').textContent = display;
            
            remainingSeconds--;
        }
        
        updateTimer();
        setInterval(updateTimer, 1000);
        
        // Auto-save every 30 seconds
        setInterval(function() {
            if (autoSubmitInProgress) {
                return;
            }
            if (remainingSeconds > 60) { // Don't auto-save in last minute
                if (window.tinymce) {
                    tinymce.triggerSave();
                }
                const saveButton = document.querySelector('[name="save_answers"]');
                if (saveButton) {
                    saveButton.click();
                }
            }
        }, 30000);

        document.addEventListener('visibilitychange', function() {
            if (document.hidden && !autoSubmitInProgress) {
                alert('Security alert: Switching tabs closes the exam.');
                submitExamAutomatically('TAB_SWITCH', true);
            }
        });
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



