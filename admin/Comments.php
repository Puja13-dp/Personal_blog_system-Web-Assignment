<?php
require_once __DIR__ . '/../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Handle comment deletion
if (isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $success = "Comment deleted successfully!";
    } catch(PDOException $e) {
        $error = "Error deleting comment: " . $e->getMessage();
    }
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_action'])) {
    if (isset($_POST['selected_comments']) && is_array($_POST['selected_comments'])) {
        $selected = $_POST['selected_comments'];
        $placeholders = implode(',', array_fill(0, count($selected), '?'));
        
        if ($_POST['bulk_action'] == 'delete') {
            try {
                $stmt = $pdo->prepare("DELETE FROM comments WHERE id IN ($placeholders)");
                $stmt->execute($selected);
                $success = count($selected) . " comments deleted successfully!";
            } catch(PDOException $e) {
                $error = "Error deleting comments: " . $e->getMessage();
            }
        }
    }
}

// Fetch all comments with post titles
$stmt = $pdo->query("
    SELECT c.*, p.title as post_title, p.id as post_id
    FROM comments c 
    LEFT JOIN posts p ON c.post_id = p.id 
    ORDER BY c.created_at DESC
");
$comments = $stmt->fetchAll();

// Group comments by post for better organization
$comments_by_post = [];
foreach ($comments as $comment) {
    $post_id = $comment['post_id'] ?? 0;
    if (!isset($comments_by_post[$post_id])) {
        $comments_by_post[$post_id] = [
            'post_title' => $comment['post_title'] ?? 'Deleted Post',
            'comments' => []
        ];
    }
    $comments_by_post[$post_id]['comments'][] = $comment;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Comments - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .comments-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-box {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .stat-box h3 {
            font-size: 2rem;
            color: #27ae60;
            margin: 0.5rem 0;
        }
        .post-group {
            background: white;
            border-radius: 10px;
            margin-bottom: 2rem;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .post-header {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            padding: 1rem;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .post-header:hover {
            background: #34495e;
        }
        .post-header h3 {
            margin: 0;
            font-size: 1.2rem;
        }
        .comment-item {
            padding: 1.5rem;
            border-bottom: 1px solid #ecf0f1;
            transition: background 0.3s ease;
        }
        .comment-item:last-child {
            border-bottom: none;
        }
        .comment-item:hover {
            background: #f8f9fa;
        }
        .comment-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        .comment-author {
            font-weight: bold;
            color: #2c3e50;
        }
        .comment-email {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        .comment-date {
            color: #95a5a6;
            font-size: 0.9rem;
        }
        .comment-content {
            margin: 1rem 0;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            line-height: 1.6;
        }
        .comment-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }
        .select-all {
            padding: 1rem;
            background: #f8f9fa;
            border-bottom: 1px solid #ecf0f1;
        }
        .badge {
            background: #e74c3c;
            color: white;
            padding: 0.2rem 0.8rem;
            border-radius: 12px;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fas fa-comments"></i> Manage Comments</h1>
        <p>View and moderate reader comments</p>
    </header>
    
    <nav>
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="posts.php"><i class="fas fa-pen"></i> Posts</a></li>
            <li><a href="add-post.php"><i class="fas fa-plus-circle"></i> Add Post</a></li>
            <li><a href="comments.php" class="active"><i class="fas fa-comments"></i> Comments</a></li>
            <li><a href="profile.php"><i class="fas fa-user-cog"></i> Profile</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            <li><a href="../index.php" target="_blank"><i class="fas fa-eye"></i> View Blog</a></li>
        </ul>
    </nav>
    
    <div class="container" style="grid-template-columns: 1fr;">
        <div class="admin-dashboard">
            
            <?php if (isset($success)): ?>
                <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics -->
            <div class="comments-stats">
                <div class="stat-box">
                    <i class="fas fa-comments" style="font-size: 2rem; color: #3498db;"></i>
                    <h3><?php echo count($comments); ?></h3>
                    <p>Total Comments</p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-users" style="font-size: 2rem; color: #27ae60;"></i>
                    <h3><?php echo count(array_unique(array_column($comments, 'email'))); ?></h3>
                    <p>Unique Commenters</p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-pen" style="font-size: 2rem; color: #e74c3c;"></i>
                    <h3><?php echo count($comments_by_post); ?></h3>
                    <p>Posts with Comments</p>
                </div>
            </div>
            
            <?php if (empty($comments)): ?>
                <div style="text-align: center; padding: 3rem; background: white; border-radius: 10px;">
                    <i class="fas fa-comment-slash" style="font-size: 4rem; color: #95a5a6; margin-bottom: 1rem;"></i>
                    <h2>No Comments Yet</h2>
                    <p style="color: #7f8c8d;">When readers comment on your posts, they'll appear here.</p>
                </div>
            <?php else: ?>
                
                <!-- Bulk Actions Form -->
                <form method="POST" action="" id="bulkActionForm">
                    <div style="background: white; border-radius: 10px; overflow: hidden;">
                        <div class="select-all">
                            <label style="display: flex; align-items: center; gap: 1rem;">
                                <input type="checkbox" id="selectAll" onclick="toggleAll(this)">
                                <strong>Select All Comments</strong>
                            </label>
                            <div style="margin-top: 1rem; display: flex; gap: 1rem;">
                                <select name="bulk_action" class="form-control" style="width: auto;">
                                    <option value="">Bulk Actions</option>
                                    <option value="delete">Delete Selected</option>
                                </select>
                                <button type="submit" class="btn btn-primary" style="background: #e74c3c;" 
                                        onclick="return confirm('Delete selected comments?')">
                                    Apply
                                </button>
                            </div>
                        </div>
                        
                        <!-- Comments by Post -->
                        <?php foreach ($comments_by_post as $post_id => $post_data): ?>
                            <div class="post-group">
                                <div class="post-header" onclick="togglePost(this)">
                                    <h3>
                                        <i class="fas fa-pen"></i> 
                                        <?php echo htmlspecialchars($post_data['post_title']); ?>
                                    </h3>
                                    <span>
                                        <span class="badge"><?php echo count($post_data['comments']); ?> comments</span>
                                        <i class="fas fa-chevron-down"></i>
                                    </span>
                                </div>
                                
                                <div class="post-comments">
                                    <?php foreach ($post_data['comments'] as $comment): ?>
                                        <div class="comment-item">
                                            <div style="display: flex; gap: 1rem; align-items: flex-start;">
                                                <div style="padding-top: 0.3rem;">
                                                    <input type="checkbox" name="selected_comments[]" 
                                                           value="<?php echo $comment['id']; ?>" 
                                                           class="comment-checkbox"
                                                           onclick="updateSelectAll()">
                                                </div>
                                                <div style="flex: 1;">
                                                    <div class="comment-header">
                                                        <div>
                                                            <span class="comment-author">
                                                                <i class="fas fa-user-circle"></i> 
                                                                <?php echo htmlspecialchars($comment['name']); ?>
                                                            </span>
                                                            <span class="comment-email">
                                                                &lt;<?php echo htmlspecialchars($comment['email']); ?>&gt;
                                                            </span>
                                                        </div>
                                                        <span class="comment-date">
                                                            <i class="fas fa-clock"></i> 
                                                            <?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?>
                                                        </span>
                                                    </div>
                                                    
                                                    <div class="comment-content">
                                                        <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                                                    </div>
                                                    
                                                    <div class="comment-actions">
                                                        <a href="../post.php?id=<?php echo $post_id; ?>#comments" 
                                                           target="_blank"
                                                           class="action-btn view-btn" 
                                                           style="background: #27ae60;">
                                                            <i class="fas fa-eye"></i> View in Post
                                                        </a>
                                                        <a href="?delete=<?php echo $comment['id']; ?>" 
                                                           class="action-btn delete-btn" 
                                                           style="background: #e74c3c;"
                                                           onclick="return confirm('Delete this comment?');">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </form>
                
                <!-- Export Option -->
                <div style="margin-top: 2rem; text-align: right;">
                    <a href="export-comments.php" class="btn btn-primary" style="background: #3498db;">
                        <i class="fas fa-download"></i> Export Comments
                    </a>
                </div>
                
            <?php endif; ?>
        </div>
    </div>
    
    <footer>
        <p>&copy; 2024 Mindful Musings. All rights reserved.</p>
    </footer>
    
    <script>
    // Toggle post comments visibility
    function togglePost(header) {
        let commentsDiv = header.nextElementSibling;
        let icon = header.querySelector('.