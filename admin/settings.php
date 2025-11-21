<?php
include '../config/config.php';
check_role(['admin']);

// Handle settings update
if ($_POST) {
    // Update SSLCommerz settings
    if (isset($_POST['ssl_store_id'])) {
        // In a real application, you would save these to a settings table
        $_SESSION['success'] = "Settings updated successfully!";
        header("Location: settings.php");
        exit;
    }
}

// Get current settings (in real app, fetch from database)
$current_settings = [
    'ssl_store_id' => SSL_STORE_ID,
    'ssl_store_password' => '••••••••',
    'site_name' => 'Studio89',
    'site_email' => 'info@studio89.com',
    'site_phone' => '+1 234 567 890'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                <h2 class="mb-4">System Settings</h2>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <div class="stat-card mb-4">
                    <h4><i class="fas fa-credit-card me-2"></i>Payment Gateway Settings</h4>
                    <form method="POST" class="mt-3">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">SSLCommerz Store ID</label>
                                <input type="text" class="form-control" name="ssl_store_id" 
                                       value="<?php echo $current_settings['ssl_store_id']; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">SSLCommerz Store Password</label>
                                <input type="password" class="form-control" name="ssl_store_password" 
                                       value="<?php echo $current_settings['ssl_store_password']; ?>" required>
                            </div>
                        </div>
                        <div class="text-end">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-2"></i>Save Payment Settings
                            </button>
                        </div>
                    </form>
                </div>

                <div class="stat-card mb-4">
                    <h4><i class="fas fa-globe me-2"></i>General Settings</h4>
                    <form method="POST" class="mt-3">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Site Name</label>
                                <input type="text" class="form-control" name="site_name" 
                                       value="<?php echo $current_settings['site_name']; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Site Email</label>
                                <input type="email" class="form-control" name="site_email" 
                                       value="<?php echo $current_settings['site_email']; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Phone</label>
                                <input type="text" class="form-control" name="site_phone" 
                                       value="<?php echo $current_settings['site_phone']; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Timezone</label>
                                <select class="form-select" name="timezone">
                                    <option value="Asia/Dhaka" selected>Asia/Dhaka (Bangladesh)</option>
                                    <option value="UTC">UTC</option>
                                </select>
                            </div>
                        </div>
                        <div class="text-end">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-2"></i>Save General Settings
                            </button>
                        </div>
                    </form>
                </div>

                <div class="stat-card">
                    <h4><i class="fas fa-database me-2"></i>System Information</h4>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <table class="table table-dark table-sm">
                                <tr>
                                    <td><strong>PHP Version</strong></td>
                                    <td><?php echo phpversion(); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Database</strong></td>
                                    <td>MySQL</td>
                                </tr>
                                <tr>
                                    <td><strong>Server Software</strong></td>
                                    <td><?php echo $_SERVER['SERVER_SOFTWARE']; ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-dark table-sm">
                                <tr>
                                    <td><strong>Total Users</strong></td>
                                    <td>
                                        <?php 
                                        $user_count = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
                                        echo $user_count;
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Total Transactions</strong></td>
                                    <td>
                                        <?php 
                                        $txn_count = $db->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
                                        echo $txn_count;
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>System Status</strong></td>
                                    <td><span class="badge bg-success">Operational</span></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>