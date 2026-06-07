<?php
session_start();
include 'dbconnect.php';

// DO NOT SEND JSON HEADER YET — it breaks FormData uploads!

if (!isset($_SESSION['userId']) || $_SESSION['role'] !== 'doctor') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$doctorId = $_SESSION['userId'];
$type = $_POST['type'] ?? null;
$appointment_id = $_POST['appointment_id'] ?? null;
$report_name = $_POST['report_name'] ?? 'Medical Report';
$notes = $_POST['notes'] ?? '';

if (!$type || !$appointment_id || !in_array($type, ['report', 'prescription'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$appointment_id = (int)$appointment_id;

// Verify doctor owns appointment
$stmt = $conn->prepare("SELECT a.id FROM appointment a JOIN doctors d ON a.doctor_id = d.id WHERE a.id = ? AND d.userId = ?");
$stmt->bind_param("ii", $appointment_id, $doctorId);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid appointment']);
    exit;
}
$stmt->close();

// File check
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
    exit;
}

$file = $_FILES['file'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['pdf', 'jpg', 'jpeg', 'png'];

if (!in_array($ext, $allowed)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Only PDF, JPG, PNG allowed']);
    exit;
}

if ($file['size'] > 10 * 1024 * 1024) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'File too large']);
    exit;
}

$folder = $type === 'report' ? 'uploads/reports/' : 'uploads/prescriptions/';
if (!is_dir($folder)) mkdir($folder, 0755, true);

$newName = $type . '_' . $appointment_id . '_' . time() . '.' . $ext;
$path = $folder . $newName;

if (move_uploaded_file($file['tmp_name'], $path)) {
    if ($type === 'report') {
        $stmt = $conn->prepare("INSERT INTO medical_reports (appointment_id, file_path, report_name, uploaded_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issi", $appointment_id, $path, $report_name, $doctorId);
    } else {
        $stmt = $conn->prepare("INSERT INTO prescriptions (appointment_id, file_path, prescription_notes, issued_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issi", $appointment_id, $path, $notes, $doctorId);
    }

    if ($stmt->execute()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => ucfirst($type) . ' uploaded successfully!']);
    } else {
        unlink($path);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    $stmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Failed to save file']);
}
exit;