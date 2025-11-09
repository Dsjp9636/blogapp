<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();
$success = '';
$error = '';

// Get current user data
$stmt = $conn->prepare("SELECT * FROM user WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_photo') {
        // Handle profile photo upload
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            $file_type = $_FILES['profile_photo']['type'];
            $file_size = $_FILES['profile_photo']['size'];
            $file_tmp = $_FILES['profile_photo']['tmp_name'];
            $file_ext = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file_type, $allowed_types)) {
                $error = 'Invalid image type. Allowed: JPG, PNG, GIF, WEBP';
            } elseif ($file_size > $max_size) {
                $error = 'Image size must be less than 2MB';
            } else {
                $upload_dir = 'uploads/profiles/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Delete old profile photo if exists
                if (!empty($user['profile_photo'])) {
                    $old_photo_path = $upload_dir . $user['profile_photo'];
                    if (file_exists($old_photo_path)) {
                        unlink($old_photo_path);
                    }
                }
                
                $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_ext;
                
                if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
                    $update_stmt = $conn->prepare("UPDATE user SET profile_photo = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $new_filename, $user_id);
                    
                    if ($update_stmt->execute()) {
                        $success = 'Profile photo updated successfully!';
                        $user['profile_photo'] = $new_filename;
                    } else {
                        $error = 'Failed to update profile photo in database';
                    }
                    $update_stmt->close();
                } else {
                    $error = 'Failed to upload image';
                }
            }
        } else {
            $error = 'Please select an image to upload';
        }
    } elseif ($action === 'remove_photo') {
        // Remove profile photo
        if (!empty($user['profile_photo'])) {
            $photo_path = 'uploads/profiles/' . $user['profile_photo'];
            if (file_exists($photo_path)) {
                unlink($photo_path);
            }
            
            $update_stmt = $conn->prepare("UPDATE user SET profile_photo = NULL WHERE id = ?");
            $update_stmt->bind_param("i", $user_id);
            
            if ($update_stmt->execute()) {
                $success = 'Profile photo removed successfully!';
                $user['profile_photo'] = null;
            } else {
                $error = 'Failed to remove profile photo';
            }
            $update_stmt->close();
        }
    } elseif ($action === 'update_info') {
        // Update email (username cannot be changed)
        $email = trim($_POST['email']);
        
        if (empty($email)) {
            $error = 'Email is required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format';
        } else {
            // Check if email is already used by another user
            $check_stmt = $conn->prepare("SELECT id FROM user WHERE email = ? AND id != ?");
            $check_stmt->bind_param("si", $email, $user_id);
            $check_stmt->execute();
            
            if ($check_stmt->get_result()->num_rows > 0) {
                $error = 'Email already in use by another user';
            } else {
                $update_stmt = $conn->prepare("UPDATE user SET email = ? WHERE id = ?");
                $update_stmt->bind_param("si", $email, $user_id);
                
                if ($update_stmt->execute()) {
                    $success = 'Email updated successfully!';
                    $user['email'] = $email;
                } else {
                    $error = 'Failed to update email';
                }
                $update_stmt->close();
            }
            $check_stmt->close();
        }
    } elseif ($action === 'change_password') {
        // Change password
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All password fields are required';
        } elseif (!password_verify($current_password, $user['password'])) {
            $error = 'Current password is incorrect';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match';
        } elseif (strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare("UPDATE user SET password = ? WHERE id = ?");
            $update_stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($update_stmt->execute()) {
                $success = 'Password changed successfully!';
            } else {
                $error = 'Failed to change password';
            }
            $update_stmt->close();
        }
    }
}

// Get user statistics
$post_count = $conn->query("SELECT COUNT(*) as count FROM blogPost WHERE user_id = $user_id")->fetch_assoc()['count'];
$comment_count = $conn->query("SELECT COUNT(*) as count FROM post_comments WHERE user_id = $user_id")->fetch_assoc()['count'];
$like_count = $conn->query("SELECT COUNT(*) as count FROM post_likes WHERE user_id = $user_id")->fetch_assoc()['count'];

