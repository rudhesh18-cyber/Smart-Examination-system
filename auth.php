<?php
/**
 * Authentication Functions
 * Handles user login, session management
 */

session_start();

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

class Auth {
    
    /**
     * Login user
     * @param string $username
     * @param string $password
     * @return array ['success' => bool, 'message' => string, 'user' => array]
     */
    public static function login($username, $password) {
        $db = getDB();
        
        if (!$db) {
            return ['success' => false, 'message' => 'Database connection failed'];
        }
        
        try {
            $stmt = $db->prepare("SELECT id, username, email, password_hash, full_name, user_type, status FROM users WHERE username = :username");
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                if ($user['status'] !== 'active') {
                    return ['success' => false, 'message' => 'Your account is inactive. Please contact administrator.'];
                }
                
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['logged_in'] = true;
                
                return ['success' => true, 'message' => 'Login successful', 'user' => $user];
            } else {
                return ['success' => false, 'message' => 'Invalid username or password'];
            }
        } catch(PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during login'];
        }
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }
    
    /**
     * Check if user is logged in
     * @return bool
     */
    public static function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Check if user is staff
     * @return bool
     */
    public static function isStaff() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'staff';
    }
    
    /**
     * Check if user is student
     * @return bool
     */
    public static function isStudent() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'student';
    }
    
    /**
     * Get current user ID
     * @return int|null
     */
    public static function getUserId() {
        return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    }
    
    /**
     * Require login - redirect if not logged in
     */
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header('Location: /login.php');
            exit;
        }
    }
    
    /**
     * Require staff - redirect if not staff
     */
    public static function requireStaff() {
        self::requireLogin();
        if (!self::isStaff()) {
            header('Location: /student/dashboard.php');
            exit;
        }
    }
    
    /**
     * Require student - redirect if not student
     */
    public static function requireStudent() {
        self::requireLogin();
        if (!self::isStudent()) {
            header('Location: /staff/dashboard.php');
            exit;
        }
    }
}
?>



