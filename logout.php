<?php
session_start();

// Determine user type before destroying session
$user_type = $_SESSION['user_type'] ?? 'admin';

// Destroy all session data
session_unset();
session_destroy();

// Redirect based on user type
if ($user_type === 'line') {
    header('Location: line_login.php');
} else {
    header('Location: login.php');
}
exit();
?>
