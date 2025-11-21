<?php if(!isset($db)) include '../config/config.php'; ?>
<div class="sidebar">
    <div class="p-3 border-bottom border-silver">
        <h5 class="mb-0"><?php echo $_SESSION['full_name']; ?></h5>
        <small class="text-silver"><?php echo ucfirst($_SESSION['user_role']); ?></small>
    </div>
    <nav class="nav flex-column">
        <a class="nav-link active" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
        <a class="nav-link" href="resumes.php"><i class="fas fa-file-alt me-2"></i>Resume Review</a>
        <a class="nav-link" href="scripts.php"><i class="fas fa-scroll me-2"></i>Script Templates</a>
        <a class="nav-link" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </nav>
</div>