<?php
require_once __DIR__ . '/config/database.php';

// Fetch all posts
try {
    $stmt = $pdo->query("SELECT * FROM posts ORDER BY created_at DESC");
    $posts = $stmt->fetchAll();
    
    // Fetch recent posts for sidebar
    $recentStmt = $pdo->query("SELECT id, title FROM posts ORDER BY created_at DESC LIMIT 5");
    $recentPosts = $recentStmt->fetchAll();
} catch(PDOException $e) {
    $posts = [];
    $recentPosts = [];
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mindful Musings - Personal Blog</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header>
        <h1><i class="fas fa-pen-fancy"></i> Mindful Musings</h1>
        <p>Where thoughts find their voice</p>
    </header>
    
    <nav>
        <ul>
            <li><a href="index.php" class="active"><i class="fas fa-home"></i> Home</a></li>
            <li><a href="#"><i class="fas fa-book"></i> Categories</a></li>
            <li><a href="#"><i class="fas fa-user"></i> About</a></li>
            <li><a href="#"><i class="fas fa-envelope"></i> Contact</a></li>
            <li><a href="admin/login.php"><i class="fas fa-lock"></i> Admin</a></li>
        </ul>
    </nav>
    
    <div class="container">
        <main class="posts">
            <?php if (isset($error)): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if (empty($posts)): ?>
                <div style="text-align: center; padding: 3rem;">
                    <i class="fas fa-pen" style="font-size: 4rem; color: #27ae60;"></i>
                    <h2>Welcome to Mindful Musings!</h2>
                    <p>No posts yet. Check back soon for amazing content.</p>
                    <a href="admin/login.php" style="display: inline-block; margin-top: 1rem; padding: 0.8rem 2rem; background: #27ae60; color: white; text-decoration: none; border-radius: 25px;">
                        <i class="fas fa-lock"></i> Admin Login to Add Posts
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <article class="post-card">
                        <h2 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h2>
                        <div class="post-meta">
                            <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($post['author'] ?? 'Anonymous'); ?></span>
                            <span><i class="fas fa-calendar"></i> <?php echo date('F j, Y', strtotime($post['created_at'])); ?></span>
                            <span><i class="fas fa-comments"></i> 
                                <?php
                                try {
                                    $commentStmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
                                    $commentStmt->execute([$post['id']]);
                                    echo $commentStmt->fetchColumn();
                                } catch(PDOException $e) {
                                    echo "0";
                                }
                                ?> Comments
                            </span>
                        </div>
                        
                        <?php if (!empty($post['image']) && file_exists('images/' . $post['image'])): ?>
                            <img src="images/<?php echo htmlspecialchars($post['image']); ?>" alt="Post image" class="post-image">
                        <?php endif; ?>
                        
                        <div class="post-content">
                            <?php 
                            $content = substr(strip_tags($post['content']), 0, 300);
                            echo htmlspecialchars($content) . '...';
                            ?>
                        </div>
                        
                        <a href="post.php?id=<?php echo $post['id']; ?>" class="read-more">
                            Continue Reading <i class="fas fa-arrow-right"></i>
                        </a>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
        
        <aside class="sidebar">
            <div class="widget about-widget">
                <div class="avatar">
                    <i class="fas fa-smile"></i>
                </div>
                <h3 class="widget-title">About Me</h3>
                <p>Welcome to my digital garden! I'm a passionate writer sharing thoughts on life, technology, and everything in between.</p>
            </div>
            
            <div class="widget recent-posts-widget">
                <h3 class="widget-title"><i class="fas fa-clock"></i> Recent Posts</h3>
                <ul>
                    <?php if (!empty($recentPosts)): ?>
                        <?php foreach ($recentPosts as $recent): ?>
                            <li>
                                <a href="post.php?id=<?php echo $recent['id']; ?>">
                                    <i class="fas fa-chevron-right"></i>
                                    <?php echo htmlspecialchars($recent['title']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li>No recent posts</li>
                    <?php endif; ?>
                </ul>
            </div>
        </aside>
    </div>
    
    <footer>
        <p>&copy; 2024 Mindful Musings. All rights reserved.</p>
        <p style="margin-top: 0.5rem; font-size: 0.9rem;">Crafted with <i class="fas fa-heart" style="color: #e74c3c;"></i> for sharing ideas</p>
    </footer>
</body>
</html>