<?php
include '../config/config.php';
check_role(['admin']);

// Handle appointment actions
if ($_POST && isset($_POST['action'])) {
    $appointment_id = sanitize_input($_POST['appointment_id']);
    $action = sanitize_input($_POST['action']);
    
    if ($action == 'update_status') {
        $status = sanitize_input($_POST['status']);
        $notes = sanitize_input($_POST['notes'] ?? '');
        
        $update_query = "UPDATE appointments SET status = ?, notes = ? WHERE id = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$status, $notes, $appointment_id]);
        $_SESSION['success'] = "Appointment status updated successfully!";
    } elseif ($action == 'delete') {
        $delete_query = "DELETE FROM appointments WHERE id = ?";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->execute([$appointment_id]);
        $_SESSION['success'] = "Appointment deleted successfully!";
    } elseif ($action == 'add_appointment') {
        $user_id = sanitize_input($_POST['user_id']);
        $appointment_date = sanitize_input($_POST['appointment_date']);
        $appointment_time = sanitize_input($_POST['appointment_time']);
        $room = sanitize_input($_POST['room']);
        $notes = sanitize_input($_POST['notes'] ?? '');
        
        // Check if user has an approved resume
        $resume_query = "SELECT id FROM resume_data WHERE user_id = ? AND status = 'approved' LIMIT 1";
        $resume_stmt = $db->prepare($resume_query);
        $resume_stmt->execute([$user_id]);
        $resume = $resume_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$resume) {
            $_SESSION['error'] = "User does not have an approved resume!";
        } else {
            // Check if slot is available
            $slot_query = "SELECT id FROM appointments 
                          WHERE appointment_date = ? AND appointment_time = ? AND room = ? 
                          AND status != 'cancelled'";
            $slot_stmt = $db->prepare($slot_query);
            $slot_stmt->execute([$appointment_date, $appointment_time, $room]);
            
            if ($slot_stmt->rowCount() > 0) {
                $_SESSION['error'] = "Selected time slot is not available!";
            } else {
                $insert_query = "INSERT INTO appointments 
                                (user_id, resume_id, appointment_date, appointment_time, room, notes) 
                                VALUES (?, ?, ?, ?, ?, ?)";
                $insert_stmt = $db->prepare($insert_query);
                $insert_stmt->execute([$user_id, $resume['id'], $appointment_date, $appointment_time, $room, $notes]);
                $_SESSION['success'] = "Appointment created successfully!";
            }
        }
    }
    
    header("Location: appointments.php");
    exit;
}

// Get filter parameters
$filter_status = $_GET['status'] ?? 'all';
$filter_date = $_GET['date'] ?? '';
$filter_room = $_GET['room'] ?? '';

// Build query with filters
$query = "SELECT a.*, u.full_name, u.phone, u.email, r.objective 
          FROM appointments a 
          JOIN users u ON a.user_id = u.id 
          LEFT JOIN resume_data r ON a.resume_id = r.id 
          WHERE 1=1";

$params = [];

if ($filter_status != 'all') {
    $query .= " AND a.status = ?";
    $params[] = $filter_status;
}

if (!empty($filter_date)) {
    $query .= " AND a.appointment_date = ?";
    $params[] = $filter_date;
}

if (!empty($filter_room)) {
    $query .= " AND a.room = ?";
    $params[] = $filter_room;
}

$query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$appointments_stmt = $db->prepare($query);
$appointments_stmt->execute($params);
$appointments = $appointments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get users for dropdown
$users_query = "SELECT u.id, u.full_name, u.phone 
               FROM users u 
               JOIN resume_data r ON u.id = r.user_id 
               WHERE r.status = 'approved' AND u.role = 'user' 
               ORDER BY u.full_name";
$users_stmt = $db->prepare($users_query);
$users_stmt->execute();
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Available time slots and rooms
$time_slots = ['09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00', '17:00'];
$rooms = ['Studio A', 'Studio B', 'Studio C'];

