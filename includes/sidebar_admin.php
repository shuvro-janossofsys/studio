<?php if(!isset($db)) include '../config/config.php'; ?>
<div class="sidebar">
    <div class="p-3 border-bottom border-silver">
        <h5 class="mb-0"><?php echo $_SESSION['full_name']; ?></h5>
        <small class="text-silver"><?php echo ucfirst($_SESSION['user_role']); ?></small>
    </div>
    <nav class="nav flex-column">
        <a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
        <a class="nav-link" href="users.php"><i class="fas fa-users me-2"></i>Users</a>
        <a class="nav-link" href="packages.php"><i class="fas fa-box me-2"></i>Packages</a>
        <a class="nav-link" href="appointments.php"><i class="fas fa-calendar me-2"></i>Appointments</a>
        <a class="nav-link" href="transactions.php"><i class="fas fa-receipt me-2"></i>Transactions</a>
        <a class="nav-link" href="payment_settings.php"><i class="fas fa-credit-card me-2"></i>Payment Settings</a>
        <a class="nav-link" href="cms.php"><i class="fas fa-cog me-2"></i>CMS Settings</a>
        <a class="nav-link" href="settings.php"><i class="fas fa-sliders-h me-2"></i>System Settings</a>
        <a class="nav-link" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </nav>
</div>