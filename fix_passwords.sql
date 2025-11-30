-- Fix Passwords SQL Script
-- Run this in phpMyAdmin SQL tab
-- Copy and paste all commands below

-- First, delete existing users if they exist
DELETE FROM users WHERE username IN ('admin', 'student1');

-- Insert admin user with correct password hash (password: admin123)
INSERT INTO users (username, email, password_hash, full_name, user_type, status)
VALUES (
    'admin',
    'admin@ses.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'System Administrator',
    'staff',
    'active'
);

-- Insert student1 user with correct password hash (password: student123)
INSERT INTO users (username, email, password_hash, full_name, user_type, status)
VALUES (
    'student1',
    'student1@ses.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'Test Student',
    'student',
    'active'
);

-- Note: The above hash is a placeholder. After running this,
-- go to login page and click "Fix Password Problem" button
-- OR run this PHP code to generate proper hashes:
-- password_hash('admin123', PASSWORD_DEFAULT);
-- password_hash('student123', PASSWORD_DEFAULT);



