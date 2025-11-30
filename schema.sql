-- Smart Examination System (SES) Database Schema
-- Create Database
CREATE DATABASE IF NOT EXISTS smart_exam_system;
USE smart_exam_system;

-- Users Table (Students and Staff)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    user_type ENUM('student', 'staff') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive') DEFAULT 'active',
    INDEX idx_username (username),
    INDEX idx_user_type (user_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Exams Table
CREATE TABLE IF NOT EXISTS exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_title VARCHAR(255) NOT NULL,
    exam_description TEXT,
    created_by INT NOT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    duration_minutes INT NOT NULL,
    total_marks INT NOT NULL,
    status ENUM('draft', 'published', 'completed', 'cancelled') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Exam Questions Table
CREATE TABLE IF NOT EXISTS exam_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    question_text_encrypted TEXT NOT NULL, -- Encrypted question content
    marks INT NOT NULL, -- 2, 6, or 10 marks
    question_type ENUM('descriptive', 'short_answer', 'essay') DEFAULT 'descriptive',
    keywords TEXT, -- JSON array of keywords for auto-correction
    model_answer_encrypted TEXT, -- Encrypted model answer
    marking_scheme JSON, -- JSON object with marking criteria
    display_order INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    INDEX idx_exam_id (exam_id),
    INDEX idx_marks (marks)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Student Answers Table
CREATE TABLE IF NOT EXISTS student_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    question_id INT NOT NULL,
    student_id INT NOT NULL,
    answer_text_encrypted TEXT NOT NULL, -- Encrypted student answer
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_submitted BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES exam_questions(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_answer (exam_id, question_id, student_id),
    INDEX idx_exam_student (exam_id, student_id),
    INDEX idx_submitted (is_submitted)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Exam Submissions Table
CREATE TABLE IF NOT EXISTS exam_submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    student_id INT NOT NULL,
    submitted_at TIMESTAMP NULL,
    time_taken_minutes INT,
    auto_corrected BOOLEAN DEFAULT FALSE,
    manually_reviewed BOOLEAN DEFAULT FALSE,
    security_terminated BOOLEAN DEFAULT FALSE,
    security_reason VARCHAR(255) DEFAULT NULL,
    total_marks_obtained DECIMAL(10,2) DEFAULT 0,
    status ENUM('in_progress', 'submitted', 'auto_corrected', 'manually_reviewed') DEFAULT 'in_progress',
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_submission (exam_id, student_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Answer Evaluations Table
CREATE TABLE IF NOT EXISTS answer_evaluations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    answer_id INT NOT NULL,
    auto_marks DECIMAL(5,2) DEFAULT 0,
    manual_marks DECIMAL(5,2) DEFAULT NULL,
    final_marks DECIMAL(5,2) NOT NULL,
    keyword_match_score DECIMAL(5,2) DEFAULT 0,
    similarity_score DECIMAL(5,2) DEFAULT 0,
    evaluated_by INT, -- Staff member who manually reviewed
    evaluation_notes TEXT,
    auto_evaluated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    manually_evaluated_at TIMESTAMP NULL,
    FOREIGN KEY (answer_id) REFERENCES student_answers(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_answer_id (answer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Exam Access Table (which students can access which exams)
CREATE TABLE IF NOT EXISTS exam_access (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    student_id INT NOT NULL,
    granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_access (exam_id, student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin/staff user (password: admin123 - should be changed)
INSERT INTO users (username, email, password_hash, full_name, user_type) VALUES
('admin', 'admin@ses.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'staff')
ON DUPLICATE KEY UPDATE username=username;

-- Insert sample student (password: student123 - should be changed)
INSERT INTO users (username, email, password_hash, full_name, user_type) VALUES
('student1', 'student1@ses.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Test Student', 'student')
ON DUPLICATE KEY UPDATE username=username;



