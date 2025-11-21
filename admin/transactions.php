<?php
include '../config/config.php';
check_role(['admin']);

// Get all transactions with user info
$transactions_query = "SELECT t.*, u.full_name, u.phone, p.name as package_name 
                      FROM transactions t 
                      JOIN users u ON t.user_id = u.id 
                      LEFT JOIN packages p ON t.package_id = p.id 
                      ORDER BY t.created_at DESC";
$transactions_stmt = $db->prepare($transactions_query);
$transactions_stmt->execute();
$transactions = $transactions_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_revenue = 0;
$completed_count = 0;
foreach ($transactions as $transaction) {
    if ($transaction['status'] == 'completed') {
        $total_revenue += $transaction['amount'];
        $completed_count++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Management - Studio89</title>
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
                    <h2>Transaction Management</h2>
                    <div>
                        <span class="badge bg-success me-2">Revenue: ৳<?php echo number_format($total_revenue, 2); ?></span>
                        <span class="badge bg-info">Completed: <?php echo $completed_count; ?></span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="table-responsive">
                        <table class="table table-dark table-hover">
                            <thead>
                                <tr>
                                    <th>Transaction ID</th>
                                    <th>User</th>
                                    <th>Package</th>
                                    <th>Amount</th>
                                    <th>Payment Method</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($transactions as $transaction): ?>
                                <tr>
                                    <td>
                                        <code><?php echo $transaction['transaction_id']; ?></code>
                                    </td>
                                    <td>
                                        <strong><?php echo $transaction['full_name']; ?></strong>
                                        <br><small class="text-silver"><?php echo $transaction['phone']; ?></small>
                                    </td>
                                    <td><?php echo $transaction['package_name'] ?: 'N/A'; ?></td>
                                    <td>
                                        <strong>৳<?php echo number_format($transaction['amount'], 2); ?></strong>
                                    </td>
                                    <td><?php echo $transaction['payment_method'] ?: 'N/A'; ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $transaction['status'] == 'completed' ? 'success' : 
                                                 ($transaction['status'] == 'pending' ? 'warning' : 'danger'); 
                                        ?>">
                                            <?php echo ucfirst($transaction['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo format_date($transaction['created_at']); ?></small>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info" 
                                                onclick="viewTransaction(<?php echo htmlspecialchars(json_encode($transaction)); ?>)">
                                            <i class="fas fa-info-circle"></i>
                                        </button>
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

    <!-- Transaction Details Modal -->
    <div class="modal fade" id="transactionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-dark text-light">
                <div class="modal-header">
                    <h5 class="modal-title">Transaction Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="transactionDetails">
                    <!-- Details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    function viewTransaction(transaction) {
        const details = `
            <div class="row">
                <div class="col-md-6">
                    <strong>Transaction ID:</strong><br>
                    <code>${transaction.transaction_id}</code>
                </div>
                <div class="col-md-6">
                    <strong>User:</strong><br>
                    ${transaction.full_name} (${transaction.phone})
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-6">
                    <strong>Package:</strong><br>
                    ${transaction.package_name || 'N/A'}
                </div>
                <div class="col-md-6">
                    <strong>Amount:</strong><br>
                    ৳${parseFloat(transaction.amount).toFixed(2)}
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-6">
                    <strong>Payment Method:</strong><br>
                    ${transaction.payment_method || 'N/A'}
                </div>
                <div class="col-md-6">
                    <strong>Status:</strong><br>
                    <span class="badge bg-${transaction.status === 'completed' ? 'success' : 
                                          transaction.status === 'pending' ? 'warning' : 'danger'}">
                        ${transaction.status}
                    </span>
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-12">
                    <strong>Date:</strong><br>
                    ${new Date(transaction.created_at).toLocaleString()}
                </div>
            </div>
        `;
        
        $('#transactionDetails').html(details);
        $('#transactionModal').modal('show');
    }
    </script>
</body>
</html>