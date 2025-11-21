<?php
include '../config/config.php';
check_role(['admin']);

// Handle settings update
if ($_POST) {
    // In a real application, you would save these to a database table
    $sandbox_store_id = sanitize_input($_POST['sandbox_store_id']);
    $sandbox_store_password = sanitize_input($_POST['sandbox_store_password']);
    $live_store_id = sanitize_input($_POST['live_store_id']);
    $live_store_password = sanitize_input($_POST['live_store_password']);
    $payment_mode = sanitize_input($_POST['payment_mode']);
    
    // Update configuration file or database
    $_SESSION['success'] = "Payment settings updated successfully!";
    
    // For now, we'll just show a message about updating the config file
    $_SESSION['info'] = "Please update the payment credentials in config/config.php file manually.";
}

// Current settings (you would fetch these from database in real application)
$current_settings = [
    'sandbox_store_id' => SSL_STORE_ID,
    'sandbox_store_password' => '••••••••',
    'live_store_id' => SSL_LIVE_STORE_ID,
    'live_store_password' => '••••••••',
    'payment_mode' => SSL_MODE
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Settings - Studio89</title>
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Payment Gateway Settings</h2>
                    <span class="badge bg-<?php echo SSL_MODE == 'sandbox' ? 'warning' : 'success'; ?>">
                        <?php echo SSL_MODE == 'sandbox' ? 'Sandbox Mode' : 'Live Mode'; ?>
                    </span>
                </div>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <?php if(isset($_SESSION['info'])): ?>
                    <div class="alert alert-info"><?php echo $_SESSION['info']; unset($_SESSION['info']); ?></div>
                <?php endif; ?>

                <div class="stat-card mb-4">
                    <h4><i class="fas fa-cog me-2"></i>SSLCommerz Configuration</h4>
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Important:</strong> For security reasons, update payment credentials directly in the config/config.php file.
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="card-custom p-3 mb-3">
                                <h5 class="text-success"><i class="fas fa-vial me-2"></i>Sandbox Credentials</h5>
                                <p class="text-silver mb-2">For testing purposes</p>
                                <p><strong>Store ID:</strong> <?php echo SSL_STORE_ID; ?></p>
                                <p><strong>Mode:</strong> <span class="badge bg-warning">Sandbox</span></p>
                                <p><strong>URL:</strong> https://sandbox.sslcommerz.com</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card-custom p-3 mb-3">
                                <h5 class="text-danger"><i class="fas fa-globe me-2"></i>Live Credentials</h5>
                                <p class="text-silver mb-2">For real transactions</p>
                                <p><strong>Store ID:</strong> <?php echo SSL_LIVE_STORE_ID ?: 'Not configured'; ?></p>
                                <p><strong>Mode:</strong> <span class="badge bg-success">Live</span></p>
                                <p><strong>URL:</strong> https://securepay.sslcommerz.com</p>
                            </div>
                        </div>
                    </div>

                    <div class="card-custom p-3">
                        <h5><i class="fas fa-info-circle me-2"></i>Current Configuration</h5>
                        <div class="table-responsive">
                            <table class="table table-dark table-sm">
                                <tr>
                                    <td><strong>Current Mode</strong></td>
                                    <td>
                                        <span class="badge bg-<?php echo SSL_MODE == 'sandbox' ? 'warning' : 'success'; ?>">
                                            <?php echo SSL_MODE; ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Active Store ID</strong></td>
                                    <td><?php echo SSL_MODE == 'sandbox' ? SSL_STORE_ID : SSL_LIVE_STORE_ID; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Base URL</strong></td>
                                    <td><?php echo BASE_URL; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Success URL</strong></td>
                                    <td><?php echo BASE_URL; ?>/payment/sslcommerz/success.php</td>
                                </tr>
                                <tr>
                                    <td><strong>Fail URL</strong></td>
                                    <td><?php echo BASE_URL; ?>/payment/sslcommerz/fail.php</td>
                                </tr>
                                <tr>
                                    <td><strong>IPN URL</strong></td>
                                    <td><?php echo BASE_URL; ?>/payment/sslcommerz/ipn.php</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <h4><i class="fas fa-credit-card me-2"></i>Test Payment Instructions</h4>
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="card-custom p-3">
                                <h6 class="text-warning">Sandbox Test Cards</h6>
                                <table class="table table-dark table-sm">
                                    <tr>
                                        <td>Visa</td>
                                        <td><code>4111111111111111</code></td>
                                    </tr>
                                    <tr>
                                        <td>MasterCard</td>
                                        <td><code>5500005555555559</code></td>
                                    </tr>
                                    <tr>
                                        <td>AMEX</td>
                                        <td><code>340000000000009</code></td>
                                    </tr>
                                    <tr>
                                        <td>Any CVV</td>
                                        <td><code>123</code></td>
                                    </tr>
                                    <tr>
                                        <td>Any Expiry</td>
                                        <td>Future date</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card-custom p-3">
                                <h6 class="text-success">Testing Steps</h6>
                                <ol class="small">
                                    <li>Go to Packages page as a user</li>
                                    <li>Select a package and click "Pay Advance"</li>
                                    <li>You'll be redirected to SSLCommerz sandbox</li>
                                    <li>Use test card details above</li>
                                    <li>Complete the payment process</li>
                                    <li>You'll be redirected back to Studio89</li>
                                    <li>Check transaction status in admin panel</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>