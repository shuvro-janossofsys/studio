<?php
include '../config/config.php';
check_role(['admin']);

// Handle package actions
if ($_POST) {
    if (isset($_POST['action']) && $_POST['action'] == 'delete') {
        $package_id = sanitize_input($_POST['package_id']);
        $delete_query = "DELETE FROM packages WHERE id = ?";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->execute([$package_id]);
        $_SESSION['success'] = "Package deleted successfully!";
    } else {
        // Add/Edit package
        $name = sanitize_input($_POST['name']);
        $description = sanitize_input($_POST['description']);
        $price = sanitize_input($_POST['price']);
        $advance_amount = sanitize_input($_POST['advance_amount']);
        $features = json_encode($_POST['features']);
        $status = sanitize_input($_POST['status']);
        
        if (isset($_POST['package_id']) && !empty($_POST['package_id'])) {
            // Update existing package
            $package_id = sanitize_input($_POST['package_id']);
            $update_query = "UPDATE packages SET name=?, description=?, price=?, advance_amount=?, features=?, status=? WHERE id=?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$name, $description, $price, $advance_amount, $features, $status, $package_id]);
            $_SESSION['success'] = "Package updated successfully!";
        } else {
            // Insert new package
            $insert_query = "INSERT INTO packages (name, description, price, advance_amount, features, status) VALUES (?, ?, ?, ?, ?, ?)";
            $insert_stmt = $db->prepare($insert_query);
            $insert_stmt->execute([$name, $description, $price, $advance_amount, $features, $status]);
            $_SESSION['success'] = "Package created successfully!";
        }
    }
    
    header("Location: packages.php");
    exit;
}

// Get all packages
$packages_query = "SELECT * FROM packages ORDER BY price ASC";
$packages_stmt = $db->prepare($packages_query);
$packages_stmt->execute();
$packages = $packages_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Package Management - Studio89</title>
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
                    <h2>Package Management</h2>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#packageModal">
                        <i class="fas fa-plus me-2"></i>Add New Package
                    </button>
                </div>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <div class="row">
                    <?php foreach($packages as $package): 
                        $features = json_decode($package['features'], true);
                    ?>
                    <div class="col-md-4 mb-4">
                        <div class="card-custom h-100">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5 class="card-title"><?php echo $package['name']; ?></h5>
                                    <span class="badge bg-<?php echo $package['status'] == 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($package['status']); ?>
                                    </span>
                                </div>
                                
                                <p class="card-text text-silver"><?php echo $package['description']; ?></p>
                                
                                <div class="mb-3">
                                    <h4 class="text-success">৳<?php echo number_format($package['price'], 2); ?></h4>
                                    <small class="text-silver">Advance: ৳<?php echo number_format($package['advance_amount'], 2); ?></small>
                                </div>
                                
                                <ul class="list-unstyled mb-3">
                                    <?php foreach($features as $feature): ?>
                                        <li><i class="fas fa-check text-success me-2"></i><?php echo $feature; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                
                                <div class="mt-auto">
                                    <div class="btn-group w-100">
                                        <button class="btn btn-outline-light btn-sm" 
                                                onclick="editPackage(<?php echo htmlspecialchars(json_encode($package)); ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="package_id" value="<?php echo $package['id']; ?>">
                                            <button type="submit" name="action" value="delete" 
                                                    class="btn btn-outline-danger btn-sm"
                                                    onclick="return confirm('Are you sure you want to delete this package?');">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Package Modal -->
    <div class="modal fade" id="packageModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content bg-dark text-light">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add New Package</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="packageForm">
                    <div class="modal-body">
                        <input type="hidden" name="package_id" id="package_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Package Name *</label>
                            <input type="text" class="form-control" name="name" id="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description *</label>
                            <textarea class="form-control" name="description" id="description" rows="3" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Price (৳) *</label>
                                <input type="number" class="form-control" name="price" id="price" step="0.01" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Advance Amount (৳) *</label>
                                <input type="number" class="form-control" name="advance_amount" id="advance_amount" step="0.01" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Features</label>
                            <div id="features-container">
                                <div class="input-group mb-2">
                                    <input type="text" class="form-control" name="features[]" placeholder="Enter feature">
                                    <button type="button" class="btn btn-danger remove-feature" disabled>×</button>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-light" id="add-feature">
                                <i class="fas fa-plus me-1"></i>Add Feature
                            </button>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Save Package</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    let featureCount = 1;
    
    $(document).ready(function() {
        // Add feature field
        $('#add-feature').click(function() {
            featureCount++;
            const html = `
                <div class="input-group mb-2">
                    <input type="text" class="form-control" name="features[]" placeholder="Enter feature">
                    <button type="button" class="btn btn-danger remove-feature">×</button>
                </div>
            `;
            $('#features-container').append(html);
        });
        
        // Remove feature field
        $(document).on('click', '.remove-feature', function() {
            if ($('#features-container .input-group').length > 1) {
                $(this).closest('.input-group').remove();
            }
        });
    });
    
    function editPackage(package) {
        $('#modalTitle').text('Edit Package');
        $('#package_id').val(package.id);
        $('#name').val(package.name);
        $('#description').val(package.description);
        $('#price').val(package.price);
        $('#advance_amount').val(package.advance_amount);
        $('#status').val(package.status);
        
        // Clear and populate features
        $('#features-container').empty();
        const features = JSON.parse(package.features);
        features.forEach((feature, index) => {
            const html = `
                <div class="input-group mb-2">
                    <input type="text" class="form-control" name="features[]" value="${feature}" placeholder="Enter feature">
                    <button type="button" class="btn btn-danger remove-feature" ${index === 0 ? 'disabled' : ''}>×</button>
                </div>
            `;
            $('#features-container').append(html);
        });
        
        featureCount = features.length;
        $('#packageModal').modal('show');
    }
    
    // Reset form when modal is hidden
    $('#packageModal').on('hidden.bs.modal', function() {
        $('#packageForm')[0].reset();
        $('#package_id').val('');
        $('#modalTitle').text('Add New Package');
        $('#features-container').html(`
            <div class="input-group mb-2">
                <input type="text" class="form-control" name="features[]" placeholder="Enter feature">
                <button type="button" class="btn btn-danger remove-feature" disabled>×</button>
            </div>
        `);
        featureCount = 1;
    });
    </script>
</body>
</html>