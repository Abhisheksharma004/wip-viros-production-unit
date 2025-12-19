<?php
session_start();
require_once 'config/database.php';

// If user is already logged in as line, redirect to appropriate page
if (isset($_SESSION['line_id'])) {
    header('Location: line_dashboard.php');
    exit();
}

$error = '';
$success = '';

// Handle line login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $lineUserId = trim($_POST['line_user_id'] ?? '');
    $linePassword = $_POST['line_password'] ?? '';
    
    // Validate input
    if (empty($lineUserId) || empty($linePassword)) {
        $error = "Please enter both Line User ID and password.";
    } else {
        try {
            // Get database connection
            $conn = getConnection();
            
            if (!$conn) {
                $error = "Database connection failed. Please check your database configuration.";
            } else {
                // Prepare SQL query to fetch line by user_id
                $sql = "SELECT id, line_number, line_name, line_user_id, line_password, is_active 
                        FROM production_lines 
                        WHERE line_user_id = ? AND is_active = 1";
                
                $params = array($lineUserId);
                $stmt = sqlsrv_query($conn, $sql, $params);
                
                if ($stmt === false) {
                    $error = "Database query failed. Error: " . print_r(sqlsrv_errors(), true);
                } else {
                    // Fetch line data
                    $line = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
                    
                    if ($line) {
                        // Verify password (stored as plain text as per requirement)
                        if ($linePassword === $line['line_password']) {
                            // Password is correct, create session
                            session_regenerate_id(true); // Prevent session fixation
                            
                            $_SESSION['line_id'] = $line['id'];
                            $_SESSION['line_number'] = $line['line_number'];
                            $_SESSION['line_name'] = $line['line_name'];
                            $_SESSION['line_user_id'] = $line['line_user_id'];
                            $_SESSION['logged_in'] = true;
                            $_SESSION['user_type'] = 'line';
                            $_SESSION['login_time'] = time();
                            
                            // Close connection and redirect
                            closeConnection($conn);
                            header('Location: line_dashboard.php');
                            exit();
                        } else {
                            $error = "Invalid Line User ID or password. (Password verification failed)";
                        }
                    } else {
                        $error = "Invalid Line User ID or password. (Line not found)";
                    }
                    
                    sqlsrv_free_stmt($stmt);
                }
                closeConnection($conn);
            }
            
        } catch (Exception $e) {
            $error = "Login failed: " . $e->getMessage();
            error_log("Line Login error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Line Login - Viros</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <!-- Login Container -->
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h2>Production Line Login</h2>
                <p>Login to your production line</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="line_login.php" class="login-form">
                <div class="form-group">
                    <label for="line_user_id">Line User ID</label>
                    <input 
                        type="text" 
                        id="line_user_id" 
                        name="line_user_id" 
                        placeholder="Enter your line user ID"
                        required
                        autocomplete="username"
                    >
                </div>

                <div class="form-group">
                    <label for="line_password">Password</label>
                    <div class="password-input-wrapper">
                        <input 
                            type="password" 
                            id="line_password" 
                            name="line_password" 
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password"
                        >
                        <span class="toggle-password" onclick="togglePassword()">
                            <svg class="eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </span>
                    </div>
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
            const passwordInput = document.getElementById('line_password');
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
