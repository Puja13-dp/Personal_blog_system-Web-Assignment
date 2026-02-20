<?php
require_once __DIR__ . '/../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Handle post deletion
if (isset($_GET['delete'])) {
    try {
        // First delete comments of this post
        $stmt = $pdo->prepare("DELETE FROM comments WHERE post_id = ?");
        $stmt->execute([$_GET['delete']]);
        
        // Then delete the post
        $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        
        $success = "Post deleted successfully!";
    } catch(PDOException $e) {
        $error = "Error deleting post: " . $e->getMessage();
    }
}

// Fetch all posts
$stmt = $pdo->query("SELECT * FROM posts ORDER BY created_at DESC");
$posts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Posts - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .posts-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2rem;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .posts-table th {
            background: #2c3e50;
            color: white;
            padding: 1rem;
            text-align: left;
        }
        .posts-table td {
            padding: 1rem;
            border-bottom: 1px solid #ecf0f1;
        }
        .posts-table tr:hover {
            background: #f5f5f5;
        }
        .action-btn {
            padding: 0.5rem 1rem;
            border-radius: 5px;
            text-decoration: none;
            margin: 0 0.3rem;
            display: inline-block;
            font-size: 0.9rem;
        }
        .edit-btn {
            background: #3498db;
            color: white;
        }
        .delete-btn {
            background: #e74c3c;
            color: white;
        }
        .view-btn {
            background: #27ae60;
            color: white;
        }
        .post-image-thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
        }
        .status-badge {
            background: #27ae60;
            color: white;
            padding: 0.2rem 0.8rem;
            border-radius: 12px;
            font-size: 0.8rem;
        }
        .search-box {
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
        }
        .search-box input {
            flex: 1;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fas fa-pen"></i> Manage Posts</h1>
        <p>View, edit and delete blog posts</p>
    </header>
    
    <nav>
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="posts.php" class="active"><i class="fas fa-pen"></i> Posts</a></li>
            <li><a href="add-post.php"><i class="fas fa-plus-circle"></i> Add Post</a></li>
            <li><a href="comments.php"><i class="fas fa-comments"></i> Comments</a></li>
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
            
            <!-- Search and Filter -->
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Search posts by title or author..." onkeyup="searchPosts()">
                <a href="add-post.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New Post
                </a>
            </div>
            
            <!-- Posts Table -->
            <table class="posts-table" id="postsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Date</th>
                        <th>Comments</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($posts)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 3rem;">
                                <i class="fas fa-pen" style="font-size: 3rem; color: #95a5a6; margin-bottom: 1rem;"></i><br>
                                No posts found. <a href="add-post.php" style="color: #27ae60;">Create your first post</a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($posts as $post): ?>
                            <?php
                            // Get comment count for this post
                            $commentStmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
                            $commentStmt->execute([$post['id']]);
                            $commentCount = $commentStmt->fetchColumn();
                            ?>
                            <tr>
                                <td>#<?php echo $post['id']; ?></td>
                                <td>
                                    <?php if (!empty($post['image']) && file_exists('../images/' . $post['image'])): ?>
                                        <img src="../images/<?php echo htmlspecialchars($post['image']); ?>" 
                                             class="post-image-thumb" 
                                             alt="Post image">
                                    <?php else: ?>
                                        <div style="width: 50px; height: 50px; background: #ecf0f1; border-radius: 5px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-image" style="color: #95a5a6;"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars(substr($post['title'], 0, 50)) . (strlen($post['title']) > 50 ? '...' : ''); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($post['author'] ?? 'Anonymous'); ?></td>
                                <td>
                                    <i class="fas fa-calendar-alt" style="color: #7f8c8d;"></i>
                                    <?php echo date('M j, Y', strtotime($post['created_at'])); ?>
                                </td>
                                <td>
                                    <span style="background: #3498db; color: white; padding: 0.2rem 0.5rem; border-radius: 12px;">
                                        <?php echo $commentCount; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge">Published</span>
                                </td>
                                <td>
                                    <a href="edit-post.php?id=<?php echo $post['id']; ?>" class="action-btn edit-btn" title="Edit">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="?delete=<?php echo $post['id']; ?>" 
                                       class="action-btn delete-btn" 
                                       title="Delete"
                                       onclick="return confirm('Are you sure you want to delete this post?\nThis will also delete all comments on this post!');">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                    <a href="../post.php?id=<?php echo $post['id']; ?>" 
                                       target="_blank"
                                       class="action-btn view-btn" 
                                       title="View">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <!-- Summary -->
            <div style="margin-top: 2rem; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                <p>
                    <strong>Total Posts:</strong> <?php echo count($posts); ?> | 
                    <strong>Total Comments:</strong> 
                    <?php
                    $totalComments = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
                    echo $totalComments;
                    ?>
                </p>
            </div>
        </div>
    </div>
    
    <footer>
        <p>&copy; 2024 Mindful Musings. All rights reserved.</p>
    </footer>
    
    <script>
    // Search functionality
    function searchPosts() {
        let input = document.getElementById('searchInput');
        let filter = input.value.toLowerCase();
        let table = document.getElementById('postsTable');
        let tr = table.getElementsByTagName('tr');
        
        for (let i = 1; i < tr.length; i++) {
            let tdTitle = tr[i].getElementsByTagName('td')[2]; // Title column
            let tdAuthor = tr[i].getElementsByTagName('td')[3]; // Author column
            
            if (tdTitle || tdAuthor) {
                let titleValue = tdTitle.textContent || tdTitle.innerText;
                let authorValue = tdAuthor.textContent || tdAuthor.innerText;
                
                if (titleValue.toLowerCase().indexOf(filter) > -1 || 
                    authorValue.toLowerCase().indexOf(filter) > -1) {
                    tr[i].style.display = '';
                } else {
                    tr[i].style.display = 'none';
                }
            }
        }
    }
    </script>
</body>
</html>