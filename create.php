<?php
require_once 'config.php';
requireLogin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $image = null;
    
    if (empty($title) || empty($content)) {
        $error = 'Title and content are required';
    } elseif (strlen($title) < 5) {
        $error = 'Title must be at least 5 characters long';
    } elseif (strlen($content) < 10) {
        $error = 'Content must be at least 10 characters long';
    } else {
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            $file_type = $_FILES['image']['type'];
            $file_size = $_FILES['image']['size'];
            $file_tmp = $_FILES['image']['tmp_name'];
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file_type, $allowed_types)) {
                $error = 'Invalid image type. Allowed: JPG, PNG, GIF, WEBP';
            } elseif ($file_size > $max_size) {
                $error = 'Image size must be less than 5MB';
            } else {
                $upload_dir = 'uploads/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $new_filename = uniqid() . '_' . time() . '.' . $file_ext;
                
                if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
                    $image = $new_filename;
                } else {
                    $error = 'Failed to upload image';
                }
            }
        }
        
        if (empty($error)) {
            $conn = getDBConnection();
            $stmt = $conn->prepare("INSERT INTO blogPost (user_id, title, content, image) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", getCurrentUserId(), $title, $content, $image);
            
            if ($stmt->execute()) {
                header("Location: view.php?id=" . $conn->insert_id);
                exit();
            } else {
                $error = 'Failed to create post';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Post - Blog App</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .editor-container {
            max-width: 900px;
            margin: 2rem auto;
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .editor-tips {
            background: #e8f4f8;
            border-left: 4px solid #3498db;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 5px;
        }
        .editor-tips h4 {
            margin: 0 0 0.5rem 0;
            color: #2c3e50;
        }
        .editor-tips ul {
            margin: 0.5rem 0 0 1.5rem;
            font-size: 0.9rem;
        }
        .editor-tips code {
            background: white;
            padding: 2px 6px;
            border-radius: 3px;
            color: #e74c3c;
        }
        .image-upload-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2rem;
            margin: 2rem 0;
            border-radius: 10px;
            color: white;
        }
        .image-upload-box h3 {
            margin: 0 0 1rem 0;
            color: white;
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
            padding: 12px 30px;
            background: white;
            color: #667eea;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
        }
        .file-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        .file-name {
            margin-left: 15px;
            font-style: italic;
        }
        .preview-box {
            margin-top: 1rem;
            display: none;
        }
        .preview-box img {
            max-width: 100%;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }
        .remove-btn {
            display: none;
            margin-top: 10px;
            padding: 8px 20px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .remove-btn:hover {
            background: #c0392b;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2c3e50;
        }
        .form-group input[type="text"],
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 16px;
            transition: border 0.3s;
        }
        .form-group input[type="text"]:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
        }
        .form-group textarea {
            min-height: 300px;
            font-family: 'Courier New', monospace;
            resize: vertical;
        }
        .char-counter {
            text-align: right;
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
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
                    <a href="index.php" class="btn btn-secondary">🏠 Home</a>
                    <a href="logout.php" class="btn btn-secondary">🚪 Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="editor-container">
            <h1>✍️ Create New Blog Post</h1>
            <p style="color: #7f8c8d; margin-bottom: 2rem;">Share your thoughts, stories, and ideas with the world!</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <strong>❌ Error:</strong> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="editor-tips">
                <h4>💡 Markdown Tips:</h4>
                <ul>
                    <li><code># Heading</code> for main headings</li>
                    <li><code>**bold**</code> for <strong>bold text</strong></li>
                    <li><code>*italic*</code> for <em>italic text</em></li>
                    <li><code>- Item</code> for bullet lists</li>
                    <li><code>[Link](url)</code> for links</li>
                </ul>
            </div>
            
            <form method="POST" enctype="multipart/form-data" id="postForm">
                
                <div class="form-group">
                    <label for="title">📌 Post Title *</label>
                    <input type="text" id="title" name="title" 
                           placeholder="Enter an engaging title..."
                           required minlength="5" maxlength="255">
                    <div class="char-counter">
                        <span id="titleCounter">0</span> / 255 characters
                    </div>
                </div>

                <!-- IMAGE UPLOAD SECTION -->
                <div class="image-upload-box">
                    <h3>🖼️ Featured Image (Optional)</h3>
                    <p style="margin-bottom: 1rem; opacity: 0.9;">Upload a featured image for your post (Max 5MB • JPG, PNG, GIF, WEBP)</p>
                    
                    <div class="file-input-wrapper">
                        <label for="image" class="file-btn">
                            📁 Choose Image
                        </label>
                        <input type="file" id="image" name="image" 
                               accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                               onchange="previewImage(this)">
                        <span class="file-name" id="fileName">No file chosen</span>
                    </div>
                    
                    <button type="button" class="remove-btn" id="removeBtn" onclick="removeImage()">
                        🗑️ Remove Image
                    </button>
                    
                    <div class="preview-box" id="previewBox">
                        <img id="previewImg" src="" alt="Preview">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="content">📝 Post Content * (Markdown supported)</label>
                    <textarea id="content" name="content" required
                              placeholder="Write your amazing content here...&#10;&#10;# Example Heading&#10;&#10;Your content with **bold** and *italic* text..."></textarea>
                    <div class="char-counter">
                        <span id="contentCounter">0</span> characters
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        🚀 Publish Post
                    </button>
                    <a href="index.php" class="btn btn-secondary">❌ Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <footer style="background: #2c3e50; color: white; text-align: center; padding: 2rem; margin-top: 4rem;">
        <p>&copy; <?php echo date('Y'); ?> BlogApp. </p>
    </footer>

    <script>
        // Image Preview
        function previewImage(input) {
            const fileName = document.getElementById('fileName');
            const previewBox = document.getElementById('previewBox');
            const previewImg = document.getElementById('previewImg');
            const removeBtn = document.getElementById('removeBtn');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                fileName.textContent = file.name;
                
                // Validate size
                if (file.size > 5 * 1024 * 1024) {
                    alert('⚠️ Image must be less than 5MB');
                    input.value = '';
                    fileName.textContent = 'No file chosen';
                    return;
                }
                
                // Validate type
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!validTypes.includes(file.type)) {
                    alert('⚠️ Invalid file type. Please upload JPG, PNG, GIF, or WEBP');
                    input.value = '';
                    fileName.textContent = 'No file chosen';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewBox.style.display = 'block';
                    removeBtn.style.display = 'inline-block';
                };
                reader.readAsDataURL(file);
            }
        }
        
        function removeImage() {
            document.getElementById('image').value = '';
            document.getElementById('fileName').textContent = 'No file chosen';
            document.getElementById('previewBox').style.display = 'none';
            document.getElementById('removeBtn').style.display = 'none';
        }

        // Character counters
        const titleInput = document.getElementById('title');
        const titleCounter = document.getElementById('titleCounter');
        const contentInput = document.getElementById('content');
        const contentCounter = document.getElementById('contentCounter');
        
        titleInput.addEventListener('input', function() {
            titleCounter.textContent = this.value.length;
        });
        
        contentInput.addEventListener('input', function() {
            contentCounter.textContent = this.value.length;
        });

        // Form validation
        document.getElementById('postForm').addEventListener('submit', function(e) {
            const title = titleInput.value.trim();
            const content = contentInput.value.trim();
            
            if (title.length < 5) {
                e.preventDefault();
                alert('⚠️ Title must be at least 5 characters');
                return false;
            }
            
            if (content.length < 10) {
                e.preventDefault();
                alert('⚠️ Content must be at least 10 characters');
                return false;
            }

            document.getElementById('submitBtn').textContent = '⏳ Publishing...';
            document.getElementById('submitBtn').disabled = true;
        });
    </script>
</body>
</html>