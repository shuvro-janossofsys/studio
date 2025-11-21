<?php
include '../../config/config.php';

if (isset($_POST['tran_id'])) {
    $transaction_id = sanitize_input($_POST['tran_id']);
    $error_message = sanitize_input($_POST['error'] ?? 'Payment failed');
    
    // Update transaction status to failed
    $update_query = "UPDATE transactions SET status = 'failed', payment_method = ? WHERE transaction_id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$error_message, $transaction_id]);
    
    $_SESSION['error'] = "Payment failed! Reason: " . $error_message;
    
    // Log failed payment
    error_log("Payment Failed - Transaction ID: " . $transaction_id . " - Error: " . $error_message);
} else {
    $_SESSION['error'] = "Payment failed! Invalid transaction.";
}

header("Location: ../../dashboard/packages.php");
exit;
?>