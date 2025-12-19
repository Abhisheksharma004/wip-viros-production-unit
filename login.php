<?php
session_start();
require_once 'config/database.php';

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // Validate input
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        try {
            // Get database connection
            $conn = getConnection();
            
            if (!$conn) {
                $error = "Database connection failed. Please check your database configuration.";
            } else {
                // Prepare SQL query to fetch user by email
                $sql = "SELECT id, username, email, password, full_name, is_active 
                        FROM users 
                        WHERE email = ? AND is_active = 1";
                
                $params = array($email);
                $stmt = sqlsrv_query($conn, $sql, $params);
                
                if ($stmt === false) {
                    $error = "Database query failed. Error: " . print_r(sqlsrv_errors(), true);
                } else {
                    // Fetch user data
                    $user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
                    
                    if ($user) {
                        // Verify password
                        if (password_verify($password, $user['password'])) {
                    // Password is correct, create session
                    session_regenerate_id(true); // Prevent session fixation
                    
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['user_name'] = $user['full_name'] ?? $user['username'];
                    $_SESSION['logged_in'] = true;
                    $_SESSION['user_type'] = 'admin';
                    $_SESSION['login_time'] = time();
                    
                    // Update last login time
                    $updateSql = "UPDATE users SET last_login = GETDATE() WHERE id = ?";
                    $updateParams = array($user['id']);
                    sqlsrv_query($conn, $updateSql, $updateParams);
                    
                    // Set remember me cookie if checked
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        setcookie('remember_token', $token, time() + (86400 * 30), "/"); // 30 days
                        
                        // Store token in database (you may want to create a remember_tokens table)
                        $tokenSql = "UPDATE users SET remember_token = ? WHERE id = ?";
                        $tokenParams = array(password_hash($token, PASSWORD_DEFAULT), $user['id']);
                        sqlsrv_query($conn, $tokenSql, $tokenParams);
                    }
                    
                    // Close connection and redirect
                    closeConnection($conn);
                    header('Location: dashboard.php');
                    exit();
                        } else {
                            $error = "Invalid email or password. (Password verification failed)";
                        }
                    } else {
                        $error = "Invalid email or password. (User not found with email: " . htmlspecialchars($email) . ")";
                    }
                    
                    sqlsrv_free_stmt($stmt);
                }
                closeConnection($conn);
            }
            
        } catch (Exception $e) {
            $error = "Login failed: " . $e->getMessage();
            error_log("Login error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Viros</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <!-- Login Container -->
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h2>Welcome Back</h2>
                <p>Login to your account</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="login-form">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        placeholder="Enter your email"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-input-wrapper">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Enter your password"
                            required
                        >
                        <span class="toggle-password" onclick="togglePassword()">
                            <svg class="eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </span>
                    </div>
                </div>

                <div class="form-options">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember" id="remember">
                        <span>Remember me</span>
                    </label>
                </div>

                <button type="submit" class="login-submit-btn">Login</button>
            </form>

            <div class="login-footer">
                <p><a href="index.php">← Back to Home page</a></p>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.querySelector('.toggle-password');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.add('active');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('active');
            }
        }
    </script>
</body>
</html>
