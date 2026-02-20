<?php
require_once __DIR__ . '/../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

// Get current admin info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    if ($current === $admin['password']) { // In production, use password_verify()
        if ($new === $confirm) {
            if (strlen($new) >= 6) {
                try {
                    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$new, $_SESSION['admin_id']]);
                    $message = "Password changed successfully!";
                } catch(PDOException $e) {
                    $error = "Error updating password: " . $e->getMessage();
                }
            } else {
                $error = "Password must be at least 6 characters!";
            }
        } else {
            $error = "New passwords do not match!";
        }
    } else {
        $error = "Current password is incorrect!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header>
        <h1><i class="fas fa-user-cog"></i> Profile Settings</h1>
        <p>Manage your account</p>
    </header>
    
    <nav>
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="posts.php"><i class="fas fa-pen"></i> Posts</a></li>
            <li><a href="add-post.php"><i class="fas fa-plus-circle"></i> Add Post</a></li>
            <li><a href="comments.php"><i class="fas fa-comments"></i> Comments</a></li>
            <li><a href="profile.php" class="active"><i class="fas fa-user-cog"></i> Profile</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>
    
    <div class="container" style="grid-template-columns: 1fr;">
        <div class="admin-dashboard">
            <?php if ($message): ?>
                <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem;">
                <!-- Profile Info -->
                <div style="background: #f8f9fa; padding: 2rem; border-radius: 15px; text-align: center;">
                    <div class="avatar" style="width: 150px; height: 150px; font-size: 4rem; margin: 0 auto 1rem;">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h2><?php echo htmlspecialchars($admin['username']); ?></h2>
                    <p><i class="fas fa-envelope"></i> admin@mindfulmusings.com</p>
                    <p><i class="fas fa-calendar"></i> Member since <?php echo date('M Y', strtotime($admin['created_at'])); ?></p>
                    <p><span class="badge" style="background: #27ae60;">Administrator</span></p>
                </div>
                
                <!-- Change Password Form -->
                <div style="background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <h2><i class="fas fa-key"></i> Change Password</h2>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-key"></i> New Password</label>
                            <input type="password" name="new_password" class="form-control" required minlength="6">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-check-circle"></i> Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <footer>
        <p>&copy; 2024 Mindful Musings. All rights reserved.</p>
    </footer>
</body>
</html>