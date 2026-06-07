<?php
session_start();
include('dbconnect.php');

// === LOG THE LOGOUT ===
if (isset($_SESSION['userId'])) {
    $userId = $_SESSION['userId'];
    $username = $_SESSION['username'];
    $role = $_SESSION['role'];
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';

    $stmt = $conn->prepare("INSERT INTO system_logs 
        (userId, username, role, action, ip_address, status) 
        VALUES (?, ?, ?, 'Logout', ?, 'Success')");
    $stmt->bind_param("isss", $userId, $username, $role, $ip);
    $stmt->execute();
    $stmt->close();
}
session_destroy();
echo '<script>
    alert("You are now logged out Sorry to see you go!");
    window.location.href = "home.php";
</script>'; // Redirect to home page
exit;
?>
