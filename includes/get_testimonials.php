<?php
include '../config/config.php';

$query = "SELECT * FROM testimonials WHERE status = 'active' ORDER BY created_at DESC LIMIT 3";
$stmt = $db->prepare($query);
$stmt->execute();
$testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($testimonials as $testimonial) {
    echo '
    <div class="col-md-4">
        <div class="testimonial-card">
            <div class="d-flex align-items-center mb-3">
                <div class="bg-silver rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                    <i class="fas fa-user text-dark"></i>
                </div>
                <div class="ms-3">
                    <h6 class="mb-0">' . $testimonial['customer_name'] . '</h6>
                    <div class="text-warning">';
    for ($i = 0; $i < $testimonial['rating']; $i++) {
        echo '<i class="fas fa-star"></i>';
    }
    echo '
                    </div>
                </div>
            </div>
            <p class="mb-0">"' . $testimonial['review_text'] . '"</p>
        </div>
    </div>';
}
?>