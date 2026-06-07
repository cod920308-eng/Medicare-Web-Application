<?php
session_start();
include('dbconnect.php');
include('log_activity.php');  // ← ADD THIS LINE

// ---------------------------------------------------------------
// 1. Proper session check (supports common variations)
// ---------------------------------------------------------------
if (
    empty($_SESSION['userId']) || 
    (
        !isset($_SESSION['role']) && 
        !isset($_SESSION['user_role'])
    ) ||
    (
        (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') &&
        (isset($_SESSION['user_role']) && $_SESSION['user_role'] !== 'admin')
    )
) {
    die("Access denied");
}

// ---------------------------------------------------------------
// 2. Handle the status update
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appt_id']) && isset($_POST['status'])) {
    
    $id     = (int)$_POST['appt_id'];
    $status = trim($_POST['status']);

    // Only allow these statuses (add/remove as you wish)
    $allowed = ['Pending', 'Confirmed', 'Rejected', 'Cancelled', 'Completed'];
    
    if (!in_array($status, $allowed)) {
        die("Invalid status");
    }

    // Get appointment details for logging
    $getAppt = $conn->prepare("SELECT p.fullname, d.doc_name, a.date 
                               FROM appointment a 
                               JOIN patients p ON a.patient_id = p.patientId 
                               JOIN doctors d ON a.doctor_id = d.id 
                               WHERE a.id = ?");
    $getAppt->bind_param("i", $id);
    $getAppt->execute();
    $apptData = $getAppt->get_result()->fetch_assoc();
    $getAppt->close();

    $stmt = $conn->prepare("UPDATE appointment SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    
    if ($stmt->execute()) {
        // ✅ LOG THE ACTIVITY - ADD THESE LINES
        if ($apptData) {
            $logMessage = "Updated appointment #$id status to $status (Patient: {$apptData['fullname']}, Doctor: {$apptData['doc_name']}, Date: {$apptData['date']})";
            logActivity($conn, $_SESSION['userId'], $logMessage);
        }
        
        echo "success";
    } else {
        error_log("MySQL error: " . $stmt->error);
        echo "Failed to update database";
    }
    $stmt->close();
    exit;
}

// If someone opens the file directly in browser
die("Invalid request");
?>