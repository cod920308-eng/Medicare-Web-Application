<?php
session_start();
include('dbconnect.php');

header('Content-Type: application/json');

$uploadDir = 'uploads/services/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// DEFINE CATEGORY IMAGES FIRST!
define('CATEGORY_IMAGES', [
    'General_Healthcare_Service' => 'general.jpg',
    'Diagnosis_Labotary' => 'diagnosis.jpg',
    'Specialized_Medical_Services' => 'specialized.jpg',
    'Surgical_services' => 'surgical.jpg',
    'Pharmacy_and_Medical_Services' => 'pharmacy.jpg',
    'Patient_Support_and_Convinience' => 'support.jpg'
]);

// =============================
// 1. CATEGORY IMAGE UPLOAD
// =============================
if (isset($_FILES['category_image'])) {
    $category = $_POST['category'] ?? '';
    $filename = CATEGORY_IMAGES[$category] ?? null;

    if ($filename && array_key_exists($category, CATEGORY_IMAGES)) {
        $file = $_FILES['category_image'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (in_array($ext, $allowed) && $file['size'] <= 5 * 1024 * 1024) {
            // Delete old image if exists
            if (file_exists($uploadDir . $filename)) {
                @unlink($uploadDir . $filename);
            }
            move_uploaded_file($file['tmp_name'], $uploadDir . $filename);
            echo json_encode(['success' => true, 'message' => 'Category image updated!']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid file']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid category']);
    }
    exit;
}

// =============================
// 2. DELETE SERVICE
// =============================
if (isset($_POST['delete'])) {
    $id = (int)$_POST['delete'];
    
    $stmt = $conn->prepare("SELECT image FROM services WHERE serviceId = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        if ($row['image'] && file_exists($uploadDir . $row['image'])) {
            @unlink($uploadDir . $row['image']);
        }
    }
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM services WHERE serviceId = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    echo json_encode(['success' => true]);
    exit;
}

// =============================
// 3. ADD / UPDATE SERVICE (NO IMAGE)
// =============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $name = trim($_POST['name']);
    $desc = trim($_POST['description']);
    $cat = $_POST['category'];

    if ($id) {
        $stmt = $conn->prepare("UPDATE services SET name=?, description=?, category=? WHERE serviceId=?");
        $stmt->bind_param("sssi", $name, $desc, $cat, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO services (name, description, category) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $desc, $cat);
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => $id ? 'Updated!' : 'Added!']);
    } else {
        echo json_encode(['success' => false, 'error' => 'DB Error']);
    }
    $stmt->close();
    exit;
}

// =============================
// 4. LIST / GET SERVICE
// =============================
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'list') {
        $result = $conn->query("SELECT * FROM services ORDER BY category, serviceId");
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
    }
    if ($_GET['action'] === 'get' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare("SELECT * FROM services WHERE serviceId = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_assoc() ?: []);
        $stmt->close();
    }
    exit;
}

echo json_encode(['success' => false, 'error' => 'Invalid request']);
?>