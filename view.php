<?php
require_once 'config.php';

$post_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($post_id <= 0) {
    header('Location: index.php');
    exit();
}

$conn = getDBConnection();
$stmt = $conn->prepare("SELECT bp.*, u.username, u.profile_photo FROM blogPost bp 
                        JOIN user u ON bp.user_id = u.id 
                        WHERE bp.id = ?");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: index.php');
    exit();
}

$post = $result->fetch_assoc();
$current_user_id = getCurrentUserId();
$is_owner = isLoggedIn() && $current_user_id == $post['user_id'];

// Get like count and check if current user liked
$like_stmt = $conn->prepare("SELECT COUNT(*) as count FROM post_likes WHERE post_id = ?");
$like_stmt->bind_param("i", $post_id);
$like_stmt->execute();
$like_count = $like_stmt->get_result()->fetch_assoc()['count'];
$like_stmt->close();

$user_liked = false;
if (isLoggedIn()) {
    $user_like_stmt = $conn->prepare("SELECT id FROM post_likes WHERE post_id = ? AND user_id = ?");
    $user_like_stmt->bind_param("ii", $post_id, $current_user_id);
    $user_like_stmt->execute();
    $user_liked = $user_like_stmt->get_result()->num_rows > 0;
    $user_like_stmt->close();
}

