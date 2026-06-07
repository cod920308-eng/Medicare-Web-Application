<?php
session_start();

// Include database connection
require_once 'dbconnect.php';

// Check if user is logged in
if (!isset($_SESSION['userId'])) {
    die('Please log in to download reports');
}

$user_id = $_SESSION['userId'];

// Get report ID from URL
$report_id = $_GET['id'] ?? null;

if (!$report_id) {
    die('Invalid request - No report ID provided');
}

// Get patient ID from users table
$stmt = $conn->prepare("SELECT patientId FROM patients WHERE userId = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die('Patient record not found');
}

$patient = $result->fetch_assoc();
$patient_id = $patient['patientId'];
$stmt->close();

// Fetch report details and verify patient ownership
$query = "SELECT mr.file_path, mr.report_name
          FROM medical_reports mr
          INNER JOIN appointment a ON mr.appointment_id = a.id
          WHERE mr.id = ? AND a.patient_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $report_id, $patient_id);
$stmt->execute();
$result = $stmt->get_result();
$report = $result->fetch_assoc();
$stmt->close();

if (!$report) {
    die('Report not found or access denied');
}

$file_path = $report['file_path'];
$file_name = $report['report_name'];

// Check if file exists
if (!file_exists($file_path)) {
    die('File not found on server. Path: ' . htmlspecialchars($file_path));
}

// Set headers for download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . basename($file_name) . '.pdf"');
header('Content-Length: ' . filesize($file_path));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Clear output buffer
ob_clean();
flush();

// Read and output file
readfile($file_path);
exit;
?>