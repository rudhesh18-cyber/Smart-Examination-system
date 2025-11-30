<?php
/**
 * Fix Password Hashes - Reset Default User Passwords
 * இந்த script default user passwords ஐ fix செய்யும்
 * Run this once: http://localhost/newsr/fix_passwords.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

echo "<!DOCTYPE html>";
echo "<html><head><meta charset='UTF-8'><title>Fix Passwords</title>";
echo "<style>body{font-family:Arial;max-width:800px;margin:50px auto;padding:20px;}";
echo ".success{background:#d4edda;color:#155724;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".error{background:#f8d7da;color:#721c24;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".info{background:#d1ecf1;color:#0c5460;padding:15px;border-radius:5px;margin:10px 0;}";
echo "table{border-collapse:collapse;width:100%;margin:20px 0;}";
echo "th,td{border:1px solid #ddd;padding:10px;text-align:left;}";
echo "th{background:#4CAF50;color:white;}</style></head><body>";

echo "<h2>🔧 Password Fix Script / கடவுச்சொல் சரி செய்தல்</h2>";
echo "<hr>";

// Connect to database
try {
    $db = getDB();
    
    if (!$db) {
        throw new Exception("Database connection failed!");
    }
    
    echo "<div class='success'>✅ Database connection successful!</div>";
    
    // Default passwords
    $users = [
        [
            'username' => 'admin',
            'password' => 'admin123',
            'email' => 'admin@ses.com',
            'full_name' => 'System Administrator',
            'user_type' => 'staff'
        ],
        [
            'username' => 'student1',
            'password' => 'student123',
            'email' => 'student1@ses.com',
            'full_name' => 'Test Student',
            'user_type' => 'student'
        ]
    ];
    
    echo "<div class='info'>";
    echo "<h3>Fixing passwords for default users...</h3>";
    echo "<ul>";
    echo "<li><strong>Staff:</strong> admin / admin123</li>";
    echo "<li><strong>Student:</strong> student1 / student123</li>";
    echo "</ul>";
    echo "</div>";
    
    $results = [];
    
    foreach ($users as $user) {
        // Generate proper password hash
        $password_hash = password_hash($user['password'], PASSWORD_DEFAULT);
        
        // Check if user exists
        $stmt = $db->prepare("SELECT id, username FROM users WHERE username = :username");
        $stmt->execute(['username' => $user['username']]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Update existing user
            $stmt = $db->prepare("
                UPDATE users 
                SET password_hash = :password_hash,
                    email = :email,
                    full_name = :full_name,
                    user_type = :user_type,
                    status = 'active'
                WHERE username = :username
            ");
            
            $stmt->execute([
                'password_hash' => $password_hash,
                'email' => $user['email'],
                'full_name' => $user['full_name'],
                'user_type' => $user['user_type'],
                'username' => $user['username']
            ]);
            
            $results[] = [
                'username' => $user['username'],
                'action' => 'Updated',
                'status' => 'success'
            ];
            
        } else {
            // Insert new user
            $stmt = $db->prepare("
                INSERT INTO users (username, email, password_hash, full_name, user_type, status)
                VALUES (:username, :email, :password_hash, :full_name, :user_type, 'active')
            ");
            
            $stmt->execute([
                'username' => $user['username'],
                'email' => $user['email'],
                'password_hash' => $password_hash,
                'full_name' => $user['full_name'],
                'user_type' => $user['user_type']
            ]);
            
            $results[] = [
                'username' => $user['username'],
                'action' => 'Created',
                'status' => 'success'
            ];
        }
    }
    
    // Display results
    echo "<h3>Results / முடிவுகள்:</h3>";
    echo "<table>";
    echo "<tr><th>Username</th><th>Action</th><th>Status</th></tr>";
    
    foreach ($results as $result) {
        $statusClass = $result['status'] === 'success' ? 'success' : 'error';
        $statusIcon = $result['status'] === 'success' ? '✅' : '❌';
        echo "<tr>";
        echo "<td><strong>{$result['username']}</strong></td>";
        echo "<td>{$result['action']}</td>";
        echo "<td class='$statusClass'>{$statusIcon} {$result['status']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Verify passwords
    echo "<h3>Verification / சரிபார்ப்பு:</h3>";
    echo "<div class='info'>Testing password verification...</div>";
    
    $stmt = $db->query("SELECT username, password_hash FROM users WHERE username IN ('admin', 'student1')");
    $users_db = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>Username</th><th>Password Test</th><th>Expected</th><th>Result</th></tr>";
    
    foreach ($users_db as $user_db) {
        $testPassword = ($user_db['username'] === 'admin') ? 'admin123' : 'student123';
        $verify = password_verify($testPassword, $user_db['password_hash']);
        
        $resultClass = $verify ? 'success' : 'error';
        $resultIcon = $verify ? '✅' : '❌';
        $resultText = $verify ? 'Match' : 'No Match';
        
        echo "<tr>";
        echo "<td><strong>{$user_db['username']}</strong></td>";
        echo "<td>$testPassword</td>";
        echo "<td>Should verify</td>";
        echo "<td class='$resultClass'>{$resultIcon} $resultText</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div class='success'>";
    echo "<h3>✅ Password Fix Complete!</h3>";
    echo "<p><strong>Now you can login with:</strong></p>";
    echo "<ul>";
    echo "<li><strong>Staff:</strong> admin / admin123</li>";
    echo "<li><strong>Student:</strong> student1 / student123</li>";
    echo "</ul>";
    echo "<p><a href='login.php' style='background:#4CAF50;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;display:inline-block;'>Go to Login Page</a></p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>";
    echo "<h3>❌ Error / பிழை:</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "</body></html>";
?>



