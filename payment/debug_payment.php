<?php
include '../config/config.php';
check_role(['admin']);

// Test SSLCommerz connection
if ($_POST && isset($_POST['test_connection'])) {
    $ssl_credentials = get_ssl_credentials();
    
    $test_data = [
        'store_id' => $ssl_credentials['store_id'],
        'store_passwd' => $ssl_credentials['store_password'],
        'total_amount' => 100,
        'currency' => "BDT",
        'tran_id' => "TEST" . time(),
        'success_url' => BASE_URL . "/payment/sslcommerz/success.php",
        'fail_url' => BASE_URL . "/payment/sslcommerz/fail.php",
        'cancel_url' => BASE_URL . "/payment/sslcommerz/cancel.php",
        'product_category' => "Test",
        'product_name' => "Test Product",
        'product_profile' => "general",
        'cus_name' => "Test Customer",
        'cus_email' => "test@studio89.com",
        'cus_add1' => "Dhaka",
        'cus_city' => "Dhaka",
        'cus_country' => "Bangladesh",
        'cus_phone' => "01700000000",
        'shipping_method' => "NO",
        'num_of_item' => 1
    ];
    
    $handle = curl_init();
    curl_setopt($handle, CURLOPT_URL, SSL_URL . '/gwprocess/v4/api.php');
    curl_setopt($handle, CURLOPT_TIMEOUT, 30);
    curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($handle, CURLOPT_POST, 1);
    curl_setopt($handle, CURLOPT_POSTFIELDS, $test_data);
    curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($handle, CURLOPT_SSL_VERIFYHOST, false);
    
    $content = curl_exec($handle);
    $curl_error = curl_error($handle);
    $http_code = curl_getinfo($handle, CURLINFO_HTTP_CODE);
    
    curl_close($handle);
    
    $test_result = [
        'http_code' => $http_code,
        'curl_error' => $curl_error,
        'response' => $content,
        'response_json' => json_decode($content, true)
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Debug - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <div class="row">
            <div class="col-lg-2">
                <?php include '../includes/sidebar_admin.php'; ?>
            </div>
            
            <div class="col-lg-10 p-4">
                <h2 class="mb-4">Payment Gateway Debug</h2>

                <div class="stat-card mb-4">
                    <h4><i class="fas fa-cog me-2"></i>Current Configuration</h4>
                    <div class="table-responsive">
                        <table class="table table-dark table-sm">
                            <tr>
                                <td><strong>SSL Mode</strong></td>
                                <td><span class="badge bg-<?php echo SSL_MODE == 'sandbox' ? 'warning' : 'success'; ?>"><?php echo SSL_MODE; ?></span></td>
                            </tr>
                            <tr>
                                <td><strong>SSL URL</strong></td>
                                <td><?php echo SSL_URL; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Store ID</strong></td>
                                <td><?php echo get_ssl_credentials()['store_id']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Base URL</strong></td>
                                <td><?php echo BASE_URL; ?></td>
                            </tr>
                            <tr>
                                <td><strong>PHP Version</strong></td>
                                <td><?php echo phpversion(); ?></td>
                            </tr>
                            <tr>
                                <td><strong>cURL Enabled</strong></td>
                                <td><span class="badge bg-<?php echo function_exists('curl_version') ? 'success' : 'danger'; ?>"><?php echo function_exists('curl_version') ? 'Yes' : 'No'; ?></span></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="stat-card mb-4">
                    <h4><i class="fas fa-plug me-2"></i>Test SSLCommerz Connection</h4>
                    <form method="POST">
                        <button type="submit" name="test_connection" class="btn btn-primary">
                            <i class="fas fa-bolt me-2"></i>Test Connection
                        </button>
                    </form>

                    <?php if(isset($test_result)): ?>
                    <div class="mt-4">
                        <h5>Test Results:</h5>
                        <table class="table table-dark table-sm">
                            <tr>
                                <td><strong>HTTP Status</strong></td>
                                <td><span class="badge bg-<?php echo $test_result['http_code'] == 200 ? 'success' : 'danger'; ?>"><?php echo $test_result['http_code']; ?></span></td>
                            </tr>
                            <tr>
                                <td><strong>cURL Error</strong></td>
                                <td><?php echo $test_result['curl_error'] ?: 'None'; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Raw Response</strong></td>
                                <td><code><?php echo htmlspecialchars($test_result['response']); ?></code></td>
                            </tr>
                            <tr>
                                <td><strong>JSON Response</strong></td>
                                <td><pre><?php print_r($test_result['response_json']); ?></pre></td>
                            </tr>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="stat-card">
                    <h4><i class="fas fa-bug me-2"></i>Troubleshooting Steps</h4>
                    <ol class="mt-3">
                        <li><strong>Check SSLCommerz Credentials:</strong> Verify Store ID and Password are correct</li>
                        <li><strong>Check SSL Mode:</strong> Ensure you're using sandbox for testing</li>
                        <li><strong>Check cURL:</strong> Verify cURL is enabled in PHP</li>
                        <li><strong>Check URLs:</strong> Ensure all callback URLs are accessible</li>
                        <li><strong>Check Firewall:</strong> Ensure outgoing HTTPS connections are allowed</li>
                        <li><strong>Check Error Logs:</strong> Look for detailed errors in your PHP error log</li>
                    </ol>
                    
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Note:</strong> For sandbox testing, use these test credentials from SSLCommerz:
                        <ul class="mt-2 mb-0">
                            <li>Store ID: <code>studio89test</code> (or your sandbox store ID)</li>
                            <li>Store Password: <code>studio89test@ssl</code> (or your sandbox password)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>