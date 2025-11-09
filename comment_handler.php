<?php
// Suppress any output before JSON
ob_start();

require_once 'config.php';

// Clear any output that might have been generated
ob_clean();

header('Content-Type: application/json');

// Check if user is logged in - return JSON instead of redirect for AJAX
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to comment']);
    exit();
}

try {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

    if ($post_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid post ID']);
        exit();
    }

    $conn = getDBConnection();
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }
    
    $user_id = getCurrentUserId();
    if (!$user_id) {
        throw new Exception('User ID not found in session');
    }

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

    if ($action === 'add') {
        // Add comment
        $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';
        
        if (empty($comment)) {
            echo json_encode(['success' => false, 'message' => 'Comment cannot be empty']);
            $conn->close();
            exit();
        }
        
        if (strlen($comment) < 3) {
            echo json_encode(['success' => false, 'message' => 'Comment must be at least 3 characters']);
            $conn->close();
            exit();
        }
        
        if (strlen($comment) > 1000) {
            echo json_encode(['success' => false, 'message' => 'Comment too long (max 1000 characters)']);
            $conn->close();
            exit();
        }
        
        $stmt = $conn->prepare("INSERT INTO post_comments (post_id, user_id, comment) VALUES (?, ?, ?)");
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        
        $stmt->bind_param("iis", $post_id, $user_id, $comment);
        
        if ($stmt->execute()) {
            $comment_id = $conn->insert_id;
            
            if ($comment_id > 0) {
                // Get comment with user info
                $get_stmt = $conn->prepare("SELECT c.*, u.username, u.profile_photo FROM post_comments c JOIN user u ON c.user_id = u.id WHERE c.id = ?");
                if (!$get_stmt) {
                    throw new Exception('Prepare failed for get comment: ' . $conn->error);
                }
                
                $get_stmt->bind_param("i", $comment_id);
                if ($get_stmt->execute()) {
                    $result = $get_stmt->get_result()->fetch_assoc();
                    $get_stmt->close();
                    
                    echo json_encode([
                        'success' => true,
                        'comment' => $result,
                        'message' => 'Comment added successfully!'
                    ]);
                } else {
                    throw new Exception('Failed to get comment: ' . $get_stmt->error);
                }
            } else {
                throw new Exception('Failed to get insert ID');
            }
        } else {
            throw new Exception('Failed to execute insert: ' . $stmt->error);
        }
        
        $stmt->close();
        
    } elseif ($action === 'delete') {
        // Delete comment (only own comments)
        $comment_id = isset($_POST['comment_id']) ? intval($_POST['comment_id']) : 0;
        
        if ($comment_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid comment ID']);
            $conn->close();
            exit();
        }
        
        // Verify comment belongs to user before deleting
        $verify_stmt = $conn->prepare("SELECT user_id FROM post_comments WHERE id = ?");
        $verify_stmt->bind_param("i", $comment_id);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();
        
        if ($verify_result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Comment not found']);
            $verify_stmt->close();
            $conn->close();
            exit();
        }
        
        $comment_owner = $verify_result->fetch_assoc()['user_id'];
        $verify_stmt->close();
        
        if ($comment_owner != $user_id) {
            echo json_encode(['success' => false, 'message' => 'You can only delete your own comments']);
            $conn->close();
            exit();
        }
        
        $stmt = $conn->prepare("DELETE FROM post_comments WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $comment_id, $user_id);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Comment deleted successfully!'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete comment']);
        }
        
        $stmt->close();
        
    } elseif ($action === 'edit') {
        // Edit comment (only own comments)
        $comment_id = isset($_POST['comment_id']) ? intval($_POST['comment_id']) : 0;
        $new_comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';
        
        if ($comment_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid comment ID']);
            $conn->close();
            exit();
        }
        
        if (empty($new_comment)) {
            echo json_encode(['success' => false, 'message' => 'Comment cannot be empty']);
            $conn->close();
            exit();
        }
        
        if (strlen($new_comment) < 3) {
            echo json_encode(['success' => false, 'message' => 'Comment must be at least 3 characters']);
            $conn->close();
            exit();
        }
        
        if (strlen($new_comment) > 1000) {
            echo json_encode(['success' => false, 'message' => 'Comment too long (max 1000 characters)']);
            $conn->close();
            exit();
        }
        
        // Verify comment belongs to user before editing
        $verify_stmt = $conn->prepare("SELECT user_id FROM post_comments WHERE id = ?");
        $verify_stmt->bind_param("i", $comment_id);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();
        
        if ($verify_result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Comment not found']);
            $verify_stmt->close();
            $conn->close();
            exit();
        }
        
        $comment_owner = $verify_result->fetch_assoc()['user_id'];
        $verify_stmt->close();
        
        if ($comment_owner != $user_id) {
            echo json_encode(['success' => false, 'message' => 'You can only edit your own comments']);
            $conn->close();
            exit();
        }
        
        $stmt = $conn->prepare("UPDATE post_comments SET comment = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sii", $new_comment, $comment_id, $user_id);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            echo json_encode([
                'success' => true,
                'comment' => $new_comment,
                'message' => 'Comment updated successfully!'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update comment or no changes made']);
        }
        
        $stmt->close();
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }

    $conn->close();
    
} catch (Exception $e) {
    // Log error for debugging
    error_log('Comment handler error: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    
    // For development/debugging - show actual error (remove in production)
    // Hide error details in production for security
    $error_message = 'An error occurred. Please try again.';
    
    // Uncomment the line below temporarily to see the actual error for debugging
    // $error_message = 'Error: ' . $e->getMessage();
    
    echo json_encode(['success' => false, 'message' => $error_message]);
}
?>
