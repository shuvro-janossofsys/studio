<?php if(!isset($db)) include '../config/config.php'; ?>
<nav class="nav flex-column">
    <div class="p-3 border-bottom border-silver">
        <h5 class="mb-0"><?php echo $_SESSION['full_name']; ?></h5>
        <small class="text-silver"><?php echo ucfirst($_SESSION['user_role']); ?></small>
    </div>
    <a class="nav-link" href="user_dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
    <a class="nav-link" href="resume.php"><i class="fas fa-file-alt me-2"></i>My Resume</a>
    <a class="nav-link" href="scripts.php"><i class="fas fa-scroll me-2"></i>Video Scripts</a>
    <a class="nav-link" href="packages.php"><i class="fas fa-box me-2"></i>Packages</a>
    <a class="nav-link" href="transactions.php"><i class="fas fa-receipt me-2"></i>Payment History</a>
    <a class="nav-link" href="appointments.php"><i class="fas fa-calendar me-2"></i>Appointments</a>
    <a class="nav-link" href="videos.php"><i class="fas fa-video me-2"></i>My Videos</a>
    <a class="nav-link" href="support.php"><i class="fas fa-headset me-2"></i>Support</a>
    <a class="nav-link" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
</nav>