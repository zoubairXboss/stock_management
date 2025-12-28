<nav class="navbar">
    <div class="navbar-left">
        <h1>Inventory Management System</h1>
    </div>
    <div class="navbar-right">
        <div class="admin-info">
            <div class="admin-name"><?php echo htmlspecialchars($_SESSION['admin_name']); ?></div>
            <div class="admin-email"><?php echo htmlspecialchars($_SESSION['admin_email']); ?></div>
        </div>
        <a href="../auth/logout.php" class="btn btn-danger btn-sm">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</nav>