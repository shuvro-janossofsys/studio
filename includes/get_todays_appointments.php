<?php
include '../config/config.php';

$today = date('Y-m-d');
$query = "SELECT a.*, u.full_name, u.phone 
          FROM appointments a 
          JOIN users u ON a.user_id = u.id 
          WHERE a.appointment_date = ? AND a.status = 'scheduled'
          ORDER BY a.appointment_time ASC";
$stmt = $db->prepare($query);
$stmt->execute([$today]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($appointments)) {
    echo '<div class="text-center py-4">
            <i class="fas fa-calendar-check fa-3x text-silver mb-3"></i>
            <p class="text-silver">No appointments scheduled for today.</p>
          </div>';
} else {
    foreach ($appointments as $appointment) {
        echo '<div class="appointment-card mb-3">
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <strong>' . format_time($appointment['appointment_time']) . '</strong>
                    </div>
                    <div class="col-md-3">
                        <i class="fas fa-user me-2"></i>' . $appointment['full_name'] . '
                    </div>
                    <div class="col-md-3">
                        <i class="fas fa-door-open me-2"></i>' . $appointment['room'] . '
                    </div>
                    <div class="col-md-3 text-end">
                        <span class="badge bg-warning">Scheduled</span>
                    </div>
                </div>
              </div>';
    }
}
?>