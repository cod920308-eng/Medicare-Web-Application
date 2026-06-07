<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['userId']) || !isset($_GET['other_user'])) {
    echo json_encode(['success' => false]);
    exit;
}

include 'dbconnect.php';

$me    = (int)$_SESSION['userId'];
$other = (int)$_GET['other_user'];

$stmt = $conn->prepare("
    SELECT from_user, body, timestamp, (from_user = ?) as is_sent
    FROM messages 
    WHERE (from_user = ? AND to_user = ?) OR (from_user = ? AND to_user = ?)
    ORDER BY timestamp ASC
");
$stmt->bind_param("iiiii", $me, $me, $other, $other, $me);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = [
        'body'     => $row['body'],
        'timestamp'=> $row['timestamp'],
        'is_sent'  => (bool)$row['is_sent']
    ];
}

// Mark as read
$conn->query("UPDATE messages SET is_read = 1 WHERE to_user = $me AND from_user = $other");

echo json_encode(['success' => true, 'messages' => $messages]);
$stmt->close();
$conn->close();
?>