// Get likes received on user's posts
$likes_received = $conn->query("
    SELECT COUNT(*) as count 
    FROM post_likes pl 
    JOIN blogPost bp ON pl.post_id = bp.id 
    WHERE bp.user_id = $user_id
")->fetch_assoc()['count'];

// Get recent posts
$recent_posts = $conn->query("
    SELECT id, title, created_at, 
    (SELECT COUNT(*) FROM post_likes WHERE post_id = blogPost.id) as likes,
    (SELECT COUNT(*) FROM post_comments WHERE post_id = blogPost.id) as comments
    FROM blogPost 
    WHERE user_id = $user_id 
    ORDER BY created_at DESC 
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - BlogApp</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-container {
            max-width: 1000px;
            margin: 2rem auto;
        }
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem 2rem;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 2rem;
            position: relative;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }
        .profile-photo-section {
            margin-bottom: 1.5rem;
            position: relative;
            display: inline-block;
        }
        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
            background: white;
        }
        .default-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            border: 5px solid white;
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
            color: #667eea;
            font-weight: bold;
        }
        .edit-photo-badge {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: white;
            color: #667eea;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            transition: all 0.3s;
        }
        .edit-photo-badge:hover {
            transform: scale(1.1);
            background: #667eea;
            color: white;
        }
        .profile-stats {
            display: flex;
            justify-content: center;
            gap: 3rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        .stat-item {
            text-align: center;
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            display: block;
        }
        .stat-label {
            opacity: 0.9;
            font-size: 0.95rem;
            margin-top: 0.25rem;
        }
        .profile-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        .profile-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .profile-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        .profile-card.full-width {
            grid-column: 1 / -1;
        }
        .profile-card h2 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 3px solid #667eea;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .photo-upload-area {
            border: 3px dashed #ddd;
            padding: 2rem;
            border-radius: 12px;
            text-align: center;
            margin: 1rem 0;
            transition: all 0.3s;
            background: #fafafa;
        }
        .photo-upload-area:hover {
            border-color: #667eea;
            background: #f0f3ff;
        }
        .photo-preview {
            margin: 1.5rem 0;
        }
        .photo-preview img {
            max-width: 250px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .current-image-box {
            margin-top: 1rem;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 12px;
            border: 2px solid #e0e0e0;
        }
        .current-image-box img {
            max-width: 100%;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
        }
        .file-input-wrapper {
            position: relative;
            display: inline-block;
        }
        .file-input-wrapper input[type=file] {
            position: absolute;
            left: -9999px;
        }
        .file-btn {
            display: inline-block;
            padding: 0.85rem 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            border: none;
        }
        .file-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        .recent-posts-list {
            list-style: none;
            padding: 0;
        }
        .recent-post-item {
            padding: 1rem;
            border-bottom: 1px solid #ecf0f1;
            transition: background 0.3s;
        }
        .recent-post-item:hover {
            background: #f8f9fa;
        }
        .recent-post-item:last-child {
            border-bottom: none;
        }
        .recent-post-title {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.5rem;
            display: block;
        }
        .recent-post-meta {
            font-size: 0.85rem;
            color: #7f8c8d;
            display: flex;
            gap: 1rem;
        }
        .activity-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: #e8f4f8;
            color: #2980b9;
            border-radius: 15px;
            font-size: 0.85rem;
            margin-right: 0.5rem;
        }
        @media (max-width: 768px) {
            .profile-content {
                grid-template-columns: 1fr;
            }
            .profile-stats {
                gap: 1.5rem;
            }
            .stat-number {
                font-size: 2rem;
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
                    <span class="user-info">
                        <?php echo displayUserAvatar($user_id, $user['username'], $user['profile_photo'], 30); ?>
                        <strong style="margin-left: 0.5rem;"><?php echo htmlspecialchars($user['username']); ?></strong>
                    </span>
                    <a href="create.php" class="btn btn-primary">✏️ Create Post</a>
                    <a href="index.php" class="btn btn-secondary">🏠 Home</a>
                    <a href="logout.php" class="btn btn-secondary">🚪 Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="profile-container">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-photo-section">
                    <?php if (!empty($user['profile_photo'])): ?>
                        <img src="uploads/profiles/<?php echo htmlspecialchars($user['profile_photo']); ?>" 
                             alt="<?php echo htmlspecialchars($user['username']); ?>" 
                             class="profile-photo">
                    <?php else: ?>
                        <div class="default-avatar"><?php echo strtoupper(substr($user['username'], 0, 1)); ?></div>
                    <?php endif; ?>
                    <div class="edit-photo-badge" onclick="document.getElementById('profile_photo').click()" title="Change photo">
                        📷
                    </div>
                </div>
                <h1 style="margin: 1rem 0 0.5rem 0; font-size: 2.5rem;"><?php echo htmlspecialchars($user['username']); ?></h1>
                <p style="opacity: 0.95; margin: 0.5rem 0; font-size: 1.1rem;">📧 <?php echo htmlspecialchars($user['email']); ?></p>
                <p style="opacity: 0.85; font-size: 0.95rem;">📅 Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                
                <div class="profile-stats">
                    <div class="stat-item">
                        <span class="stat-number"><?php echo $post_count; ?></span>
                        <span class="stat-label">Posts</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?php echo $comment_count; ?></span>
                        <span class="stat-label">Comments</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?php echo $like_count; ?></span>
                        <span class="stat-label">Likes Given</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?php echo $likes_received; ?></span>
                        <span class="stat-label">Likes Received</span>
                    </div>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    ✅ <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    ❌ <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="profile-content">
                <!-- Profile Photo Card -->
                <div class="profile-card">
                    <h2>📸 Profile Photo</h2>
                    
                    <?php if (!empty($user['profile_photo'])): ?>
                        <div class="current-image-box">
                            <p style="margin-bottom: 0.75rem; font-weight: 600; color: #2c3e50;">Current Photo:</p>
                            <img src="uploads/profiles/<?php echo htmlspecialchars($user['profile_photo']); ?>" 
                                 alt="Current profile photo">
                            <form method="POST" style="display: inline; margin-right: 0.5rem;">
                                <input type="hidden" name="action" value="remove_photo">
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Remove your profile photo?')">
                                    🗑️ Remove Photo
                                </button>
                            </form>
                        </div>
                        <p style="margin: 1.5rem 0; color: #7f8c8d; text-align: center;">Or upload a new photo to replace it</p>
                    <?php endif; ?>
                    
                    <div class="photo-upload-area">
                        <form method="POST" enctype="multipart/form-data" id="photoForm">
                            <input type="hidden" name="action" value="update_photo">
                            <p style="font-size: 3.5rem; margin-bottom: 1rem;">📷</p>
                            <p style="color: #7f8c8d; margin-bottom: 1.5rem; font-size: 0.95rem;">
                                <strong>Upload Profile Photo</strong><br>
                                Max 2MB • JPG, PNG, GIF, WEBP
                            </p>
                            
                            <div class="file-input-wrapper">
                                <label for="profile_photo" class="file-btn">
                                    📁 Choose Photo
                                </label>
                                <input type="file" id="profile_photo" name="profile_photo" 
                                       accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                                       onchange="previewPhoto(this)" required>
                            </div>
                            <div id="fileName" style="margin-top: 1rem; color: #7f8c8d; font-size: 0.9rem;"></div>
                            
                            <div id="photoPreview" style="display: none; margin-top: 1.5rem;">
                                <p style="font-weight: 600; color: #2c3e50; margin-bottom: 0.75rem;">Preview:</p>
                                <img id="previewImg" style="max-width: 200px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
                                <div style="margin-top: 1.5rem; display: flex; gap: 0.75rem; justify-content: center;">
                                    <button type="submit" class="btn btn-primary">✅ Upload Photo</button>
                                    <button type="button" class="btn btn-secondary" onclick="cancelPreview()">❌ Cancel</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Account Information Card -->
                <div class="profile-card">
                    <h2>👤 Account Information</h2>
                    <form method="POST" id="infoForm">
                        <input type="hidden" name="action" value="update_info">
                        
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" 
                                   disabled style="background: #f5f5f5; cursor: not-allowed;">
                            <small style="color: #7f8c8d; display: block; margin-top: 0.5rem;">
                                🔒 Username cannot be changed
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" 
                                   required placeholder="your.email@example.com">
                            <small style="color: #7f8c8d; display: block; margin-top: 0.5rem;">
                                📧 Used for account recovery
                            </small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            💾 Save Changes
                        </button>
                    </form>
                </div>

                <!-- Change Password Card -->
                <div class="profile-card">
                    <h2>🔐 Change Password</h2>
                    <form method="POST" id="passwordForm">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label for="current_password">Current Password *</label>
                            <input type="password" id="current_password" name="current_password" 
                                   required placeholder="Enter current password">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password *</label>
                            <input type="password" id="new_password" name="new_password" 
                                   required minlength="6" placeholder="Enter new password">
                            <small style="color: #7f8c8d; display: block; margin-top: 0.5rem;">
                                🔑 At least 6 characters
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   required placeholder="Confirm new password">
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            🔒 Change Password
                        </button>
                    </form>
                </div>

                <!-- Recent Posts Card -->
                <div class="profile-card">
                    <h2>📝 Recent Posts</h2>
                    <?php if ($recent_posts && $recent_posts->num_rows > 0): ?>
                        <ul class="recent-posts-list">
                            <?php while ($post = $recent_posts->fetch_assoc()): ?>
                                <li class="recent-post-item">
                                    <a href="view.php?id=<?php echo $post['id']; ?>" class="recent-post-title">
                                        <?php echo htmlspecialchars($post['title']); ?>
                                    </a>
                                    <div class="recent-post-meta">
                                        <span>📅 <?php echo date('M d, Y', strtotime($post['created_at'])); ?></span>
                                        <span>❤️ <?php echo $post['likes']; ?> likes</span>
                                        <span>💬 <?php echo $post['comments']; ?> comments</span>
                                    </div>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                        <?php if ($post_count > 5): ?>
                            <div style="text-align: center; margin-top: 1rem;">
                                <a href="index.php" class="btn btn-secondary">📚 View All Posts</a>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: #7f8c8d; padding: 2rem;">
                            📭 No posts yet<br>
                            <a href="create.php" style="color: #3498db; margin-top: 1rem; display: inline-block;">
                                ✏️ Create your first post
                            </a>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <footer style="background: #2c3e50; color: white; text-align: center; padding: 2rem; margin-top: 4rem;">
        <p>&copy; <?php echo date('Y'); ?> BlogApp. </p>
    </footer>

    <script>
        function previewPhoto(input) {
            const fileName = document.getElementById('fileName');
            const photoPreview = document.getElementById('photoPreview');
            const previewImg = document.getElementById('previewImg');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                fileName.textContent = '📎 ' + file.name;
                
                // Validate size
                if (file.size > 2 * 1024 * 1024) {
                    alert('⚠️ Image must be less than 2MB');
                    input.value = '';
                    fileName.textContent = '';
                    return;
                }
                
                // Validate type
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!validTypes.includes(file.type)) {
                    alert('⚠️ Invalid file type. Please upload JPG, PNG, GIF, or WEBP');
                    input.value = '';
                    fileName.textContent = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    photoPreview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        }
        
        function cancelPreview() {
            document.getElementById('profile_photo').value = '';
            document.getElementById('fileName').textContent = '';
            document.getElementById('photoPreview').style.display = 'none';
        }

        // Password validation
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('⚠️ New passwords do not match!');
                return false;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                alert('⚠️ New password must be at least 6 characters!');
                return false;
            }
        });

        // Real-time password match indicator
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword.length > 0) {
                if (newPassword === confirmPassword) {
                    this.style.borderColor = '#27ae60';
                } else {
                    this.style.borderColor = '#e74c3c';
                }
            } else {
                this.style.borderColor = '#ddd';
            }
        });

        // Auto-hide success messages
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

        // Form submission confirmations
        document.getElementById('infoForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            if (!email) {
                e.preventDefault();
                alert('⚠️ Please enter your email address');
                return false;
            }
        });

        // Smooth scroll to form on error
        if (document.querySelector('.alert-error')) {
            window.scrollTo({
                top: document.querySelector('.alert-error').offsetTop - 100,
                behavior: 'smooth'
            });
        }

        // Add loading state to buttons
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const btn = this.querySelector('button[type="submit"]');
                if (btn && !btn.disabled) {
                    const originalText = btn.textContent;
                    btn.textContent = '⏳ Processing...';
                    btn.disabled = true;
                    btn.style.opacity = '0.6';
                }
            });
        });
    </script>

    <?php $conn->close(); ?>
</body>
</html>