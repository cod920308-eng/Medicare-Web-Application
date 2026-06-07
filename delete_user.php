<?php
session_start();
include('dbconnect.php');

// Check if admin is logged in
if(!isset($_SESSION['userId']) || $_SESSION['role'] != 'admin'){
    header("Location: login.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['user_id']) && isset($_POST['user_type']) && isset($_POST['specific_id'])) {
    $user_id = intval($_POST['user_id']);
    $user_type = $_POST['user_type'];
    $specific_id = intval($_POST['specific_id']);
    
    // Validate user type
    if(!in_array($user_type, ['patient', 'doctor'])) {
        $_SESSION['error'] = "Invalid user type!";
        header("Location: admin.php?section=manageUsers");
        exit;
    }
    
    $conn->autocommit(FALSE);
    $success = false;
    
    try {
        // First, delete from the specific table (patients or doctors)
        if($user_type == 'patient') {
            $stmt1 = $conn->prepare("DELETE FROM patients WHERE patientId = ? AND userId = ?");
            $stmt1->bind_param("ii", $specific_id, $user_id);
            
            if(!$stmt1->execute()) {
                throw new Exception("Failed to delete from patients table: " . $stmt1->error);
            }
            $stmt1->close();
            
        } elseif($user_type == 'doctor') {
            $stmt1 = $conn->prepare("DELETE FROM doctors WHERE doctorId = ? AND userId = ?");
            $stmt1->bind_param("ii", $specific_id, $user_id);
            
            if(!$stmt1->execute()) {
                throw new Exception("Failed to delete from doctors table: " . $stmt1->error);
            }
            $stmt1->close();
        }
        
        // Then, delete from users table
        $stmt2 = $conn->prepare("DELETE FROM users WHERE userId = ?");
        $stmt2->bind_param("i", $user_id);
        
        if(!$stmt2->execute()) {
            throw new Exception("Failed to delete from users table: " . $stmt2->error);
        }
        $stmt2->close();
        
        // Commit transaction
        $conn->commit();
        $success = true;
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $_SESSION['error'] = "Error deleting user: " . $e->getMessage();
    }
    
    $conn->autocommit(TRUE);
    
    if($success) {
        $_SESSION['success'] = ucfirst($user_type) . " deleted successfully!";
    }
    
    header("Location: admin.php?section=manageUsers");
    exit;
    
} else {
    $_SESSION['error'] = "Invalid request!";
    header("Location: admin.php");
    exit;
}
?>