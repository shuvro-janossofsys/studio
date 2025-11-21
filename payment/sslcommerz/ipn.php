<?php
include '../../config/config.php';

// Log IPN request for debugging
error_log("SSLCommerz IPN Received: " . json_encode($_POST));

if ($_POST) {
    $transaction_id = sanitize_input($_POST['tran_id']);
    $status = sanitize_input($_POST['status']);
    $val_id = sanitize_input($_POST['val_id']);
    
    // Verify IPN request
    $ssl_credentials = get_ssl_credentials();
    $requested_url = SSL_VALIDATION_URL . "?val_id=" . $val_id . "&store_id=" . $ssl_credentials['store_id'] . "&store_passwd=" . $ssl_credentials['store_password'] . "&v=1&format=json";
    
    $handle = curl_init();
    curl_setopt($handle, CURLOPT_URL, $requested_url);
    curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($handle, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($handle, CURLOPT_TIMEOUT, 30);
    
    $result = curl_exec($handle);
    
    if ($result === false) {
        error_log("IPN Validation cURL Error: " . curl_error($handle));
        curl_close($handle);
        exit;
    }
    
    curl_close($handle);
    
    $decoded_response = json_decode($result, true);
    
    if (isset($decoded_response['status']) && $decoded_response['status'] == 'VALID' && $decoded_response['tran_id'] == $transaction_id) {
        // Update transaction status based on IPN
        if ($status == 'VALID' || $status == 'VALIDATED') {
            $update_query = "UPDATE transactions SET 
                            status = 'completed',
                            payment_method = ?,
                            bank_tran_id = ?
                            WHERE transaction_id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([
                $decoded_response['card_type'] ?? 'Unknown',
                $decoded_response['bank_tran_id'] ?? '',
                $transaction_id
            ]);
            
            error_log("IPN: Payment completed for transaction: " . $transaction_id);
        }
    } else {
        error_log("IPN Validation Failed for transaction: " . $transaction_id);
    }
}

// Always return success to SSLCommerz
echo "OK";
exit;
?>