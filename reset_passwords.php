<?php
/**
 * Reset Passwords - Simple one-click solution
 * இந்த script passwords ஐ reset பண்ணும்
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

// Get action
$action = $_GET['action'] ?? '';

if ($action === 'fix' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Fix passwords
    try {
        $db = getDB();
        
        if (!$db) {
            die("Database connection failed!");
        }
        
        $users = [
            ['username' => 'admin', 'password' => 'admin123', 'email' => 'admin@ses.com', 'full_name' => 'System Administrator', 'user_type' => 'staff'],
            ['username' => 'student1', 'password' => 'student123', 'email' => 'student1@ses.com', 'full_name' => 'Test Student', 'user_type' => 'student']
        ];
        
        foreach ($users as $user) {
            $hash = password_hash($user['password'], PASSWORD_DEFAULT);
            
            // Check if exists
            $stmt = $db->prepare("SELECT id FROM users WHERE username = :username");
            $stmt->execute(['username' => $user['username']]);
            
            if ($stmt->fetch()) {
                // Update
                $stmt = $db->prepare("UPDATE users SET password_hash = :hash, email = :email, full_name = :name, user_type = :type, status = 'active' WHERE username = :username");
                $stmt->execute([
                    'hash' => $hash,
                    'email' => $user['email'],
                    'name' => $user['full_name'],
                    'type' => $user['user_type'],
                    'username' => $user['username']
                ]);
            } else {
                // Insert
                $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, full_name, user_type, status) VALUES (:username, :email, :hash, :name, :type, 'active')");
                $stmt->execute([
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'hash' => $hash,
                    'name' => $user['full_name'],
                    'type' => $user['user_type']
                ]);
            }
        }
        
        header('Location: login.php?success=passwords_fixed');
        exit;
        
    } catch (Exception $e) {
        die("Error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Passwords</title>
    <style>
        body { font-family: Arial; max-width: 600px; margin: 100px auto; padding: 20px; background: #f5f5f5; }
        .box { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; margin-bottom: 20px; }
        p { color: #666; line-height: 1.6; }
        .btn { background: #4CAF50; color: white; padding: 12px 30px; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; text-decoration: none; display: inline-block; margin: 10px 5px; }
        .btn:hover { background: #45a049; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
        form { margin-top: 20px; }
    </style>
</head>
<body>
    <div class="box">
        <h1>🔧 Reset Default Passwords</h1>
        <p>இந்த script default user passwords ஐ reset பண்ணும் / This will reset default user passwords.</p>
        
        <div class="warning">
            <strong>⚠️ Warning:</strong> This will reset passwords for:
            <ul>
                <li><strong>Staff:</strong> admin / admin123</li>
                <li><strong>Student:</strong> student1 / student123</li>
            </ul>
        </div>
        
        <form method="POST" action="?action=fix">
            <button type="submit" class="btn">Reset Passwords Now</button>
            <a href="login.php" class="btn btn-secondary">Cancel / Cancel</a>
        </form>
        
        <p style="margin-top: 30px; font-size: 14px; color: #999;">
            After reset, you can login with the credentials shown above.
        </p>
    </div>
</body>
</html>



