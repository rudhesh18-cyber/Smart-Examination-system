<?php
require_once 'includes/auth.php';

// Redirect if already logged in
if (Auth::isLoggedIn()) {
    if (Auth::isStaff()) {
        header('Location: staff/dashboard.php');
    } else {
        header('Location: student/dashboard.php');
    }
    exit;
}

$error = '';
$success = '';

// Handle password fix
if (isset($_GET['fix_passwords'])) {
    require_once 'config/database.php';
    try {
        $db = getDB();
        if ($db) {
            // Generate proper password hashes
            $admin_hash = password_hash('admin123', PASSWORD_DEFAULT);
            $student_hash = password_hash('student123', PASSWORD_DEFAULT);
            
            // Fix admin
            $stmt = $db->prepare("UPDATE users SET password_hash = ?, email = ?, full_name = ?, user_type = 'staff', status = 'active' WHERE username = 'admin'");
            $stmt->execute([$admin_hash, 'admin@ses.com', 'System Administrator']);
            
            if ($stmt->rowCount() == 0) {
                $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, full_name, user_type, status) VALUES ('admin', 'admin@ses.com', ?, 'System Administrator', 'staff', 'active')");
                $stmt->execute([$admin_hash]);
            }
            
            // Fix student1
            $stmt = $db->prepare("UPDATE users SET password_hash = ?, email = ?, full_name = ?, user_type = 'student', status = 'active' WHERE username = 'student1'");
            $stmt->execute([$student_hash, 'student1@ses.com', 'Test Student']);
            
            if ($stmt->rowCount() == 0) {
                $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, full_name, user_type, status) VALUES ('student1', 'student1@ses.com', ?, 'Test Student', 'student', 'active')");
                $stmt->execute([$student_hash]);
            }
            
            $success = 'Passwords have been reset successfully! You can now login.';
        }
    } catch (Exception $e) {
        $error = 'Error fixing passwords: ' . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $user_type = $_POST['user_type'] ?? '';
    
    if (empty($username) || empty($password) || empty($user_type)) {
        $error = 'Please fill all fields';
    } else {
        $result = Auth::login($username, $password);
        
        if ($result['success']) {
            // Verify user type matches
            if ($result['user']['user_type'] !== $user_type) {
                Auth::logout();
                $error = 'Invalid login credentials for selected user type';
            } else {
                if ($user_type === 'staff') {
                    header('Location: staff/dashboard.php');
                } else {
                    header('Location: student/dashboard.php');
                }
                exit;
            }
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Smart Examination System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>Smart Examination System</h1>
                <p>Please login to continue</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" class="login-form">
                <div class="form-group">
                    <label for="user_type">Login As</label>
                    <select name="user_type" id="user_type" required>
                        <option value="">Select User Type</option>
                        <option value="staff">Staff</option>
                        <option value="student">Student</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required autocomplete="username">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>
            
            <div class="login-footer">
                <p style="margin-top: 10px;">
                    <a href="register.php" style="color: #4CAF50; font-size: 14px;">New Student? Register Here</a>
                </p>
                <?php if ($error && (strpos($error, 'Invalid username or password') !== false || strpos($error, 'Database connection') !== false)): ?>
                    <p style="margin-top: 15px; text-align: center;">
                        <a href="?fix_passwords=1" style="background: #4CAF50; color: white; padding: 8px 20px; text-decoration: none; border-radius: 5px; font-size: 14px; display: inline-block;">
                            🔧 Fix Password Problem (Click Here)
                        </a>
                    </p>
                    <p style="margin-top: 10px; text-align: center; font-size: 12px; color: #666;">
                        Or try: <a href="test_connection.php" style="color: #4CAF50;">Test Database Connection</a>
                    </p>
                <?php endif; ?>
            </div>
            
            <?php if (isset($_GET['fix_passwords']) && !$success): ?>
                <div class="alert alert-error" style="margin-top: 10px;">Fixing passwords... Please wait.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

