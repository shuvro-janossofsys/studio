<?php
include '../config/config.php';

if ($_POST) {
    $date = sanitize_input($_POST['date']);
    $room = sanitize_input($_POST['room']);
    
    $time_slots = ['09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00', '17:00'];
    
    // Get booked slots for the selected date and room
    $booked_query = "SELECT appointment_time FROM appointments 
                    WHERE appointment_date = ? AND room = ? AND status != 'cancelled'";
    $booked_stmt = $db->prepare($booked_query);
    $booked_stmt->execute([$date, $room]);
    $booked_slots = $booked_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo '<div class="row g-2">';
    foreach ($time_slots as $slot) {
        if (in_array($slot, $booked_slots)) {
            echo '<div class="col-6">
                    <div class="slot-booked text-center p-2 rounded">
                        <i class="fas fa-times me-1"></i>' . date('h:i A', strtotime($slot)) . '
                    </div>
                  </div>';
        } else {
            echo '<div class="col-6">
                    <div class="slot-available text-center p-2 rounded" data-time="' . $slot . '" style="cursor: pointer;">
                        <i class="fas fa-check me-1"></i>' . date('h:i A', strtotime($slot)) . '
                    </div>
                  </div>';
        }
    }
    echo '</div>';
    
    if (count($booked_slots) == count($time_slots)) {
        echo '<div class="alert alert-warning mt-2 mb-0">No available slots for this date and room combination.</div>';
    }
}
?>