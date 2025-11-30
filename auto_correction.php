<?php
/**
 * Auto-Correction System
 * Evaluates descriptive answers using keyword matching and similarity scoring
 */

require_once __DIR__ . '/encryption.php';

class AutoCorrection {
    private static $mcqOptionCache = [];
    
    /**
     * Calculate keyword match score
     * @param string $answer Student answer
     * @param array $keywords Array of keywords
     * @return float Score from 0 to 100
     */
    public static function keywordMatchScore($answer, $keywords) {
        if (empty($keywords) || empty($answer)) {
            return 0;
        }
        
        $answer = strtolower($answer);
        $keywordArray = is_array($keywords) ? $keywords : json_decode($keywords, true);
        
        if (!is_array($keywordArray)) {
            return 0;
        }
        
        $foundKeywords = 0;
        $totalKeywords = count($keywordArray);
        
        foreach ($keywordArray as $keyword) {
            $keyword = strtolower(trim($keyword));
            if (strpos($answer, $keyword) !== false) {
                $foundKeywords++;
            }
        }
        
        if ($totalKeywords == 0) {
            return 0;
        }
        
        return ($foundKeywords / $totalKeywords) * 100;
    }
    
    /**
     * Calculate similarity score using Levenshtein distance
     * @param string $answer1 First answer
     * @param string $answer2 Second answer
     * @return float Similarity score from 0 to 100
     */
    public static function similarityScore($answer1, $answer2) {
        if (empty($answer1) || empty($answer2)) {
            return 0;
        }
        
        $answer1 = strtolower(trim($answer1));
        $answer2 = strtolower(trim($answer2));
        
        // Calculate Levenshtein distance
        $distance = levenshtein($answer1, $answer2);
        $maxLength = max(strlen($answer1), strlen(preg_replace('/\s+/', '', $answer2))); // Use strlen on word-stripped answer2 for better similarity in short answers
        
        if ($maxLength == 0) {
            return 100;
        }
        
        // Convert distance to similarity percentage
        $similarity = (1 - ($distance / $maxLength)) * 100;
        
        // Also check word-level similarity
        $words1 = explode(' ', $answer1);
        $words2 = explode(' ', $answer2);
        // Remove empty strings from arrays
        $words1 = array_filter($words1);
        $words2 = array_filter($words2);
        
        $commonWords = count(array_intersect($words1, $words2));
        $totalWords = count(array_unique(array_merge($words1, $words2)));
        
        $wordSimilarity = $totalWords > 0 ? ($commonWords / $totalWords) * 100 : 0;
        
        // Average of both methods
        return ($similarity + $wordSimilarity) / 2;
    }
    
    /**
     * Auto-evaluate answer based on keywords and model answer
     * @param string $studentAnswer Decrypted student answer
     * @param string $modelAnswer Decrypted model answer
     * @param array $keywords Keywords array
     * @param int $maxMarks Maximum marks for the question
     * @param array $markingScheme Marking scheme JSON
     * @return array Evaluation result
     */
    public static function evaluateAnswer($studentAnswer, $modelAnswer, $keywords, $maxMarks, $markingScheme = null) {
        $keywordScore = self::keywordMatchScore($studentAnswer, $keywords);
        $similarityScore = self::similarityScore($studentAnswer, $modelAnswer);
        
        // Weight: 60% keyword match, 40% similarity
        $combinedScore = ($keywordScore * 0.6) + ($similarityScore * 0.4);
        
        // Calculate marks based on score
        $marks = ($combinedScore / 100) * $maxMarks;
        
        // Apply marking scheme if provided
        if ($markingScheme && is_array($markingScheme)) {
            $marks = self::applyMarkingScheme($marks, $combinedScore, $markingScheme, $maxMarks);
        }
        
        // Round to 2 decimal places
        $marks = round($marks, 2);
        
        return [
            'marks' => $marks,
            'keyword_score' => round($keywordScore, 2),
            'similarity_score' => round($similarityScore, 2),
            'combined_score' => round($combinedScore, 2),
            'max_marks' => $maxMarks
        ];
    }
    
    /**
     * Apply marking scheme to adjust marks
     * @param float $baseMarks Base calculated marks
     * @param float $score Combined score
     * @param array $markingScheme Marking scheme rules
     * @param int $maxMarks Maximum marks
     * @return float Adjusted marks
     */
    private static function applyMarkingScheme($baseMarks, $score, $markingScheme, $maxMarks) {
        // Simple implementation - can be enhanced
        if (isset($markingScheme['min_score_threshold'])) {
            $threshold = $markingScheme['min_score_threshold'];
            if ($score < $threshold) {
                // Apply penalty
                $penalty = isset($markingScheme['penalty_percentage']) ? $markingScheme['penalty_percentage'] : 0;
                $baseMarks = $baseMarks * (1 - $penalty / 100);
            }
        }
        
        // Ensure marks don't exceed max
        return min($baseMarks, $maxMarks);
    }
    
