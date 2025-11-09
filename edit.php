<?php
require_once 'config.php';
requireLogin();

$post_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';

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
    header('Location: index.php');
    exit();
}

$post = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $remove_image = isset($_POST['remove_image']) ? true : false;
    $new_image = null;
    
    if (empty($title) || empty($content)) {
        $error = 'Title and content are required';
    } elseif (strlen($title) < 5) {
        $error = 'Title must be at least 5 characters long';
    } elseif (strlen($title) > 255) {
        $error = 'Title must not exceed 255 characters';
    } elseif (strlen($content) < 10) {
        $error = 'Content must be at least 10 characters long';
    } else {
        // Handle image removal
        if ($remove_image && !empty($post['image'])) {
            $old_image_path = 'uploads/' . $post['image'];
            if (file_exists($old_image_path)) {
                unlink($old_image_path);
            }
            $new_image = null;
        } else {
            $new_image = $post['image']; // Keep existing image
        }
        
        // Handle new image upload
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
                
                // Delete old image if exists
                if (!empty($post['image'])) {
                    $old_image_path = $upload_dir . $post['image'];
                    if (file_exists($old_image_path)) {
                        unlink($old_image_path);
                    }
                }
                
                $new_filename = uniqid() . '_' . time() . '.' . $file_ext;
                
                if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
                    $new_image = $new_filename;
                } else {
                    $error = 'Failed to upload image';
                }
            }
        }
        
        if (empty($error)) {
            $stmt = $conn->prepare("UPDATE blogPost SET title = ?, content = ?, image = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("sssii", $title, $content, $new_image, $post_id, getCurrentUserId());
            
            if ($stmt->execute()) {
                $stmt->close();
                $conn->close();
                header("Location: view.php?id=$post_id");
                exit();
            } else {
                $error = 'Failed to update post. Please try again.';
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
    <title>Edit Post - <?php echo htmlspecialchars($post['title']); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/easymde/2.18.0/easymde.min.css">
    <style>
        .editor-tips {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 5px;
        }
        .editor-tips h4 {
            margin: 0 0 0.5rem 0;
            color: #856404;
        }
        .editor-tips ul {
            margin: 0.5rem 0 0 1.5rem;
            font-size: 0.9rem;
            color: #856404;
        }
        .editor-tips code {
            background: #fff;
            padding: 2px 5px;
            border-radius: 3px;
            color: #e74c3c;
        }
        .char-counter {
            text-align: right;
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        .preview-section {
            margin-top: 2rem;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 8px;
            border: 2px dashed #dee2e6;
        }
        .preview-section h3 {
            margin-bottom: 1rem;
            color: #2c3e50;
        }
        #preview-content {
            background: white;
            padding: 1.5rem;
            border-radius: 5px;
            min-height: 200px;
            line-height: 1.8;
        }
        .post-info {
            background: #e3f2fd;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #2196f3;
        }
        .post-info p {
            margin: 0.5rem 0;
            color: #1565c0;
        }
        .version-history {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-top: 0.5rem;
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
        .current-image-box {
            margin-top: 1rem;
            padding: 1rem;
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
        }
        .current-image-box img {
            max-width: 100%;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            margin-bottom: 1rem;
        }
        .remove-btn {
            padding: 8px 20px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 10px;
        }
        .remove-btn:hover {
            background: #c0392b;
        }
        .image-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            flex-wrap: wrap;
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
                    <a href="logout.php" class="btn btn-secondary">🚪 Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="editor-container">
            <h1>✏️ Edit Blog Post</h1>
            <p style="color: #7f8c8d; margin-bottom: 1rem;">Update your post and share your refined thoughts</p>
            
            <!-- Post Information -->
            <div class="post-info">
                <p><strong>📅 Created:</strong> <?php echo date('F d, Y \a\t g:i A', strtotime($post['created_at'])); ?></p>
                <?php if ($post['updated_at'] != $post['created_at']): ?>
                    <p><strong>✏️ Last Updated:</strong> <?php echo date('F d, Y \a\t g:i A', strtotime($post['updated_at'])); ?></p>
                <?php endif; ?>
                <p class="version-history"><em>💡 Your changes will be automatically timestamped</em></p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <strong>❌ Error:</strong> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Markdown Tips -->
            <div class="editor-tips">
                <h4>⚠️ Editing Mode - Markdown Tips:</h4>
                <ul>
                    <li><code># Heading</code> for main headings</li>
                    <li><code>**bold**</code> for <strong>bold</strong> | <code>*italic*</code> for <em>italic</em></li>
                    <li><code>- Item</code> for lists | <code>[Link](url)</code> for links</li>
                    <li><code>`code`</code> for inline code</li>
                </ul>
            </div>
            
            <form method="POST" action="edit.php?id=<?php echo $post_id; ?>" enctype="multipart/form-data" id="postForm">
                <div class="form-group">
                    <label for="title">📌 Post Title *</label>
                    <input 
                        type="text" 
                        id="title" 
                        name="title" 
                        placeholder="Enter an engaging title for your blog post..."
                        required 
                        minlength="5"
                        maxlength="255"
                        value="<?php echo htmlspecialchars($post['title']); ?>"
                    >
                    <div class="char-counter">
                        <span id="title-counter">0</span> / 255 characters
                    </div>
                </div>

                <!-- IMAGE MANAGEMENT SECTION -->
                <div class="image-upload-box">
                    <h3>🖼️ Featured Image</h3>
                    
                    <?php if (!empty($post['image'])): ?>
                        <div class="current-image-box" id="currentImageBox">
                            <p style="margin-bottom: 0.5rem; opacity: 0.9;">Current Image:</p>
                            <img src="uploads/<?php echo htmlspecialchars($post['image']); ?>" alt="Current featured image">
                            <div class="image-actions">
                                <label for="image" class="file-btn">
                                    🔄 Replace Image
                                </label>
                                <button type="button" class="remove-btn" onclick="markImageForRemoval()">
                                    🗑️ Remove Image
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <p style="margin-bottom: 1rem; opacity: 0.9;">Add a featured image to your post (Max 5MB • JPG, PNG, GIF, WEBP)</p>
                        <div class="file-input-wrapper">
                            <label for="image" class="file-btn">
                                📁 Choose Image
                            </label>
                            <span class="file-name" id="fileName">No file chosen</span>
                        </div>
                    <?php endif; ?>
                    
                    <input type="file" id="image" name="image" 
                           accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                           onchange="previewNewImage(this)"
                           style="position: absolute; left: -9999px;">
                    
                    <input type="hidden" name="remove_image" id="removeImageInput" value="0">
                    
                    <div class="preview-box" id="previewBox">
                        <p style="margin-bottom: 0.5rem; opacity: 0.9;">New Image Preview:</p>
                        <img id="previewImg" src="" alt="Preview">
                        <button type="button" class="remove-btn" onclick="cancelNewImage()">
                            ❌ Cancel Upload
                        </button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="content">📝 Post Content * (Markdown supported)</label>
                    <textarea 
                        id="content" 
                        name="content" 
                        required
                        placeholder="Write your amazing content here... Markdown is fully supported!"
                    ><?php echo htmlspecialchars($post['content']); ?></textarea>
                    <div class="char-counter">
                        <span id="content-counter">0</span> characters
                    </div>
                </div>

                <!-- Live Preview Toggle -->
                <div style="margin-bottom: 1rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" id="showPreview" style="width: auto;">
                        <span>👀 Show Live Preview</span>
                    </label>
                </div>

                <!-- Preview Section -->
                <div class="preview-section" id="previewSection" style="display: none;">
                    <h3>👀 Live Preview:</h3>
                    <div id="preview-content"></div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        💾 Update Post
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="saveChanges()">
                        💾 Save Changes (Draft)
                    </button>
                    <a href="view.php?id=<?php echo $post_id; ?>" class="btn btn-secondary">❌ Cancel</a>
                    <a href="delete.php?id=<?php echo $post_id; ?>" 
                       class="btn btn-danger" 
                       onclick="return confirm('⚠️ Are you sure you want to DELETE this post? This action cannot be undone!')"
                       style="margin-left: auto;">
                        🗑️ Delete Post
                    </a>
                </div>

                <!-- Change Summary -->
                <div style="margin-top: 2rem; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                    <h4 style="margin-bottom: 0.5rem; color: #2c3e50;">📋 Change Summary:</h4>
                    <p style="color: #7f8c8d; font-size: 0.9rem;">
                        <span id="changes-made">No changes made yet</span>
                    </p>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer style="background: #2c3e50; color: white; text-align: center; padding: 2rem; margin-top: 4rem;">
        <p>&copy; <?php echo date('Y'); ?> BlogApp. </p>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/easymde/2.18.0/easymde.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/marked/4.0.2/marked.min.js"></script>
    <script>
        // Store original values
        const originalTitle = <?php echo json_encode($post['title']); ?>;
        const originalContent = <?php echo json_encode($post['content']); ?>;
        const hasOriginalImage = <?php echo !empty($post['image']) ? 'true' : 'false'; ?>;

        // Image handling functions
        function previewNewImage(input) {
            const currentImageBox = document.getElementById('currentImageBox');
            const previewBox = document.getElementById('previewBox');
            const previewImg = document.getElementById('previewImg');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                
                // Validate size
                if (file.size > 5 * 1024 * 1024) {
                    alert('⚠️ Image must be less than 5MB');
                    input.value = '';
                    return;
                }
                
                // Validate type
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!validTypes.includes(file.type)) {
                    alert('⚠️ Invalid file type. Please upload JPG, PNG, GIF, or WEBP');
                    input.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewBox.style.display = 'block';
                    if (currentImageBox) {
                        currentImageBox.style.opacity = '0.5';
                    }
                };
                reader.readAsDataURL(file);
                updateChangeSummary();
            }
        }
        
        function cancelNewImage() {
            document.getElementById('image').value = '';
            document.getElementById('previewBox').style.display = 'none';
            const currentImageBox = document.getElementById('currentImageBox');
            if (currentImageBox) {
                currentImageBox.style.opacity = '1';
            }
            updateChangeSummary();
        }
        
        function markImageForRemoval() {
            if (confirm('⚠️ Are you sure you want to remove the current image?')) {
                document.getElementById('removeImageInput').value = '1';
                const currentImageBox = document.getElementById('currentImageBox');
                if (currentImageBox) {
                    currentImageBox.style.display = 'none';
                }
                alert('✅ Image will be removed when you save the post');
                updateChangeSummary();
            }
        }

        // Initialize EasyMDE Markdown Editor
        const easyMDE = new EasyMDE({
            element: document.getElementById('content'),
            spellChecker: false,
            placeholder: "Edit your blog post content here... Markdown is fully supported!",
            autosave: {
                enabled: true,
                uniqueId: "blog_edit_<?php echo $post_id; ?>",
                delay: 1000,
            },
            toolbar: [
                "bold", "italic", "heading", "|",
                "quote", "unordered-list", "ordered-list", "|",
                "link", "image", "|",
                "preview", "side-by-side", "fullscreen", "|",
                "guide", "|",
                {
                    name: "undo",
                    action: function(editor) {
                        editor.codemirror.undo();
                    },
                    className: "fa fa-undo",
                    title: "Undo"
                },
                {
                    name: "redo",
                    action: function(editor) {
                        editor.codemirror.redo();
                    },
                    className: "fa fa-redo",
                    title: "Redo"
                }
            ],
            status: ["autosave", "lines", "words", "cursor"],
            minHeight: "400px"
        });

        // Title character counter
        const titleInput = document.getElementById('title');
        const titleCounter = document.getElementById('title-counter');
        
        titleInput.addEventListener('input', function() {
            titleCounter.textContent = this.value.length;
            if (this.value.length > 255) {
                titleCounter.style.color = '#e74c3c';
            } else if (this.value.length > 200) {
                titleCounter.style.color = '#f39c12';
            } else {
                titleCounter.style.color = '#7f8c8d';
            }
            updateChangeSummary();
        });

        // Content character counter
        const contentCounter = document.getElementById('content-counter');
        easyMDE.codemirror.on('change', function() {
            const content = easyMDE.value();
            contentCounter.textContent = content.length;
            updateChangeSummary();
        });

        // Live Preview Toggle
        const showPreviewCheckbox = document.getElementById('showPreview');
        const previewSection = document.getElementById('previewSection');
        const previewContent = document.getElementById('preview-content');

        showPreviewCheckbox.addEventListener('change', function() {
            if (this.checked) {
                previewSection.style.display = 'block';
                updatePreview();
            } else {
                previewSection.style.display = 'none';
            }
        });

        // Update preview on content change
        easyMDE.codemirror.on('change', function() {
            if (showPreviewCheckbox.checked) {
                updatePreview();
            }
        });

        function updatePreview() {
            const markdown = easyMDE.value();
            const html = marked.parse(markdown);
            previewContent.innerHTML = html;
        }

        // Track changes
        function updateChangeSummary() {
            const currentTitle = titleInput.value;
            const currentContent = easyMDE.value();
            const hasNewImage = document.getElementById('image').files.length > 0;
            const removingImage = document.getElementById('removeImageInput').value === '1';
            const changesSummary = document.getElementById('changes-made');
            
            let changes = [];
            
            if (currentTitle !== originalTitle) {
                changes.push('Title modified');
            }
            
            if (currentContent !== originalContent) {
                const wordDiff = currentContent.split(/\s+/).length - originalContent.split(/\s+/).length;
                if (wordDiff > 0) {
                    changes.push(`Added ${wordDiff} words to content`);
                } else if (wordDiff < 0) {
                    changes.push(`Removed ${Math.abs(wordDiff)} words from content`);
                } else {
                    changes.push('Content modified');
                }
            }
            
            if (hasNewImage) {
                changes.push('New image uploaded');
            }
            
            if (removingImage) {
                changes.push('Image will be removed');
            }
            
            if (changes.length > 0) {
                changesSummary.innerHTML = '✏️ ' + changes.join(' | ');
                changesSummary.style.color = '#e67e22';
            } else {
                changesSummary.innerHTML = 'No changes made yet';
                changesSummary.style.color = '#7f8c8d';
            }
        }

        // Save Changes to localStorage
        function saveChanges() {
            const title = titleInput.value;
            const content = easyMDE.value();
            
            if (!title || !content) {
                alert('⚠️ Please enter both title and content before saving.');
                return;
            }

            const changes = {
                title: title,
                content: content,
                postId: <?php echo $post_id; ?>,
                timestamp: new Date().toISOString()
            };
            
            localStorage.setItem('blog_edit_<?php echo $post_id; ?>', JSON.stringify(changes));
            
            // Show success message
            const saveMsg = document.createElement('div');
            saveMsg.className = 'alert alert-success';
            saveMsg.innerHTML = '✅ Changes saved to browser! Don\'t forget to click "Update Post" to save permanently.';
            saveMsg.style.marginBottom = '1rem';
            
            const form = document.getElementById('postForm');
            form.insertBefore(saveMsg, form.firstChild);
            
            setTimeout(() => saveMsg.remove(), 4000);
        }

        // Load saved changes on page load
        window.addEventListener('DOMContentLoaded', function() {
            const savedChanges = localStorage.getItem('blog_edit_<?php echo $post_id; ?>');
            
            if (savedChanges) {
                const changes = JSON.parse(savedChanges);
                const loadChanges = confirm('💾 Found unsaved changes from ' + new Date(changes.timestamp).toLocaleString() + '. Do you want to load them?');
                
                if (loadChanges) {
                    titleInput.value = changes.title;
                    easyMDE.value(changes.content);
                }
            }
            
            // Update initial counters
            titleCounter.textContent = titleInput.value.length;
            contentCounter.textContent = easyMDE.value().length;
        });

        // Form Validation
        document.getElementById('postForm').addEventListener('submit', function(e) {
            const title = titleInput.value.trim();
            const content = easyMDE.value().trim();
            
            if (title.length < 5) {
                e.preventDefault();
                alert('⚠️ Title must be at least 5 characters long!');
                titleInput.focus();
                return false;
            }
            
            if (content.length < 10) {
                e.preventDefault();
                alert('⚠️ Content must be at least 10 characters long!');
                return false;
            }

            // Confirm if no changes made
            const hasNewImage = document.getElementById('image').files.length > 0;
            const removingImage = document.getElementById('removeImageInput').value === '1';
            
            if (title === originalTitle && content === originalContent && !hasNewImage && !removingImage) {
                const proceed = confirm('ℹ️ No changes were made. Do you still want to update?');
                if (!proceed) {
                    e.preventDefault();
                    return false;
                }
            }

            // Show loading state
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.textContent = '⏳ Updating...';
            submitBtn.disabled = true;

            // Clear saved changes after successful submission
            localStorage.removeItem('blog_edit_<?php echo $post_id; ?>');
        });

        // Warn before leaving page with unsaved changes
        window.addEventListener('beforeunload', function(e) {
            const currentTitle = titleInput.value;
            const currentContent = easyMDE.value();
            const hasNewImage = document.getElementById('image').files.length > 0;
            const removingImage = document.getElementById('removeImageInput').value === '1';
            
            if (currentTitle !== originalTitle || currentContent !== originalContent || hasNewImage || removingImage) {
                e.preventDefault();
                e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
                return e.returnValue;
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + S to save
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                document.getElementById('postForm').submit();
            }
        });
    </script>

    <?php 
    $stmt->close();
    $conn->close(); 
    ?>
</body>
</html>