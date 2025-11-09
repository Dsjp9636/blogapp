<?php
// Diagnostic Script - Check if Like & Comment Features are Set Up Correctly

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<html><head><title>Blog App Diagnostics</title>";
echo "<style>
body { font-family: Arial; padding: 20px; background: #f5f5f5; }
.check { padding: 10px; margin: 10px 0; border-radius: 5px; }
.pass { background: #d4edda; border-left: 4px solid #28a745; }
.fail { background: #f8d7da; border-left: 4px solid #dc3545; }
.warning { background: #fff3cd; border-left: 4px solid #ffc107; }
h1 { color: #333; }
h2 { color: #666; margin-top: 30px; }
code { background: #e9ecef; padding: 2px 5px; border-radius: 3px; }
</style></head><body>";

echo "<h1>🔧 Blog App Diagnostic Check</h1>";
echo "<p>This script checks if your Like & Comment features are set up correctly.</p>";
echo "<hr>";

// Check 1: Config File
echo "<h2>1. Configuration File</h2>";
if (file_exists('config.php')) {
    echo "<div class='check pass'>✅ config.php exists</div>";
    require_once 'config.php';
    echo "<div class='check pass'>✅ config.php loaded successfully</div>";
} else {
    echo "<div class='check fail'>❌ config.php NOT FOUND!</div>";
    echo "<p>Create config.php first!</p>";
    exit;
}

// Check 2: Database Connection
echo "<h2>2. Database Connection</h2>";
try {
    $conn = getDBConnection();
    echo "<div class='check pass'>✅ Database connection successful</div>";
    echo "<div class='check pass'>✅ Connected to: <code>" . DB_NAME . "</code></div>";
} catch (Exception $e) {
    echo "<div class='check fail'>❌ Database connection failed: " . $e->getMessage() . "</div>";
    exit;
}

// Check 3: Handler Files
echo "<h2>3. Handler Files</h2>";
if (file_exists('like_handler.php')) {
    echo "<div class='check pass'>✅ like_handler.php exists</div>";
} else {
    echo "<div class='check fail'>❌ like_handler.php NOT FOUND!</div>";
    echo "<p>Create like_handler.php in the blog-app folder</p>";
}

if (file_exists('comment_handler.php')) {
    echo "<div class='check pass'>✅ comment_handler.php exists</div>";
} else {
    echo "<div class='check fail'>❌ comment_handler.php NOT FOUND!</div>";
    echo "<p>Create comment_handler.php in the blog-app folder</p>";
}

// Check 4: Database Tables
echo "<h2>4. Database Tables</h2>";

// Check post_likes table
$result = $conn->query("SHOW TABLES LIKE 'post_likes'");
if ($result->num_rows > 0) {
    echo "<div class='check pass'>✅ post_likes table exists</div>";
    
    // Check columns
    $columns = $conn->query("DESCRIBE post_likes");
    $col_names = [];
    while ($col = $columns->fetch_assoc()) {
        $col_names[] = $col['Field'];
    }
    echo "<div class='check pass'>✅ Columns: " . implode(', ', $col_names) . "</div>";
} else {
    echo "<div class='check fail'>❌ post_likes table NOT FOUND!</div>";
    echo "<p>Run database_update.sql to create this table</p>";
}

// Check post_comments table
$result = $conn->query("SHOW TABLES LIKE 'post_comments'");
if ($result->num_rows > 0) {
    echo "<div class='check pass'>✅ post_comments table exists</div>";
    
    // Check columns
    $columns = $conn->query("DESCRIBE post_comments");
    $col_names = [];
    while ($col = $columns->fetch_assoc()) {
        $col_names[] = $col['Field'];
    }
    echo "<div class='check pass'>✅ Columns: " . implode(', ', $col_names) . "</div>";
} else {
    echo "<div class='check fail'>❌ post_comments table NOT FOUND!</div>";
    echo "<p>Run database_update.sql to create this table</p>";
}

// Check 5: Session
echo "<h2>5. Session Status</h2>";
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "<div class='check pass'>✅ Session is active</div>";
    
    if (isset($_SESSION['user_id'])) {
        echo "<div class='check pass'>✅ User is logged in</div>";
        echo "<div class='check pass'>✅ User ID: " . $_SESSION['user_id'] . "</div>";
        echo "<div class='check pass'>✅ Username: " . $_SESSION['username'] . "</div>";
    } else {
        echo "<div class='check warning'>⚠️ No user logged in</div>";
        echo "<p>You need to login to test like and comment features</p>";
    }
} else {
    echo "<div class='check fail'>❌ Session is not active</div>";
}

// Check 6: Test Post Exists
echo "<h2>6. Blog Posts</h2>";
$post_check = $conn->query("SELECT COUNT(*) as count FROM blogPost");
$post_count = $post_check->fetch_assoc()['count'];

if ($post_count > 0) {
    echo "<div class='check pass'>✅ Found $post_count blog post(s)</div>";
    
    // Get first post
    $first_post = $conn->query("SELECT id, title FROM blogPost LIMIT 1")->fetch_assoc();
    echo "<div class='check pass'>✅ Test with: <a href='view.php?id=" . $first_post['id'] . "' target='_blank'>" . htmlspecialchars($first_post['title']) . "</a></div>";
} else {
    echo "<div class='check warning'>⚠️ No blog posts found</div>";
    echo "<p>Create a blog post first to test likes and comments</p>";
}

// Check 7: Existing Likes
echo "<h2>7. Existing Data</h2>";
$like_count = $conn->query("SELECT COUNT(*) as count FROM post_likes")->fetch_assoc()['count'];
echo "<div class='check pass'>📊 Total likes in database: $like_count</div>";

$comment_count = $conn->query("SELECT COUNT(*) as count FROM post_comments")->fetch_assoc()['count'];
echo "<div class='check pass'>📊 Total comments in database: $comment_count</div>";

// Check 8: File Permissions (Windows)
echo "<h2>8. File Accessibility</h2>";
if (is_readable('like_handler.php')) {
    echo "<div class='check pass'>✅ like_handler.php is readable</div>";
} else {
    echo "<div class='check fail'>❌ like_handler.php is not readable</div>";
}

if (is_readable('comment_handler.php')) {
    echo "<div class='check pass'>✅ comment_handler.php is readable</div>";
} else {
    echo "<div class='check fail'>❌ comment_handler.php is not readable</div>";
}

// Summary
echo "<h2>📋 Summary</h2>";
$all_good = true;

if (!file_exists('like_handler.php') || !file_exists('comment_handler.php')) {
    echo "<div class='check fail'>❌ Handler files are missing</div>";
    $all_good = false;
}

$tables_exist = $conn->query("SHOW TABLES LIKE 'post_likes'")->num_rows > 0 
             && $conn->query("SHOW TABLES LIKE 'post_comments'")->num_rows > 0;

if (!$tables_exist) {
    echo "<div class='check fail'>❌ Database tables are missing</div>";
    $all_good = false;
}

if (!isset($_SESSION['user_id'])) {
    echo "<div class='check warning'>⚠️ You need to login to test the features</div>";
}

if ($post_count == 0) {
    echo "<div class='check warning'>⚠️ Create a blog post to test on</div>";
}

if ($all_good && $tables_exist) {
    echo "<div class='check pass'>✅ <strong>Everything looks good! Try the features now.</strong></div>";
    if ($post_count > 0) {
        $test_post = $conn->query("SELECT id FROM blogPost LIMIT 1")->fetch_assoc();
        echo "<div class='check pass'>🔗 <a href='view.php?id=" . $test_post['id'] . "' target='_blank' style='font-size: 18px; font-weight: bold;'>Click here to test on a blog post</a></div>";
    }
}

echo "<hr>";
echo "<h2>🔧 Manual Tests</h2>";
echo "<p>If everything above looks good but features still don't work:</p>";
echo "<ol>";
echo "<li>Press <code>F12</code> in your browser</li>";
echo "<li>Go to <strong>Console</strong> tab</li>";
echo "<li>Click the like button or try to comment</li>";
echo "<li>Check for any red error messages</li>";
echo "<li>Go to <strong>Network</strong> tab and check if <code>like_handler.php</code> returns 200 status</li>";
echo "</ol>";

echo "<hr>";
echo "<p style='color: #666;'><small>Generated: " . date('Y-m-d H:i:s') . "</small></p>";

$conn->close();
echo "</body></html>";
?>