<?php
session_start();
include('dbconnect.php');
header('Content-Type: application/json');

$sql = "SELECT sl.*, u.role AS user_role 
        FROM system_logs sl 
        LEFT JOIN users u ON sl.userId = u.userId 
        ORDER BY sl.timestamp DESC LIMIT 500";

$result = $conn->query($sql);
$logs = [];

while ($row = $result->fetch_assoc()) {
    $action = $row['action']; // Login or Logout
    $type = ($action === 'Logout') ? 'logout' : 'login';
    $tag = strtoupper($action);

    $logs[] = [
        'type'      => $type,
        'tag'       => $tag,
        'username'  => $row['username'] ?? 'Unknown',
        'role'      => ucfirst($row['user_role'] ?? $row['role'] ?? 'unknown'),
        'action'    => $action,
        'timestamp' => date('Y-m-d h:i A', strtotime($row['timestamp'])),
        'ip'        => $row['ip_address'] ?? 'Unknown'
    ];
}

echo json_encode($logs);
?>