<?php
include '../config/config.php';
check_role(['editor', 'admin']);

// Get users with approved resumes for dropdown
$users_query = "SELECT u.id, u.full_name, r.id as resume_id 
               FROM users u 
               JOIN resume_data r ON u.id = r.user_id 
               WHERE r.status = 'approved' 
               ORDER BY u.full_name";
$users_stmt = $db->prepare($users_query);
$users_stmt->execute();
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle video upload
if ($_POST && isset($_FILES['video_file'])) {
    $user_id = sanitize_input($_POST['user_id']);
    $resume_id = sanitize_input($_POST['resume_id']);
    
    // File upload handling
    $target_dir = "../uploads/videos/";
    $file_name = time() . "_" . basename($_FILES["video_file"]["name"]);
    $target_file = $target_dir . $file_name;
    $upload_ok = 1;
    $video_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Check if video file is a actual video
    $check = getimagesize($_FILES["video_file"]["tmp_name"]);
    if($check === false) {
        $_SESSION['error'] = "File is not a video.";
        $upload_ok = 0;
    }
    
    // Check file size (50MB max)
    if ($_FILES["video_file"]["size"] > 50000000) {
        $_SESSION['error'] = "Sorry, your file is too large. Max 50MB allowed.";
        $upload_ok = 0;
    }
    
    // Allow certain file formats
    $allowed_formats = ["mp4", "avi", "mov", "wmv", "flv", "webm"];
    if(!in_array($video_file_type, $allowed_formats)) {
        $_SESSION['error'] = "Sorry, only MP4, AVI, MOV, WMV, FLV & WEBM files are allowed.";
        $upload_ok = 0;
    }
    
    // Check if $upload_ok is set to 0 by an error
    if ($upload_ok == 0) {
        $_SESSION['error'] = "Sorry, your file was not uploaded.";
    } else {
        if (move_uploaded_file($_FILES["video_file"]["tmp_name"], $target_file)) {
            // Insert video record
            $insert_query = "INSERT INTO videos (user_id, resume_id, video_path, status) 
                            VALUES (?, ?, ?, 'uploaded')";
            $insert_stmt = $db->prepare($insert_query);
            
            if ($insert_stmt->execute([$user_id, $resume_id, "uploads/videos/" . $file_name])) {
                $_SESSION['success'] = "Video uploaded successfully!";
                header("Location: dashboard.php");
                exit;
            } else {
                $_SESSION['error'] = "Failed to save video record.";
            }
        } else {
            $_SESSION['error'] = "Sorry, there was an error uploading your file.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Video - Studio89</title>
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
                    <h2>Upload Video</h2>
                    <a href="dashboard.php" class="btn btn-outline-light">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <div class="stat-card">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Select Client *</label>
                                <select class="form-select" name="user_id" id="user_id" required>
                                    <option value="">Choose Client</option>
                                    <?php foreach($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>" data-resume="<?php echo $user['resume_id']; ?>">
                                            <?php echo $user['full_name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Resume ID</label>
                                <input type="text" class="form-control" id="resume_id_display" readonly>
                                <input type="hidden" name="resume_id" id="resume_id">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Video File *</label>
                            <input type="file" class="form-control" name="video_file" accept="video/*" required>
                            <div class="form-text text-silver">
                                Supported formats: MP4, AVI, MOV, WMV, FLV, WEBM (Max: 50MB)
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Video Preview</label>
                            <div id="video-preview" class="border rounded p-3 text-center" style="display: none;">
                                <video id="preview-player" controls width="100%" style="max-height: 300px;">
                                    Your browser does not support the video tag.
                                </video>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-upload me-2"></i>Upload Video
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
        // Update resume ID when user is selected
        $('#user_id').change(function() {
            const selectedOption = $(this).find('option:selected');
            const resumeId = selectedOption.data('resume');
            $('#resume_id').val(resumeId);
            $('#resume_id_display').val(resumeId);
        });

        // Video preview
        $('input[type="file"]').change(function(e) {
            const file = e.target.files[0];
            if (file) {
                const videoPreview = $('#video-preview');
                const videoPlayer = $('#preview-player');
                
                const videoURL = URL.createObjectURL(file);
                videoPlayer.attr('src', videoURL);
                videoPreview.show();
            }
        });
    });
    </script>
</body>
</html>