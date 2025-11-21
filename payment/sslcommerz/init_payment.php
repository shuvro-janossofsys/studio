<?php
include '../../config/config.php';
check_role(['user']);

// Enable detailed error logging
error_log("=== PAYMENT INITIALIZATION STARTED ===");
error_log("User ID: " . $_SESSION['user_id']);

if ($_POST) {
    $user_id = $_SESSION['user_id'];
    $package_id = sanitize_input($_POST['package_id']);
    $amount = sanitize_input($_POST['amount']);
    
    error_log("Package ID: $package_id, Amount: $amount");

    // Get package details
    $package_query = "SELECT * FROM packages WHERE id = ?";
    $package_stmt = $db->prepare($package_query);
    $package_stmt->execute([$package_id]);
    $package = $package_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$package) {
        error_log("Invalid package ID: $package_id");
        $_SESSION['error'] = "Invalid package selected!";
        header("Location: ../../dashboard/packages.php");
        exit;
    }
    
    // Get SSL credentials
    $ssl_credentials = get_ssl_credentials();
    
    if (!$ssl_credentials) {
        error_log("SSLCommerz credentials are missing or invalid!");
        $_SESSION['error'] = "Payment system configuration error. Please contact support.";
        header("Location: ../../dashboard/packages.php");
        exit;
    }
    
    error_log("SSL Credentials - Store ID: " . $ssl_credentials['store_id']);
    error_log("SSL Mode: " . SSL_MODE);
    error_log("SSL URL: " . SSL_URL);

    // Create transaction
    $transaction_id = "ST89" . time() . rand(1000, 9999);
    
    $transaction_query = "INSERT INTO transactions 
                         (user_id, package_id, amount, transaction_id, status) 
                         VALUES (?, ?, ?, ?, 'pending')";
    $transaction_stmt = $db->prepare($transaction_query);
    
    if (!$transaction_stmt->execute([$user_id, $package_id, $amount, $transaction_id])) {
        error_log("Failed to create transaction record");
        $_SESSION['error'] = "Failed to create transaction. Please try again.";
        header("Location: ../../dashboard/packages.php");
        exit;
    }
    
    // SSLCommerz Configuration
    $post_data = array();
    $post_data['store_id'] = $ssl_credentials['store_id'];
    $post_data['store_passwd'] = $ssl_credentials['store_password'];
    $post_data['total_amount'] = $amount;
    $post_data['currency'] = "BDT";
    $post_data['tran_id'] = $transaction_id;
    $post_data['success_url'] = BASE_URL . "/payment/sslcommerz/success.php";
    $post_data['fail_url'] = BASE_URL . "/payment/sslcommerz/fail.php";
    $post_data['cancel_url'] = BASE_URL . "/payment/sslcommerz/cancel.php";
    $post_data['ipn_url'] = BASE_URL . "/payment/sslcommerz/ipn.php";
    
    $post_data['product_category'] = "Video Resume Service";
    $post_data['product_name'] = $package['name'] . " Package - Video Resume";
    $post_data['product_profile'] = "non-physical-goods";
    
    // Customer Information
    $user_query = "SELECT full_name, email, phone FROM users WHERE id = ?";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->execute([$user_id]);
    $user_info = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    $post_data['cus_name'] = $user_info['full_name'] ?: "Customer";
    $post_data['cus_email'] = $user_info['email'] ?: "customer@studio89.com";
    $post_data['cus_add1'] = "Dhaka, Bangladesh";
    $post_data['cus_add2'] = "Dhaka";
    $post_data['cus_city'] = "Dhaka";
    $post_data['cus_state'] = "Dhaka";
    $post_data['cus_postcode'] = "1000";
    $post_data['cus_country'] = "Bangladesh";
    $post_data['cus_phone'] = $user_info['phone'] ?: "01700000000";
    $post_data['cus_fax'] = "N/A";
    
    // Shipping Information
    $post_data['shipping_method'] = "NO";
    $post_data['num_of_item'] = 1;
    $post_data['product_name'] = $package['name'];
    $post_data['product_category'] = "Video Service";
    
    // Additional parameters
    $post_data['value_a'] = $user_id;
    $post_data['value_b'] = $package_id;
    $post_data['value_c'] = "advance_payment";
    
    error_log("Post Data to SSLCommerz: " . json_encode($post_data));
    
    // Build query string for POST
    $post_string = http_build_query($post_data);
    error_log("Query String: " . $post_string);
    
    // Initiate SSLCommerz
    $handle = curl_init();
    curl_setopt($handle, CURLOPT_URL, SSL_URL . '/gwprocess/v4/api.php');
    curl_setopt($handle, CURLOPT_TIMEOUT, 30);
    curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($handle, CURLOPT_POST, 1);
    curl_setopt($handle, CURLOPT_POSTFIELDS, $post_string);
    curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($handle, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($handle, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($handle, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/x-www-form-urlencoded',
        'User-Agent: Studio89-Payment-Client/1.0'
    ));
    
    $content = curl_exec($handle);
    $curl_error = curl_error($handle);
    $http_code = curl_getinfo($handle, CURLINFO_HTTP_CODE);
    
    error_log("=== SSLCOMMERZ RESPONSE ===");
    error_log("HTTP Code: $http_code");
    error_log("cURL Error: " . ($curl_error ?: 'None'));
    error_log("Response Content: " . $content);
    
    curl_close($handle);
    
    if ($http_code == 200 && !empty($content)) {
        $sslcommerzResponse = json_decode($content, true);
        
        if (isset($sslcommerzResponse['status']) && $sslcommerzResponse['status'] == 'SUCCESS' && isset($sslcommerzResponse['GatewayPageURL'])) {
            // Redirect to SSLCommerz payment page
            error_log("SUCCESS: Redirecting to SSLCommerz: " . $sslcommerzResponse['GatewayPageURL']);
            header("Location: " . $sslcommerzResponse['GatewayPageURL']);
            exit;
        } else {
            // Log error and show message
            $error_msg = $sslcommerzResponse['failedreason'] ?? 'Unknown error occurred';
            error_log("SSLCommerz Error: " . $error_msg);
            
            // Update transaction status to failed
            $update_query = "UPDATE transactions SET status = 'failed', payment_method = ? WHERE transaction_id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute(["Init Failed: " . $error_msg, $transaction_id]);
            
            $_SESSION['error'] = "Payment initialization failed: " . $error_msg;
            header("Location: ../../dashboard/packages.php");
            exit;
        }
    } else {
        error_log("HTTP Error: $http_code - cURL Error: $curl_error");
        
        // Update transaction status to failed
        $update_query = "UPDATE transactions SET status = 'failed', payment_method = ? WHERE transaction_id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute(["Connection Failed: HTTP $http_code", $transaction_id]);
        
        $_SESSION['error'] = "Failed to connect with payment gateway! Please try again later.";
        header("Location: ../../dashboard/packages.php");
        exit;
    }
} else {
    error_log("No POST data received");
    $_SESSION['error'] = "Invalid request!";
    header("Location: ../../dashboard/packages.php");
    exit;
}
?>