<?php
/**
 * Database Connection Test
 * This file tests the database connection and checks if users exist
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";

require_once 'config/database.php';

echo "<h3>1. Testing Database Connection...</h3>";

try {
    $conn = getConnection();
    
    if ($conn) {
        echo "✓ <strong style='color: green;'>Database connection successful!</strong><br><br>";
        
        echo "<h3>2. Checking if 'users' table exists...</h3>";
        
        $tableCheckSql = "SELECT COUNT(*) as table_count 
                         FROM INFORMATION_SCHEMA.TABLES 
                         WHERE TABLE_NAME = 'users'";
        
        $stmt = sqlsrv_query($conn, $tableCheckSql);
        
        if ($stmt === false) {
            echo "✗ <strong style='color: red;'>Error checking table: " . print_r(sqlsrv_errors(), true) . "</strong><br>";
        } else {
            $result = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
            
            if ($result['table_count'] > 0) {
                echo "✓ <strong style='color: green;'>Users table exists!</strong><br><br>";
                
                echo "<h3>3. Checking users in database...</h3>";
                
                $usersSql = "SELECT id, username, email, full_name, is_active, created_at 
                            FROM users";
                
                $usersStmt = sqlsrv_query($conn, $usersSql);
                
                if ($usersStmt === false) {
                    echo "✗ <strong style='color: red;'>Error fetching users: " . print_r(sqlsrv_errors(), true) . "</strong><br>";
                } else {
                    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
                    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Full Name</th><th>Active</th><th>Created</th></tr>";
                    
                    $userCount = 0;
                    while ($user = sqlsrv_fetch_array($usersStmt, SQLSRV_FETCH_ASSOC)) {
                        $userCount++;
                        $createdAt = $user['created_at'] instanceof DateTime ? $user['created_at']->format('Y-m-d H:i:s') : $user['created_at'];
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($user['id']) . "</td>";
                        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
                        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
                        echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
                        echo "<td>" . ($user['is_active'] ? 'Yes' : 'No') . "</td>";
                        echo "<td>" . htmlspecialchars($createdAt) . "</td>";
                        echo "</tr>";
                    }
                    echo "</table><br>";
                    
                    if ($userCount == 0) {
                        echo "⚠ <strong style='color: orange;'>No users found in database!</strong><br>";
                        echo "<p><strong>Action needed:</strong> Run the setup_database.sql script to create the admin user.</p>";
                    } else {
                        echo "✓ <strong style='color: green;'>Found {$userCount} user(s) in database!</strong><br>";
                    }
                    
                    sqlsrv_free_stmt($usersStmt);
                }
                
                sqlsrv_free_stmt($stmt);
            } else {
                echo "✗ <strong style='color: red;'>Users table does NOT exist!</strong><br>";
                echo "<p><strong>Action needed:</strong> Run the setup_database.sql script to create the database tables.</p>";
            }
        }
        
        echo "<br><h3>4. Testing Password Hash...</h3>";
        
        $testPassword = 'Admin@2025';
        $testHash = '$2y$10$rM4VXvXoLh8H9dNKBZx0EuJWzXt0MJQqGY8KrHLDw0W.Jv.xQqN8u';
        
        echo "Test Password: <code>{$testPassword}</code><br>";
        echo "Expected Hash: <code>{$testHash}</code><br>";
        
        if (password_verify($testPassword, $testHash)) {
            echo "✓ <strong style='color: green;'>Password verification works!</strong><br>";
        } else {
            echo "✗ <strong style='color: red;'>Password verification failed!</strong><br>";
            echo "<p><strong>Action needed:</strong> Run create_admin.php to generate a new password hash.</p>";
        }
        
        echo "<br><h3>5. Database Configuration:</h3>";
        echo "<pre>";
        echo "Server: " . $serverName . "\n";
        echo "Database: " . $connectionOptions['Database'] . "\n";
        echo "User: " . ($connectionOptions['Uid'] ?: '(Windows Authentication)') . "\n";
        echo "</pre>";
        
        closeConnection($conn);
    } else {
        echo "✗ <strong style='color: red;'>Database connection failed!</strong><br>";
        echo "<p>Check your database configuration in config/database.php</p>";
    }
    
} catch (Exception $e) {
    echo "✗ <strong style='color: red;'>Error: " . $e->getMessage() . "</strong><br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<br><hr><br>";
echo "<p><a href='login.php'>← Back to Login</a> | <a href='index.php'>Home</a></p>";
?>
