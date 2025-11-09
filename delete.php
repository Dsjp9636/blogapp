<?php
require_once 'config.php';
requireLogin();

$post_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($post_id <= 0) {
    header('Location: index.php');
    exit();
}

$conn = getDBConnection();

// Get post and verify ownership
$stmt = $conn->prepare("SELECT * FROM blogPost WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $post_id, getCurrentUserId());
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Post doesn't exist or user doesn't own it
    $_SESSION['error'] = 'Post not found or you do not have permission to delete it.';
    header('Location: index.php');
    exit();
}

$post = $result->fetch_assoc();

// Handle POST request (actual deletion)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete associated comments
        $delete_comments = $conn->prepare("DELETE FROM post_comments WHERE post_id = ?");
        $delete_comments->bind_param("i", $post_id);
        $delete_comments->execute();
        $delete_comments->close();
        
        // Delete associated likes
        $delete_likes = $conn->prepare("DELETE FROM post_likes WHERE post_id = ?");
        $delete_likes->bind_param("i", $post_id);
        $delete_likes->execute();
        $delete_likes->close();
        
        // Delete the post
        $delete_post = $conn->prepare("DELETE FROM blogPost WHERE id = ? AND user_id = ?");
        $delete_post->bind_param("ii", $post_id, getCurrentUserId());
        $delete_post->execute();
        $delete_post->close();
        
        // Delete associated image file if exists
        if (!empty($post['image'])) {
            $image_path = 'uploads/' . $post['image'];
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }
        
        // Commit transaction
        $conn->commit();
        
        // Redirect to home with success message
        header('Location: index.php?deleted=1');
        exit();
        
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        $error = 'Failed to delete post: ' . $e->getMessage();
    }
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Post - <?php echo htmlspecialchars($post['title']); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .delete-container {
            max-width: 600px;
            margin: 4rem auto;
            background: white;
            padding: 3rem;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        .warning-icon {
            font-size: 5rem;
            color: #e74c3c;
            margin-bottom: 1rem;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        .delete-container h1 {
            color: #e74c3c;
            margin-bottom: 1rem;
        }
        .post-details {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 2rem 0;
            border-left: 4px solid #e74c3c;
            text-align: left;
        }
        .post-details h3 {
            color: #2c3e50;
            margin-bottom: 1rem;
        }
        .post-details p {
            margin: 0.5rem 0;
            color: #555;
        }
        .post-details .meta {
            font-size: 0.9rem;
            color: #7f8c8d;
        }
        .warning-message {
            background: #fee;
            border: 2px solid #fcc;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 1.5rem 0;
            color: #c33;
        }
        .warning-message ul {
            text-align: left;
            margin: 1rem 0 0 1.5rem;
        }
        .warning-message li {
            margin: 0.5rem 0;
        }
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        .btn-delete-confirm {
            background: #e74c3c;
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 5px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-delete-confirm:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
        }
        .btn-cancel {
            background: #95a5a6;
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 5px;
            font-size: 1.1rem;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-cancel:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }
        .post-preview-image {
            max-width: 100%;
            border-radius: 8px;
            margin: 1rem 0;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-content">
                <a href="index.php" class="logo">BlogApp</a>
                <div class="nav-links">
                    <span class="user-info">👋 Hello, <strong><?php echo htmlspecialchars(getCurrentUsername()); ?></strong></span>
                    <a href="view.php?id=<?php echo $post_id; ?>" class="btn btn-secondary">👁️ View Post</a>
                    <a href="index.php" class="btn btn-secondary">🏠 Home</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="delete-container">
            <div class="warning-icon">⚠️</div>
            <h1>Delete Blog Post?</h1>
            <p style="color: #7f8c8d; font-size: 1.1rem;">This action cannot be undone!</p>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error" style="margin: 1.5rem 0;">
                    <strong>❌ Error:</strong> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="post-details">
                <h3>📄 Post Details:</h3>
                <p><strong>Title:</strong> <?php echo htmlspecialchars($post['title']); ?></p>
                <p class="meta"><strong>Created:</strong> <?php echo date('F d, Y \a\t g:i A', strtotime($post['created_at'])); ?></p>
                <?php if ($post['updated_at'] != $post['created_at']): ?>
                    <p class="meta"><strong>Last Updated:</strong> <?php echo date('F d, Y \a\t g:i A', strtotime($post['updated_at'])); ?></p>
                <?php endif; ?>
                <p class="meta"><strong>Content Length:</strong> <?php echo str_word_count($post['content']); ?> words</p>
                
                <?php if (!empty($post['image'])): ?>
                    <p class="meta" style="margin-top: 1rem;"><strong>Featured Image:</strong></p>
                    <img src="uploads/<?php echo htmlspecialchars($post['image']); ?>" 
                         alt="Post preview" 
                         class="post-preview-image"
                         style="max-height: 200px; object-fit: cover;">
                <?php endif; ?>
            </div>

            <div class="warning-message">
                <strong>⚠️ Warning: The following will be permanently deleted:</strong>
                <ul>
                    <li>The blog post content</li>
                    <li>All comments on this post (<?php 
                        $comment_count = $conn->query("SELECT COUNT(*) as count FROM post_comments WHERE post_id = " . $post_id)->fetch_assoc()['count'];
                        echo $comment_count;
                    ?> comments)</li>
                    <li>All likes on this post (<?php 
                        $like_count = $conn->query("SELECT COUNT(*) as count FROM post_likes WHERE post_id = " . $post_id)->fetch_assoc()['count'];
                        echo $like_count;
                    ?> likes)</li>
                    <?php if (!empty($post['image'])): ?>
                        <li>The featured image file</li>
                    <?php endif; ?>
                </ul>
                <p style="margin-top: 1rem; font-weight: bold;">This action is IRREVERSIBLE!</p>
            </div>

            <form method="POST" action="delete.php?id=<?php echo $post_id; ?>" id="deleteForm">
                <div class="action-buttons">
                    <a href="view.php?id=<?php echo $post_id; ?>" class="btn-cancel">
                        ❌ Cancel - Keep Post
                    </a>
                    <button type="submit" class="btn-delete-confirm" id="deleteBtn">
                        🗑️ Yes, Delete Forever
                    </button>
                </div>
            </form>

            <p style="margin-top: 2rem; color: #7f8c8d; font-size: 0.9rem;">
                💡 Tip: You can also <a href="edit.php?id=<?php echo $post_id; ?>" style="color: #3498db;">edit this post</a> instead of deleting it.
            </p>
        </div>
    </div>

    <footer style="background: #2c3e50; color: white; text-align: center; padding: 2rem; margin-top: 4rem;">
        <p>&copy; <?php echo date('Y'); ?> BlogApp</p>
    </footer>

    <script>
        // Additional confirmation on form submit
        document.getElementById('deleteForm').addEventListener('submit', function(e) {
            const confirmed = confirm('⚠️ FINAL CONFIRMATION:\n\nAre you absolutely sure you want to delete this post?\n\nThis will permanently delete:\n- The post\n- All comments\n- All likes\n- The featured image\n\nThis action CANNOT be undone!');
            
            if (!confirmed) {
                e.preventDefault();
                return false;
            }
            
            // Show loading state
            const deleteBtn = document.getElementById('deleteBtn');
            deleteBtn.textContent = '⏳ Deleting...';
            deleteBtn.disabled = true;
            deleteBtn.style.opacity = '0.6';
        });

        // Keyboard shortcut - ESC to cancel
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                window.location.href = 'view.php?id=<?php echo $post_id; ?>';
            }
        });

        // Auto-focus on cancel button for safety
        window.addEventListener('DOMContentLoaded', function() {
            document.querySelector('.btn-cancel').focus();
        });
    </script>

    <?php $conn->close(); ?>
</body>
</html>