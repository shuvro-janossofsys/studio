<?php
include '../config/config.php';
check_role(['user']);

$user_id = $_SESSION['user_id'];

// Handle new ticket submission
if ($_POST && isset($_POST['subject'])) {
    $subject = sanitize_input($_POST['subject']);
    $message = sanitize_input($_POST['message']);
    $priority = sanitize_input($_POST['priority']);
    
    $insert_query = "INSERT INTO support_tickets (user_id, subject, message, priority) 
                    VALUES (?, ?, ?, ?)";
    $insert_stmt = $db->prepare($insert_query);
    
    if ($insert_stmt->execute([$user_id, $subject, $message, $priority])) {
        $_SESSION['success'] = "Support ticket submitted successfully! We'll get back to you soon.";
    } else {
        $_SESSION['error'] = "Failed to submit support ticket. Please try again.";
    }
    
    header("Location: support.php");
    exit;
}

// Get user's tickets
$tickets_query = "SELECT * FROM support_tickets 
                 WHERE user_id = ? 
                 ORDER BY created_at DESC";
$tickets_stmt = $db->prepare($tickets_query);
$tickets_stmt->execute([$user_id]);
$tickets = $tickets_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .ticket-card {
            background: #1a1a1a;
            border: 1px solid #C0C0C0;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        .priority-high { border-left: 4px solid #dc3545; }
        .priority-medium { border-left: 4px solid #ffc107; }
        .priority-low { border-left: 4px solid #28a745; }
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
        }
    </style>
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
                <h2 class="mb-4">Customer Support</h2>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <!-- New Ticket Form -->
                <div class="stat-card mb-4">
                    <h4><i class="fas fa-plus-circle me-2"></i>Create New Support Ticket</h4>
                    <form method="POST" class="mt-3">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Subject *</label>
                                <input type="text" class="form-control" name="subject" placeholder="Brief description of your issue" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Priority *</label>
                                <select class="form-select" name="priority" required>
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message *</label>
                            <textarea class="form-control" name="message" rows="5" 
                                      placeholder="Please describe your issue in detail..." required></textarea>
                        </div>
                        <div class="text-end">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-paper-plane me-2"></i>Submit Ticket
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Existing Tickets -->
                <div class="stat-card">
                    <h4><i class="fas fa-history me-2"></i>My Support Tickets</h4>
                    
                    <?php if(empty($tickets)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-silver mb-3"></i>
                            <p class="text-silver">No support tickets yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="mt-3">
                            <?php foreach($tickets as $ticket): ?>
                                <div class="ticket-card priority-<?php echo $ticket['priority']; ?>">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="mb-0"><?php echo $ticket['subject']; ?></h5>
                                        <div>
                                            <span class="status-badge bg-<?php 
                                                echo $ticket['status'] == 'open' ? 'warning' : 
                                                     ($ticket['status'] == 'in_progress' ? 'info' : 
                                                     ($ticket['status'] == 'resolved' ? 'success' : 'secondary')); 
                                            ?> text-capitalize">
                                                <?php echo str_replace('_', ' ', $ticket['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <p class="mb-2"><?php echo $ticket['message']; ?></p>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <small class="text-silver">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo format_date($ticket['created_at']); ?>
                                            </small>
                                            <span class="mx-2 text-silver">•</span>
                                            <small class="text-silver text-capitalize">
                                                <i class="fas fa-flag me-1"></i>
                                                <?php echo $ticket['priority']; ?> priority
                                            </small>
                                        </div>
                                        <button class="btn btn-sm btn-outline-light" 
                                                onclick="alert('Support team will contact you soon regarding this ticket.')">
                                            <i class="fas fa-info-circle me-1"></i>Status
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>