<?php
// check_card.php - FINAL WORKING VERSION
require_once 'dbconnect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$holder = trim($_POST['holder'] ?? '');
$cvv    = $_POST['cvv'] ?? '';
$exp    = $_POST['exp'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);

if (empty($holder) || empty($cvv) || empty($exp) || $amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Fill all fields']);
    exit;
}

// Check if card exists AND not used yet
$stmt = $conn->prepare("SELECT id FROM payments WHERE card_holder_name = ? AND cvv = ? AND exp_date = ? AND used = 0 LIMIT 1");
$stmt->bind_param("sss", $holder, $cvv, $exp);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    
    // Mark as used
    $update = $conn->prepare("UPDATE payments SET used = 1 WHERE id = ?");
    $update->bind_param("i", $row['id']);
    $update->execute();

    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid or already used card']);
}

exit;
?>