<?php
include '../../config/config.php';

if (isset($_POST['tran_id'])) {
    $transaction_id = sanitize_input($_POST['tran_id']);
    
    // Update transaction status to cancelled
    $update_query = "UPDATE transactions SET status = 'cancelled' WHERE transaction_id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$transaction_id]);
}

$_SESSION['warning'] = "Payment was cancelled. You can try again anytime.";
header("Location: ../../dashboard/packages.php");
exit;
?>