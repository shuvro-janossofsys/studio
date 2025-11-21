<?php
include '../config/config.php';
check_role(['user']);

$user_id = $_SESSION['user_id'];

// Get user's videos
$videos_query = "SELECT v.*, a.appointment_date, a.room 
                FROM videos v 
                LEFT JOIN appointments a ON v.appointment_id = a.id 
                WHERE v.user_id = ? 
                ORDER BY v.created_at DESC";
$videos_stmt = $db->prepare($videos_query);
$videos_stmt->execute([$user_id]);
$videos = $videos_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Videos - Studio89</title>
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
                <h2 class="mb-4">My Videos</h2>

                <?php if(empty($videos)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-video-slash fa-4x text-silver mb-3"></i>
                        <h4 class="text-silver">No Videos Yet</h4>
                        <p class="text-silver mb-4">Your completed videos will appear here once they're ready.</p>
                        <a href="packages.php" class="btn btn-light me-2">Get Started</a>
                        <a href="appointments.php" class="btn btn-outline-light">Book Appointment</a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach($videos as $video): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card-custom h-100">
                                    <div class="card-body d-flex flex-column">
                                        <div class="text-center mb-3">
                                            <i class="fas fa-video fa-3x text-silver"></i>
                                        </div>
                                        
                                        <h5 class="card-title">Video Resume</h5>
                                        
                                        <?php if($video['appointment_date']): ?>
                                            <p class="card-text">
                                                <small class="text-silver">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo format_date($video['appointment_date']); ?>
                                                </small>
                                                <br>
                                                <small class="text-silver">
                                                    <i class="fas fa-door-open me-1"></i>
                                                    <?php echo $video['room']; ?>
                                                </small>
                                            </p>
                                        <?php endif; ?>
                                        
                                        <div class="mt-auto">
                                            <div class="mb-3">
                                                <span class="badge bg-<?php 
                                                    echo $video['status'] == 'delivered' ? 'success' : 
                                                         ($video['status'] == 'completed' ? 'info' : 
                                                                                                         ($video['status'] == 'processing' ? 'warning' : 'secondary')); 
                                                ?> text-capitalize">
                                                    <?php echo $video['status']; ?>
                                                </span>
                                            </div>
                                            
                                            <div class="btn-group w-100">
                                                <?php if($video['drive_link']): ?>
                                                    <a href="<?php echo $video['drive_link']; ?>" 
                                                       class="btn btn-success" target="_blank">
                                                        <i class="fas fa-download me-1"></i>Download
                                                    </a>
                                                <?php elseif($video['video_path']): ?>
                                                    <a href="../<?php echo $video['video_path']; ?>" 
                                                       class="btn btn-primary" target="_blank">
                                                        <i class="fas fa-play me-1"></i>View
                                                    </a>
                                                <?php else: ?>
                                                    <button class="btn btn-secondary" disabled>
                                                        <i class="fas fa-clock me-1"></i>Processing
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <?php if($video['drive_link']): ?>
                                                <small class="text-silver mt-2 d-block">
                                                    <i class="fas fa-info-circle me-1"></i>
                                                    Click download to get your video from Google Drive
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
                        