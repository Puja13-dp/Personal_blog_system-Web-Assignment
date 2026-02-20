<?php
require_once __DIR__ . '/../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

// Handle post submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $author = trim($_POST['author'] ?? 'Admin');
    
    // Image upload handling
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../images/";
        
        // Create images directory if it doesn't exist
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $image = time() . '_' . basename($_FILES['image']['name']);
        $target_file = $target_dir . $image;
        
        // Check if image file is actual image
        $check = getimagesize($_FILES['image']['tmp_name']);
        if ($check !== false) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                // Image uploaded successfully
            } else {
                $error = "Sorry, there was an error uploading your file.";
                $image = '';
            }
        } else {
            $error = "File is not an image.";
            $image = '';
        }
    }
    
    if (empty($title)) {
        $error = "Post title is required!";
    } elseif (empty($content)) {
        $error = "Post content is required!";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO posts (title, content, image, author) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $content, $image, $author]);
            $success = "Post added successfully!";
            
            // Clear form fields after successful submission
            $title = $content = $author = '';
            
        } catch(PDOException $e) {
            $error = "Error adding post: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Post - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .preview-image {
            max-width: 200px;
            max-height: 200px;
            margin: 1rem 0;
            border-radius: 8px;
            display: none;
        }
        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .char-counter {
            text-align: right;
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fas fa-plus-circle"></i> Add New Post</h1>
        <p>Create a new blog post</p>
    </header>
    
    <nav>
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="posts.php"><i class="fas fa-pen"></i> Posts</a></li>
            <li><a href="add-post.php" class="active"><i class="fas fa-plus-circle"></i> Add Post</a></li>
            <li><a href="comments.php"><i class="fas fa-comments"></i> Comments</a></li>
            <li><a href="profile.php"><i class="fas fa-user-cog"></i> Profile</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            <li><a href="../index.php" target="_blank"><i class="fas fa-eye"></i> View Blog</a></li>
        </ul>
    </nav>
    
    <div class="container" style="grid-template-columns: 1fr;">
        <div class="admin-dashboard">
            
            <!-- Error/Success Messages -->
            <?php if ($error): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <!-- Add Post Form -->
            <div class="form-container">
                <form method="POST" action="" enctype="multipart/form-data" id="postForm">
                    
                    <div class="form-group">
                        <label for="title">
                            <i class="fas fa-heading"></i> Post Title <span style="color: #e74c3c;">*</span>
                        </label>
                        <input type="text" 
                               class="form-control" 
                               id="title" 
                               name="title" 
                               value="<?php echo htmlspecialchars($title ?? ''); ?>"
                               placeholder="Enter an attractive title" 
                               required 
                               maxlength="200">
                        <div class="char-counter">
                            <span id="titleCount">0</span>/200 characters
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="author">
                            <i class="fas fa-user"></i> Author
                        </label>
                        <input type="text" 
                               class="form-control" 
                               id="author" 
                               name="author" 
                               value="<?php echo htmlspecialchars($author ?? 'Admin'); ?>"
                               placeholder="Author name">
                    </div>
                    
                    <div class="form-group">
                        <label for="image">
                            <i class="fas fa-image"></i> Featured Image
                        </label>
                        <input type="file" 
                               class="form-control" 
                               id="image" 
                               name="image" 
                               accept="image/*"
                               onchange="previewImage(this)">
                        <small style="color: #7f8c8d; display: block; margin-top: 0.5rem;">
                            <i class="fas fa-info-circle"></i> 
                            Supported formats: JPG, PNG, GIF (Max size: 5MB)
                        </small>
                        <div id="imagePreviewContainer">
                            <img id="imagePreview" class="preview-image" src="#" alt="Image preview">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="content">
                            <i class="fas fa-pen"></i> Post Content <span style="color: #e74c3c;">*</span>
                        </label>
                        <textarea class="form-control" 
                                  id="content" 
                                  name="content" 
                                  rows="15" 
                                  required 
                                  placeholder="Write your blog post content here..."><?php echo htmlspecialchars($content ?? ''); ?></textarea>
                        <div class="char-counter">
                            <span id="contentCount">0</span> characters
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                        <button type="submit" class="btn btn-primary" style="flex: 1;">
                            <i class="fas fa-cloud-upload-alt"></i> Publish Post
                        </button>
                        
                        <button type="button" class="btn btn-primary" style="background: #95a5a6;" onclick="previewPost()">
                            <i class="fas fa-eye"></i> Preview
                        </button>
                        
                        <button type="reset" class="btn btn-primary" style="background: #e74c3c;">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                        
                        <a href="dashboard.php" class="btn btn-primary" style="background: #7f8c8d;">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Quick Tips -->
            <div style="margin-top: 2rem; background: #f8f9fa; padding: 1.5rem; border-radius: 10px;">
                <h3><i class="fas fa-lightbulb"></i> Writing Tips</h3>
                <ul style="margin-top: 1rem; list-style: none; padding: 0;">
                    <li style="margin-bottom: 0.5rem;">
                        <i class="fas fa-check-circle" style="color: #27ae60;"></i> 
                        Use catchy headlines to attract readers
                    </li>
                    <li style="margin-bottom: 0.5rem;">
                        <i class="fas fa-check-circle" style="color: #27ae60;"></i> 
                        Break long content into paragraphs
                    </li>
                    <li style="margin-bottom: 0.5rem;">
                        <i class="fas fa-check-circle" style="color: #27ae60;"></i> 
                        Add images to make posts engaging
                    </li>
                    <li style="margin-bottom: 0.5rem;">
                        <i class="fas fa-check-circle" style="color: #27ae60;"></i> 
                        Proofread before publishing
                    </li>
                </ul>
            </div>
        </div>
    </div>
    
    <footer>
        <p>&copy; 2024 Mindful Musings. All rights reserved.</p>
    </footer>
    
    <script>
    // Character counter for title
    const titleInput = document.getElementById('title');
    const titleCount = document.getElementById('titleCount');
    
    titleInput.addEventListener('input', function() {
        titleCount.textContent = this.value.length;
    });
    
    // Character counter for content
    const contentInput = document.getElementById('content');
    const contentCount = document.getElementById('contentCount');
    
    contentInput.addEventListener('input', function() {
        contentCount.textContent = this.value.length;
    });
    
    // Image preview
    function previewImage(input) {
        const preview = document.getElementById('imagePreview');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
            
            reader.readAsDataURL(input.files[0]);
        }
    }
    
    // Preview post in new window
    function previewPost() {
        const title = document.getElementById('title').value;
        const content = document.getElementById('content').value;
        const author = document.getElementById('author').value;
        
        if (!title || !content) {
            alert('Please fill in title and content first!');
            return;
        }
        
        const previewWindow = window.open('', '_blank');
        previewWindow.document.write(`
            <html>
                <head>
                    <title>Preview: ${title}</title>
                    <link rel="stylesheet" href="../css/style.css">
                    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
                    <style>
                        body { padding: 2rem; background: #f0f0f0; }
                        .preview-container { max-width: 800px; margin: 0 auto; }
                    </style>
                </head>
                <body>
                    <div class="preview-container">
                        <div class="post-card">
                            <h1 class="post-title">${title}</h1>
                            <div class="post-meta">
                                <span><i class="fas fa-user"></i> ${author || 'Admin'}</span>
                                <span><i class="fas fa-calendar"></i> ${new Date().toLocaleDateString()}</span>
                            </div>
                            <div class="post-content">
                                ${content.replace(/\n/g, '<br>')}
                            </div>
                        </div>
                    </div>
                </body>
            </html>
        `);
    }
    
    // Initialize counters
    titleCount.textContent = titleInput.value.length;
    contentCount.textContent = contentInput.value.length;
    </script>
</body>
</html>