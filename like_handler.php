<?php
// Suppress any output before JSON
ob_start();

require_once 'config.php';

// Clear any output that might have been generated
ob_clean();

header('Content-Type: application/json');

// Check if user is logged in - return JSON instead of redirect for AJAX
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to like posts']);
    exit();
}

try {
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($post_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid post ID']);
        exit();
    }

    $conn = getDBConnection();
    $user_id = getCurrentUserId();

    // Verify post exists
    $check_stmt = $conn->prepare("SELECT id FROM blogPost WHERE id = ?");
    $check_stmt->bind_param("i", $post_id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        $check_stmt->close();
        $conn->close();
        exit();
    }
    $check_stmt->close();

    if ($action === 'like') {
        // Add like
        $stmt = $conn->prepare("INSERT IGNORE INTO post_likes (post_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $post_id, $user_id);
        
        if ($stmt->execute()) {
            // Get updated like count
            $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM post_likes WHERE post_id = ?");
            $count_stmt->bind_param("i", $post_id);
            $count_stmt->execute();
            $count = $count_stmt->get_result()->fetch_assoc()['count'];
            $count_stmt->close();
            
            echo json_encode([
                'success' => true,
                'action' => 'liked',
                'likes' => $count,
                'message' => 'Post liked!'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to like post']);
        }
        
        $stmt->close();
        
    } elseif ($action === 'unlike') {
        // Remove like
        $stmt = $conn->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $post_id, $user_id);
        
        if ($stmt->execute()) {
            // Get updated like count
            $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM post_likes WHERE post_id = ?");
            $count_stmt->bind_param("i", $post_id);
            $count_stmt->execute();
            $count = $count_stmt->get_result()->fetch_assoc()['count'];
            $count_stmt->close();
            
            echo json_encode([
                'success' => true,
                'action' => 'unliked',
                'likes' => $count,
                'message' => 'Like removed!'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to unlike post']);
        }
        
        $stmt->close();
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }

    $conn->close();
    
} catch (Exception $e) {
    // Log error for debugging
    error_log('Like handler error: ' . $e->getMessage());
    // Hide error details in production for security
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
?>
