<?php
// submit_feedback.php — CORRECTED VERSION
session_start();
require_once 'dbconnect.php';

header('Content-Type: application/json');

// Better session check
if (!isset($_SESSION['patient_id']) || empty($_SESSION['patient_id'])) {
    echo json_encode(['success' => false, 'error' => 'Please login to submit feedback']);
    exit;
}

$patient_id = (int)$_SESSION['patient_id'];
$doctor_id  = !empty($_POST['doctor_id']) ? (int)$_POST['doctor_id'] : null;
$rating     = isset($_POST['hospital_rating']) ? (int)$_POST['hospital_rating'] : 0;
$comment    = trim($_POST['comment'] ?? '');

// Validation
if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'error' => 'Please select a rating between 1-5 stars']);
    exit;
}

if (empty($comment)) {
    echo json_encode(['success' => false, 'error' => 'Please write your feedback']);
    exit;
}

// Prepare statement - doctor_id can be NULL for hospital ratings
if ($doctor_id) {
    $stmt = $conn->prepare("INSERT INTO ratings (patient_id, doctor_id, hospital_rating, comment) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiis", $patient_id, $doctor_id, $rating, $comment);
} else {
    // For hospital ratings, explicitly set doctor_id as NULL
    $stmt = $conn->prepare("INSERT INTO ratings (patient_id, doctor_id, hospital_rating, comment) VALUES (?, NULL, ?, ?)");
    $stmt->bind_param("iis", $patient_id, $rating, $comment);
}

if ($stmt->execute()) {
    echo json_encode([
        'success' => true, 
        'message' => 'Thank you for your feedback! It has been submitted successfully.'
    ]);
} else {
    // Log the actual error for debugging
    error_log("Database error: " . $stmt->error);
    echo json_encode([
        'success' => false, 
        'error' => 'Unable to save feedback. Please try again.'
    ]);
}

$stmt->close();
$conn->close();
?>