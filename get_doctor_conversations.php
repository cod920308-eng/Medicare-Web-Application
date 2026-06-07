
<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['userId'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

include 'dbconnect.php';
$doctorId = (int)$_SESSION['userId'];

// Get all conversations for this doctor with patient details
$sql = "
    SELECT 
        u.userId,
        u.username as name,
        COALESCE(p.profile_pic, 'user.jpg') as avatar,
        MAX(m.timestamp) as last_message_time,
        (
            SELECT body 
            FROM messages 
            WHERE (from_user = u.userId AND to_user = ?) OR (from_user = ? AND to_user = u.userId)
            ORDER BY timestamp DESC 
            LIMIT 1
        ) as last_message,
        SUM(CASE WHEN m.to_user = ? AND m.is_read = 0 THEN 1 ELSE 0 END) as unread_count
    FROM messages m
    JOIN users u ON u.userId = CASE WHEN m.from_user = ? THEN m.to_user ELSE m.from_user END
    LEFT JOIN patients p ON p.userId = u.userId
    WHERE (m.from_user = ? OR m.to_user = ?)
    AND u.userId != ?
    GROUP BY u.userId, u.username, p.profile_pic
    ORDER BY last_message_time DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiiiiii", $doctorId, $doctorId, $doctorId, $doctorId, $doctorId, $doctorId, $doctorId);
$stmt->execute();
$result = $stmt->get_result();

$conversations = [];
while ($row = $result->fetch_assoc()) {
    $conversations[] = [
        'user_id'           => (int)$row['userId'],
        'name'              => $row['name'],
        'avatar'            => $row['avatar'],
        'last_message_time' => $row['last_message_time'],
        'last_message'      => $row['last_message'],
        'unread_count'      => (int)$row['unread_count']
    ];
}

echo json_encode([
    'success' => true,
    'conversations' => $conversations
]);

$stmt->close();
$conn->close();
?>