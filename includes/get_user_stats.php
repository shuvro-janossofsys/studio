<?php
include '../config/config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get resume status
$resume_query = "SELECT status FROM resume_data WHERE user_id = ? ORDER BY created_at DESC LIMIT 1";
$resume_stmt = $db->prepare($resume_query);
$resume_stmt->execute([$user_id]);
$resume = $resume_stmt->fetch(PDO::FETCH_ASSOC);

// Get appointment count
$appointment_query = "SELECT COUNT(*) as count FROM appointments WHERE user_id = ?";
$appointment_stmt = $db->prepare($appointment_query);
$appointment_stmt->execute([$user_id]);
$appointment_count = $appointment_stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get video count
$video_query = "SELECT COUNT(*) as count FROM videos WHERE user_id = ?";
$video_stmt = $db->prepare($video_query);
$video_stmt->execute([$user_id]);
$video_count = $video_stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Calculate progress
$progress = 0;
if ($resume) {
    $progress += 25;
    if ($appointment_count > 0) $progress += 25;
    if ($video_count > 0) $progress += 50;
}

echo json_encode([
    'resume_status' => $resume ? ucfirst($resume['status']) : 'Not Started',
    'appointment_count' => $appointment_count,
    'video_count' => $video_count,
    'progress_percent' => $progress
]);
?>