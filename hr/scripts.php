<?php
include '../config/config.php';
check_role(['hr', 'admin']);

// Get approved resumes that need scripts
$resumes_query = "SELECT r.*, u.full_name, u.phone 
                 FROM resume_data r 
                 JOIN users u ON r.user_id = u.id 
                 WHERE r.status = 'approved' 
                 ORDER BY r.updated_at DESC";
$resumes_stmt = $db->prepare($resumes_query);
$resumes_stmt->execute();
$resumes = $resumes_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle script delivery
if ($_POST && isset($_POST['action'])) {
    $action = sanitize_input($_POST['action']);
    
    if ($action == 'deliver_script') {
        $resume_id = sanitize_input($_POST['resume_id']);
        $user_id = sanitize_input($_POST['user_id']);
        $script_title = sanitize_input($_POST['script_title']);
        $script_content = sanitize_input($_POST['script_content']);
        $script_notes = sanitize_input($_POST['script_notes']);
        
        // Create script record
        $script_query = "INSERT INTO video_scripts 
                        (resume_id, user_id, script_title, script_content, script_notes, status, created_by) 
                        VALUES (?, ?, ?, ?, ?, 'delivered', ?)";
        $script_stmt = $db->prepare($script_query);
        $script_stmt->execute([$resume_id, $user_id, $script_title, $script_content, $script_notes, $_SESSION['user_id']]);
        
        // Update resume script status
        $update_query = "UPDATE resume_data SET script_status = 'delivered', script_delivered_at = NOW() WHERE id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$resume_id]);
        
        $_SESSION['success'] = "Video script delivered successfully!";
        header("Location: scripts.php");
        exit;
        
    } elseif ($action == 'update_script') {
        $script_id = sanitize_input($_POST['script_id']);
        $script_title = sanitize_input($_POST['script_title']);
        $script_content = sanitize_input($_POST['script_content']);
        $script_notes = sanitize_input($_POST['script_notes']);
        
        $update_query = "UPDATE video_scripts SET script_title = ?, script_content = ?, script_notes = ?, status = 'revised' WHERE id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$script_title, $script_content, $script_notes, $script_id]);
        
        $_SESSION['success'] = "Script updated successfully!";
        header("Location: scripts.php");
        exit;
    }
}

// Get delivered scripts
$scripts_query = "SELECT vs.*, u.full_name, r.objective 
                 FROM video_scripts vs 
                 JOIN users u ON vs.user_id = u.id 
                 JOIN resume_data r ON vs.resume_id = r.id 
                 ORDER BY vs.created_at DESC";
