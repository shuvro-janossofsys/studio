<?php
include '../config/config.php';
check_role(['admin']);

$user_id = sanitize_input($_GET['id']);

// Get user details
$user_query = "SELECT * FROM users WHERE id = ?";
$user_stmt = $db->prepare($user_query);
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['error'] = "User not found!";
    header("Location: users.php");
    exit;
}

// Get user's resume
$resume_query = "SELECT * FROM resume_data WHERE user_id = ? ORDER BY created_at DESC LIMIT 1";
$resume_stmt = $db->prepare($resume_query);
$resume_stmt->execute([$user_id]);
$resume = $resume_stmt->fetch(PDO::FETCH_ASSOC);

// Get user's appointments
$appointments_query = "SELECT * FROM appointments WHERE user_id = ? ORDER BY appointment_date DESC";
$appointments_stmt = $db->prepare($appointments_query);
$appointments_stmt->execute([$user_id]);
$appointments = $appointments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user's transactions
$transactions_query = "SELECT t.*, p.name as package_name 
                      FROM transactions t 
                      LEFT JOIN packages p ON t.package_id = p.id 
                      WHERE t.user_id = ? 
                      ORDER BY t.created_at DESC";
$transactions_stmt = $db->prepare($transactions_query);
$transactions_stmt->execute([$user_id]);
$transactions = $transactions_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user's videos
$videos_query = "SELECT v.*, a.appointment_date, a.room 
                FROM videos v 
                LEFT JOIN appointments a ON v.appointment_id = a.id 
                WHERE v.user_id = ? 
                ORDER BY v.created_at DESC";