// Get comments with user profile photos
$comment_stmt = $conn->prepare("SELECT c.*, u.username, u.profile_photo FROM post_comments c 
                                JOIN user u ON c.user_id = u.id 
                                WHERE c.post_id = ? 
                                ORDER BY c.created_at DESC");
$comment_stmt->bind_param("i", $post_id);
$comment_stmt->execute();
$comments = $comment_stmt->get_result();
$comment_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($post['title']); ?> - Blog App</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/marked/4.0.2/marked.min.js"></script>
    <style>
        .post-view { max-width: 800px; margin: 2rem auto; }
        
        /* Author Info with Profile Photo */
        .post-author-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 10px;
            margin: 2rem 0;
        }
        .author-avatar-large {
            flex-shrink: 0;
        }
        .author-details h3 {
            margin: 0 0 0.25rem 0;
            color: #2c3e50;
        }
        .author-details p {
            margin: 0;
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        /* Featured Image Styles */
        .featured-image {
            margin: 2rem 0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
        }
        .featured-image img {
            width: 100%;
            height: auto;
            display: block;
        }
        
        .like-comment-section { 
            display: flex; 
            gap: 1rem; 
            padding: 1.5rem 0; 
            border-top: 2px solid #ecf0f1;
            border-bottom: 2px solid #ecf0f1;
            margin: 2rem 0;
            flex-wrap: wrap;
        }
        .like-button, .comment-count-btn, .share-button {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: 2px solid #e0e0e0;
            background: white;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1rem;
            font-weight: 500;
        }
        .like-button:hover, .share-button:hover { 
            background: #f8f9fa; 
            transform: scale(1.05);
        }
        .like-button.liked { 
            background: #e8f5e9; 
            border-color: #4caf50;
            color: #2e7d32;
        }
        .share-button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
        }
        .share-menu {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            margin: 1rem 0;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .share-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .share-option {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
        }
        .share-option:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .close-share-menu {
            width: 100%;
            padding: 0.75rem;
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
        }
        .comment-section { 
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 2px solid #ecf0f1;
        }
        .comment-form { 
            background: #f8f9fa; 
            padding: 1.5rem; 
            border-radius: 8px; 
            margin-bottom: 2rem;
        }
        .comment-form textarea {
            width: 100%;
            padding: 1rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            resize: vertical;
            min-height: 100px;
            font-family: inherit;
        }
        .comment-item { 
            background: white; 
            padding: 1.5rem; 
            border-radius: 8px; 
            margin-bottom: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 3px solid #3498db;
        }
        .comment-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .comment-avatar {
            flex-shrink: 0;
        }
        .comment-user-info {
            flex: 1;
        }
        .comment-author { 
            font-weight: 600; 
            color: #2c3e50;
            display: block;
            margin-bottom: 0.25rem;
        }
        .comment-date { 
            color: #7f8c8d; 
            font-size: 0.85rem;
        }
        .comment-text { 
            color: #555; 
            line-height: 1.6;
            margin: 0.5rem 0;
            padding-left: 3.5rem;
        }
        .comment-actions {
            display: flex;
            gap: 1rem;
            margin-top: 0.75rem;
            padding-left: 3.5rem;
        }
        .comment-actions button {
            background: none;
            border: none;
            color: #3498db;
            cursor: pointer;
            font-size: 0.85rem;
            padding: 0.25rem 0.5rem;
        }
        .comment-actions button:hover {
            text-decoration: underline;
        }
        .comment-actions .delete-btn {
            color: #e74c3c;
        }
        .no-comments {
            text-align: center;
            padding: 2rem;
            color: #7f8c8d;
        }
        .char-counter {
            text-align: right;
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-top: 0.5rem;
        }
        @media (max-width: 768px) {
            .share-options {
                grid-template-columns: 1fr 1fr;
            }
            .like-comment-section {
                justify-content: center;
            }
            .comment-text, .comment-actions {
                padding-left: 0;
            }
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
                            echo displayUserAvatar($current_user_id, getCurrentUsername(), $current_user_photo, 30);
                            ?>
                            <strong style="margin-left: 0.5rem;"><?php echo htmlspecialchars(getCurrentUsername()); ?></strong>
                        </span>
                        <a href="profile.php" class="btn btn-secondary">👤 Profile</a>
                        <a href="create.php" class="btn btn-primary">✏️ Create Post</a>
                        <a href="logout.php" class="btn btn-secondary">🚪 Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary">🔑 Login</a>
                        <a href="register.php" class="btn btn-secondary">📝 Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="post-view">
            <div class="post-header">
                <h1><?php echo htmlspecialchars($post['title']); ?></h1>
                <div class="post-meta">
                    <span class="date">📅 <?php echo date('F d, Y', strtotime($post['created_at'])); ?></span>
                    <?php if ($post['updated_at'] != $post['created_at']): ?>
                        <span class="updated">✏️ Updated: <?php echo date('F d, Y', strtotime($post['updated_at'])); ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Author Info Box with Profile Photo -->
            <div class="post-author-info">
                <div class="author-avatar-large">
                    <?php echo displayUserAvatar($post['user_id'], $post['username'], $post['profile_photo'], 60); ?>
                </div>
                <div class="author-details">
                    <h3><?php echo htmlspecialchars($post['username']); ?></h3>
                    <p>Published on <?php echo date('F d, Y', strtotime($post['created_at'])); ?></p>
                    <?php
                    // Get author's post count
                    $author_user_id = $post['user_id'];
                    $author_posts = $conn->query("SELECT COUNT(*) as count FROM blogPost WHERE user_id = " . $author_user_id)->fetch_assoc()['count'];
                    ?>
                    <p style="margin-top: 0.25rem;"><?php echo $author_posts; ?> <?php echo $author_posts == 1 ? 'post' : 'posts'; ?> published</p>
                </div>
            </div>

            <!-- FEATURED IMAGE -->
            <?php if (!empty($post['image'])): ?>
                <div class="featured-image">
                    <img src="uploads/<?php echo htmlspecialchars($post['image']); ?>" 
                         alt="<?php echo htmlspecialchars($post['title']); ?>">
                </div>
            <?php endif; ?>

            <div class="post-content" id="content"></div>

            <!-- Like, Comment, and Share Buttons -->
            <div class="like-comment-section">
                <?php if (isLoggedIn()): ?>
                    <button class="like-button <?php echo $user_liked ? 'liked' : ''; ?>" id="likeButton" onclick="toggleLike()">
                        <span id="likeIcon"><?php echo $user_liked ? '❤️' : '🤍'; ?></span>
                        <span id="likeCount"><?php echo $like_count; ?></span>
                        <span id="likeText"><?php echo $user_liked ? 'Liked' : 'Like'; ?></span>
                    </button>
                <?php else: ?>
                    <div class="like-button">
                        <span>❤️</span>
                        <span><?php echo $like_count; ?></span>
                        <span>Likes</span>
                    </div>
                <?php endif; ?>
                
                <div class="comment-count-btn">
                    <span>💬</span>
                    <span><?php echo $comments->num_rows; ?> Comments</span>
                </div>
                
                <button class="share-button" onclick="toggleShareMenu()">
                    <span>🔗</span>
                    <span>Share</span>
                </button>
            </div>

            <!-- Share Menu Dropdown -->
            <div class="share-menu" id="shareMenu" style="display: none;">
                <h4 style="margin: 0 0 1rem 0; color: #2c3e50;">📤 Share this post</h4>
                <div class="share-options">
                    <button onclick="shareToFacebook()" class="share-option">
                        <span>📘</span>
                        <span>Facebook</span>
                    </button>
                    <button onclick="shareToTwitter()" class="share-option">
                        <span>🦋</span>
                        <span>Twitter</span>
                    </button>
                    <button onclick="shareToLinkedIn()" class="share-option">
                        <span>💼</span>
                        <span>LinkedIn</span>
                    </button>
                    <button onclick="shareToWhatsApp()" class="share-option">
                        <span>💚</span>
                        <span>WhatsApp</span>
                    </button>
                    <button onclick="copyLinkToClipboard()" class="share-option">
                        <span id="copyIcon">🔗</span>
                        <span id="copyText">Copy Link</span>
                    </button>
                </div>
                <button onclick="toggleShareMenu()" class="close-share-menu">✕ Close</button>
            </div>

            <?php if ($is_owner): ?>
                <div class="post-actions">
                    <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn btn-primary">✏️ Edit Post</a>
                    <a href="delete.php?id=<?php echo $post['id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this post?')">🗑️ Delete Post</a>
                </div>
            <?php endif; ?>

            <a href="index.php" class="back-link">← Back to Home</a>

            <!-- Comments Section -->
            <div class="comment-section">
                <h3>💬 Comments (<?php echo $comments->num_rows; ?>)</h3>

                <?php if (isLoggedIn()): ?>
                    <div class="comment-form">
                        <h4>Leave a Comment</h4>
                        <div style="display: flex; gap: 1rem; margin-bottom: 1rem;">
                            <?php 
                            $current_user_photo = getUserProfilePhoto();
                            echo displayUserAvatar($current_user_id, getCurrentUsername(), $current_user_photo, 50);
                            ?>
                            <div style="flex: 1;">
                                <textarea id="commentText" placeholder="Share your thoughts..." maxlength="1000"></textarea>
                                <div class="char-counter">
                                    <span id="commentCounter">0</span> / 1000 characters
                                </div>
                            </div>
                        </div>
                        <button onclick="addComment()" class="btn btn-primary">💬 Post Comment</button>
                    </div>
                <?php else: ?>
                    <div class="comment-form">
                        <p style="text-align: center; color: #7f8c8d;">
                            <a href="login.php" style="color: #3498db;">Login</a> to leave a comment
                        </p>
                    </div>
                <?php endif; ?>

                <div id="commentsList">
                    <?php if ($comments->num_rows > 0): ?>
                        <?php while ($comment = $comments->fetch_assoc()): ?>
                            <div class="comment-item" id="comment-<?php echo $comment['id']; ?>">
                                <div class="comment-header">
                                    <div class="comment-avatar">
                                        <?php echo displayUserAvatar($comment['user_id'], $comment['username'], $comment['profile_photo'], 50); ?>
                                    </div>
                                    <div class="comment-user-info">
                                        <span class="comment-author"><?php echo htmlspecialchars($comment['username']); ?></span>
                                        <span class="comment-date"><?php echo date('M d, Y \a\t g:i A', strtotime($comment['created_at'])); ?></span>
                                        <?php if ($comment['updated_at'] != $comment['created_at']): ?>
                                            <span class="comment-date"> • (edited)</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="comment-text" id="comment-text-<?php echo $comment['id']; ?>">
                                    <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                                </div>
                                <?php if (isLoggedIn() && $current_user_id == $comment['user_id']): ?>
                                    <div class="comment-actions">
                                        <button onclick="editComment(<?php echo $comment['id']; ?>)">✏️ Edit</button>
                                        <button class="delete-btn" onclick="deleteComment(<?php echo $comment['id']; ?>)">🗑️ Delete</button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-comments" id="noComments">
                            <p>🔭 No comments yet. Be the first to comment!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <footer style="background: #2c3e50; color: white; text-align: center; padding: 2rem; margin-top: 4rem;">
        <p>&copy; <?php echo date('Y'); ?> BlogApp. </p>
    </footer>

    <script>
        const content = <?php echo json_encode($post['content']); ?>;
        document.getElementById('content').innerHTML = marked.parse(content);

        const postId = <?php echo $post_id; ?>;
        const postTitle = <?php echo json_encode($post['title']); ?>;
        const postUrl = window.location.href;
        let userLiked = <?php echo $user_liked ? 'true' : 'false'; ?>;

        const commentText = document.getElementById('commentText');
        const commentCounter = document.getElementById('commentCounter');
        
        if (commentText) {
            commentText.addEventListener('input', function() {
                commentCounter.textContent = this.value.length;
            });
        }

        function toggleShareMenu() {
            const menu = document.getElementById('shareMenu');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }

        function shareToFacebook() {
            window.open(`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(postUrl)}`, '_blank', 'width=600,height=400');
        }

        function shareToTwitter() {
            window.open(`https://twitter.com/intent/tweet?text=${encodeURIComponent(postTitle)}&url=${encodeURIComponent(postUrl)}`, '_blank', 'width=600,height=400');
        }

        function shareToLinkedIn() {
            window.open(`https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(postUrl)}`, '_blank', 'width=600,height=400');
        }

        function shareToWhatsApp() {
            window.open(`https://wa.me/?text=${encodeURIComponent(postTitle + ' - ' + postUrl)}`, '_blank');
        }

        function copyLinkToClipboard() {
            navigator.clipboard.writeText(postUrl).then(() => {
                document.getElementById('copyIcon').textContent = '✅';
                document.getElementById('copyText').textContent = 'Copied!';
                setTimeout(() => {
                    document.getElementById('copyIcon').textContent = '🔗';
                    document.getElementById('copyText').textContent = 'Copy Link';
                }, 2000);
            });
        }

        function toggleLike() {
            const action = userLiked ? 'unlike' : 'like';
            const likeButton = document.getElementById('likeButton');
            
            // Disable button during request
            likeButton.disabled = true;
            
            fetch('like_handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `post_id=${postId}&action=${action}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        userLiked = !userLiked;
                        document.getElementById('likeCount').textContent = data.likes;
                        document.getElementById('likeIcon').textContent = userLiked ? '❤️' : '🤍';
                        document.getElementById('likeText').textContent = userLiked ? 'Liked' : 'Like';
                        likeButton.classList.toggle('liked');
                    } else {
                        alert('Error: ' + (data.message || 'Failed to update like'));
                    }
                } catch (e) {
                    console.error('JSON parse error:', text);
                    alert('Error: Invalid response from server. Please try again.');
                }
            })
            .catch(error => {
                console.error('Like error:', error);
                alert('Error: Could not connect to server. Please check your connection and try again.');
            })
            .finally(() => {
                likeButton.disabled = false;
            });
        }

        function addComment() {
            const comment = commentText.value.trim();
            if (!comment) {
                alert('Please enter a comment');
                return;
            }
            
            const submitButton = document.querySelector('.comment-form .btn');
            if (submitButton) submitButton.disabled = true;
            
            fetch('comment_handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `post_id=${postId}&action=add&comment=${encodeURIComponent(comment)}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Failed to add comment'));
                        if (submitButton) submitButton.disabled = false;
                    }
                } catch (e) {
                    console.error('JSON parse error:', text);
                    alert('Error: Invalid response from server. Please try again.');
                    if (submitButton) submitButton.disabled = false;
                }
            })
            .catch(error => {
                console.error('Comment error:', error);
                alert('Error: Could not connect to server. Please check your connection and try again.');
                if (submitButton) submitButton.disabled = false;
            });
        }

        function deleteComment(commentId) {
            if (!confirm('Are you sure you want to delete this comment?')) return;
            
            fetch('comment_handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `post_id=${postId}&action=delete&comment_id=${commentId}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Failed to delete comment'));
                    }
                } catch (e) {
                    console.error('JSON parse error:', text);
                    alert('Error: Invalid response from server. Please try again.');
                }
            })
            .catch(error => {
                console.error('Delete comment error:', error);
                alert('Error: Could not connect to server. Please check your connection and try again.');
            });
        }

        function editComment(commentId) {
            const commentTextElem = document.getElementById('comment-text-' + commentId);
            const currentText = commentTextElem.textContent.trim();
            const newText = prompt('Edit your comment:', currentText);
            
            if (newText === null || newText.trim() === '' || newText === currentText) return;
            
            fetch('comment_handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `post_id=${postId}&action=edit&comment_id=${commentId}&comment=${encodeURIComponent(newText)}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Failed to update comment'));
                    }
                } catch (e) {
                    console.error('JSON parse error:', text);
                    alert('Error: Invalid response from server. Please try again.');
                }
            })
            .catch(error => {
                console.error('Edit comment error:', error);
                alert('Error: Could not connect to server. Please check your connection and try again.');
            });
        }
    </script>

    <?php 
    $stmt->close();
    $conn->close(); 
    ?>
</body>
</html>
