<?php
session_start();
header('Content-Type: application/json');

echo json_encode([
    'authenticated' => isset($_SESSION['userId']),
    'userId' => $_SESSION['userId'] ?? null,
    'session_id' => session_id(),
    'timestamp' => date('Y-m-d H:i:s')
]);
?>