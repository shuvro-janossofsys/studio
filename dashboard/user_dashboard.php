<?php
include '../config/config.php';
check_role(['user']);

$user_id = $_SESSION['user_id'];

// Get user statistics
$stats_query = "SELECT 
                (SELECT COUNT(*) FROM resume_data WHERE user_id = ?) as resume_count,
                (SELECT COUNT(*) FROM appointments WHERE user_id = ?) as appointment_count,
                (SELECT COUNT(*) FROM videos WHERE user_id = ?) as video_count,
                (SELECT COUNT(*) FROM transactions WHERE user_id = ? AND status = 'completed') as payment_count,
                (SELECT SUM(amount) FROM transactions WHERE user_id = ? AND status = 'completed') as total_paid";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get recent transactions
$transactions_query = "SELECT t.*, p.name as package_name 
                      FROM transactions t 
                      LEFT JOIN packages p ON t.package_id = p.id 
                      WHERE t.user_id = ? 
                      ORDER BY t.created_at DESC 
                      LIMIT 5";
$transactions_stmt = $db->prepare($transactions_query);
$transactions_stmt->execute([$user_id]);
$recent_transactions = $transactions_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent activity
$activities = [];
$resume_activity = $db->prepare("SELECT 'resume' as type, status as title, created_at FROM resume_data WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$resume_activity->execute([$user_id]);
$resume = $resume_activity->fetch(PDO::FETCH_ASSOC);
if ($resume) $activities[] = $resume;

$payment_activity = $db->prepare("SELECT 'payment' as type, CONCAT('Payment - ', transaction_id) as title, created_at FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$payment_activity->execute([$user_id]);
$payment = $payment_activity->fetch(PDO::FETCH_ASSOC);
if ($payment) $activities[] = $payment;

$appointment_activity = $db->prepare("SELECT 'appointment' as type, CONCAT('Appointment - ', room) as title, created_at FROM appointments WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$appointment_activity->execute([$user_id]);
$appointment = $appointment_activity->fetch(PDO::FETCH_ASSOC);
if ($appointment) $activities[] = $appointment;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .dashboard-container {
            background: #000000;
            min-height: 100vh;
            color: #FFFFFF;
        }
        .sidebar {
            background: #1a1a1a;
            border-right: 1px solid #C0C0C0;
            min-height: 100vh;
            padding: 0;
        }
        .sidebar .nav-link {
            color: #FFFFFF;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #333;
        }
        .sidebar .nav-link:hover {
            background: #333;
        }
        .sidebar .nav-link.active {
            background: #333;
            border-left: 4px solid #C0C0C0;
        }
        .main-content {
            padding: 2rem;
        }
        .stat-card {
            background: #1a1a1a;
            border: 1px solid #C0C0C0;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-3px);
        }
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #C0C0C0;
        }
        .activity-item {
            border-left: 3px solid #C0C0C0;
            padding: 0.5rem 1rem;
            margin-bottom: 1rem;
            background: #1a1a1a;
        }
        .transaction-item {
            background: #1a1a1a;
            border: 1px solid #333;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3">
                <?php include '../includes/sidebar_user.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-9 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Welcome, <?php echo $_SESSION['full_name']; ?>!</h2>
                    <span class="badge bg-light text-dark">User</span>
                </div>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <!-- Progress Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-icon text-primary">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['resume_count']; ?></div>
                            <div class="text-silver">Resumes</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-icon text-success">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['payment_count']; ?></div>
                            <div class="text-silver">Payments</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-icon text-warning">
                                <i class="fas fa-calendar"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['appointment_count']; ?></div>
                            <div class="text-silver">Appointments</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-icon text-info">
                                <i class="fas fa-video"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['video_count']; ?></div>
                            <div class="text-silver">Videos</div>
                        </div>
                    </div>
                </div>

                <!-- Payment History & Quick Actions -->
                <div class="row">
                    <!-- Payment History -->
                    <div class="col-md-8">
                        <div class="stat-card">
                            <h4><i class="fas fa-history me-2"></i>Recent Payments</h4>
                            <div class="mt-3">
                                <?php if(empty($recent_transactions)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-receipt fa-3x text-silver mb-3"></i>
                                        <p class="text-silver">No payment history yet.</p>
                                        <a href="packages.php" class="btn btn-light">Make Your First Payment</a>
                                    </div>
                                <?php else: ?>
                                    <?php foreach($recent_transactions as $transaction): ?>
                                        <div class="transaction-item">
                                            <div class="row align-items-center">
                                                <div class="col-md-3">
                                                    <strong><?php echo $transaction['package_name'] ?: 'Package'; ?></strong>
                                                </div>
                                                <div class="col-md-2">
                                                    <span class="badge bg-<?php 
                                                        echo $transaction['status'] == 'completed' ? 'success' : 
                                                             ($transaction['status'] == 'pending' ? 'warning' : 'danger'); 
                                                    ?>">
                                                        <?php echo ucfirst($transaction['status']); ?>
                                                    </span>
                                                </div>
                                                <div class="col-md-3">
                                                    <strong>৳<?php echo number_format($transaction['amount'], 2); ?></strong>
                                                </div>
                                                <div class="col-md-4 text-end">
                                                    <small class="text-silver"><?php echo format_date($transaction['created_at']); ?></small>
                                                </div>
                                            </div>
                                            <?php if($transaction['transaction_id']): ?>
                                                <div class="mt-2">
                                                    <small class="text-silver">Transaction ID: <code><?php echo $transaction['transaction_id']; ?></code></small>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <div class="text-center mt-3">
                                        <a href="transactions.php" class="btn btn-outline-light">View All Payments</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Progress Tracking -->
                        <div class="stat-card mt-4">
                            <h4><i class="fas fa-tasks me-2"></i>Your Progress</h4>
                            <div class="mt-3">
                                <?php
                                $steps = [
                                    'payment' => ['label' => 'Make Payment', 'completed' => $stats['payment_count'] > 0],
                                    'resume' => ['label' => 'Submit Resume', 'completed' => $stats['resume_count'] > 0],
                                    'script' => ['label' => 'Receive Script', 'completed' => false], // You can add script tracking
                                    'appointment' => ['label' => 'Book Appointment', 'completed' => $stats['appointment_count'] > 0],
                                    'video' => ['label' => 'Get Video', 'completed' => $stats['video_count'] > 0]
                                ];
                                
                                $completed_steps = array_filter($steps, function($step) { return $step['completed']; });
                                $progress = count($completed_steps) / count($steps) * 100;
                                ?>
                                
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-silver">Overall Progress</span>
                                        <span class="text-silver"><?php echo round($progress); ?>%</span>
                                    </div>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar bg-success" style="width: <?php echo $progress; ?>%"></div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <?php foreach($steps as $key => $step): ?>
                                        <div class="col-md-6 mb-2">
                                            <div class="d-flex align-items-center">
                                                <span class="badge bg-<?php echo $step['completed'] ? 'success' : 'secondary'; ?> me-2">
                                                    <i class="fas fa-<?php echo $step['completed'] ? 'check' : 'clock'; ?>"></i>
                                                </span>
                                                <span class="<?php echo $step['completed'] ? 'text-success' : 'text-silver'; ?>">
                                                    <?php echo $step['label']; ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions & Recent Activity -->
                    <div class="col-md-4">
                        <!-- Quick Actions -->
                        <div class="stat-card">
                            <h4><i class="fas fa-bolt me-2"></i>Quick Actions</h4>
                            <div class="d-grid gap-2 mt-3">
                                <?php if($stats['payment_count'] == 0): ?>
                                    <a href="packages.php" class="btn btn-success">
                                        <i class="fas fa-credit-card me-2"></i>Make Payment
                                    </a>
                                <?php endif; ?>
                                
                                <?php if($stats['payment_count'] > 0 && $stats['resume_count'] == 0): ?>
                                    <a href="resume.php" class="btn btn-primary">
                                        <i class="fas fa-file-alt me-2"></i>Submit Resume
                                    </a>
                                <?php endif; ?>
                                
                                <?php if($stats['resume_count'] > 0): ?>
                                    <a href="scripts.php" class="btn btn-info">
                                        <i class="fas fa-scroll me-2"></i>View Script
                                    </a>
                                <?php endif; ?>
                                
                                <?php if($stats['resume_count'] > 0): ?>
                                    <a href="appointments.php" class="btn btn-warning">
                                        <i class="fas fa-calendar me-2"></i>Book Appointment
                                    </a>
                                <?php endif; ?>
                                
                                <a href="videos.php" class="btn btn-secondary">
                                    <i class="fas fa-video me-2"></i>My Videos
                                </a>
                            </div>
                            
                            <?php if($stats['total_paid']): ?>
                                <div class="mt-3 p-3 bg-dark rounded">
                                    <h6 class="text-silver mb-2">Total Paid</h6>
                                    <h4 class="text-success mb-0">৳<?php echo number_format($stats['total_paid'], 2); ?></h4>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Recent Activity -->
                        <div class="stat-card mt-4">
                            <h4><i class="fas fa-clock me-2"></i>Recent Activity</h4>
                            <div class="mt-3">
                                <?php if(empty($activities)): ?>
                                    <p class="text-silver text-center">No recent activity</p>
                                <?php else: ?>
                                    <?php foreach($activities as $activity): ?>
                                        <div class="activity-item">
                                            <div class="d-flex justify-content-between">
                                                <strong class="text-capitalize"><?php echo $activity['title']; ?></strong>
                                                <small class="text-silver"><?php echo format_date($activity['created_at']); ?></small>
                                            </div>
                                            <small class="text-silver text-capitalize"><?php echo $activity['type']; ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>