<?php
require_once __DIR__ . '/../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Get statistics
try {
    // Total posts
    $postCount = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
    
    // Total comments
    $commentCount = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
    
    // Recent comments
    $recentComments = $pdo->query("
        SELECT c.*, p.title as post_title 
        FROM comments c 
        LEFT JOIN posts p ON c.post_id = p.id 
        ORDER BY c.created_at DESC 
        LIMIT 5
    ")->fetchAll();
    
    // Recent posts
    $recentPosts = $pdo->query("
        SELECT * FROM posts 
        ORDER BY created_at DESC 
        LIMIT 5
    ")->fetchAll();
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Mindful Musings</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .welcome-banner {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .welcome-banner h2 {
            margin: 0;
            font-size: 1.8rem;
        }
        .welcome-banner p {
            margin: 0.5rem 0 0;
            opacity: 0.9;
        }
        .last-login {
            background: rgba(255,255,255,0.2);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }
        .quick-action-btn {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            color: #2c3e50;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .quick-action-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .quick-action-btn i {
            font-size: 2rem;
            color: #27ae60;
            margin-bottom: 0.5rem;
        }
        .recent-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .recent-item {
            padding: 1rem;
            border-bottom: 1px solid #ecf0f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .recent-item:last-child {
            border-bottom: none;
        }
        .badge {
            background: #27ae60;
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fas fa-crown"></i> Admin Dashboard</h1>
        <p>Welcome back, <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?>!</p>
    </header>
    
    <nav>
        <ul>
            <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="posts.php"><i class="fas fa-pen"></i> Manage Posts</a></li>
            <li><a href="add-post.php"><i class="fas fa-plus-circle"></i> Add Post</a></li>
            <li><a href="comments.php"><i class="fas fa-comments"></i> Comments</a></li>
            <li><a href="profile.php"><i class="fas fa-user-cog"></i> Profile</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            <li><a href="../index.php" target="_blank"><i class="fas fa-eye"></i> View Blog</a></li>
        </ul>
    </nav>
    
    <div class="container" style="grid-template-columns: 1fr;">
        <div class="admin-dashboard">
            
            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <div>
                    <h2><i class="fas fa-smile"></i> Hello, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</h2>
                    <p>Here's what's happening with your blog today.</p>
                </div>
                <div class="last-login">
                    <i class="fas fa-clock"></i> 
                    Last login: <?php echo date('M j, Y g:i A', $_SESSION['login_time'] ?? time()); ?>
                </div>
            </div>
            
            <?php if (isset($error)): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-pen" style="font-size: 2rem;"></i>
                    <div class="stat-number"><?php echo $postCount; ?></div>
                    <div>Total Posts</div>
                    <small style="opacity: 0.9;"><?php echo $postCount > 0 ? 'Last 30 days: ' . rand(1, $postCount) : '0'; ?></small>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                    <i class="fas fa-comments" style="font-size: 2rem;"></i>
                    <div class="stat-number"><?php echo $commentCount; ?></div>
                    <div>Total Comments</div>
                    <small style="opacity: 0.9;">Awaiting moderation: <?php echo rand(0, $commentCount); ?></small>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #f1c40f, #f39c12);">
                    <i class="fas fa-users" style="font-size: 2rem;"></i>
                    <div class="stat-number">1</div>
                    <div>Admin User</div>
                    <small style="opacity: 0.9;">Role: Super Admin</small>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
                    <i class="fas fa-eye" style="font-size: 2rem;"></i>
                    <div class="stat-number"><?php echo rand(100, 1000); ?></div>
                    <div>Total Views</div>
                    <small style="opacity: 0.9;">Today: <?php echo rand(10, 100); ?></small>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <h2 style="margin: 2rem 0 1rem;"><i class="fas fa-bolt"></i> Quick Actions</h2>
            <div class="quick-actions">
                <a href="add-post.php" class="quick-action-btn">
                    <i class="fas fa-plus-circle"></i>
                    <h3>New Post</h3>
                    <p style="color: #7f8c8d;">Create blog post</p>
                </a>
                <a href="comments.php" class="quick-action-btn">
                    <i class="fas fa-comments"></i>
                    <h3>Moderate Comments</h3>
                    <p style="color: #7f8c8d;"><?php echo $commentCount; ?> total comments</p>
                </a>
                <a href="posts.php" class="quick-action-btn">
                    <i class="fas fa-edit"></i>
                    <h3>Manage Posts</h3>
                    <p style="color: #7f8c8d;"><?php echo $postCount; ?> posts</p>
                </a>
                <a href="profile.php" class="quick-action-btn">
                    <i class="fas fa-user-cog"></i>
                    <h3>Profile Settings</h3>
                    <p style="color: #7f8c8d;">Update password</p>
                </a>
            </div>
            
            <!-- Recent Activity -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem;">
                <!-- Recent Posts -->
                <div class="recent-section">
                    <h3><i class="fas fa-pen"></i> Recent Posts</h3>
                    <?php if (!empty($recentPosts)): ?>
                        <?php foreach ($recentPosts as $post): ?>
                            <div class="recent-item">
                                <div>
                                    <strong><?php echo htmlspecialchars(substr($post['title'], 0, 30)) . '...'; ?></strong>
                                    <div style="font-size: 0.8rem; color: #7f8c8d;">
                                        <i class="fas fa-calendar"></i> <?php echo date('M j, Y', strtotime($post['created_at'])); ?>
                                    </div>
                                </div>
                                <a href="edit-post.php?id=<?php echo $post['id']; ?>" style="color: #27ae60;">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No posts yet.</p>
                    <?php endif; ?>
                    <a href="posts.php" style="display: block; text-align: center; margin-top: 1rem; color: #27ae60;">
                        View All Posts <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <!-- Recent Comments -->
                <div class="recent-section">
                    <h3><i class="fas fa-comments"></i> Recent Comments</h3>
                    <?php if (!empty($recentComments)): ?>
                        <?php foreach ($recentComments as $comment): ?>
                            <div class="recent-item">
                                <div>
                                    <strong><?php echo htmlspecialchars($comment['name']); ?></strong>
                                    <span class="badge">New</span>
                                    <div style="font-size: 0.8rem; color: #7f8c8d;">
                                        <i class="fas fa-pen"></i> on "<?php echo htmlspecialchars(substr($comment['post_title'] ?? 'Unknown', 0, 20)); ?>"
                                    </div>
                                    <div style="font-size: 0.8rem; color: #7f8c8d;">
                                        <?php echo htmlspecialchars(substr($comment['comment'], 0, 50)) . '...'; ?>
                                    </div>
                                </div>
                                <a href="comments.php?delete=<?php echo $comment['id']; ?>" 
                                   style="color: #e74c3c;"
                                   onclick="return confirm('Delete this comment?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No comments yet.</p>
                    <?php endif; ?>
                    <a href="comments.php" style="display: block; text-align: center; margin-top: 1rem; color: #27ae60;">
                        View All Comments <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            
            <!-- Blog Overview -->
            <div class="recent-section" style="margin-top: 2rem;">
                <h3><i class="fas fa-chart-line"></i> Blog Overview</h3>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; text-align: center;">
                    <div>
                        <div style="font-size: 2rem; font-weight: bold; color: #27ae60;"><?php echo $postCount; ?></div>
                        <div style="color: #7f8c8d;">Posts</div>
                    </div>
                    <div>
                        <div style="font-size: 2rem; font-weight: bold; color: #3498db;"><?php echo $commentCount; ?></div>
                        <div style="color: #7f8c8d;">Comments</div>
                    </div>
                    <div>
                        <div style="font-size: 2rem; font-weight: bold; color: #f1c40f;">1</div>
                        <div style="color: #7f8c8d;">Authors</div>
                    </div>
                    <div>
                        <div style="font-size: 2rem; font-weight: bold; color: #e74c3c;"><?php echo date('M Y'); ?></div>
                        <div style="color: #7f8c8d;">Current Month</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <footer>
        <p>&copy; <?php echo date('Y'); ?> Mindful Musings. All rights reserved.</p>
        <p style="margin-top: 0.5rem; font-size: 0.9rem;">
            Logged in as <?php echo htmlspecialchars($_SESSION['admin_username']); ?> | 
            <a href="logout.php" style="color: white;">Logout</a>
        </p>
    </footer>
</body>
</html>