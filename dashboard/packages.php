<?php
include '../config/config.php';
check_role(['user']);

// Get packages
$package_query = "SELECT * FROM packages WHERE status = 'active'";
$package_stmt = $db->prepare($package_query);
$package_stmt->execute();
$packages = $package_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Packages - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .packages-container {
            background: #000000;
            min-height: 100vh;
            color: #FFFFFF;
            padding: 2rem 0;
        }
        .package-card {
            background: #1a1a1a;
            border: 1px solid #C0C0C0;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            transition: transform 0.3s ease;
        }
        .package-card:hover {
            transform: translateY(-5px);
            border-color: #FFFFFF;
        }
        .package-card.featured {
            border: 2px solid #C0C0C0;
            position: relative;
        }
        .featured-badge {
            position: absolute;
            top: -10px;
            right: 20px;
            background: #C0C0C0;
            color: #000000;
            padding: 5px 15px;
            border-radius: 15px;
            font-weight: bold;
        }
        .price {
            font-size: 2.5rem;
            font-weight: bold;
            color: #C0C0C0;
        }
        .feature-list {
            list-style: none;
            padding: 0;
        }
        .feature-list li {
            padding: 0.5rem 0;
            border-bottom: 1px solid #333;
        }
        .feature-list li:last-child {
            border-bottom: none;
        }
        .feature-list li i {
            color: #C0C0C0;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="packages-container">
        <div class="container">
            <div class="row">
                <!-- Sidebar -->
                <div class="col-lg-3">
                    <?php include '../includes/sidebar_user.php'; ?>
                </div>
                
                <!-- Main Content -->
                <div class="col-lg-9">
                    <h2 class="mb-4">Choose Your Package</h2>
                    <p class="lead mb-5">Select the perfect package for your video resume needs</p>

                    <div class="row">
                        <?php foreach($packages as $package): 
                            $features = json_decode($package['features'], true);
                            $is_featured = $package['name'] == 'Professional';
                        ?>
                        <div class="col-md-4">
                            <div class="package-card <?php echo $is_featured ? 'featured' : ''; ?> h-100 d-flex flex-column">
                                <?php if($is_featured): ?>
                                    <div class="featured-badge">Most Popular</div>
                                <?php endif; ?>
                                
                                <h4 class="text-center mb-3"><?php echo $package['name']; ?></h4>
                                <div class="price text-center mb-3">
                                    ৳<?php echo number_format($package['price'], 2); ?>
                                </div>
                                <p class="text-center text-silver mb-4"><?php echo $package['description']; ?></p>
                                
                                <ul class="feature-list flex-grow-1 mb-4">
                                    <?php foreach($features as $feature): ?>
                                        <li><i class="fas fa-check"></i> <?php echo $feature; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                
                                <div class="text-center mt-auto">
                                    <div class="mb-3">
                                        <small class="text-silver">Advance: ৳<?php echo number_format($package['advance_amount'], 2); ?></small>
                                    </div>
                                    <form method="POST" action="../payment/sslcommerz/init_payment.php">
                                        <input type="hidden" name="package_id" value="<?php echo $package['id']; ?>">
                                        <input type="hidden" name="amount" value="<?php echo $package['advance_amount']; ?>">
                                        <button type="submit" class="btn btn-light w-100">
                                            <i class="fas fa-credit-card me-2"></i>Pay Advance
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="card-custom mt-4 p-4">
                        <h4><i class="fas fa-info-circle me-2"></i>Payment Information</h4>
                        <ul class="mt-3">
                            <li>Pay only the advance amount now to get started</li>
                            <li>Remaining amount can be paid after video delivery</li>
                            <li>All payments are secured through SSLCommerz</li>
                            <li>Money-back guarantee if not satisfied with the service</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>