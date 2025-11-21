<?php
include '../../config/config.php';
check_role(['user', 'admin']);

if (isset($_GET['transaction_id'])) {
    $transaction_id = sanitize_input($_GET['transaction_id']);
    
    // Get transaction details
    $query = "SELECT * FROM transactions WHERE transaction_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$transaction_id]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($transaction) {
        echo json_encode([
            'status' => 'success',
            'transaction' => $transaction
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Transaction not found'
        ]);
    }
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'No transaction ID provided'
    ]);
}
exit;
?>