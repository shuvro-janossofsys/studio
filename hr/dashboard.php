<?php
include '../config/config.php';
check_role(['hr', 'admin']);

// Get resumes for review
$resumes_query = "SELECT r.*, u.phone, u.email 
                 FROM resume_data r 
                 JOIN users u ON r.user_id = u.id 
                 WHERE r.status = 'submitted'
                 ORDER BY r.created_at DESC";
$resumes_stmt = $db->prepare($resumes_query);
$resumes_stmt->execute();
$pending_resumes = $resumes_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle resume approval/rejection
if ($_POST && isset($_POST['action'])) {
    $resume_id = sanitize_input($_POST['resume_id']);
    $action = sanitize_input($_POST['action']);
    $notes = sanitize_input($_POST['notes'] ?? '');
    
    $update_query = "UPDATE resume_data SET status = ?, hr_notes = ? WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    
    if ($update_stmt->execute([$action, $notes, $resume_id])) {
        $_SESSION['success'] = "Resume " . $action . "ed successfully!";
    } else {
        $_SESSION['error'] = "Failed to update resume status.";
    }
    
    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Dashboard - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2">
                <?php include '../includes/sidebar_hr.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>HR Dashboard</h2>
                    <span class="badge bg-light text-dark">HR Manager</span>
                </div>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <!-- Resume Review Section -->
                <div class="stat-card">
                    <h4><i class="fas fa-file-alt me-2"></i>Resumes for Review (<?php echo count($pending_resumes); ?>)</h4>
                    
                    <?php if(empty($pending_resumes)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <p class="text-silver">No resumes pending review.</p>
                        </div>
                    <?php else: ?>
                        <div class="row mt-4">
                            <?php foreach($pending_resumes as $resume): 
                                $education = json_decode($resume['education'], true);
                                $experience = json_decode($resume['experience'], true);
                                $skills = json_decode($resume['skills'], true);
                            ?>
                            <div class="col-md-6 mb-4">
                                <div class="card-custom p-3">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <h5><?php echo $resume['full_name']; ?></h5>
                                        <small class="text-silver"><?php echo format_date($resume['created_at']); ?></small>
                                    </div>
                                    
                                    <p><strong>Contact:</strong> <?php echo $resume['phone']; ?> | <?php echo $resume['email']; ?></p>
                                    
                                    <div class="mb-3">
                                        <strong>Objective:</strong>
                                        <p class="mb-0"><?php echo $resume['objective']; ?></p>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Education:</strong>
                                        <ul class="mb-0">
                                            <?php foreach($education as $edu): ?>
                                                <li><?php echo $edu['degree'] . ' - ' . $edu['institution'] . ' (' . $edu['year'] . ')'; ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Experience:</strong>
                                        <ul class="mb-0">
                                            <?php foreach($experience as $exp): ?>
                                                <li><?php echo $exp['position'] . ' at ' . $exp['company'] . ' (' . $exp['duration'] . ')'; ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Skills:</strong>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach($skills as $skill): ?>
                                                <span class="badge bg-secondary"><?php echo $skill; ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Action Buttons -->
                                    <form method="POST" class="mt-3">
                                        <input type="hidden" name="resume_id" value="<?php echo $resume['id']; ?>">
                                        <div class="mb-3">
                                            <label class="form-label">HR Notes:</label>
                                            <textarea class="form-control" name="notes" rows="2" placeholder="Add notes for the candidate..."></textarea>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <button type="submit" name="action" value="approved" class="btn btn-success flex-fill">
                                                <i class="fas fa-check me-1"></i>Approve
                                            </button>
                                            <button type="submit" name="action" value="rejected" class="btn btn-danger flex-fill">
                                                <i class="fas fa-times me-1"></i>Reject
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>