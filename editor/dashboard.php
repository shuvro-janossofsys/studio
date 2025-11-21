<?php
include '../config/config.php';
check_role(['editor', 'admin']);

// Get videos for processing
$videos_query = "SELECT v.*, u.full_name, r.objective, a.appointment_date, a.room 
                FROM videos v 
                JOIN users u ON v.user_id = u.id 
                LEFT JOIN resume_data r ON v.resume_id = r.id 
                LEFT JOIN appointments a ON v.appointment_id = a.id 
                WHERE v.status IN ('uploaded', 'processing')
                ORDER BY v.created_at DESC";
$videos_stmt = $db->prepare($videos_query);
$videos_stmt->execute();
$pending_videos = $videos_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get completed videos count
$completed_query = "SELECT COUNT(*) as count FROM videos WHERE status = 'completed'";
$completed_stmt = $db->prepare($completed_query);
$completed_stmt->execute();
$completed_count = $completed_stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Handle video status update
if ($_POST && isset($_POST['action'])) {
    $video_id = sanitize_input($_POST['video_id']);
    $action = sanitize_input($_POST['action']);
    $drive_link = sanitize_input($_POST['drive_link'] ?? '');
    
    if ($action == 'deliver' && empty($drive_link)) {
        $_SESSION['error'] = "Google Drive link is required for delivery.";
    } else {
        $status = ($action == 'start') ? 'processing' : (($action == 'deliver') ? 'delivered' : 'completed');
        
        $update_query = "UPDATE videos SET status = ?, drive_link = ? WHERE id = ?";
        $update_stmt = $db->prepare($update_query);
        
        if ($update_stmt->execute([$status, $drive_link, $video_id])) {
            $_SESSION['success'] = "Video status updated successfully!";
        } else {
            $_SESSION['error'] = "Failed to update video status.";
        }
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
    <title>Video Editor Dashboard - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2">
                <?php include '../includes/sidebar_editor.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Video Editor Dashboard</h2>
                    <span class="badge bg-light text-dark">Video Editor</span>
                </div>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stat-card text-center">
                            <div class="stat-icon text-warning">
                                <i class="fas fa-video"></i>
                            </div>
                            <div class="stat-number"><?php echo count($pending_videos); ?></div>
                            <div class="text-silver">Pending Videos</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card text-center">
                            <div class="stat-icon text-success">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-number"><?php echo $completed_count; ?></div>
                            <div class="text-silver">Completed Videos</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card text-center">
                            <div class="stat-icon text-info">
                                <i class="fas fa-upload"></i>
                            </div>
                            <a href="upload.php" class="btn btn-light w-100 mt-2">
                                <i class="fas fa-plus me-2"></i>Upload Video
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Video Processing Section -->
                <div class="stat-card">
                    <h4><i class="fas fa-tasks me-2"></i>Video Processing Queue</h4>
                    
                    <?php if(empty($pending_videos)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <p class="text-silver">No videos pending processing.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive mt-4">
                            <table class="table table-dark table-hover">
                                <thead>
                                    <tr>
                                        <th>Client</th>
                                        <th>Appointment</th>
                                        <th>Objective</th>
                                        <th>Status</th>
                                        <th>Uploaded</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($pending_videos as $video): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $video['full_name']; ?></strong>
                                        </td>
                                        <td>
                                            <?php if($video['appointment_date']): ?>
                                                <?php echo format_date($video['appointment_date']); ?><br>
                                                <small class="text-silver"><?php echo $video['room']; ?></small>
                                            <?php else: ?>
                                                <span class="text-silver">No appointment</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?php echo substr($video['objective'] ?? 'No objective', 0, 50); ?>...</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $video['status'] == 'uploaded' ? 'warning' : 'info'; 
                                            ?>">
                                                <?php echo ucfirst($video['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small><?php echo format_date($video['created_at']); ?></small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <?php if($video['status'] == 'uploaded'): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                                        <button type="submit" name="action" value="start" class="btn btn-primary">
                                                            <i class="fas fa-play me-1"></i>Start
                                                        </button>
                                                    </form>
                                                <?php elseif($video['status'] == 'processing'): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                                        <button type="submit" name="action" value="complete" class="btn btn-success">
                                                            <i class="fas fa-check me-1"></i>Complete
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <?php if($video['status'] == 'completed'): ?>
                                                    <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#deliverModal<?php echo $video['id']; ?>">
                                                        <i class="fas fa-paper-plane me-1"></i>Deliver
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <?php if($video['video_path']): ?>
                                                    <a href="../<?php echo $video['video_path']; ?>" class="btn btn-secondary" target="_blank">
                                                        <i class="fas fa-eye me-1"></i>View
                                                    </a>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Deliver Modal -->
                                            <?php if($video['status'] == 'completed'): ?>
                                            <div class="modal fade" id="deliverModal<?php echo $video['id']; ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content bg-dark text-light">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Deliver Video</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <form method="POST">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Google Drive Link *</label>
                                                                    <input type="url" class="form-control" name="drive_link" 
                                                                           placeholder="https://drive.google.com/file/d/..." required>
                                                                </div>
                                                                <small class="text-silver">Make sure the video is uploaded to Google Drive and sharing is enabled.</small>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" name="action" value="deliver" class="btn btn-success">Deliver Video</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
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