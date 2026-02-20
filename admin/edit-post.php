<?php
require_once __DIR__ . '/../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$post_id = $_GET['id'] ?? 0;
$error = '';
$success = '';

// Fetch post data
if ($post_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch();
    
    if (!$post) {
        header('Location: posts.php');
        exit;
    }
} else {
    header('Location: posts.php');
    exit;
}

// Handle post update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $author = trim($_POST['author'] ?? 'Admin');
    
    // Image upload handling
    $image = $post['image']; // Keep old image by default
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../images/";
        $image = time() . '_' . basename($_FILES['image']['name']);
        $target_file = $target_dir . $image;
        
        // Check if image file is actual image
        $check = getimagesize($_FILES['image']['tmp_name']);
        if ($check !== false) {
            // Delete old image if exists
            if (!empty($post['image']) && file_exists($target_dir . $post['image'])) {
                unlink($target_dir . $post['image']);
            }
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                // Image uploaded successfully
            } else {
                $error = "Sorry, there was an error uploading your file.";
                $image = $post['image']; // Revert to old image
            }
        } else {
            $error = "File is not an image.";
            $image = $post['image']; // Revert to old image
        }
    }
    
    // Remove image if requested
    if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        if (!empty($post['image']) && file_exists("../images/" . $post['image'])) {
            unlink("../images/" . $post['image']);
        }
        $image = '';
    }
    
    if (!empty($title) && !empty($content)) {
        try {
            $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ?, image = ?, author = ? WHERE id = ?");
            $stmt->execute([$title, $content, $image, $author, $post_id]);
            $success = "Post updated successfully!";
            
            // Refresh post data
            $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
            $stmt->execute([$post_id]);
            $post = $stmt->fetch();
            
        } catch(PDOException $e) {
            $error = "Error updating post: " . $e->getMessage();
        }
    } else {
        $error = "Title and content are required!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Post - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .preview-image {
            max-width: 200px;
            max-height: 200px;
            margin: 1rem 0;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .image-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
            margin: 0.5rem 0;
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fas fa-edit"></i> Edit Post</h1>
        <p>Update your blog post</p>
    </header>
    
    <nav>
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="posts.php"><i class="fas fa-pen"></i> Posts</a></li>
            <li><a href="add-post.php"><i class="fas fa-plus-circle"></i> Add Post</a></li>
            <li><a href="comments.php"><i class="fas fa-comments"></i> Comments</a></li>
            <li><a href="profile.php"><i class="fas fa-user-cog"></i> Profile</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            <li><a href="../post.php?id=<?php echo $post_id; ?>" target="_blank"><i class="fas fa-eye"></i> Preview</a></li>
        </ul>
    </nav>
    
    <div class="container" style="grid-template-columns: 1fr;">
        <div class="admin-dashboard">
            
            <?php if ($success): ?>
                <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <!-- Post ID (hidden) -->
                <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Post Title *</label>
                    <input type="text" name="title" class="form-control" required 
                           value="<?php echo htmlspecialchars($post['title']); ?>"
                           placeholder="Enter post title">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Author</label>
                    <input type="text" name="author" class="form-control" 
                           value="<?php echo htmlspecialchars($post['author'] ?? 'Admin'); ?>"
                           placeholder="Author name">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Featured Image</label>
                    
                    <?php if (!empty($post['image']) && file_exists('../images/' . $post['image'])): ?>
                        <div class="image-actions">
                            <img src="../images/<?php echo htmlspecialchars($post['image']); ?>" 
                                 class="preview-image" 
                                 alt="Current image">
                            <div>
                                <p><strong>Current Image:</strong> <?php echo htmlspecialchars($post['image']); ?></p>
                                <label>
                                    <input type="checkbox" name="remove_image" value="1"> 
                                    <i class="fas fa-trash" style="color: #e74c3c;"></i> Remove current image
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <input type="file" name="image" class="form-control" accept="image/*">
                    <small style="color: #7f8c8d;">
                        <i class="fas fa-info-circle"></i> 
                        Supported: JPG, PNG, GIF (Max: 5MB). New image will replace the old one.
                    </small>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-pen"></i> Content *</label>
                    <textarea name="content" class="form-control" rows="20" required 
                              placeholder="Write your post content here..."><?php echo htmlspecialchars($post['content']); ?></textarea>
                </div>
                
                <!-- Post Info -->
                <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                    <p>
                        <strong><i class="fas fa-calendar-alt"></i> Created:</strong> 
                        <?php echo date('F j, Y g:i A', strtotime($post['created_at'])); ?>
                    </p>
                    <p>
                        <strong><i class="fas fa-history"></i> Last Updated:</strong> 
                        <?php echo date('F j, Y g:i A', strtotime($post['updated_at'])); ?>
                    </p>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Post
                </button>
                
                <a href="posts.php" class="btn btn-primary" style="background: #95a5a6;">
                    <i class="fas fa-times"></i> Cancel
                </a>
                
                <a href="../post.php?id=<?php echo $post_id; ?>" 
                   target="_blank"
                   class="btn btn-primary" 
                   style="background: #27ae60;">
                    <i class="fas fa-eye"></i> Preview Post
                </a>
            </form>
        </div>
    </div>
    
    <footer>
        <p>&copy; 2024 Mindful Musings. All rights reserved.</p>
    </footer>
    
    <script>
    // Confirm before leaving if changes were made
    let formChanged = false;
    
    document.querySelectorAll('input, textarea').forEach(element => {
        element.addEventListener('change', () => {
            formChanged = true;
        });
    });
    
    window.addEventListener('beforeunload', function(e) {
        if (formChanged) {
            e.preventDefault();
            e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
        }
    });
    
    document.querySelector('form').addEventListener('submit', function() {
        formChanged = false;
    });
    </script>
</body>
</html>