$videos_stmt = $db->prepare($videos_query);
$videos_stmt->execute([$user_id]);
$videos = $videos_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle user actions
if ($_POST && isset($_POST['action'])) {
    $action = sanitize_input($_POST['action']);
    
    if ($action == 'update_role') {
        $full_name = sanitize_input($_POST['full_name']);
        $email = sanitize_input($_POST['email']);
        $role = sanitize_input($_POST['role']);
        $status = sanitize_input($_POST['status']);
        
        $update_query = "UPDATE users SET full_name = ?, email = ?, role = ?, status = ? WHERE id = ?";
        $update_stmt = $db->prepare($update_query);
        
        if ($update_stmt->execute([$full_name, $email, $role, $status, $user_id])) {
            $_SESSION['success'] = "User updated successfully!";
            header("Location: user_details.php?id=" . $user_id);
            exit;
        } else {
            $_SESSION['error'] = "Failed to update user.";
        }
    } elseif ($action == 'delete') {
        $delete_query = "DELETE FROM users WHERE id = ? AND role != 'admin'";
        $delete_stmt = $db->prepare($delete_query);
        
        if ($delete_stmt->execute([$user_id])) {
            $_SESSION['success'] = "User deleted successfully!";
            header("Location: users.php");
            exit;
        } else {
            $_SESSION['error'] = "Failed to delete user.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .user-stats-card {
            background: #1a1a1a;
            border: 1px solid #C0C0C0;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            margin-bottom: 1rem;
        }
        .user-stat-number {
            font-size: 1.8rem;
            font-weight: bold;
            color: #C0C0C0;
        }
        .appointment-card {
            background: #1a1a1a;
            border: 1px solid #C0C0C0;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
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
                    <div>
                        <h2 class="mb-1">User Details</h2>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="users.php" class="text-silver">Users</a></li>
                                <li class="breadcrumb-item active text-light"><?php echo $user['full_name']; ?></li>
                            </ol>
                        </nav>
                    </div>
                    <a href="users.php" class="btn btn-outline-light">
                        <i class="fas fa-arrow-left me-2"></i>Back to Users
                    </a>
                </div>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <!-- User Profile Card -->
                <div class="stat-card mb-4">
                    <div class="row">
                        <div class="col-md-8">
                            <h4 class="mb-3">Profile Information</h4>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><strong>Full Name</strong></label>
                                    <p class="mb-0"><?php echo $user['full_name']; ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><strong>Phone</strong></label>
                                    <p class="mb-0"><?php echo $user['phone']; ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><strong>Email</strong></label>
                                    <p class="mb-0"><?php echo $user['email'] ?: 'Not provided'; ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><strong>Role</strong></label>
                                    <p class="mb-0">
                                        <span class="badge bg-<?php 
                                            echo $user['role'] == 'admin' ? 'danger' : 
                                                 ($user['role'] == 'hr' ? 'info' : 
                                                 ($user['role'] == 'editor' ? 'warning' : 'primary')); 
                                        ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><strong>Status</strong></label>
                                    <p class="mb-0">
                                        <span class="badge bg-<?php echo $user['status'] == 'active' ? 'success' : 'danger'; ?>">
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><strong>Registered</strong></label>
                                    <p class="mb-0"><?php echo format_date($user['created_at']); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-center">
                            <div class="bg-silver rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                                 style="width: 100px; height: 100px;">
                                <i class="fas fa-user fa-3x text-dark"></i>
                            </div>
                            <h5><?php echo $user['full_name']; ?></h5>
                            <p class="text-silver">@<?php echo $user['phone']; ?></p>
                            
                            <div class="btn-group w-100">
                                <button class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#editUserModal">
                                    <i class="fas fa-edit me-1"></i>Edit
                                </button>
                                <?php if($user['role'] != 'admin' || $user['phone'] != 'admin'): ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user? This will delete all their data including resumes, appointments, and transactions.');">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" name="action" value="delete" class="btn btn-outline-danger">
                                            <i class="fas fa-trash me-1"></i>Delete
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="user-stats-card">
                            <div class="user-stat-number"><?php echo count($appointments); ?></div>
                            <div class="text-silver">Appointments</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="user-stats-card">
                            <div class="user-stat-number text-success"><?php echo count($transactions); ?></div>
                            <div class="text-silver">Transactions</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="user-stats-card">
                            <div class="user-stat-number text-info"><?php echo count($videos); ?></div>
                            <div class="text-silver">Videos</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="user-stats-card">
                            <div class="user-stat-number text-warning"><?php echo $resume ? 1 : 0; ?></div>
                            <div class="text-silver">Resumes</div>
                        </div>
                    </div>
                </div>

                <!-- Tabs for detailed information -->
                <div class="stat-card">
                    <ul class="nav nav-tabs" id="userTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="resume-tab" data-bs-toggle="tab" data-bs-target="#resume" type="button">
                                <i class="fas fa-file-alt me-2"></i>Resume
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="appointments-tab" data-bs-toggle="tab" data-bs-target="#appointments" type="button">
                                <i class="fas fa-calendar me-2"></i>Appointments
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="transactions-tab" data-bs-toggle="tab" data-bs-target="#transactions" type="button">
                                <i class="fas fa-receipt me-2"></i>Transactions
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="videos-tab" data-bs-toggle="tab" data-bs-target="#videos" type="button">
                                <i class="fas fa-video me-2"></i>Videos
                            </button>
                        </li>
                    </ul>
                    
                    <div class="tab-content mt-3" id="userTabsContent">
                        <!-- Resume Tab -->
                        <div class="tab-pane fade show active" id="resume">
                            <?php if($resume): 
                                $education = json_decode($resume['education'], true) ?: [];
                                $experience = json_decode($resume['experience'], true) ?: [];
                                $skills = json_decode($resume['skills'], true) ?: [];
                            ?>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Personal Information</h6>
                                        <p><strong>Name:</strong> <?php echo $resume['full_name']; ?></p>
                                        <p><strong>Email:</strong> <?php echo $resume['email']; ?></p>
                                        <p><strong>Phone:</strong> <?php echo $resume['phone']; ?></p>
                                        <p><strong>Address:</strong> <?php echo $resume['address'] ?: 'Not provided'; ?></p>
                                        <p><strong>Status:</strong> 
                                            <span class="badge bg-<?php 
                                                echo $resume['status'] == 'approved' ? 'success' : 
                                                     ($resume['status'] == 'rejected' ? 'danger' : 'warning'); 
                                            ?>">
                                                <?php echo ucfirst($resume['status']); ?>
                                            </span>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Career Objective</h6>
                                        <p><?php echo $resume['objective']; ?></p>
                                        
                                        <?php if($resume['hr_notes']): ?>
                                            <h6>HR Notes</h6>
                                            <p class="text-info"><?php echo $resume['hr_notes']; ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <?php if(!empty($education)): ?>
                                <div class="mt-3">
                                    <h6>Education</h6>
                                    <?php foreach($education as $edu): ?>
                                        <div class="border-bottom pb-2 mb-2">
                                            <strong><?php echo $edu['degree']; ?></strong><br>
                                            <span><?php echo $edu['institution']; ?></span> - 
                                            <span class="text-silver"><?php echo $edu['year']; ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                                
                                <?php if(!empty($experience)): ?>
                                <div class="mt-3">
                                    <h6>Experience</h6>
                                    <?php foreach($experience as $exp): ?>
                                        <div class="border-bottom pb-2 mb-2">
                                            <strong><?php echo $exp['position']; ?></strong><br>
                                            <span><?php echo $exp['company']; ?></span> - 
                                            <span class="text-silver"><?php echo $exp['duration']; ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                                
                                <?php if(!empty($skills)): ?>
                                <div class="mt-3">
                                    <h6>Skills</h6>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach($skills as $skill): ?>
                                            <span class="badge bg-secondary"><?php echo $skill; ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-file-alt fa-3x text-silver mb-3"></i>
                                    <p class="text-silver">No resume submitted yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Appointments Tab -->
                        <div class="tab-pane fade" id="appointments">
                            <?php if(!empty($appointments)): ?>
                                <div class="table-responsive">
                                    <table class="table table-dark table-sm">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Time</th>
                                                <th>Room</th>
                                                <th>Status</th>
                                                <th>Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($appointments as $apt): ?>
                                            <tr>
                                                <td><?php echo format_date($apt['appointment_date']); ?></td>
                                                <td><?php echo format_time($apt['appointment_time']); ?></td>
                                                <td><?php echo $apt['room']; ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $apt['status'] == 'scheduled' ? 'warning' : 
                                                             ($apt['status'] == 'completed' ? 'success' : 'danger'); 
                                                    ?>">
                                                        <?php echo ucfirst($apt['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $apt['notes'] ?: '—'; ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-calendar-times fa-3x text-silver mb-3"></i>
                                    <p class="text-silver">No appointments booked yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Transactions Tab -->
                        <div class="tab-pane fade" id="transactions">
                            <?php if(!empty($transactions)): ?>
                                <div class="table-responsive">
                                    <table class="table table-dark table-sm">
                                        <thead>
                                            <tr>
                                                <th>Transaction ID</th>
                                                <th>Package</th>
                                                <th>Amount</th>
                                                <th>Payment Method</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($transactions as $txn): ?>
                                            <tr>
                                                <td><code><?php echo $txn['transaction_id']; ?></code></td>
                                                <td><?php echo $txn['package_name'] ?: 'N/A'; ?></td>
                                                <td>৳<?php echo number_format($txn['amount'], 2); ?></td>
                                                <td><?php echo $txn['payment_method'] ?: 'N/A'; ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $txn['status'] == 'completed' ? 'success' : 
                                                             ($txn['status'] == 'pending' ? 'warning' : 'danger'); 
                                                    ?>">
                                                        <?php echo ucfirst($txn['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo format_date($txn['created_at']); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-receipt fa-3x text-silver mb-3"></i>
                                    <p class="text-silver">No transactions found.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Videos Tab -->
                        <div class="tab-pane fade" id="videos">
                            <?php if(!empty($videos)): ?>
                                <div class="row">
                                    <?php foreach($videos as $video): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="appointment-card">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="mb-0">Video #<?php echo $video['id']; ?></h6>
                                                <span class="badge bg-<?php 
                                                    echo $video['status'] == 'delivered' ? 'success' : 
                                                         ($video['status'] == 'completed' ? 'info' : 
                                                         ($video['status'] == 'processing' ? 'warning' : 'secondary')); 
                                                ?>">
                                                    <?php echo ucfirst($video['status']); ?>
                                                </span>
                                            </div>
                                            
                                            <?php if($video['appointment_date']): ?>
                                                <p class="mb-1">
                                                    <i class="fas fa-calendar me-2 text-silver"></i>
                                                    <?php echo format_date($video['appointment_date']); ?>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <?php if($video['drive_link']): ?>
                                                <p class="mb-1">
                                                    <i class="fas fa-link me-2 text-silver"></i>
                                                    <a href="<?php echo $video['drive_link']; ?>" target="_blank" class="text-info">
                                                        Download Link
                                                    </a>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <p class="mb-0 text-silver">
                                                <small>Created: <?php echo format_date($video['created_at']); ?></small>
                                            </p>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-video-slash fa-3x text-silver mb-3"></i>
                                    <p class="text-silver">No videos found.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content bg-dark text-light">
                <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="full_name" value="<?php echo $user['full_name']; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" value="<?php echo $user['email']; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" <?php echo $user['phone'] == 'admin' ? 'disabled' : ''; ?>>
                                <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                                <option value="hr" <?php echo $user['role'] == 'hr' ? 'selected' : ''; ?>>HR</option>
                                <option value="editor" <?php echo $user['role'] == 'editor' ? 'selected' : ''; ?>>Editor</option>
                                <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="active" <?php echo $user['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $user['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="action" value="update_role" class="btn btn-success">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>