<?php
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['userId']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access!']);
    exit;
}

require_once 'dbconnect.php';



$response = ['success' => false, 'message' => 'Invalid request'];

// Handle file uploads (logo/favicon)
if (!empty($_FILES)) {
    $field = $_POST['field'] ?? '';
    $allowed = ['website_logo' => ['jpg','jpeg','png','gif','webp'], 'favicon' => ['ico','png','jpg','jpeg','gif']];
    
    if (!isset($allowed[$field])) {
        $response['message'] = 'Invalid field';
        echo json_encode($response);
        exit;
    }

    $file = $_FILES[$field];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed[$field])) {
        $response['message'] = 'Invalid file type';
        echo json_encode($response);
        exit;
    }

    $uploadDir = 'uploads/settings/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $newName = $field . '_' . time() . '.' . $ext;
    $path = $uploadDir . $newName;

    if (move_uploaded_file($file['tmp_name'], $path)) {
        // Update DB
        $stmt = $conn->prepare("UPDATE website_settings SET `$field` = ? WHERE id = 1");
        $stmt->bind_param("s", $path);
        $stmt->execute();

        $response = [
            'success' => true,
            'message' => ucfirst(str_replace('_', ' ', $field)) . ' updated!',
            'value' => $path
        ];
    } else {
        $response['message'] = 'Upload failed';
    }

    echo json_encode($response);
    exit;
}

// Handle text fields
if (isset($_POST['field']) && isset($_POST['value'])) {
    $field = $_POST['field'];
    $value = trim($_POST['value']);

    $allowedFields = ['website_name','hospital_address','footer_description','facebook_link','instagram_link','youtube_link','whatsapp_link','primary_contact_email','main_contact_number'];
    
    if (in_array($field, $allowedFields)) {
        $stmt = $conn->prepare("UPDATE website_settings SET `$field` = ? WHERE id = 1");
        $stmt->bind_param("s", $value);
        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Saved!'];
        } else {
            $response['message'] = 'Database error';
        }
    } else {
        $response['message'] = 'Invalid field';
    }

    echo json_encode($response);
    exit;
}

echo json_encode($response);
?>