<?php
/**
 * Activity Logging Helper Function
 * Logs user activities to the activity_logs table
 */

function logActivity($conn, $userId, $action, $details = '') {
    // Check if user is logged in
    if (!isset($_SESSION['userId'])) {
        return false;
    }
    
    // Get user info from database
    $stmt = $conn->prepare("SELECT username, role FROM users WHERE userId = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // If user not found, exit
    if (!$user) {
        return false;
    }
    
    $username = $user['username'];
    $role = $user['role'];
    $ip = $_SERVER['REMOTE_ADDR'];
    
    // Insert activity log
    try {
        $stmt = $conn->prepare("INSERT INTO activity_logs (userId, username, role, action, details, ip_address) 
                                VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $userId, $username, $role, $action, $details, $ip);
        $stmt->execute();
        $stmt->close();
        return true;
    } catch (Exception $e) {
        // Silently fail to avoid breaking main functionality
        error_log("Activity logging failed: " . $e->getMessage());
        return false;
    }
}
?>