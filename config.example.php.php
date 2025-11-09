<?php
// Database configuration - EXAMPLE FILE
// Copy this file to config.php and update with your actual credentials

define('DB_HOST', 'your_database_host');
define('DB_USER', 'your_database_username');
define('DB_PASS', 'your_database_password');
define('DB_NAME', 'your_database_name');

// Create database connection
function getDBConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        
        return $conn;
    } catch (Exception $e) {
        die("Database connection error: " . $e->getMessage());
    }
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Get current username
function getCurrentUsername() {
    return $_SESSION['username'] ?? null;
}

// Get user profile photo or default avatar
function getUserProfilePhoto($user_id = null) {
    if ($user_id === null) {
        $user_id = getCurrentUserId();
    }
    
    if ($user_id === null) {
        return null;
    }
    
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT profile_photo FROM user WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $photo = $result->fetch_assoc()['profile_photo'];
        $stmt->close();
        $conn->close();
        return $photo;
    }
    
    $stmt->close();
    $conn->close();
    return null;
}

// Display user avatar (HTML)
function displayUserAvatar($user_id, $username, $profile_photo, $size = 40) {
    if (!empty($profile_photo) && file_exists('uploads/profiles/' . $profile_photo)) {
        return '<img src="uploads/profiles/' . htmlspecialchars($profile_photo) . '" 
                     alt="' . htmlspecialchars($username) . '" 
                     style="width: ' . $size . 'px; height: ' . $size . 'px; border-radius: 50%; object-fit: cover; vertical-align: middle;">';
    } else {
        return '<span style="display: inline-block; width: ' . $size . 'px; height: ' . $size . 'px; 
                      border-radius: 50%; background: #3498db; color: white; 
                      text-align: center; line-height: ' . $size . 'px; font-weight: bold; vertical-align: middle;">' 
                      . strtoupper(substr($username, 0, 1)) . '</span>';
    }
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}
?>