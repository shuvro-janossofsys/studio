<?php
include '../config/config.php';
check_role(['user']);

$user_id = $_SESSION['user_id'];

// Handle form submission
if ($_POST) {
    $resume_data = [
        'full_name' => sanitize_input($_POST['full_name']),
        'email' => sanitize_input($_POST['email']),
        'phone' => sanitize_input($_POST['phone']),
        'address' => sanitize_input($_POST['address']),
        'objective' => sanitize_input($_POST['objective']),
        'education' => json_encode($_POST['education']),
        'experience' => json_encode($_POST['experience']),
        'skills' => json_encode($_POST['skills'])
    ];

    // Check if resume exists
    $check_query = "SELECT id FROM resume_data WHERE user_id = ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([$user_id]);
    
    if ($check_stmt->rowCount() > 0) {
        // Update existing resume
        $query = "UPDATE resume_data SET 
                 full_name=?, email=?, phone=?, address=?, objective=?, 
                 education=?, experience=?, skills=?, status='submitted' 
                 WHERE user_id=?";
        $stmt = $db->prepare($query);
        $params = array_merge(array_values($resume_data), [$user_id]);
    } else {
        // Insert new resume
        $query = "INSERT INTO resume_data 
                 (user_id, full_name, email, phone, address, objective, education, experience, skills, status) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted')";
        $stmt = $db->prepare($query);
        $params = array_merge([$user_id], array_values($resume_data));
    }
    
    if ($stmt->execute($params)) {
        $_SESSION['success'] = "Resume submitted successfully!";
    } else {
        $_SESSION['error'] = "Error submitting resume. Please try again.";
    }
}

// Get existing resume data
$resume_query = "SELECT * FROM resume_data WHERE user_id = ?";
$resume_stmt = $db->prepare($resume_query);
$resume_stmt->execute([$user_id]);
$resume = $resume_stmt->fetch(PDO::FETCH_ASSOC);

