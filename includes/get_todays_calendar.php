<?php
include '../config/config.php';

$today = date('Y-m-d');
$rooms = ['Studio A', 'Studio B', 'Studio C'];
$time_slots = ['09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00', '17:00'];

echo '<div class="table-responsive">';
echo '<table class="table table-dark table-bordered">';
echo '<thead><tr><th>Time</th>';

foreach ($rooms as $room) {
    echo '<th>' . $room . '</th>';
}
echo '</tr></thead><tbody>';

foreach ($time_slots as $time_slot) {
    echo '<tr>';
    echo '<td><strong>' . date('h:i A', strtotime($time_slot)) . '</strong></td>';
    
    foreach ($rooms as $room) {
        // Check if this slot is booked
        $query = "SELECT a.*, u.full_name 
                 FROM appointments a 
                 JOIN users u ON a.user_id = u.id 
                 WHERE a.appointment_date = ? 
                 AND a.appointment_time = ? 
                 AND a.room = ? 
                 AND a.status = 'scheduled'";
        $stmt = $db->prepare($query);
        $stmt->execute([$today, $time_slot, $room]);
        $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo '<td>';
        if ($appointment) {
            echo '<div class="text-center">';
            echo '<span class="slot-indicator slot-booked"></span>';
            echo '<small>' . $appointment['full_name'] . '</small>';
            echo '</div>';
        } else {
            echo '<div class="text-center">';
            echo '<span class="slot-indicator slot-available"></span>';
            echo '<small class="text-silver">Available</small>';
            echo '</div>';
        }
        echo '</td>';
    }
    echo '</tr>';
}

echo '</tbody></table></div>';

// Legend
echo '<div class="mt-3">';
echo '<small class="me-3"><span class="slot-indicator slot-available"></span> Available</small>';
echo '<small><span class="slot-indicator slot-booked"></span> Booked</small>';
echo '</div>';
?>