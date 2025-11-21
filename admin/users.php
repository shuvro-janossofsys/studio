<?php
include '../config/config.php';
check_role(['admin']);

// Handle user actions
if ($_POST) {
    if (isset($_POST['action']) && $_POST['action'] == 'delete') {
        $user_id = sanitize_input($_POST['user_id']);
        $delete_query = "DELETE FROM users WHERE id = ? AND role != 'admin'";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->execute([$user_id]);
        $_SESSION['success'] = "User deleted successfully!";
    } elseif (isset($_POST['action']) && $_POST['action'] == 'update_role') {
        $user_id = sanitize_input($_POST['user_id']);
        $new_role = sanitize_input($_POST['role']);
        $update_query = "UPDATE users SET role = ? WHERE id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$new_role, $user_id]);
        $_SESSION['success'] = "User role updated successfully!";
    } elseif (isset($_POST['action']) && $_POST['action'] == 'toggle_status') {
        $user_id = sanitize_input($_POST['user_id']);
        $current_status = sanitize_input($_POST['current_status']);
        $new_status = $current_status == 'active' ? 'inactive' : 'active';
        $update_query = "UPDATE users SET status = ? WHERE id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$new_status, $user_id]);
        $_SESSION['success'] = "User status updated successfully!";
    } elseif (isset($_POST['action']) && $_POST['action'] == 'add_user') {
        // Add new user
        $phone = sanitize_input($_POST['phone']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $full_name = sanitize_input($_POST['full_name']);
        $email = sanitize_input($_POST['email']);
        $role = sanitize_input($_POST['role']);
        $status = sanitize_input($_POST['status']);

        // Check if phone already exists
        $check_query = "SELECT id FROM users WHERE phone = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$phone]);
        
        if ($check_stmt->rowCount() > 0) {
            $_SESSION['error'] = "Phone number already exists!";
        } else {
            $insert_query = "INSERT INTO users (phone, password, full_name, email, role, status) 
                            VALUES (?, ?, ?, ?, ?, ?)";
            $insert_stmt = $db->prepare($insert_query);
            
            if ($insert_stmt->execute([$phone, $password, $full_name, $email, $role, $status])) {
                $_SESSION['success'] = "User created successfully!";
                
                // If user is HR or Editor, create their resume automatically for testing
                if (in_array($role, ['hr', 'editor'])) {
                    $user_id = $db->lastInsertId();
                    $resume_query = "INSERT INTO resume_data (user_id, full_name, email, phone, objective, status) 
                                    VALUES (?, ?, ?, ?, ?, 'approved')";
                    $resume_stmt = $db->prepare($resume_query);
                    $resume_stmt->execute([$user_id, $full_name, $email, $phone, 'Auto-generated profile for ' . $role]);
                }
            } else {
                $_SESSION['error'] = "Failed to create user. Please try again.";
            }
        }
    }
    
    header("Location: users.php");
    exit;
}

// Get all users
$users_query = "SELECT * FROM users ORDER BY created_at DESC";
$users_stmt = $db->prepare($users_query);
$users_stmt->execute();
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as regular_users,
                SUM(CASE WHEN role = 'hr' THEN 1 ELSE 0 END) as hr_users,
                SUM(CASE WHEN role = 'editor' THEN 1 ELSE 0 END) as editor_users,
                SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_users,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users
                FROM users";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Studio89</title>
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
        .role-badge {
            font-size: 0.7rem;
            padding: 0.3rem 0.6rem;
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
                    <h2>User Management</h2>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="fas fa-user-plus me-2"></i>Add New User
                    </button>
                </div>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <!-- User Statistics -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="user-stats-card">
                            <div class="user-stat-number"><?php echo $stats['total']; ?></div>
                            <div class="text-silver">Total Users</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="user-stats-card">
                            <div class="user-stat-number text-primary"><?php echo $stats['regular_users']; ?></div>
                            <div class="text-silver">Regular Users</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="user-stats-card">
                            <div class="user-stat-number text-info"><?php echo $stats['hr_users']; ?></div>
                            <div class="text-silver">HR Managers</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="user-stats-card">
                            <div class="user-stat-number text-warning"><?php echo $stats['editor_users']; ?></div>
                            <div class="text-silver">Editors</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="user-stats-card">
                            <div class="user-stat-number text-danger"><?php echo $stats['admin_users']; ?></div>
                            <div class="text-silver">Admins</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="user-stats-card">
                            <div class="user-stat-number text-success"><?php echo $stats['active_users']; ?></div>
                            <div class="text-silver">Active Users</div>
                        </div>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="stat-card">
                    <div class="table-responsive">
                        <table class="table table-dark table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User Info</th>
                                    <th>Contact</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Registered</th>
                                    <th>Last Login</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-silver rounded-circle d-flex align-items-center justify-content-center me-3" 
                                                 style="width: 40px; height: 40px;">
                                                <i class="fas fa-user text-dark"></i>
                                            </div>
                                            <div>
                                                <strong><?php echo $user['full_name']; ?></strong>
                                                <br>
                                                <small class="text-silver">@<?php echo $user['phone']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if($user['email']): ?>
                                            <small><?php echo $user['email']; ?></small>
                                        <?php else: ?>
                                            <small class="text-silver">No email</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <select name="role" class="form-select form-select-sm" onchange="this.form.submit()" 
                                                    <?php echo $user['role'] == 'admin' && $user['phone'] == 'admin' ? 'disabled' : ''; ?>>
                                                <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                                                <option value="hr" <?php echo $user['role'] == 'hr' ? 'selected' : ''; ?>>HR</option>
                                                <option value="editor" <?php echo $user['role'] == 'editor' ? 'selected' : ''; ?>>Editor</option>
                                                <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                            </select>
                                            <input type="hidden" name="action" value="update_role">
                                        </form>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="current_status" value="<?php echo $user['status']; ?>">
                                            <button type="submit" name="action" value="toggle_status" 
                                                    class="btn btn-sm btn-<?php echo $user['status'] == 'active' ? 'success' : 'danger'; ?>">
                                                <?php echo ucfirst($user['status']); ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <small><?php echo format_date($user['created_at']); ?></small>
                                    </td>
                                    <td>
                                        <small class="text-silver">
                                            <?php 
                                            // In a real application, you'd track last login in users table
                                            echo $user['last_login'] ?? 'Never';
                                            ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="user_details.php?id=<?php echo $user['id']; ?>" 
                                               class="btn btn-info" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if($user['role'] != 'admin' || $user['phone'] != 'admin'): ?>
                                                <form method="POST" class="d-inline" 
                                                      onsubmit="return confirm('Are you sure you want to delete this user? This will also delete their resumes, appointments, and videos.');">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" name="action" value="delete" 
                                                            class="btn btn-danger" title="Delete User">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content bg-dark text-light">
                <div class="modal-header">
                    <h5 class="modal-title">Add New User</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="addUserForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_user">
                        
                        <div class="mb-3">
                            <label class="form-label">Full Name *</label>
                            <input type="text" class="form-control" name="full_name" required 
                                   placeholder="Enter full name">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number *</label>
                            <input type="text" class="form-control" name="phone" required 
                                   placeholder="Enter phone number (unique)">
                            <div class="form-text text-silver">This will be used as username for login</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="email" 
                                   placeholder="Enter email address (optional)">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password *</label>
                                <input type="password" class="form-control" name="password" id="password" required 
                                       placeholder="Enter password">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirm Password *</label>
                                <input type="password" class="form-control" name="confirm_password" id="confirm_password" required 
                                       placeholder="Confirm password">
                                <div class="form-text text-silver" id="password-match"></div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Role *</label>
                                <select class="form-select" name="role" required>
                                    <option value="user">Regular User</option>
                                    <option value="hr">HR Manager</option>
                                    <option value="editor">Video Editor</option>
                                    <option value="admin">Administrator</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status *</label>
                                <select class="form-select" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <small>
                                <i class="fas fa-info-circle me-2"></i>
                                For HR and Editor roles, a basic resume profile will be automatically created.
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success" id="createUserBtn">Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Password confirmation validation
        $('#confirm_password').on('keyup', function() {
            const password = $('#password').val();
            const confirmPassword = $(this).val();
            const matchText = $('#password-match');
            
            if (password === confirmPassword) {
                matchText.html('<i class="fas fa-check text-success"></i> Passwords match');
                $('#createUserBtn').prop('disabled', false);
            } else {
                matchText.html('<i class="fas fa-times text-danger"></i> Passwords do not match');
                $('#createUserBtn').prop('disabled', true);
            }
            
            if (confirmPassword === '') {
                matchText.html('Please confirm password');
                $('#createUserBtn').prop('disabled', false);
            }
        });

        // Reset form when modal is hidden
        $('#addUserModal').on('hidden.bs.modal', function() {
            $('#addUserForm')[0].reset();
            $('#password-match').html('');
            $('#createUserBtn').prop('disabled', false);
        });

        // Auto-generate password suggestion
        function generatePassword() {
            const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
            let password = '';
            for (let i = 0; i < 12; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            return password;
        }

        // Add generate password button (optional)
        $('#password').after(`
            <button type="button" class="btn btn-sm btn-outline-light mt-1" id="generatePassword">
                <i class="fas fa-sync-alt me-1"></i>Generate Strong Password
            </button>
        `);

        $('#generatePassword').click(function() {
            const newPassword = generatePassword();
            $('#password').val(newPassword);
            $('#confirm_password').val(newPassword);
            $('#password-match').html('<i class="fas fa-check text-success"></i> Passwords match');
        });
    });
    </script>
</body>
</html>