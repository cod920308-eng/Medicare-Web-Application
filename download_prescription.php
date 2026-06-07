<?php
session_start();

// Include database connection
require_once 'dbconnect.php';

// Check if user is logged in
if (!isset($_SESSION['userId'])) {
    die('Please log in to download prescriptions');
}

$user_id = $_SESSION['userId'];

// Get prescription ID from URL
$prescription_id = $_GET['id'] ?? null;

if (!$prescription_id) {
    die('Invalid request - No prescription ID provided');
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

// Fetch prescription details and verify patient ownership
$query = "SELECT p.file_path, d.doc_name
          FROM prescriptions p
          INNER JOIN appointment a ON p.appointment_id = a.id
          INNER JOIN doctors d ON a.doctor_id = d.id
          WHERE p.id = ? AND a.patient_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $prescription_id, $patient_id);
$stmt->execute();
$result = $stmt->get_result();
$prescription = $result->fetch_assoc();
$stmt->close();

if (!$prescription) {
    die('Prescription not found or access denied');
}

$file_path = $prescription['file_path'];
$doctor_name = $prescription['doc_name'];

// Check if file exists
if (!file_exists($file_path)) {
    die('File not found on server. Path: ' . htmlspecialchars($file_path));
}

// Generate a clean filename
$filename = 'Prescription_' . str_replace(' ', '_', $doctor_name) . '_' . date('Y-m-d') . '.pdf';

// Set headers for download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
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