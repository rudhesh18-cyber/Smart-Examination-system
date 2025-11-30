<?php
/**
 * Lightweight schema migration helpers.
 * Automatically ensures columns required by new features exist.
 */

class SchemaMigrations
{
    private static $checks = [];

    /**
     * Ensure exam_submissions has security lockdown columns.
     *
     * @param PDO $db
     * @return void
     */
    public static function ensureExamSubmissionSecurityColumns(PDO $db): void
    {
        $key = 'exam_submissions.security';
        if (isset(self::$checks[$key])) {
            return;
        }

        try {
            $hasTerminated = $db->query("SHOW COLUMNS FROM exam_submissions LIKE 'security_terminated'")->fetch();
            if (!$hasTerminated) {
                $db->exec("ALTER TABLE exam_submissions ADD COLUMN security_terminated TINYINT(1) DEFAULT 0 AFTER manually_reviewed");
            }

            $hasReason = $db->query("SHOW COLUMNS FROM exam_submissions LIKE 'security_reason'")->fetch();
            if (!$hasReason) {
                $db->exec("ALTER TABLE exam_submissions ADD COLUMN security_reason VARCHAR(255) NULL AFTER security_terminated");
            }
        } catch (PDOException $e) {
            error_log('Schema migration failed: ' . $e->getMessage());
        }

        self::$checks[$key] = true;
    }

    /**
     * Ensure MCQ support tables/columns exist.
     */
    public static function ensureMcqSupport(PDO $db): void
    {
        $key = 'exam_questions.mcq';
        if (isset(self::$checks[$key])) {
            return;
        }

        try {
            $column = $db->query("SHOW COLUMNS FROM exam_questions LIKE 'question_type'")->fetch();
            if ($column && strpos($column['Type'], 'mcq') === false) {
                $db->exec("
                    ALTER TABLE exam_questions 
                    MODIFY question_type ENUM('descriptive','short_answer','essay','mcq') DEFAULT 'descriptive'
                ");
            }

            $db->exec("
                CREATE TABLE IF NOT EXISTS exam_question_options (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    question_id INT NOT NULL,
                    option_text VARCHAR(1024) NOT NULL,
                    is_correct TINYINT(1) DEFAULT 0,
                    display_order INT DEFAULT 1,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (question_id) REFERENCES exam_questions(id) ON DELETE CASCADE,
                    INDEX idx_question (question_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");
        } catch (PDOException $e) {
            error_log('Schema migration mcq failed: ' . $e->getMessage());
        }

        self::$checks[$key] = true;
    }

    /**
     * Ensure exams table has share_code column for shareable links.
     */
    public static function ensureExamShareCode(PDO $db): void
    {
        $key = 'exams.share_code';
        if (isset(self::$checks[$key])) {
            return;
        }

        try {
            $hasShare = $db->query("SHOW COLUMNS FROM exams LIKE 'share_code'")->fetch();
            if (!$hasShare) {
                $db->exec("ALTER TABLE exams ADD COLUMN share_code VARCHAR(64) NULL AFTER status");
            }
        } catch (PDOException $e) {
            error_log('Schema migration share_code failed: ' . $e->getMessage());
        }

        self::$checks[$key] = true;
    }
}

