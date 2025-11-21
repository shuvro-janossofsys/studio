<?php
include '../config/config.php';
check_role(['admin']);

// Get existing CMS content
$sections_query = "SELECT * FROM cms_content ORDER BY section";
$sections_stmt = $db->prepare($sections_query);
$sections_stmt->execute();
$sections = $sections_stmt->fetchAll(PDO::FETCH_ASSOC);

// Group sections by type
$cms_data = [];
foreach ($sections as $section) {
    $cms_data[$section['section']] = $section;
}

// Handle CMS updates
if ($_POST) {
    foreach ($_POST['sections'] as $section => $data) {
        $title = sanitize_input($data['title']);
        $content = sanitize_input($data['content']);
        
        if (isset($cms_data[$section])) {
            // Update existing section
            $update_query = "UPDATE cms_content SET title = ?, content = ? WHERE section = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$title, $content, $section]);
        } else {
            // Insert new section
            $insert_query = "INSERT INTO cms_content (section, title, content) VALUES (?, ?, ?)";
            $insert_stmt = $db->prepare($insert_query);
            $insert_stmt->execute([$section, $title, $content]);
        }
    }
    
    // Handle file uploads
    foreach ($_FILES['sections']['tmp_name'] as $section => $file_data) {
        if (!empty($file_data['image'])) {
            $image_file = $_FILES['sections']['tmp_name'][$section]['image'];
            $image_name = $_FILES['sections']['name'][$section]['image'];
            
            if ($image_file && is_uploaded_file($image_file)) {
                $target_dir = "../assets/images/cms/";
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }
                
                $file_extension = pathinfo($image_name, PATHINFO_EXTENSION);
                $new_filename = $section . '_' . time() . '.' . $file_extension;
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($image_file, $target_file)) {
                    $update_query = "UPDATE cms_content SET image_path = ? WHERE section = ?";
                    $update_stmt = $db->prepare($update_query);
                    $update_stmt->execute(["assets/images/cms/" . $new_filename, $section]);
                }
            }
        }
    }
    
    $_SESSION['success'] = "CMS content updated successfully!";
    header("Location: cms.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CMS Management - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.tiny.cloud/1/your-tinymce-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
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
                    <h2>CMS Management</h2>
                    <span class="badge bg-light text-dark">Content Management</span>
                </div>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <!-- Hero Section -->
                    <div class="stat-card mb-4">
                        <h4><i class="fas fa-home me-2"></i>Hero Section</h4>
                        <div class="row mt-3">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hero Title</label>
                                <input type="text" class="form-control" name="sections[hero][title]" 
                                       value="<?php echo $cms_data['hero']['title'] ?? 'Create Your Professional Video Resume'; ?>" 
                                       placeholder="Main headline text">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hero Image</label>
                                <input type="file" class="form-control" name="sections[hero][image]" accept="image/*">
                                <?php if(isset($cms_data['hero']['image_path'])): ?>
                                    <small class="text-silver">Current: <?php echo basename($cms_data['hero']['image_path']); ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Hero Description</label>
                                <textarea class="form-control" name="sections[hero][content]" rows="3" 
                                          placeholder="Hero section description"><?php echo $cms_data['hero']['content'] ?? 'Stand out from the crowd with HR-validated scripts, professional video production, and career-boosting video resumes.'; ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- About Section -->
                    <div class="stat-card mb-4">
                        <h4><i class="fas fa-info-circle me-2"></i>About Us Section</h4>
                        <div class="row mt-3">
                            <div class="col-12 mb-3">
                                <label class="form-label">About Title</label>
                                <input type="text" class="form-control" name="sections[about][title]" 
                                       value="<?php echo $cms_data['about']['title'] ?? 'About Studio89'; ?>">
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">About Content</label>
                                <textarea class="form-control tinymce" name="sections[about][content]" rows="6"><?php echo $cms_data['about']['content'] ?? 'Studio89 is a pioneering platform dedicated to revolutionizing the job application process through professional video resumes. We combine HR expertise with professional video production to create compelling video resumes that showcase your unique personality and skills.'; ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Mission & Vision -->
                    <div class="stat-card mb-4">
                        <h4><i class="fas fa-bullseye me-2"></i>Mission & Vision</h4>
                        <div class="row mt-3">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mission Title</label>
                                <input type="text" class="form-control" name="sections[mission][title]" 
                                       value="<?php echo $cms_data['mission']['title'] ?? 'Our Mission'; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Vision Title</label>
                                <input type="text" class="form-control" name="sections[vision][title]" 
                                       value="<?php echo $cms_data['vision']['title'] ?? 'Our Vision'; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mission Content</label>
                                <textarea class="form-control" name="sections[mission][content]" rows="4"><?php echo $cms_data['mission']['content'] ?? 'To democratize access to professional video resume creation, making it easy for job seekers to showcase their talents and personality to potential employers.'; ?></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Vision Content</label>
                                <textarea class="form-control" name="sections[vision][content]" rows="4"><?php echo $cms_data['vision']['content'] ?? 'To become the global standard for video resume creation, bridging the gap between traditional resumes and modern digital recruitment practices.'; ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Information -->
                    <div class="stat-card mb-4">
                        <h4><i class="fas fa-address-book me-2"></i>Contact Information</h4>
                        <div class="row mt-3">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="text" class="form-control" name="sections[contact_phone][title]" 
                                       value="<?php echo $cms_data['contact_phone']['title'] ?? '+1 234 567 890'; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="text" class="form-control" name="sections[contact_email][title]" 
                                       value="<?php echo $cms_data['contact_email']['title'] ?? 'info@studio89.com'; ?>">
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Address</label>
                                <textarea class="form-control" name="sections[contact_address][content]" rows="2"><?php echo $cms_data['contact_address']['content'] ?? '123 Business Street, Suite 100<br>City, State 12345'; ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-save me-2"></i>Save All Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    tinymce.init({
        selector: '.tinymce',
        height: 300,
        menubar: false,
        plugins: [
            'advlist autolink lists link image charmap print preview anchor',
            'searchreplace visualblocks code fullscreen',
            'insertdatetime media table paste code help wordcount'
        ],
        toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help',
        content_style: 'body { font-family: "Poppins", sans-serif; font-size: 14px; background: #1a1a1a; color: #ffffff; }'
    });
    </script>
</body>
</html>