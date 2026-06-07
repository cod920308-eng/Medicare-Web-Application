<?php
// check_username.php
header('Content-Type: application/json');
include('dbconnect.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    $username = trim($_POST['name']);

    if (empty($username)) {
        echo json_encode(['exists' => false]);
        exit;
    }

    $stmt = $conn->prepare("SELECT userId FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    echo json_encode(['exists' => $result->num_rows > 0]);
    $stmt->close();
} else {
    echo json_encode(['exists' => false]);
}
?>