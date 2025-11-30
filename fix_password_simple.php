<?php
/**
 * Simple Password Fix - Run from browser
 * Browser இல் இந்த file open பண்ணினால் passwords auto fix ஆகிவிடும்
 */

// Check if this is a POST request to actually fix
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    require_once 'config/database.php';
    
    try {
        $db = getDB();
        if (!$db) die("Database connection failed!");
        
        // Password hashes (for admin123 and student123)
        $admin_hash = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy';
        $student_hash = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy';
        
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
        
        header('Location: login.php?fixed=1');
        exit;
        
    } catch (Exception $e) {
        die("Error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Fix Passwords</title>
    <style>
        body { font-family: Arial; max-width: 600px; margin: 100px auto; padding: 20px; background: #f0f0f0; }
        .box { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .btn { background: #4CAF50; color: white; padding: 12px 25px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; margin: 10px 5px; }
        .btn:hover { background: #45a049; }
        .warning { background: #fff3cd; padding: 15px; margin: 20px 0; border-left: 4px solid #ffc107; }
    </style>
</head>
<body>
    <div class="box">
        <h1>🔧 Fix Passwords</h1>
        <p>This will reset default passwords.</p>
        <div class="warning">
            <strong>Will reset:</strong><br>
            Staff: admin / admin123<br>
            Student: student1 / student123
        </div>
        <form method="POST">
            <button type="submit" name="confirm" value="1" class="btn">Fix Passwords Now</button>
            <a href="login.php" style="padding: 12px 25px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px; display: inline-block;">Cancel</a>
        </form>
    </div>
</body>
</html>