// Statistics
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'scheduled' THEN 1 ELSE 0 END) as scheduled,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                FROM appointments";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Management - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .filter-card {
            background: #1a1a1a;
            border: 1px solid #C0C0C0;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .appointment-card {
            background: #1a1a1a;
            border: 1px solid #C0C0C0;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        .appointment-card:hover {
            border-color: #FFFFFF;
            transform: translateY(-2px);
        }
        .stats-card {
            background: #1a1a1a;
            border: 1px solid #C0C0C0;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            margin-bottom: 1rem;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #C0C0C0;
        }
        .slot-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }
        .slot-available { background: #28a745; }
        .slot-booked { background: #dc3545; }
    </style>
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
                    <h2>Appointment Management</h2>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addAppointmentModal">
                        <i class="fas fa-plus me-2"></i>Add Appointment
                    </button>
                </div>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stat-number"><?php echo $stats['total']; ?></div>
                            <div class="text-silver">Total Appointments</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stat-number text-warning"><?php echo $stats['scheduled']; ?></div>
                            <div class="text-silver">Scheduled</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stat-number text-success"><?php echo $stats['completed']; ?></div>
                            <div class="text-silver">Completed</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stat-number text-danger"><?php echo $stats['cancelled']; ?></div>
                            <div class="text-silver">Cancelled</div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filter-card">
                    <h5><i class="fas fa-filter me-2"></i>Filters</h5>
                    <form method="GET" class="row g-3 mt-2">
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="all" <?php echo $filter_status == 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="scheduled" <?php echo $filter_status == 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                                <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $filter_status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Date</label>
                            <input type="date" class="form-control" name="date" value="<?php echo $filter_date; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Room</label>
                            <select class="form-select" name="room">
                                <option value="">All Rooms</option>
                                <?php foreach($rooms as $room): ?>
                                    <option value="<?php echo $room; ?>" <?php echo $filter_room == $room ? 'selected' : ''; ?>>
                                        <?php echo $room; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-2"></i>Apply Filters
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Appointments List -->
                <div class="stat-card">
                    <h5 class="mb-4">
                        <i class="fas fa-calendar me-2"></i>
                        Appointments (<?php echo count($appointments); ?>)
                    </h5>
                    
                    <?php if(empty($appointments)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-3x text-silver mb-3"></i>
                            <h5 class="text-silver">No Appointments Found</h5>
                            <p class="text-silver">No appointments match your current filters.</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach($appointments as $appointment): ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="appointment-card">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <h6 class="mb-0"><?php echo $appointment['full_name']; ?></h6>
                                            <span class="badge bg-<?php 
                                                echo $appointment['status'] == 'scheduled' ? 'warning' : 
                                                     ($appointment['status'] == 'completed' ? 'success' : 'danger'); 
                                            ?>">
                                                <?php echo ucfirst($appointment['status']); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <i class="fas fa-calendar me-2 text-silver"></i>
                                            <strong><?php echo format_date($appointment['appointment_date']); ?></strong>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <i class="fas fa-clock me-2 text-silver"></i>
                                            <?php echo format_time($appointment['appointment_time']); ?>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <i class="fas fa-door-open me-2 text-silver"></i>
                                            <?php echo $appointment['room']; ?>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <i class="fas fa-phone me-2 text-silver"></i>
                                            <small><?php echo $appointment['phone']; ?></small>
                                        </div>
                                        
                                        <?php if($appointment['objective']): ?>
                                            <div class="mb-3">
                                                <small class="text-silver">Objective:</small>
                                                <p class="mb-0 small"><?php echo substr($appointment['objective'], 0, 80); ?>...</p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if($appointment['notes']): ?>
                                            <div class="mb-3">
                                                <small class="text-silver">Notes:</small>
                                                <p class="mb-0 small"><?php echo $appointment['notes']; ?></p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="btn-group w-100">
                                            <button class="btn btn-sm btn-outline-info" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editModal<?php echo $appointment['id']; ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                <button type="submit" name="action" value="delete" 
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Are you sure you want to delete this appointment?');">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Edit Modal -->
                                <div class="modal fade" id="editModal<?php echo $appointment['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content bg-dark text-light">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Edit Appointment</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                    
                                                    <div class="mb-3">
                                                        <label class="form-label">Status</label>
                                                        <select class="form-select" name="status" required>
                                                            <option value="scheduled" <?php echo $appointment['status'] == 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                                                            <option value="completed" <?php echo $appointment['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                            <option value="cancelled" <?php echo $appointment['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                        </select>
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <label class="form-label">Notes</label>
                                                        <textarea class="form-control" name="notes" rows="3" placeholder="Add any notes..."><?php echo $appointment['notes']; ?></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" name="action" value="update_status" class="btn btn-success">Save Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Calendar View -->
                <div class="stat-card mt-4">
                    <h5 class="mb-4">
                        <i class="fas fa-calendar-alt me-2"></i>
                        Calendar View - Today (<?php echo date('M j, Y'); ?>)
                    </h5>
                    <div id="today-calendar">
                        <!-- Today's schedule will be loaded via AJAX -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Appointment Modal -->
    <div class="modal fade" id="addAppointmentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-dark text-light">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Appointment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_appointment">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Select User *</label>
                                <select class="form-select" name="user_id" id="user_id" required>
                                    <option value="">Choose User</option>
                                    <?php foreach($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>">
                                            <?php echo $user['full_name']; ?> (<?php echo $user['phone']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Room *</label>
                                <select class="form-select" name="room" id="room" required>
                                    <option value="">Choose Room</option>
                                    <?php foreach($rooms as $room): ?>
                                        <option value="<?php echo $room; ?>"><?php echo $room; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Appointment Date *</label>
                                <input type="date" class="form-control" name="appointment_date" id="appointment_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Time Slot *</label>
                                <div id="time-slots-container">
                                    <p class="text-silver">Select date and room first</p>
                                </div>
                                <input type="hidden" name="appointment_time" id="selected_time" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="3" placeholder="Any additional notes..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success" id="createAppointmentBtn" disabled>Create Appointment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    
    <script>
    $(document).ready(function() {
        loadTodaysCalendar();
        
        // Load available slots when date or room changes
        $('#appointment_date, #room').change(function() {
            const date = $('#appointment_date').val();
            const room = $('#room').val();
            
            if (date && room) {
                loadAvailableSlots(date, room);
            } else {
                $('#time-slots-container').html('<p class="text-silver">Select date and room first</p>');
                $('#createAppointmentBtn').prop('disabled', true);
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

        function loadTodaysCalendar() {
            $.get('../includes/get_todays_calendar.php', function(data) {
                $('#today-calendar').html(data);
            });
        }

        // Handle time slot selection
        $(document).on('click', '.slot-available', function() {
            $('.slot-available').removeClass('bg-success text-dark');
            $(this).addClass('bg-success text-dark');
            $('#selected_time').val($(this).data('time'));
            $('#createAppointmentBtn').prop('disabled', false);
        });
    });
    </script>
</body>
</html>