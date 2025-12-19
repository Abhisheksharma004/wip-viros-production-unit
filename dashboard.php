<?php
session_start();

// Check if user is logged in (either admin or line user)
$isAdminLoggedIn = isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$isLineLoggedIn = isset($_SESSION['line_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;

if (!$isAdminLoggedIn && !$isLineLoggedIn) {
    // Not logged in at all, redirect to main page
    header('Location: index.php');
    exit();
}

// Redirect line users to their dashboard
if ($isLineLoggedIn) {
    header('Location: line_dashboard.php');
    exit();
}

require_once 'config/database.php';

// Get user information based on user type
if ($isLineLoggedIn) {
    $user_type = 'line';
    $user_name = $_SESSION['line_name'] ?? 'Line User';
    $user_display = $_SESSION['line_number'] . ' - ' . $user_name;
} else {
    $user_type = 'admin';
    $user_name = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'User';
    $user_display = $user_name;
}

// Set page variables for header based on user type
$current_page = 'dashboard';
if ($user_type === 'line') {
    $page_title = 'Dashboard - Production Line';
    $page_heading = 'Production Line Dashboard';
    $page_description = 'Welcome to your production line dashboard. Monitor your line activities.';
} else {
    $page_title = 'Dashboard - Viros Admin Panel';
    $page_heading = 'Dashboard Overview';
    $page_description = 'Welcome to your admin dashboard. Monitor and manage your system.';
}

// Include header (which includes sidebar and top header)
require_once 'includes/header.php';
?>

        <!-- Dashboard Content -->
        <section class="dashboard-content">
            Add your dashboard content here
        </section>

<?php
// Include footer
require_once 'includes/footer.php';
?>
