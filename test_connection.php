<?php
/**
 * Database Connection Test Script
 * இந்த file database connection சரியாக உள்ளதா test செய்ய பயன்படுத்தலாம்
 * Run this file to test database connection: http://localhost/newsr/test_connection.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";
echo "<h3>தமிழில்: தரவுத்தள இணைப்பு சோதனை</h3>";
echo "<hr>";

// Test 1: Include database config
echo "<h4>Test 1: Loading Database Configuration...</h4>";
try {
    require_once 'config/database.php';
    echo "✅ Database config file loaded successfully<br>";
} catch (Exception $e) {
    echo "❌ Error loading config: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Connect to database
echo "<h4>Test 2: Connecting to Database...</h4>";
try {
    $db = getDB();
    if ($db) {
        echo "✅ Database connection successful!<br>";
        echo "Connection object created.<br>";
    } else {
        echo "❌ Database connection failed: Returned null<br>";
        exit;
    }
} catch (Exception $e) {
    echo "❌ Database connection error: " . $e->getMessage() . "<br>";
    exit;
}

// Test 3: Check if database exists
echo "<h4>Test 3: Checking Database...</h4>";
try {
    $stmt = $db->query("SELECT DATABASE()");
    $currentDb = $stmt->fetchColumn();
    echo "✅ Current database: <strong>$currentDb</strong><br>";
    
    if ($currentDb === 'smart_exam_system') {
        echo "✅ Correct database selected!<br>";
    } else {
        echo "⚠️ Warning: Expected 'smart_exam_system' but got '$currentDb'<br>";
    }
} catch (Exception $e) {
    echo "❌ Error checking database: " . $e->getMessage() . "<br>";
}

// Test 4: Check if tables exist
echo "<h4>Test 4: Checking Database Tables...</h4>";
try {
    $requiredTables = ['users', 'exams', 'exam_questions', 'student_answers', 'exam_submissions', 'answer_evaluations'];
    $stmt = $db->query("SHOW TABLES");
    $existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Found tables: " . implode(', ', $existingTables) . "<br><br>";
    
    $allFound = true;
    foreach ($requiredTables as $table) {
        if (in_array($table, $existingTables)) {
            echo "✅ Table '$table' exists<br>";
        } else {
            echo "❌ Table '$table' NOT found<br>";
            $allFound = false;
        }
    }
    
    if ($allFound) {
        echo "<br>✅ All required tables exist!<br>";
    } else {
        echo "<br>⚠️ Some tables are missing. Please import the database schema.<br>";
    }
} catch (Exception $e) {
    echo "❌ Error checking tables: " . $e->getMessage() . "<br>";
}

// Test 5: Check if default users exist
echo "<h4>Test 5: Checking Default Users...</h4>";
try {
    $stmt = $db->query("SELECT username, user_type, status FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($users) > 0) {
        echo "✅ Found " . count($users) . " user(s):<br>";
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse; margin-top: 10px;'>";
        echo "<tr><th>Username</th><th>Type</th><th>Status</th></tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['username']) . "</td>";
            echo "<td>" . htmlspecialchars($user['user_type']) . "</td>";
            echo "<td>" . htmlspecialchars($user['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table><br>";
        
        // Check for default users
        $usernames = array_column($users, 'username');
        if (in_array('admin', $usernames)) {
            echo "✅ Default admin user exists<br>";
        } else {
            echo "⚠️ Default admin user not found<br>";
        }
        
        if (in_array('student1', $usernames)) {
            echo "✅ Default student user exists<br>";
        } else {
            echo "⚠️ Default student user not found<br>";
        }
    } else {
        echo "⚠️ No users found. Please import the database schema.<br>";
    }
} catch (Exception $e) {
    echo "❌ Error checking users: " . $e->getMessage() . "<br>";
}

// Test 6: Check uploads directory
echo "<h4>Test 6: Checking Uploads Directory...</h4>";
$uploadsDir = __DIR__ . '/uploads/images';
if (is_dir($uploadsDir)) {
    echo "✅ Uploads directory exists: $uploadsDir<br>";
    
    if (is_writable($uploadsDir)) {
        echo "✅ Uploads directory is writable<br>";
    } else {
        echo "⚠️ Uploads directory exists but is not writable<br>";
    }
} else {
    echo "❌ Uploads directory not found: $uploadsDir<br>";
    echo "Creating directory...<br>";
    if (mkdir($uploadsDir, 0755, true)) {
        echo "✅ Uploads directory created successfully<br>";
    } else {
        echo "❌ Failed to create uploads directory<br>";
    }
}

// Final Summary
echo "<hr>";
echo "<h3>Test Summary / சோதனை சுருக்கம்</h3>";
echo "<p>If all tests show ✅ (green checkmarks), your setup is correct!</p>";
echo "<p>அனைத்து சோதனைகளும் ✅ (பச்சை சரியான அடையாளம்) காட்டினால், உங்கள் அமைப்பு சரியாக உள்ளது!</p>";
echo "<p><a href='login.php'>Go to Login Page</a> | <a href='index.php'>Go to Home</a></p>";

echo "<hr>";
echo "<small>Test completed at: " . date('Y-m-d H:i:s') . "</small>";
?>



