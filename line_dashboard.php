<?php
session_start();

// Check if user is logged in as line user
if (!isset($_SESSION['line_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_type'] !== 'line') {
    header('Location: line_login.php');
    exit();
}

require_once 'config/database.php';

// Get line user information
$line_name = $_SESSION['line_name'] ?? 'Line User';
$line_number = $_SESSION['line_number'] ?? '';
$line_id = $_SESSION['line_id'];
$user_display = $line_number . ' - ' . $line_name;

// Fetch statistics for this line
$conn = getConnection();

// Get total parts assigned to this line (if you have line-part assignments)
$totalParts = 0;
$totalStages = 0;
$activeProduction = 0;

// For now, showing general statistics
$sqlParts = "SELECT COUNT(*) as count FROM production_parts WHERE is_active = 1";
$stmtParts = sqlsrv_query($conn, $sqlParts);
if ($stmtParts) {
    $row = sqlsrv_fetch_array($stmtParts, SQLSRV_FETCH_ASSOC);
    $totalParts = $row['count'];
    sqlsrv_free_stmt($stmtParts);
}

$sqlStages = "SELECT COUNT(*) as count FROM production_stages WHERE is_active = 1";
$stmtStages = sqlsrv_query($conn, $sqlStages);
if ($stmtStages) {
    $row = sqlsrv_fetch_array($stmtStages, SQLSRV_FETCH_ASSOC);
    $totalStages = $row['count'];
    sqlsrv_free_stmt($stmtStages);
}

// Get recent parts for display
$recentParts = [];
$sqlRecentParts = "SELECT TOP 5 part_number, part_name, created_at FROM production_parts WHERE is_active = 1 ORDER BY created_at DESC";
$stmtRecentParts = sqlsrv_query($conn, $sqlRecentParts);
if ($stmtRecentParts) {
    while ($row = sqlsrv_fetch_array($stmtRecentParts, SQLSRV_FETCH_ASSOC)) {
        if ($row['created_at'] instanceof DateTime) {
            $row['created_at'] = $row['created_at']->format('Y-m-d H:i:s');
        }
        $recentParts[] = $row;
    }
    sqlsrv_free_stmt($stmtRecentParts);
}

closeConnection($conn);

// Set page variables for header
$current_page = 'line-dashboard';
$page_title = 'Line Dashboard - ' . $line_number;
$page_heading = 'Production Line Dashboard';
$page_description = 'Welcome, ' . $line_name . ' (' . $line_number . ')';
$user_name = $user_display;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .line-sidebar {
            background: linear-gradient(180deg, #27ae60 0%, #229954 100%);
        }
        
        .line-sidebar .nav-item.active {
            border-left-color: #f1c40f;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }
        
        .stat-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }
        
        .stat-card-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-card-icon.green {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
        }
        
        .stat-card-icon.blue {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
        }
        
        .stat-card-icon.orange {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        }
        
        .stat-card-icon.purple {
            background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
        }
        
        .stat-card-value {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 0.25rem;
        }
        
        .stat-card-label {
            color: #7f8c8d;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .content-section {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }
        
        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #ecf0f1;
        }
        
        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .section-title i {
            color: #27ae60;
        }
        
        .parts-list {
            list-style: none;
        }
        
        .part-item {
            padding: 1rem;
            border-bottom: 1px solid #ecf0f1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: background-color 0.2s ease;
        }
        
        .part-item:last-child {
            border-bottom: none;
        }
        
        .part-item:hover {
            background-color: #f8f9fa;
        }
        
        .part-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .part-number {
            font-weight: 600;
            color: #2c3e50;
            font-size: 1rem;
        }
        
        .part-name {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .part-date {
            color: #95a5a6;
            font-size: 0.85rem;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .action-btn {
            padding: 1.2rem;
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            text-align: center;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
        }
        
        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
        }
        
        .action-btn i {
            font-size: 1.8rem;
        }
        
        .no-data {
            text-align: center;
            padding: 2rem;
            color: #95a5a6;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="dashboard-body">
    <!-- Line Sidebar -->
    <aside class="sidebar line-sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-industry"></i>
                <span><?php echo htmlspecialchars($line_number); ?></span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="line_dashboard.php" class="nav-item active">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="line_production.php" class="nav-item">
                <i class="fas fa-tasks"></i>
                <span>Production</span>
            </a>
            <a href="line_parts.php" class="nav-item">
                <i class="fas fa-cogs"></i>
                <span>Parts</span>
            </a>
            <a href="line_reports.php" class="nav-item">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="logout.php" class="nav-item logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Header -->
        <header class="dashboard-header">
            <div class="header-left">
                <h1><?php echo $page_heading; ?></h1>
                <p><?php echo $page_description; ?></p>
            </div>
            <div class="header-right">
                <div class="notification-icon">
                    <i class="fas fa-bell"></i>
                    <span class="badge">0</span>
                </div>
                <div class="user-profile">
                    <div class="user-avatar" style="background: linear-gradient(135deg, #27ae60 0%, #229954 100%);">
                        <i class="fas fa-industry"></i>
                    </div>
                    <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <section class="dashboard-content">
            <!-- Content will be added here -->
        </section>
    </div>

    <script src="js/dashboard.js"></script>
</body>
</html>
