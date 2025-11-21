<?php
include '../config/config.php';
check_role(['user']);

$user_id = $_SESSION['user_id'];

// Get all user transactions
$transactions_query = "SELECT t.*, p.name as package_name 
                      FROM transactions t 
                      LEFT JOIN packages p ON t.package_id = p.id 
                      WHERE t.user_id = ? 
                      ORDER BY t.created_at DESC";
$transactions_stmt = $db->prepare($transactions_query);
$transactions_stmt->execute([$user_id]);
$transactions = $transactions_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_paid = 0;
$completed_count = 0;
foreach ($transactions as $transaction) {
    if ($transaction['status'] == 'completed') {
        $total_paid += $transaction['amount'];
        $completed_count++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Transactions - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3">
                <?php include '../includes/sidebar_user.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>My Payment History</h2>
                    <div>
                        <span class="badge bg-success me-2">Paid: ৳<?php echo number_format($total_paid, 2); ?></span>
                        <span class="badge bg-info">Transactions: <?php echo count($transactions); ?></span>
                    </div>
                </div>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <div class="stat-card">
                    <?php if(empty($transactions)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-receipt fa-4x text-silver mb-3"></i>
                            <h4 class="text-silver">No Transactions Yet</h4>
                            <p class="text-silver mb-4">You haven't made any payments yet.</p>
                            <a href="packages.php" class="btn btn-success btn-lg">
                                <i class="fas fa-credit-card me-2"></i>Make Your First Payment
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Package</th>
                                        <th>Transaction ID</th>
                                        <th>Amount</th>
                                        <th>Payment Method</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($transactions as $transaction): ?>
                                    <tr>
                                        <td>
                                            <small><?php echo format_date($transaction['created_at']); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo $transaction['package_name'] ?: 'Package'; ?></strong>
                                        </td>
                                        <td>
                                            <code><?php echo $transaction['transaction_id']; ?></code>
                                        </td>
                                        <td>
                                            <strong>৳<?php echo number_format($transaction['amount'], 2); ?></strong>
                                        </td>
                                        <td>
                                            <?php echo $transaction['payment_method'] ?: 'N/A'; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $transaction['status'] == 'completed' ? 'success' : 
                                                     ($transaction['status'] == 'pending' ? 'warning' : 'danger'); 
                                            ?>">
                                                <?php echo ucfirst($transaction['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Summary -->
                        <div class="row mt-4">
                            <div class="col-md-4">
                                <div class="card-custom text-center p-3">
                                    <h4 class="text-success">৳<?php echo number_format($total_paid, 2); ?></h4>
                                    <p class="text-silver mb-0">Total Paid</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card-custom text-center p-3">
                                    <h4 class="text-info"><?php echo $completed_count; ?></h4>
                                    <p class="text-silver mb-0">Successful Payments</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card-custom text-center p-3">
                                    <h4 class="text-warning"><?php echo count($transactions) - $completed_count; ?></h4>
                                    <p class="text-silver mb-0">Other Transactions</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>