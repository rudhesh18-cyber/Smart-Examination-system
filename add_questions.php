<?php
require_once '../includes/auth.php';
Auth::requireStaff();

require_once '../config/database.php';
require_once '../includes/schema_migrations.php';
require_once '../includes/encryption.php';

$db = getDB();
SchemaMigrations::ensureMcqSupport($db);
$examId = intval($_GET['exam_id'] ?? 0);
$error = '';
$success = '';

// Verify exam ownership
$stmt = $db->prepare("SELECT * FROM exams WHERE id = :id AND created_by = :user_id");
$stmt->execute(['id' => $examId, 'user_id' => Auth::getUserId()]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: dashboard.php');
    exit;
}

// Get existing questions
$stmt = $db->prepare("SELECT * FROM exam_questions WHERE exam_id = :exam_id ORDER BY display_order");
$stmt->execute(['exam_id' => $examId]);
$questions = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    $question_text = trim($_POST['question_text'] ?? '');
    $marks = intval($_POST['marks'] ?? 0);
    $question_type = $_POST['question_type'] ?? 'descriptive';
    $keywords = trim($_POST['keywords'] ?? '');
    $model_answer = $_POST['model_answer'] ?? '';

    $isMcq = $question_type === 'mcq';
    $mcqOptions = [];
    $mcqErrors = [];

    if ($isMcq) {
        $texts = $_POST['mcq_option_text'] ?? [];
        $correctIndex = isset($_POST['mcq_correct']) ? intval($_POST['mcq_correct']) : -1;

        foreach ($texts as $index => $text) {
            $text = trim($text);
            if ($text === '') {
                continue;
            }
            $mcqOptions[] = [
                'text' => $text,
                'is_correct' => ($index === $correctIndex)
            ];
        }

        if (count($mcqOptions) < 2) {
            $mcqErrors[] = 'Provide at least two options for MCQ questions.';
        }
        if (!array_filter($mcqOptions, fn($opt) => $opt['is_correct'])) {
            $mcqErrors[] = 'Select the correct option for the MCQ.';
        }
    }
    
    $fieldsValid = !empty($question_text) && in_array($marks, [2, 6, 10]);
    if (!$fieldsValid) {
        $error = 'Please fill all required fields. Marks must be 2, 6, or 10.';
    } elseif ($isMcq && !empty($mcqErrors)) {
        $error = implode(' ', $mcqErrors);
    } elseif (!$isMcq && empty($keywords)) {
        $error = 'Please provide keywords for descriptive questions.';
    } elseif (!$isMcq && empty($model_answer)) {
        $error = 'Model answer is required for descriptive questions.';
    } else {
        try {
            $question_encrypted = Encryption::encrypt($question_text);
            $model_answer_encrypted = Encryption::encrypt($model_answer);
            $keywordArray = $isMcq ? [] : array_filter(array_map('trim', explode(',', $keywords)));
            $keywordsValue = $isMcq ? null : json_encode($keywordArray);

            $displayOrder = count($questions) + 1;

            $stmt = $db->prepare("
                INSERT INTO exam_questions 
                (exam_id, question_text_encrypted, marks, question_type, keywords, model_answer_encrypted, display_order)
                VALUES (:exam_id, :question_text, :marks, :question_type, :keywords, :model_answer, :display_order)
            ");
            $stmt->execute([
                'exam_id' => $examId,
                'question_text' => $question_encrypted,
                'marks' => $marks,
                'question_type' => $question_type,
                'keywords' => $keywordsValue,
                'model_answer' => $model_answer_encrypted,
                'display_order' => $displayOrder
            ]);

            $questionId = $db->lastInsertId();

            if ($isMcq) {
                $optionStmt = $db->prepare("
                    INSERT INTO exam_question_options (question_id, option_text, is_correct, display_order)
                    VALUES (:question_id, :option_text, :is_correct, :display_order)
                ");
                foreach ($mcqOptions as $idx => $option) {
                    $optionStmt->execute([
                        'question_id' => $questionId,
                        'option_text' => $option['text'],
                        'is_correct' => $option['is_correct'] ? 1 : 0,
                        'display_order' => $idx + 1
                    ]);
                }
            }
            
            $stmt = $db->prepare("
                UPDATE exams SET total_marks = (
                    SELECT COALESCE(SUM(marks), 0) FROM exam_questions WHERE exam_id = :exam_id
                ) WHERE id = :exam_id
            ");
            $stmt->execute(['exam_id' => $examId]);
            
            $success = 'Question added successfully!';
            header('Location: add_questions.php?exam_id=' . $examId);
            exit;
        } catch(PDOException $e) {
            $error = 'Error adding question: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Questions - SES</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="<?php echo SES_EDITOR_CDN; ?>" referrerpolicy="origin"></script>
    <script src="../assets/js/editor.js"></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Add Questions: <?php echo htmlspecialchars($exam['exam_title']); ?></h1>
            <div>
                <a href="publish_exam.php?exam_id=<?php echo $examId; ?>" class="btn btn-success">Publish Exam</a>
                <a href="dashboard.php" class="btn btn-secondary">Back</a>
            </div>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2>Add New Question</h2>
            <form method="POST" action="" id="question-form">
                <div class="form-group">
                    <label for="marks">Marks * (1, 2, 6, 10)</label>
                    <select id="marks" name="marks" required>
                        <option value="">Select Marks</option>
                        <option value="1">1 Mark</option>
                        <option value="2">2 Marks</option>
                        <option value="6">6 Marks</option>
                        <option value="10">10 Marks</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="question_type">Question Type</label>
                    <select id="question_type" name="question_type" required>
                        <option value="descriptive">Descriptive</option>
                        <option value="short_answer">Short Answer</option>
                        <option value="essay">Essay</option>
                        <option value="mcq">Multiple Choice (MCQ)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="question_text">Question Text *</label>
                    <textarea id="question_text" name="question_text"></textarea>
                    <small class="editor-support-hint">Use the toolbar to change fonts (Times New Roman), colors, spacing, superscript/subscript, tables, shapes, and math symbols.</small>
                </div>

                <div class="form-group mcq-only" id="mcq-options-section">
                    <label>MCQ Options *</label>
                    <div id="mcq-options-list"></div>
                    <button type="button" class="btn btn-ghost btn-sm" id="add-mcq-option">Add Option</button>
                    <small>Provide at least two options and mark the correct one.</small>
                </div>
                
                <div class="form-group descriptive-only">
                    <label for="keywords">Keywords (comma-separated) *</label>
                    <input type="text" id="keywords" name="keywords" placeholder="keyword1, keyword2, keyword3">
                    <small>Enter keywords separated by commas for auto-correction</small>
                </div>
                
                <div class="form-group descriptive-only">
                    <label for="model_answer">Model Answer *</label>
                    <textarea id="model_answer" name="model_answer"></textarea>
                    <small class="editor-support-hint">Provide the ideal answer with any required formatting, formulae, or tables.</small>
                </div>
                
                <button type="submit" name="add_question" class="btn btn-primary">Add Question</button>
            </form>
        </div>
        
        <div class="card">
            <h2>Existing Questions (<?php echo count($questions); ?>)</h2>
            <?php if (empty($questions)): ?>
                <p>No questions added yet.</p>
            <?php else: ?>
                <div class="questions-list">
                    <?php foreach ($questions as $index => $q): ?>
                        <div class="question-item">
                            <div class="question-header">
                                <strong>Question <?php echo $index + 1; ?> - <?php echo $q['marks']; ?> Marks</strong>
                            </div>
                            <div class="question-content">
                                <?php echo Encryption::decrypt($q['question_text_encrypted']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof initSesEditor === 'function') {
                initSesEditor('#question_text', { height: 340 });
                initSesEditor('#model_answer', { height: 240 });
            }

            var questionForm = document.getElementById('question-form');
            if (questionForm) {
                questionForm.addEventListener('submit', function() {
                    if (window.tinymce) {
                        tinymce.triggerSave();
                    }
                });
            }

            const questionTypeSelect = document.getElementById('question_type');
            const mcqSection = document.getElementById('mcq-options-section');
            const descriptiveSections = document.querySelectorAll('.descriptive-only');
            const keywordInput = document.getElementById('keywords');
            const modelField = document.getElementById('model_answer');
            const addOptionBtn = document.getElementById('add-mcq-option');
            const mcqList = document.getElementById('mcq-options-list');

            function toggleQuestionTypeUI() {
                const isMcq = questionTypeSelect.value === 'mcq';
                mcqSection.style.display = isMcq ? 'block' : 'none';
                descriptiveSections.forEach(section => {
                    section.style.display = isMcq ? 'none' : 'block';
                });
                if (keywordInput) keywordInput.required = !isMcq;
                if (modelField) modelField.required = !isMcq;
            }

            let mcqOptionCount = 0;

            function reindexMcqOptions() {
                const rows = mcqList.querySelectorAll('.mcq-option-row');
                rows.forEach((row, index) => {
                    row.querySelector('input[type="radio"]').value = index;
                });
            }

            function addMcqOption(value = '', isCorrect = false) {
                const row = document.createElement('div');
                row.className = 'mcq-option-row';
                row.innerHTML = `
                    <div class="mcq-option-radio">
                        <input type="radio" name="mcq_correct" value="${mcqOptionCount}" ${isCorrect ? 'checked' : ''}>
                        <span>Correct</span>
                    </div>
                    <input type="text" name="mcq_option_text[]" value="${value}" placeholder="Option text" class="mcq-option-input">
                    <button type="button" class="btn btn-ghost btn-sm remove-mcq-option">Remove</button>
                `;

                row.querySelector('.remove-mcq-option').addEventListener('click', () => {
                    row.remove();
                    reindexMcqOptions();
                });

                mcqList.appendChild(row);
                mcqOptionCount++;
                reindexMcqOptions();
            }

            if (addOptionBtn) {
                addOptionBtn.addEventListener('click', function() {
                    addMcqOption();
                });
            }

            // Seed with default options
            addMcqOption();
            addMcqOption();

            questionTypeSelect.addEventListener('change', toggleQuestionTypeUI);
            toggleQuestionTypeUI();
        });
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>



