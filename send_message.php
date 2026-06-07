<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['userId'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['to_user']) || empty(trim($input['body'] ?? ''))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

include 'dbconnect.php';

$from = (int)$_SESSION['userId'];
$to   = (int)$input['to_user'];
$body = trim($input['body']);

$stmt = $conn->prepare("INSERT INTO messages (from_user, to_user, body) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $from, $to, $body);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Sent']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>