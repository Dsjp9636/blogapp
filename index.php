<?php
// Error reporting disabled for production
// Uncomment below for debugging if needed
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

// Start output buffering to catch any issues
ob_start();

try {
    require_once 'config.php';

    // Get all blog posts with author information including profile photo
    $conn = getDBConnection();
    
    // Try to find the correct table name (case-sensitive on Linux)
    $table_name = null;
    $possible_names = ['blogPost', 'blogpost', 'BlogPost'];
    
    foreach ($possible_names as $name) {
        $check = $conn->query("SHOW TABLES LIKE '$name'");
        if ($check && $check->num_rows > 0) {
            $table_name = $name;
            break;
        }
    }
    
    if (!$table_name) {
        throw new Exception("Blog post table not found. Please check your database. <a href='check_tables.php'>View available tables</a>");
    }
    
    // Store table name for use throughout the page
    define('BLOG_TABLE_NAME', $table_name);
    
    $sql = "SELECT bp.*, u.username, u.profile_photo FROM `$table_name` bp 
            JOIN user u ON bp.user_id = u.id 
            ORDER BY bp.created_at DESC";
    $result = $conn->query($sql);
    
    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }
} catch (Exception $e) {
    // Clear any output
    ob_clean();
    // Show error page
    die("<html><head><title>Error</title></head><body>
        <h1>Error Loading Page</h1>
        <p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
        <p>Please check your database connection and try again.</p>
        <p><a href='error_check.php'>Run Error Check</a></p>
        </body></html>");
}

// Flush output buffer
ob_end_flush();

// Check for success messages
$deleted = isset($_GET['deleted']) ? true : false;
$created = isset($_GET['created']) ? true : false;
$updated = isset($_GET['updated']) ? true : false;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog App - Home</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Additional inline styles for homepage enhancements */
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4rem 2rem;
            text-align: center;
            border-radius: 10px;
            margin-bottom: 3rem;
        }
        .hero-section h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: white;
        }
        .hero-section p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        .stats-section {
            display: flex;
            gap: 2rem;
            justify-content: center;
            margin: 2rem 0;
            flex-wrap: wrap;
        }
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            text-align: center;
            min-width: 150px;
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #3498db;
        }
        .stat-label {
            color: #7f8c8d;
            margin-top: 0.5rem;
        }
        .engagement-stats {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            padding: 1rem 0;
            border-top: 1px solid #ecf0f1;
            border-bottom: 1px solid #ecf0f1;
            margin: 1rem 0;
        }
        .engagement-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #7f8c8d;
            font-size: 0.95rem;
        }
        .engagement-item .icon {
            font-size: 1.2rem;
        }
        .engagement-item .count {
            font-weight: 600;
            color: #2c3e50;
        }
        .author-avatar {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .user-profile-link {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            color: inherit;
        }
        .user-profile-link:hover {
            opacity: 0.8;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-content">
                <a href="index.php" class="logo">BlogApp</a>
                <div class="nav-links">
                    <?php if (isLoggedIn()): ?>
                        <span class="user-info">
                            <?php 
                            $current_user_photo = getUserProfilePhoto();
                            echo displayUserAvatar(getCurrentUserId(), getCurrentUsername(), $current_user_photo, 30);
                            ?>
                            <strong style="margin-left: 0.5rem;"><?php echo htmlspecialchars(getCurrentUsername()); ?></strong>
                        </span>
                        <a href="profile.php" class="btn btn-secondary">👤 Profile</a>
                        <a href="create.php" class="btn btn-primary">✏️ Create Post</a>
                        <a href="logout.php" class="btn btn-secondary">🚪 Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary">🔐 Login</a>
                        <a href="register.php" class="btn btn-secondary">📝 Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Success/Info Messages -->
        <?php if ($deleted): ?>
            <div class="alert alert-success">
                ✅ Blog post deleted successfully!
            </div>
        <?php endif; ?>
        
        <?php if ($created): ?>
            <div class="alert alert-success">
                ✅ Blog post created successfully!
            </div>
        <?php endif; ?>
        
        <?php if ($updated): ?>
            <div class="alert alert-success">
                ✅ Blog post updated successfully!
            </div>
        <?php endif; ?>

        <!-- Hero Section -->
        <?php if (!isLoggedIn()): ?>
        <div class="hero-section">
            <h1>Welcome to BlogApp</h1>
            <p>Share your stories, thoughts, and ideas with the world</p>
            <div style="margin-top: 2rem;">
                <a href="register.php" class="btn btn-primary" style="margin: 0 0.5rem; background: white; color: #667eea;">Get Started</a>
                <a href="login.php" class="btn btn-secondary" style="margin: 0 0.5rem; background: transparent; border: 2px solid white;">Sign In</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Statistics Section -->
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-number"><?php echo $result ? $result->num_rows : 0; ?></div>
                <div class="stat-label">Total Posts</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php 
                    $user_count = $conn->query("SELECT COUNT(*) as count FROM user")->fetch_assoc()['count'];
                    echo $user_count;
                    ?>
                </div>
                <div class="stat-label">Active Writers</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php 
                    if (isLoggedIn()) {
                        $table = defined('BLOG_TABLE_NAME') ? BLOG_TABLE_NAME : 'blogPost';
                        $my_posts = $conn->query("SELECT COUNT(*) as count FROM `$table` WHERE user_id = " . getCurrentUserId())->fetch_assoc()['count'];
                        echo $my_posts;
                    } else {
                        echo "0";
                    }
                    ?>
                </div>
                <div class="stat-label">Your Posts</div>
            </div>
        </div>

        <!-- Page Header -->
        <div class="page-header">
            <h1>📚 Latest Blog Posts</h1>
            <p>Discover amazing stories and insights from our community</p>
        </div>

        <!-- Blog Grid -->
        <div class="blog-grid">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($post = $result->fetch_assoc()): 
                    // Get like count for this post
                    $like_count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM post_likes WHERE post_id = ?");
                    $like_count_stmt->bind_param("i", $post['id']);
                    $like_count_stmt->execute();
                    $like_count = $like_count_stmt->get_result()->fetch_assoc()['count'];
                    $like_count_stmt->close();
                    
                    // Get comment count for this post
                    $comment_count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM post_comments WHERE post_id = ?");
                    $comment_count_stmt->bind_param("i", $post['id']);
                    $comment_count_stmt->execute();
                    $comment_count = $comment_count_stmt->get_result()->fetch_assoc()['count'];
                    $comment_count_stmt->close();
                ?>
                    <div class="blog-card">
                        <?php if (!empty($post['image'])): ?>
                            <div style="margin-bottom: 1rem;">
                                <img src="uploads/<?php echo htmlspecialchars($post['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($post['title']); ?>"
                                     style="width: 100%; height: 200px; object-fit: cover; border-radius: 8px;">
                            </div>
                        <?php endif; ?>
                        
                        <h2>
                            <a href="view.php?id=<?php echo $post['id']; ?>">
                                <?php echo htmlspecialchars($post['title']); ?>
                            </a>
                        </h2>
                        <div class="blog-meta">
                            <span class="author author-avatar">
                                <?php echo displayUserAvatar($post['user_id'], $post['username'], $post['profile_photo'], 24); ?>
                                <span style="margin-left: 0.25rem;">By <?php echo htmlspecialchars($post['username']); ?></span>
                            </span>
                            <span class="date">📅 <?php echo date('M d, Y', strtotime($post['created_at'])); ?></span>
                        </div>
                        <div class="blog-excerpt">
                            <?php 
                            // Remove markdown and HTML tags for excerpt
                            $content = strip_tags($post['content']);
                            $content = preg_replace('/[#*\-_`]/', '', $content); // Remove markdown symbols
                            $excerpt = substr($content, 0, 150);
                            echo htmlspecialchars($excerpt);
                            if (strlen($content) > 150) echo '...';
                            ?>
                        </div>
                        
                        <!-- Engagement Stats -->
                        <div class="engagement-stats">
                            <div class="engagement-item">
                                <span class="icon">❤️</span>
                                <span class="count"><?php echo $like_count; ?></span>
                                <span><?php echo $like_count == 1 ? 'Like' : 'Likes'; ?></span>
                            </div>
                            <div class="engagement-item">
                                <span class="icon">💬</span>
                                <span class="count"><?php echo $comment_count; ?></span>
                                <span><?php echo $comment_count == 1 ? 'Comment' : 'Comments'; ?></span>
                            </div>
                            <div class="engagement-item">
                                <span class="icon">👁️</span>
                                <span class="count">
                                    <?php 
                                    // Calculate reading time
                                    $word_count = str_word_count($content);
                                    $reading_time = ceil($word_count / 200); // 200 words per minute
                                    echo $reading_time;
                                    ?>
                                </span>
                                <span>min read</span>
                            </div>
                        </div>
                        
                        <?php if (isLoggedIn() && getCurrentUserId() == $post['user_id']): ?>
                            <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                                <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn btn-primary" style="font-size: 0.85rem; padding: 0.4rem 1rem;">✏️ Edit</a>
                                <a href="delete.php?id=<?php echo $post['id']; ?>" class="btn btn-danger" style="font-size: 0.85rem; padding: 0.4rem 1rem;" onclick="return confirm('Are you sure you want to delete this post?')">🗑️ Delete</a>
                            </div>
                        <?php endif; ?>
                        
                        <a href="view.php?id=<?php echo $post['id']; ?>" class="read-more">Read More →</a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-posts">
                    <h2>🔭 No blog posts yet</h2>
                    <p>Be the first to create one!</p>
                    <?php if (isLoggedIn()): ?>
                        <a href="create.php" class="btn btn-primary" style="margin-top: 1rem;">✏️ Create Your First Post</a>
                    <?php else: ?>
                        <p style="margin-top: 1rem;">
                            <a href="login.php" style="color: #3498db;">Login</a> or 
                            <a href="register.php" style="color: #3498db;">Register</a> to start blogging
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer style="background: #2c3e50; color: white; text-align: center; padding: 2rem; margin-top: 4rem;">
        <p>&copy; <?php echo date('Y'); ?> BlogApp. </p>
        <p style="margin-top: 0.5rem; font-size: 0.9rem; opacity: 0.8;">
            Student Project - IN2120 Web Programming
        </p>
    </footer>

    <?php $conn->close(); ?>

    <script>
        // Auto-hide success messages after 5 seconds
        window.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert-success');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        alert.remove();
                    }, 500);
                }, 5000);
            });
        });

        // Add smooth scroll behavior
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>
</html>