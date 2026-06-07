<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['userId'])) {
    echo json_encode(['success' => false]);
    exit;
}

include 'dbconnect.php';
$me = (int)$_SESSION['userId'];

$sql = "
    SELECT 
        u.userId,
        u.username,
        MAX(m.timestamp) as last_time,
        SUM(CASE WHEN m.to_user = ? AND m.is_read = 0 THEN 1 ELSE 0 END) as unread
    FROM messages m
    JOIN users u ON u.userId = CASE WHEN m.from_user = ? THEN m.to_user ELSE m.from_user END
    WHERE m.from_user = ? OR m.to_user = ?
    GROUP BY u.userId
    ORDER BY last_time DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiii", $me, $me, $me, $me);
$stmt->execute();
$result = $stmt->get_result();

$list = [];
while ($r = $result->fetch_assoc()) {
    $list[] = [
        'user_id'      => $r['userId'],
        'name'         => $r['username'],
        'last_message_time' => $r['last_time'],
        'unread_count' => (int)$r['unread']
    ];
}

echo json_encode(['success' => true, 'conversations' => $list]);
?>