$scripts_stmt = $db->prepare($scripts_query);
$scripts_stmt->execute();
$delivered_scripts = $scripts_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Video Script Management - Studio89</title>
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
                    <h2>Video Script Management</h2>
                    <span class="badge bg-light text-dark">HR Manager</span>
                </div>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <!-- Approved Resumes Needing Scripts -->
                <div class="stat-card mb-4">
                    <h4><i class="fas fa-file-alt me-2"></i>Approved Resumes Needing Scripts (<?php echo count($resumes); ?>)</h4>
                    
                    <?php if(empty($resumes)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <p class="text-silver">All approved resumes have scripts delivered.</p>
                        </div>
                    <?php else: ?>
                        <div class="row mt-3">
                            <?php foreach($resumes as $resume): ?>
                            <div class="col-md-6 mb-4">
                                <div class="card-custom p-3">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <h5><?php echo $resume['full_name']; ?></h5>
                                        <span class="badge bg-warning">Needs Script</span>
                                    </div>
                                    
                                    <p class="mb-2"><strong>Phone:</strong> <?php echo $resume['phone']; ?></p>
                                    
                                    <div class="mb-3">
                                        <strong>Career Objective:</strong>
                                        <p class="mb-0 small"><?php echo substr($resume['objective'], 0, 150); ?>...</p>
                                    </div>
                                    
                                    <button class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#scriptModal<?php echo $resume['id']; ?>">
                                        <i class="fas fa-paper-plane me-2"></i>Deliver Script
                                    </button>
                                </div>
                            </div>

                            <!-- Script Delivery Modal -->
                            <div class="modal fade" id="scriptModal<?php echo $resume['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content bg-dark text-light">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Deliver Video Script</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <input type="hidden" name="action" value="deliver_script">
                                            <input type="hidden" name="resume_id" value="<?php echo $resume['id']; ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $resume['user_id']; ?>">
                                            
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Candidate</label>
                                                    <input type="text" class="form-control" value="<?php echo $resume['full_name']; ?>" readonly>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label class="form-label">Script Title *</label>
                                                    <input type="text" class="form-control" name="script_title" 
                                                           value="Professional Video Resume Script for <?php echo $resume['full_name']; ?>" required>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label class="form-label">Script Content *</label>
                                                    <textarea class="form-control" name="script_content" rows="12" required 
                                                              placeholder="Write the complete video script here..."></textarea>
                                                    <div class="form-text text-silver">
                                                        Include introduction, key points, and conclusion. Use bullet points or paragraphs.
                                                    </div>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label class="form-label">HR Notes & Instructions</label>
                                                    <textarea class="form-control" name="script_notes" rows="3" 
                                                              placeholder="Add any special instructions, delivery notes, or tips for the candidate..."></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-success">Deliver Script</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Delivered Scripts -->
                <div class="stat-card">
                    <h4><i class="fas fa-history me-2"></i>Delivered Scripts (<?php echo count($delivered_scripts); ?>)</h4>
                    
                    <?php if(empty($delivered_scripts)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-silver mb-3"></i>
                            <p class="text-silver">No scripts delivered yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive mt-3">
                            <table class="table table-dark table-hover">
                                <thead>
                                    <tr>
                                        <th>Candidate</th>
                                        <th>Script Title</th>
                                        <th>Delivery Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($delivered_scripts as $script): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $script['full_name']; ?></strong>
                                        </td>
                                        <td><?php echo $script['script_title']; ?></td>
                                        <td>
                                            <small><?php echo format_date($script['delivery_date']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $script['status'] == 'delivered' ? 'success' : 'info'; ?>">
                                                <?php echo ucfirst($script['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#viewScriptModal<?php echo $script['id']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editScriptModal<?php echo $script['id']; ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- View Script Modal -->
                                    <div class="modal fade" id="viewScriptModal<?php echo $script['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content bg-dark text-light">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">View Script - <?php echo $script['full_name']; ?></h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <h6><?php echo $script['script_title']; ?></h6>
                                                    <div class="bg-dark p-3 rounded mb-3">
                                                        <pre style="color: #ffffff; white-space: pre-wrap; font-family: inherit;"><?php echo $script['script_content']; ?></pre>
                                                    </div>
                                                    <?php if($script['script_notes']): ?>
                                                        <div class="alert alert-info">
                                                            <strong>HR Notes:</strong><br>
                                                            <?php echo $script['script_notes']; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <p class="text-silver">
                                                        <small>Delivered: <?php echo format_date($script['delivery_date']); ?></small>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Edit Script Modal -->
                                    <div class="modal fade" id="editScriptModal<?php echo $script['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content bg-dark text-light">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Script</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <input type="hidden" name="action" value="update_script">
                                                    <input type="hidden" name="script_id" value="<?php echo $script['id']; ?>">
                                                    
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label class="form-label">Script Title</label>
                                                            <input type="text" class="form-control" name="script_title" value="<?php echo $script['script_title']; ?>" required>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">Script Content</label>
                                                            <textarea class="form-control" name="script_content" rows="12" required><?php echo $script['script_content']; ?></textarea>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">HR Notes</label>
                                                            <textarea class="form-control" name="script_notes" rows="3"><?php echo $script['script_notes']; ?></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-success">Update Script</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>