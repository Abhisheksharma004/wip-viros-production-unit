<?php
/**
 * Fix Admin Password
 * This script updates the admin password to Admin@2025
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

echo "<h2>Update Admin Password</h2>";

$newPassword = 'Admin@2025';
$email = 'admin@viros.com';

echo "<p>Updating password for: <strong>{$email}</strong></p>";
echo "<p>New password: <strong>{$newPassword}</strong></p>";

try {
    $conn = getConnection();
    
    if (!$conn) {
        die("✗ <strong style='color: red;'>Database connection failed!</strong>");
    }
    
    // Generate new password hash
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    echo "<p>Generated hash: <code style='word-break: break-all;'>{$hashedPassword}</code></p>";
    
    // Check if user exists
    $checkSql = "SELECT id, username, email FROM users WHERE email = ?";
    $checkParams = array($email);
    $checkStmt = sqlsrv_query($conn, $checkSql, $checkParams);
    
    if ($checkStmt === false) {
        die("✗ <strong style='color: red;'>Query failed: " . print_r(sqlsrv_errors(), true) . "</strong>");
    }
    
    $user = sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC);
    
    if (!$user) {
        echo "<br>✗ <strong style='color: red;'>User not found! Creating new admin user...</strong><br><br>";
        
        // Create new admin user
        $insertSql = "INSERT INTO users (username, email, password, full_name, is_active) 
                      VALUES (?, ?, ?, ?, 1)";
        $insertParams = array('admin', $email, $hashedPassword, 'Administrator');
        $insertStmt = sqlsrv_query($conn, $insertSql, $insertParams);
        
        if ($insertStmt === false) {
            die("✗ <strong style='color: red;'>Failed to create user: " . print_r(sqlsrv_errors(), true) . "</strong>");
        }
        
        echo "✓ <strong style='color: green;'>Admin user created successfully!</strong><br>";
        
        sqlsrv_free_stmt($insertStmt);
    } else {
        echo "<br>✓ User found: <strong>{$user['username']}</strong> (ID: {$user['id']})<br>";
        echo "Updating password...<br><br>";
        
        // Update password
        $updateSql = "UPDATE users SET password = ? WHERE email = ?";
        $updateParams = array($hashedPassword, $email);
        $updateStmt = sqlsrv_query($conn, $updateSql, $updateParams);
        
        if ($updateStmt === false) {
            die("✗ <strong style='color: red;'>Failed to update password: " . print_r(sqlsrv_errors(), true) . "</strong>");
        }
        
        echo "✓ <strong style='color: green;'>Password updated successfully!</strong><br>";
        
        sqlsrv_free_stmt($updateStmt);
    }
    
    sqlsrv_free_stmt($checkStmt);
    
    // Verify the new password
    echo "<br><h3>Verification Test:</h3>";
    
    $verifySql = "SELECT password FROM users WHERE email = ?";
    $verifyParams = array($email);
    $verifyStmt = sqlsrv_query($conn, $verifySql, $verifyParams);
    
    if ($verifyStmt !== false) {
        $verifyUser = sqlsrv_fetch_array($verifyStmt, SQLSRV_FETCH_ASSOC);
        
        if (password_verify($newPassword, $verifyUser['password'])) {
            echo "✓ <strong style='color: green;'>Password verification test PASSED!</strong><br>";
            echo "<p style='background: #d4edda; padding: 15px; border-radius: 5px; border: 1px solid #c3e6cb;'>";
            echo "<strong>Success! You can now login with:</strong><br>";
            echo "Email: <strong>{$email}</strong><br>";
            echo "Password: <strong>{$newPassword}</strong>";
            echo "</p>";
        } else {
            echo "✗ <strong style='color: red;'>Password verification test FAILED!</strong><br>";
        }
        
        sqlsrv_free_stmt($verifyStmt);
    }
    
    closeConnection($conn);
    
} catch (Exception $e) {
    echo "✗ <strong style='color: red;'>Error: " . $e->getMessage() . "</strong>";
}

echo "<br><hr><br>";
echo "<p><a href='login.php' style='background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
?>
