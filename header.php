<?php
// Determine base path based on current directory
$basePath = '';
$currentDir = dirname($_SERVER['PHP_SELF']);
if (strpos($currentDir, '/staff') !== false || strpos($currentDir, '\\staff') !== false) {
    $basePath = '../';
} elseif (strpos($currentDir, '/student') !== false || strpos($currentDir, '\\student') !== false) {
    $basePath = '../';
} else {
    $basePath = '';
}
?>
<header class="main-header">
    <div class="header-container">
        <div class="logo">
            <h2>SES</h2>
        </div>
        <nav class="main-nav">
            <?php if (Auth::isStaff()): ?>
                <a href="<?php echo $basePath; ?>staff/dashboard.php">Dashboard</a>
                <a href="<?php echo $basePath; ?>staff/manage_users.php">Manage Users</a>
                <a href="<?php echo $basePath; ?>staff/create_exam.php">Create Exam</a>
            <?php else: ?>
                <a href="<?php echo $basePath; ?>student/dashboard.php">Dashboard</a>
            <?php endif; ?>
            <a href="<?php echo $basePath; ?>logout.php">Logout</a>
            <span class="user-info"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></span>
        </nav>
    </div>
</header>

