<?php
include '../../config/config.php';

// Start session and check if user is logged in
session_start();

// Debug session
error_log("Session after payment - User ID: " . ($_SESSION['user_id'] ?? 'NOT SET'));
error_log("All session data: " . print_r($_SESSION, true));

if (!isset($_SESSION['user_id'])) {
    // Session lost - try to recover from transaction data
    if (isset($_POST['tran_id'])) {
        $transaction_id = sanitize_input($_POST['tran_id']);
        
        // Get user ID from transaction
        $user_query = "SELECT user_id FROM transactions WHERE transaction_id = ?";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->execute([$transaction_id]);
        $transaction_user = $user_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($transaction_user) {
            // Restore session
            $_SESSION['user_id'] = $transaction_user['user_id'];
            
            // Get user details
            $user_details_query = "SELECT * FROM users WHERE id = ?";
            $user_details_stmt = $db->prepare($user_details_query);
            $user_details_stmt->execute([$transaction_user['user_id']]);
            $user = $user_details_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                
                error_log("Session restored for user: " . $user['full_name']);
            }
        }
    }
    
    // If still not logged in, redirect to login with message
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Your session expired. Please login to complete your payment.";
        header("Location: ../../auth/login.php");
        exit;
    }
}

// Now process the payment
if (isset($_POST['tran_id']) && isset($_POST['status'])) {
    $transaction_id = sanitize_input($_POST['tran_id']);
    $status = sanitize_input($_POST['status']);
    
    error_log("Processing payment - Transaction: $transaction_id, Status: $status, User: " . $_SESSION['user_id']);
    
    if ($status == 'VALID') {
        // Verify payment with SSLCommerz
        $ssl_credentials = get_ssl_credentials();
        
        if ($ssl_credentials && isset($_POST['val_id'])) {
            $requested_url = SSL_VALIDATION_URL . "?val_id=" . $_POST['val_id'] . "&store_id=" . $ssl_credentials['store_id'] . "&store_passwd=" . $ssl_credentials['store_password'] . "&v=1&format=json";
            
            $handle = curl_init();
            curl_setopt($handle, CURLOPT_URL, $requested_url);
            curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($handle, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($handle, CURLOPT_TIMEOUT, 30);
            
            $result = curl_exec($handle);
            $http_code = curl_getinfo($handle, CURLINFO_HTTP_CODE);
            
            if ($result === false) {
                $curl_error = curl_error($handle);
                curl_close($handle);
                error_log("SSLCommerz Validation cURL Error: " . $curl_error);
                $_SESSION['error'] = "Payment verification failed! Please contact support.";
                header("Location: ../../dashboard/user_dashboard.php");
                exit;
            }
            
            curl_close($handle);
            
            if ($http_code == 200) {
                $decoded_response = json_decode($result, true);
                
                if (isset($decoded_response['status']) && $decoded_response['status'] == 'VALID' && $decoded_response['tran_id'] == $transaction_id) {
                    // Payment is valid
                    $update_query = "UPDATE transactions SET 
                                    status = 'completed',
                                    payment_method = ?,
                                    bank_tran_id = ?,
                                    card_issuer = ?,
                                    card_brand = ?,
                                    card_issuer_country = ?,
                                    card_issuer_country_code = ?
                                    WHERE transaction_id = ?";
                    $update_stmt = $db->prepare($update_query);
                    $update_stmt->execute([
                        $decoded_response['card_type'] ?? 'Unknown',
                        $decoded_response['bank_tran_id'] ?? '',
                        $decoded_response['card_issuer'] ?? '',
                        $decoded_response['card_brand'] ?? '',
                        $decoded_response['card_issuer_country'] ?? '',
                        $decoded_response['card_issuer_country_code'] ?? '',
                        $transaction_id
                    ]);
                    
                    // Get transaction details to show success message
                    $transaction_query = "SELECT t.*, p.name as package_name 
                                         FROM transactions t 
                                         LEFT JOIN packages p ON t.package_id = p.id 
                                         WHERE t.transaction_id = ?";
                    $transaction_stmt = $db->prepare($transaction_query);
                    $transaction_stmt->execute([$transaction_id]);
                    $transaction = $transaction_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    $_SESSION['success'] = "Payment completed successfully! You have paid ৳" . number_format($transaction['amount'], 2) . " for " . ($transaction['package_name'] ?? 'your package') . ". You can now submit your resume.";
                    
                    error_log("Payment Successful - Transaction ID: " . $transaction_id . " - Amount: " . $decoded_response['amount']);
                    
                } else {
                    // Payment verification failed
                    $update_query = "UPDATE transactions SET status = 'failed' WHERE transaction_id = ?";
                    $update_stmt = $db->prepare($update_query);
                    $update_stmt->execute([$transaction_id]);
                    
                    $_SESSION['error'] = "Payment verification failed! Please contact support.";
                    error_log("Payment Verification Failed: " . $result);
                }
            } else {
                $_SESSION['error'] = "Payment verification failed! HTTP Error: " . $http_code;
                error_log("SSLCommerz Validation HTTP Error: " . $http_code);
            }
        } else {
            // For test mode or when validation is not available
            $update_query = "UPDATE transactions SET status = 'completed' WHERE transaction_id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$transaction_id]);
            
            $_SESSION['success'] = "Payment completed successfully! You can now submit your resume.";
        }
    } else {
        // Payment failed
        $update_query = "UPDATE transactions SET status = 'failed' WHERE transaction_id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$transaction_id]);
        
        $_SESSION['error'] = "Payment failed! Status: " . $status;
    }
} else {
    $_SESSION['error'] = "Invalid payment response received!";
}

// Always redirect to user dashboard after payment
error_log("Redirecting to dashboard for user: " . $_SESSION['user_id']);
header("Location: ../../dashboard/user_dashboard.php");
exit;
?>