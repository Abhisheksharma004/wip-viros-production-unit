<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

require_once 'config/database.php';

// Get user information
$user_name = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'User';

// Set page variables for header
$current_page = 'dashboard';
$page_title = 'Dashboard - Viros Admin Panel';
$page_heading = 'Dashboard Overview';
$page_description = 'Welcome to your admin dashboard. Monitor and manage your website.';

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
