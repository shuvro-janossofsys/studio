<?php
include '../config/config.php';
check_role(['user']);

$user_id = $_SESSION['user_id'];

// Check if user has submitted resume and made payment
$resume_query = "SELECT * FROM resume_data WHERE user_id = ? AND status = 'approved'";
$resume_stmt = $db->prepare($resume_query);
$resume_stmt->execute([$user_id]);
$resume = $resume_stmt->fetch(PDO::FETCH_ASSOC);

$payment_query = "SELECT * FROM transactions WHERE user_id = ? AND status = 'completed'";
$payment_stmt = $db->prepare($payment_query);
$payment_stmt->execute([$user_id]);
$payment = $payment_stmt->fetch(PDO::FETCH_ASSOC);

// Handle appointment booking
if ($_POST && $resume && $payment) {
    $appointment_date = sanitize_input($_POST['appointment_date']);
    $appointment_time = sanitize_input($_POST['appointment_time']);
    $room = sanitize_input($_POST['room']);
    
    // Check if slot is available
    $slot_query = "SELECT id FROM appointments 
                  WHERE appointment_date = ? AND appointment_time = ? AND room = ? 
                  AND status != 'cancelled'";
    $slot_stmt = $db->prepare($slot_query);
    $slot_stmt->execute([$appointment_date, $appointment_time, $room]);
    
    if ($slot_stmt->rowCount() == 0) {
        $insert_query = "INSERT INTO appointments 
                        (user_id, resume_id, appointment_date, appointment_time, room) 
                        VALUES (?, ?, ?, ?, ?)";
        $insert_stmt = $db->prepare($insert_query);
        
        if ($insert_stmt->execute([$user_id, $resume['id'], $appointment_date, $appointment_time, $room])) {
            $_SESSION['success'] = "Appointment booked successfully!";
        } else {
            $_SESSION['error'] = "Failed to book appointment. Please try again.";
        }
    } else {
        $_SESSION['error'] = "Selected time slot is not available. Please choose another slot.";
    }
}

// Get user's appointments
$appointments_query = "SELECT a.*, r.full_name 
                      FROM appointments a 
                      LEFT JOIN resume_data r ON a.resume_id = r.id 
                      WHERE a.user_id = ? 
                      ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$appointments_stmt = $db->prepare($appointments_query);
$appointments_stmt->execute([$user_id]);
$appointments = $appointments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Available time slots
$time_slots = [
    '09:00', '10:00', '11:00', '12:00', 
    '14:00', '15:00', '16:00', '17:00'
];

$rooms = ['Studio A', 'Studio B', 'Studio C'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .appointments-container {
            background: #000000;
            min-height: 100vh;
            color: #FFFFFF;
            padding: 2rem 0;
        }
        .booking-card {
            background: #1a1a1a;
            border: 1px solid #C0C0C0;
            border-radius: 15px;
            padding: 2rem;
        }
        .slot-available {
            background: #2a2a2a;
            border: 1px solid #28a745;
            color: #28a745;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .slot-available:hover {
            background: #28a745;
            color: #000000;
        }
        .slot-booked {
            background: #2a2a2a;
            border: 1px solid #dc3545;
            color: #dc3545;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            opacity: 0.6;
        }
        .appointment-card {
            background: #1a1a1a;
            border: 1px solid #C0C0C0;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="appointments-container">
        <div class="container">
            <div class="row">
                <!-- Sidebar -->
                <div class="col-lg-3">
                    <?php include '../includes/sidebar_user.php'; ?>
                </div>
                
                <!-- Main Content -->
                <div class="col-lg-9">
                    <h2 class="mb-4">Appointment Scheduling</h2>

                    <?php if(isset($_SESSION['success'])): ?>
                        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                    <?php endif; ?>

                    <?php if(isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                    <?php endif; ?>

                    <?php if(!$resume): ?>
                        <div class="alert alert-warning">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i>Resume Required</h5>
                            <p class="mb-0">You need to submit and get your resume approved before booking an appointment.</p>
                            <a href="resume.php" class="btn btn-light mt-2">Submit Resume</a>
                        </div>
                    <?php elseif(!$payment): ?>
                        <div class="alert alert-warning">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i>Payment Required</h5>
                            <p class="mb-0">You need to complete the advance payment before booking an appointment.</p>
                            <a href="packages.php" class="btn btn-light mt-2">Make Payment</a>
                        </div>
                    <?php else: ?>
                        <!-- Booking Form -->
                        <div class="booking-card mb-4">
                            <h4 class="mb-4"><i class="fas fa-calendar-plus me-2"></i>Book New Appointment</h4>
                            <form method="POST" id="bookingForm">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Select Date</label>
                                        <input type="text" class="form-control" id="appointment_date" name="appointment_date" required readonly>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Select Room</label>
                                        <select class="form-select" name="room" id="room" required>
                                            <option value="">Choose Room</option>
                                            <?php foreach($rooms as $room): ?>
                                                <option value="<?php echo $room; ?>"><?php echo $room; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Available Time Slots</label>
                                        <div id="time-slots-container">
                                            <p class="text-silver">Select date and room first</p>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="appointment_time" id="selected_time">
                                <button type="submit" class="btn btn-light" id="bookBtn" disabled>
                                    <i class="fas fa-calendar-check me-2"></i>Book Appointment
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <!-- Existing Appointments -->
                    <div class="booking-card">
                        <h4 class="mb-4"><i class="fas fa-history me-2"></i>My Appointments</h4>
                        
                        <?php if(empty($appointments)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-silver mb-3"></i>
                                <p class="text-silver">No appointments booked yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($appointments as $appointment): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="appointment-card">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h5 class="mb-0"><?php echo format_date($appointment['appointment_date']); ?></h5>
                                                <span class="status-badge bg-<?php 
                                                    echo $appointment['status'] == 'scheduled' ? 'warning' : 
                                                         ($appointment['status'] == 'completed' ? 'success' : 'danger'); 
                                                ?>">
                                                    <?php echo ucfirst($appointment['status']); ?>
                                                </span>
                                            </div>
                                            <p class="mb-1"><i class="fas fa-clock me-2"></i><?php echo format_time($appointment['appointment_time']); ?></p>
                                            <p class="mb-1"><i class="fas fa-door-open me-2"></i><?php echo $appointment['room']; ?></p>
                                            <?php if($appointment['notes']): ?>
                                                <p class="mb-0 mt-2"><strong>Notes:</strong> <?php echo $appointment['notes']; ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize date picker
        const datepicker = flatpickr("#appointment_date", {
            minDate: "today",
            dateFormat: "Y-m-d",
            disable: [
                function(date) {
                    return (date.getDay() === 0 || date.getDay() === 6); // Disable weekends
                }
            ]
        });

        // Load available slots when date or room changes
        $('#appointment_date, #room').change(function() {
            const date = $('#appointment_date').val();
            const room = $('#room').val();
            
            if (date && room) {
                loadAvailableSlots(date, room);
            }
        });

        function loadAvailableSlots(date, room) {
            $.post('../includes/get_available_slots.php', {
                date: date,
                room: room
            }, function(data) {
                $('#time-slots-container').html(data);
            });
        }

        // Handle time slot selection
        $(document).on('click', '.slot-available', function() {
            $('.slot-available').removeClass('bg-success text-dark');
            $(this).addClass('bg-success text-dark');
            $('#selected_time').val($(this).data('time'));
            $('#bookBtn').prop('disabled', false);
        });
    });
    </script>
</body>
</html>