    /**
     * Auto-correct all answers for an exam submission
     * @param int $examId Exam ID
     * @param int $studentId Student ID
     * @return array Result
     */
    public static function autoCorrectSubmission($examId, $studentId) {
        require_once __DIR__ . '/../config/database.php';
        require_once __DIR__ . '/encryption.php';
        
        $db = getDB();
        if (!$db) {
            return ['success' => false, 'message' => 'Database connection failed'];
        }
        
        try {
            $db->beginTransaction();
            
            // Get all student answers for this exam
            $stmt = $db->prepare("
                SELECT sa.id, sa.answer_text_encrypted, eq.id as question_id, eq.marks, 
                        eq.keywords, eq.model_answer_encrypted, eq.question_type
                FROM student_answers sa
                JOIN exam_questions eq ON sa.question_id = eq.id
                WHERE sa.exam_id = :exam_id AND sa.student_id = :student_id AND sa.is_submitted = 1
            ");
            $stmt->execute(['exam_id' => $examId, 'student_id' => $studentId]);
            $answers = $stmt->fetchAll();
            
            $totalMarks = 0;
            
            foreach ($answers as $answer) {
                // Decrypt answers
                $studentAnswer = Encryption::decrypt($answer['answer_text_encrypted']);
                $modelAnswer = Encryption::decrypt($answer['model_answer_encrypted']);
                $keywords = json_decode($answer['keywords'], true);
                
                if ($answer['question_type'] === 'mcq') {
                    $evaluation = self::evaluateMcq($db, $answer['question_id'], $studentAnswer, $answer['marks']);
                } else {
                    // Evaluate descriptive
                    $evaluation = self::evaluateAnswer($studentAnswer, $modelAnswer, $keywords, $answer['marks']);
                }
                
                $totalMarks += $evaluation['marks'];
                
                // Check if evaluation already exists
                $evalStmt = $db->prepare("SELECT id FROM answer_evaluations WHERE answer_id = :answer_id");
                $evalStmt->execute(['answer_id' => $answer['id']]);
                $existing = $evalStmt->fetch();
                
                if ($existing) {
                    // Update existing evaluation
                    $updateStmt = $db->prepare("
                        UPDATE answer_evaluations 
                        SET auto_marks = :marks, keyword_match_score = :keyword_score,
                             similarity_score = :similarity_score, final_marks = :marks,
                             auto_evaluated_at = NOW()
                        WHERE answer_id = :answer_id
                    ");
                    $updateStmt->execute([
                        'marks' => $evaluation['marks'],
                        'keyword_score' => $evaluation['keyword_score'],
                        'similarity_score' => $evaluation['similarity_score'],
                        'answer_id' => $answer['id']
                    ]);
                } else {
                    // Insert new evaluation
                    $insertStmt = $db->prepare("
                        INSERT INTO answer_evaluations 
                        (answer_id, auto_marks, final_marks, keyword_match_score, similarity_score, auto_evaluated_at)
                        VALUES (:answer_id, :marks, :marks, :keyword_score, :similarity_score, NOW())
                    ");
                    $insertStmt->execute([
                        'answer_id' => $answer['id'],
                        'marks' => $evaluation['marks'],
                        'keyword_score' => $evaluation['keyword_score'],
                        'similarity_score' => $evaluation['similarity_score']
                    ]);
                }
            } // <--- This closing brace was missing and caused the error on the next line.

            // Update exam submission
            $subStmt = $db->prepare("
                UPDATE exam_submissions 
                SET auto_corrected = 1, total_marks_obtained = :marks, status = 'auto_corrected'
                WHERE exam_id = :exam_id AND student_id = :student_id
            ");
            $subStmt->execute([
                'marks' => $totalMarks,
                'exam_id' => $examId,
                'student_id' => $studentId
            ]);
            
            $db->commit();
            
            return ['success' => true, 'total_marks' => $totalMarks, 'message' => 'Auto-correction completed'];
            
        } catch(PDOException $e) {
            $db->rollBack();
            error_log("Auto-correction error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Auto-correction failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Evaluate MCQ answers.
     */
    private static function evaluateMcq(PDO $db, $questionId, $studentAnswer, $maxMarks)
    {
        $selected = self::parseMcqSelection($studentAnswer);
        $correctOptions = self::getMcqCorrectOptions($db, $questionId);

        $isCorrect = !empty($selected) && count($selected) === count($correctOptions)
            && empty(array_diff($selected, $correctOptions));

        $marks = $isCorrect ? $maxMarks : 0;

        return [
            'marks' => $marks,
            'keyword_score' => 0,
            'similarity_score' => 0,
            'combined_score' => $isCorrect ? 100 : 0,
            'max_marks' => $maxMarks
        ];
    }

    private static function parseMcqSelection($rawAnswer)
    {
        if (empty($rawAnswer)) {
            return [];
        }

        $decoded = json_decode($rawAnswer, true);
        if (isset($decoded['selected']) && is_array($decoded['selected'])) {
            return array_map('intval', $decoded['selected']);
        }
        if (is_array($decoded)) {
            return array_map('intval', $decoded);
        }
        return [];
    }

    private static function getMcqCorrectOptions(PDO $db, $questionId)
    {
        if (!isset(self::$mcqOptionCache[$questionId])) {
            $stmt = $db->prepare("
                SELECT id FROM exam_question_options 
                WHERE question_id = :question_id AND is_correct = 1
            ");
            $stmt->execute(['question_id' => $questionId]);
            self::$mcqOptionCache[$questionId] = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        }

        return self::$mcqOptionCache[$questionId];
    }
}
?>