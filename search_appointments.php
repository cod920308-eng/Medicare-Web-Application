<?php
session_start();
include 'dbconnect.php';

if (!isset($_SESSION['userId']) || $_SESSION['role'] !== 'doctor') {
    echo json_encode([]);
    exit;
}

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

$doctorId = $_SESSION['userId'];

$stmt = $conn->prepare("
    SELECT a.id, a.date, a.time, p.fullname AS patient_name
    FROM appointment a
    JOIN patients p ON a.patient_id = p.patientId
    JOIN doctors d ON a.doctor_id = d.id
    WHERE d.userId = ? AND p.fullname LIKE ?
    ORDER BY a.date DESC, a.time DESC
    LIMIT 30
");
$like = "%$q%";
$stmt->bind_param("is", $doctorId, $like);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = [
        'id' => $row['id'],
        'patient_name' => $row['patient_name'],
        'date' => date('d M Y', strtotime($row['date'])),
        'time' => date('h:i A', strtotime($row['time']))
    ];
}

header('Content-Type: application/json');
echo json_encode($data);
?>