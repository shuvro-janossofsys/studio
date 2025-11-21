<?php
include '../config/config.php';
check_role(['admin']);

// Get dashboard statistics
$users_query = "SELECT COUNT(*) as total FROM users WHERE role = 'user'";
$users_stmt = $db->prepare($users_query);
$users_stmt->execute();
$total_users = $users_stmt->fetch(PDO::FETCH_ASSOC)['total'];

$transactions_query = "SELECT COUNT(*) as total, SUM(amount) as revenue FROM transactions WHERE status = 'completed'";
$transactions_stmt = $db->prepare($transactions_query);
$transactions_stmt->execute();
$transactions = $transactions_stmt->fetch(PDO::FETCH_ASSOC);

$appointments_query = "SELECT COUNT(*) as total FROM appointments WHERE status = 'scheduled'";
$appointments_stmt = $db->prepare($appointments_query);
$appointments_stmt->execute();
$pending_appointments = $appointments_stmt->fetch(PDO::FETCH_ASSOC)['total'];

$resumes_query = "SELECT COUNT(*) as total FROM resume_data WHERE status = 'submitted'";
$resumes_stmt = $db->prepare($resumes_query);
$resumes_stmt->execute();
$pending_resumes = $resumes_stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get recent activities
$activities_query = "SELECT 'user' as type, full_name as title, created_at as date FROM users 
                    UNION ALL 
                    SELECT 'transaction' as type, CONCAT('Payment - ', transaction_id) as title, created_at as date FROM transactions 
                    UNION ALL 
                    SELECT 'appointment' as type, CONCAT('Appointment - ', room) as title, created_at as date FROM appointments 
                    ORDER BY date DESC LIMIT 10";
$activities_stmt = $db->prepare($activities_query);
$activities_stmt->execute();
$recent_activities = $activities_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .admin-container {
            background: #000000;
            min-height: 100vh;
            color: #FFFFFF;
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
            transform: translateY(-5px);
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
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2">
                <?php include '../includes/sidebar_admin.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Admin Dashboard</h2>
                    <span class="badge bg-light text-dark">Administrator</span>
                </div>

                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-icon text-primary">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-number"><?php echo $total_users; ?></div>
                            <div class="text-silver">Total Users</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-icon text-success">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-number">৳<?php echo number_format($transactions['revenue'] ?? 0, 2); ?></div>
                            <div class="text-silver">Total Revenue</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-icon text-warning">
                                <i class="fas fa-calendar"></i>
                            </div>
                            <div class="stat-number"><?php echo $pending_appointments; ?></div>
                            <div class="text-silver">Pending Appointments</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-icon text-info">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="stat-number"><?php echo $pending_resumes; ?></div>
                            <div class="text-silver">Resumes to Review</div>
                        </div>
                    </div>
                </div>

                <!-- Charts and Recent Activity -->
                <div class="row mt-4">
                    <div class="col-md-8">
                        <div class="stat-card">
                            <h4><i class="fas fa-chart-line me-2"></i>Quick Actions</h4>
                            <div class="row mt-4">
                                <div class="col-md-4 mb-3">
                                    <a href="users.php" class="btn btn-outline-light w-100">
                                        <i class="fas fa-users me-2"></i>Manage Users
                                    </a>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <a href="appointments.php" class="btn btn-outline-light w-100">
                                        <i class="fas fa-calendar me-2"></i>View Appointments
                                    </a>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <a href="transactions.php" class="btn btn-outline-light w-100">
                                        <i class="fas fa-receipt me-2"></i>Transactions
                                    </a>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <a href="packages.php" class="btn btn-outline-light w-100">
                                        <i class="fas fa-box me-2"></i>Packages
                                    </a>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <a href="cms.php" class="btn btn-outline-light w-100">
                                        <i class="fas fa-cog me-2"></i>CMS Settings
                                    </a>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <a href="settings.php" class="btn btn-outline-light w-100">
                                        <i class="fas fa-sliders-h me-2"></i>System Settings
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h4><i class="fas fa-clock me-2"></i>Recent Activity</h4>
                            <div class="mt-3">
                                <?php foreach($recent_activities as $activity): ?>
                                    <div class="activity-item">
                                        <div class="d-flex justify-content-between">
                                            <strong><?php echo $activity['title']; ?></strong>
                                            <small class="text-silver"><?php echo format_date($activity['date']); ?></small>
                                        </div>
                                        <small class="text-silver text-capitalize"><?php echo $activity['type']; ?></small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Calendar Section -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="stat-card">
                            <h4><i class="fas fa-calendar-alt me-2"></i>Today's Appointments</h4>
                            <div id="today-appointments" class="mt-3">
                                <!-- Today's appointments will be loaded via AJAX -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    $(document).ready(function() {
        loadTodaysAppointments();
    });

    function loadTodaysAppointments() {
        $.get('../includes/get_todays_appointments.php', function(data) {
            $('#today-appointments').html(data);
        });
    }
    </script>
</body>
</html>