if ($resume) {
    $education = json_decode($resume['education'], true) ?: [['institution' => '', 'degree' => '', 'year' => '']];
    $experience = json_decode($resume['experience'], true) ?: [['company' => '', 'position' => '', 'duration' => '']];
    $skills = json_decode($resume['skills'], true) ?: [''];
} else {
    $education = [['institution' => '', 'degree' => '', 'year' => '']];
    $experience = [['company' => '', 'position' => '', 'duration' => '']];
    $skills = [''];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Resume - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .resume-container {
            background: #000000;
            min-height: 100vh;
            color: #FFFFFF;
            padding: 2rem 0;
        }
        .form-section {
            background: #1a1a1a;
            border: 1px solid #C0C0C0;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .form-control, .form-select {
            background: #2a2a2a;
            border: 1px solid #C0C0C0;
            color: #FFFFFF;
        }
        .form-control:focus, .form-select:focus {
            background: #2a2a2a;
            border-color: #FFFFFF;
            color: #FFFFFF;
            box-shadow: 0 0 0 0.2rem rgba(192, 192, 192, 0.25);
        }
        .btn-add {
            background: transparent;
            border: 2px dashed #C0C0C0;
            color: #C0C0C0;
            width: 100%;
            padding: 1rem;
        }
        .btn-add:hover {
            background: #C0C0C0;
            color: #000000;
        }
    </style>
</head>
<body>
    <div class="resume-container">
        <div class="container">
            <div class="row">
                <!-- Sidebar -->
                <div class="col-lg-3">
                    <?php include '../includes/sidebar_user.php'; ?>
                </div>
                
                <!-- Main Content -->
                <div class="col-lg-9">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>My Resume</h2>
                        <?php if($resume): ?>
                            <span class="badge bg-<?php echo $resume['status'] == 'approved' ? 'success' : ($resume['status'] == 'rejected' ? 'danger' : 'warning'); ?>">
                                Status: <?php echo ucfirst($resume['status']); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if(isset($_SESSION['success'])): ?>
                        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                    <?php endif; ?>

                    <?php if(isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                    <?php endif; ?>

                    <?php if($resume && $resume['hr_notes']): ?>
                        <div class="alert alert-info">
                            <strong>HR Notes:</strong> <?php echo $resume['hr_notes']; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="resumeForm">
                        <!-- Personal Information -->
                        <div class="form-section">
                            <h4 class="mb-4"><i class="fas fa-user me-2"></i>Personal Information</h4>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" name="full_name" 
                                           value="<?php echo $resume['full_name'] ?? ''; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" class="form-control" name="email" 
                                           value="<?php echo $resume['email'] ?? ''; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone *</label>
                                    <input type="tel" class="form-control" name="phone" 
                                           value="<?php echo $resume['phone'] ?? ''; ?>" required>
                                </div>
                                <div class="col-12 mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea class="form-control" name="address" rows="3"><?php echo $resume['address'] ?? ''; ?></textarea>
                                </div>
                                <div class="col-12 mb-3">
                                    <label class="form-label">Career Objective *</label>
                                    <textarea class="form-control" name="objective" rows="4" required><?php echo $resume['objective'] ?? ''; ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Education -->
                        <div class="form-section">
                            <h4 class="mb-4"><i class="fas fa-graduation-cap me-2"></i>Education</h4>
                            <div id="education-section">
                                <?php foreach($education as $index => $edu): ?>
                                <div class="education-item border-bottom pb-3 mb-3">
                                    <div class="row">
                                        <div class="col-md-5 mb-3">
                                            <label class="form-label">Institution *</label>
                                            <input type="text" class="form-control" name="education[<?php echo $index; ?>][institution]" 
                                                   value="<?php echo $edu['institution']; ?>" required>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Degree *</label>
                                            <input type="text" class="form-control" name="education[<?php echo $index; ?>][degree]" 
                                                   value="<?php echo $edu['degree']; ?>" required>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">Year *</label>
                                            <input type="text" class="form-control" name="education[<?php echo $index; ?>][year]" 
                                                   value="<?php echo $edu['year']; ?>" required>
                                        </div>
                                    </div>
                                    <?php if($index > 0): ?>
                                    <button type="button" class="btn btn-danger btn-sm remove-education">Remove</button>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn-add" id="add-education">
                                <i class="fas fa-plus me-2"></i>Add Education
                            </button>
                        </div>

                        <!-- Experience -->
                        <div class="form-section">
                            <h4 class="mb-4"><i class="fas fa-briefcase me-2"></i>Work Experience</h4>
                            <div id="experience-section">
                                <?php foreach($experience as $index => $exp): ?>
                                <div class="experience-item border-bottom pb-3 mb-3">
                                    <div class="row">
                                        <div class="col-md-5 mb-3">
                                            <label class="form-label">Company *</label>
                                            <input type="text" class="form-control" name="experience[<?php echo $index; ?>][company]" 
                                                   value="<?php echo $exp['company']; ?>" required>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Position *</label>
                                            <input type="text" class="form-control" name="experience[<?php echo $index; ?>][position]" 
                                                   value="<?php echo $exp['position']; ?>" required>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">Duration *</label>
                                            <input type="text" class="form-control" name="experience[<?php echo $index; ?>][duration]" 
                                                   value="<?php echo $exp['duration']; ?>" required>
                                        </div>
                                    </div>
                                    <?php if($index > 0): ?>
                                    <button type="button" class="btn btn-danger btn-sm remove-experience">Remove</button>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn-add" id="add-experience">
                                <i class="fas fa-plus me-2"></i>Add Experience
                            </button>
                        </div>

                        <!-- Skills -->
                        <div class="form-section">
                            <h4 class="mb-4"><i class="fas fa-tools me-2"></i>Skills</h4>
                            <div id="skills-section">
                                <?php foreach($skills as $index => $skill): ?>
                                <div class="skill-item mb-2">
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="skills[]" 
                                               value="<?php echo $skill; ?>" placeholder="Enter a skill">
                                        <?php if($index > 0): ?>
                                        <button type="button" class="btn btn-danger remove-skill">×</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn-add mt-2" id="add-skill">
                                <i class="fas fa-plus me-2"></i>Add Skill
                            </button>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-light btn-lg px-5">
                                <i class="fas fa-save me-2"></i>Submit Resume
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    $(document).ready(function() {
        let educationCount = <?php echo count($education); ?>;
        let experienceCount = <?php echo count($experience); ?>;
        let skillsCount = <?php echo count($skills); ?>;

        // Add Education
        $('#add-education').click(function() {
            const html = `
                <div class="education-item border-bottom pb-3 mb-3">
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <input type="text" class="form-control" name="education[${educationCount}][institution]" placeholder="Institution" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <input type="text" class="form-control" name="education[${educationCount}][degree]" placeholder="Degree" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <input type="text" class="form-control" name="education[${educationCount}][year]" placeholder="Year" required>
                        </div>
                    </div>
                    <button type="button" class="btn btn-danger btn-sm remove-education">Remove</button>
                </div>
            `;
            $('#education-section').append(html);
            educationCount++;
        });

        // Add Experience
        $('#add-experience').click(function() {
            const html = `
                <div class="experience-item border-bottom pb-3 mb-3">
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <input type="text" class="form-control" name="experience[${experienceCount}][company]" placeholder="Company" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <input type="text" class="form-control" name="experience[${experienceCount}][position]" placeholder="Position" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <input type="text" class="form-control" name="experience[${experienceCount}][duration]" placeholder="Duration" required>
                        </div>
                    </div>
                    <button type="button" class="btn btn-danger btn-sm remove-experience">Remove</button>
                </div>
            `;
            $('#experience-section').append(html);
            experienceCount++;
        });

        // Add Skill
        $('#add-skill').click(function() {
            const html = `
                <div class="skill-item mb-2">
                    <div class="input-group">
                        <input type="text" class="form-control" name="skills[]" placeholder="Enter a skill">
                        <button type="button" class="btn btn-danger remove-skill">×</button>
                    </div>
                </div>
            `;
            $('#skills-section').append(html);
        });

        // Remove handlers
        $(document).on('click', '.remove-education', function() {
            $(this).closest('.education-item').remove();
        });

        $(document).on('click', '.remove-experience', function() {
            $(this).closest('.experience-item').remove();
        });

        $(document).on('click', '.remove-skill', function() {
            $(this).closest('.skill-item').remove();
        });
    });
    </script>
</body>
</html>