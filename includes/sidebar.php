<!-- Sidebar -->
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <img src="images/logo.png" alt="Viros Logo" class="logo-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
            <span>Admin</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?php echo ($current_page ?? '') == 'dashboard' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <a href="line-management.php" class="nav-item <?php echo ($current_page ?? '') == 'line-management' ? 'active' : ''; ?>">
            <i class="fas fa-list"></i>
            <span>Line Management</span>
        </a>
        <a href="part-management.php" class="nav-item <?php echo ($current_page ?? '') == 'part-management' ? 'active' : ''; ?>">
            <i class="fas fa-cogs"></i>
            <span>Part Management</span>
        </a>
        <a href="stages-management.php" class="nav-item <?php echo ($current_page ?? '') == 'stages-management' ? 'active' : ''; ?>">
            <i class="fas fa-tasks"></i>
            <span>Stages Management</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="logout.php" class="nav-item logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>
