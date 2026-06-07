<?php
session_start();
require_once 'dbconnect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $date = $_POST['date'];
    $time = $_POST['time'];

    $stmt = $conn->prepare("UPDATE appointment SET date = ?, time = ? WHERE id = ? AND doctor_id = (SELECT id FROM doctors WHERE userId = ?)");
    $stmt->bind_param("ssii", $date, $time, $id, $_SESSION['userId']);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed or no permission']);
    }
    $stmt->close();
}
?>