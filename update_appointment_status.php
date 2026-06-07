<?php
session_start();
require_once 'dbconnect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'doctor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['appointment_id'];
    $status = $_POST['status']; // Accepted, Rejected, Cancelled

    $allowed = ['Accepted', 'Rejected', 'Cancelled'];
    if (!in_array($status, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit();
    }

    $stmt = $conn->prepare("UPDATE appointment SET status = ? WHERE id = ? AND doctor_id = (SELECT id FROM doctors WHERE userId = ?)");
    $stmt->bind_param("sii", $status, $id, $_SESSION['userId']);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Not found or no change']);
    }
    $stmt->close();
}
?>