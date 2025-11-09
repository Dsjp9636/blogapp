<?php
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("SELECT id, username, password, role FROM user WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // Login successful - Create session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['login_time'] = time();
                
                // Optional: Remember the user's last login
                $update_stmt = $conn->prepare("UPDATE user SET created_at = created_at WHERE id = ?");
                $update_stmt->bind_param("i", $user['id']);
                $update_stmt->execute();
                $update_stmt->close();
                
                // Redirect to home page
                header('Location: index.php');
                exit();
            } else {
                $error = 'Invalid username or password';
            }
        } else {
            $error = 'Invalid username or password';
        }
        
        $stmt->close();
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Blog App</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dark-mode.css">
    <script src="js/theme-switcher.js"></script>
</head>
<body>
    <div class="container">
        <div class="auth-form">
            <h1>Welcome Back</h1>
            <p style="text-align: center; color: #7f8c8d; margin-bottom: 1.5rem;">Login to continue to your blog</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['registered'])): ?>
                <div class="alert alert-success">
                    <strong>Success!</strong> Registration successful! Please login with your credentials.
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['logout'])): ?>
                <div class="alert alert-success">
                    <strong>Logged Out:</strong> You have been successfully logged out.
                </div>
            <?php endif; ?>
            
            <form method="POST" action="login.php" id="loginForm">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="Enter your username"
                        required
                        autofocus
                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Enter your password"
                        required
                    >
                    <div style="text-align: right; margin-top: 0.5rem;">
                        <a href="#" style="color: #3498db; font-size: 0.9rem; text-decoration: none;" onclick="alert('Please contact administrator to reset password'); return false;">Forgot password?</a>
                    </div>
                </div>
                
                <div class="form-group" style="display: flex; align-items: center; gap: 0.5rem;">
                    <input 
                        type="checkbox" 
                        id="remember" 
                        name="remember"
                        style="width: auto; margin: 0;"
                    >
                    <label for="remember" style="margin: 0; font-weight: normal;">Remember me</label>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
            </form>
            
            <div style="text-align: center; margin: 1.5rem 0; color: #7f8c8d;">
                <span>───────  or  ───────</span>
            </div>
            
            <p class="auth-link">Don't have an account? <a href="register.php">Create one now</a></p>
            
            <p class="auth-link" style="margin-top: 1rem;">
                <a href="index.php" style="color: #95a5a6;">← Back to Home</a>
            </p>
            
        </div>
    </div>

    <script>
        // Client-side validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (username === '' || password === '') {
                e.preventDefault();
                alert('Please fill in all fields!');
                return false;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.textContent = 'Logging in...';
            submitBtn.disabled = true;
        });

        // Auto-focus on username field
        window.onload = function() {
            document.getElementById('username').focus();
        };

        // Show/Hide password toggle (optional enhancement)
        const passwordInput = document.getElementById('password');
        const glePassword = document.createElement('span');
        togglePassword.innerHTML = '👁️';
        togglePassword.style.cssText = 'position: absolute; right: 10px; top: 50%; transform: translateY(-50%); cursor: pointer; user-select: none;';
        
        const passwordGroup = passwordInput.parentElement;
        passwordGroup.style.position = 'relative';
        
        togglePassword.addEventListener('click', function() {
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                this.innerHTML = '🙈';
            } else {
                passwordInput.type = 'password';
                this.innerHTML = '👁️';
            }
        });
        
        passwordInput.parentElement.appendChild(togglePassword);
    </script>
</body>
</html>