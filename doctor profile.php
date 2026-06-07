<?php
session_start();
include('dbconnect.php');

if (!isset($_SESSION['userId']) || $_SESSION['role'] !== 'doctor') {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['userId'];

// =============== TOGGLE AVAILABILITY ===============
if (isset($_POST['toggle_status'])) {
    $new_status = ($_POST['toggle_status'] === 'Available') ? 'Available' : 'Not Available';
    $stmt = $conn->prepare("UPDATE doctors SET status = ? WHERE userId = ?");
    $stmt->bind_param("si", $new_status, $user_id);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => true, 'status' => $new_status]);
    exit();
}

// =============== FETCH DOCTOR PROFILE ===============
$sql = "SELECT d.*, u.email_phone FROM doctors d JOIN users u ON d.userId = u.userId WHERE d.userId = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$doctors = $result->fetch_assoc();
$stmt->close();

if (!$doctors) {
    die("Doctor profile not found.");
}

// =============== GET REAL doctor_id (PK) ===============
$doc_id_stmt = $conn->prepare("SELECT id FROM doctors WHERE userId = ?");
$doc_id_stmt->bind_param("i", $user_id);
$doc_id_stmt->execute();
$doc_id_stmt->bind_result($doctor_id);
$doc_id_stmt->fetch();
$doc_id_stmt->close();

// =============== FETCH APPOINTMENTS - ONLY ONCE! ===============
$appointments_query = "
    SELECT a.*, p.fullname AS patient_name
    FROM appointment a
    JOIN patients p ON a.patient_id = p.patientId
    WHERE a.doctor_id = ?
    ORDER BY a.date DESC, a.time DESC";

$stmt_appt = $conn->prepare($appointments_query);
$stmt_appt->bind_param("i", $doctor_id);
$stmt_appt->execute();
$result = $stmt_appt->get_result();
$appointment_rows = $result->fetch_all(MYSQLI_ASSOC);  


// ================================================================

$stmt_appt->close();

// Optional debug
// echo "<!-- Found " . count($appointment_rows) . " appointments for doctor_id $doctor_id -->";

function formatTime12($time24) {
    return $time24 ? date("g:i A", strtotime($time24)) : '';
}




$userId = $_SESSION['userId'];

// Get real doctor ID
$stmt = $conn->prepare("SELECT id FROM doctors WHERE userId = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) die("Doctor not found.");
$doctorRow = $result->fetch_assoc();
$doctorId = $doctorRow['id'];
$stmt->close();

// SUCCESS FLAG (only shows alert once)
$showSuccessAlert = false;
$alertMessage = '';

// Handle Report Upload
if (isset($_POST['upload_report'])) {
    $appointment_id = (int)$_POST['appointment_id_report'];
    $report_name = trim($_POST['report_name']) ?: 'Medical Report';

    if ($appointment_id > 0 && !empty($_FILES['report_file']['name'])) {
        $file = $_FILES['report_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];

        if (in_array($ext, $allowed) && $file['size'] <= 10000000) {
            $folder = "uploads/reports/";
            if (!is_dir($folder)) mkdir($folder, 0755, true);
            $path = $folder . "report_" . $appointment_id . "_" . time() . ".$ext";

            if (move_uploaded_file($file['tmp_name'], $path)) {
                $stmt = $conn->prepare("INSERT INTO medical_reports (appointment_id, file_path, report_name, uploaded_by) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("issi", $appointment_id, $path, $report_name, $doctorId);
                
                if ($stmt->execute()) {
                    $showSuccessAlert = true;
                    $alertMessage = "Medical Report uploaded successfully!";
                } else {
                    unlink($path);
                    $showSuccessAlert = true;
                    $alertMessage = "Error: Database failed to save report.";
                }
                $stmt->close();
            } else {
                $showSuccessAlert = true;
                $alertMessage = "Error: Failed to save file on server.";
            }
        } else {
            $showSuccessAlert = true;
            $alertMessage = "Invalid file! Only PDF/JPG/PNG (max 10MB)";
        }
    } else {
        $showSuccessAlert = true;
        $alertMessage = "Please select appointment and file!";
    }

    // PREVENT RESUBMIT ON REFRESH - THIS IS THE FIX!
    $_SESSION['upload_success_msg'] = $alertMessage;  // Save message before redirect
header("Location: " . $_SERVER['PHP_SELF']);
exit();
}

// Handle Prescription Upload
if (isset($_POST['upload_prescription'])) {
    $appointment_id = (int)$_POST['appointment_id_presc'];
    $notes = trim($_POST['notes']);

    if ($appointment_id > 0 && !empty($_FILES['presc_file']['name'])) {
        $file = $_FILES['presc_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];

        if (in_array($ext, $allowed) && $file['size'] <= 10000000) {
            $folder = "uploads/prescriptions/";
            if (!is_dir($folder)) mkdir($folder, 0755, true);
            $path = $folder . "presc_" . $appointment_id . "_" . time() . ".$ext";

            if (move_uploaded_file($file['tmp_name'], $path)) {
                $stmt = $conn->prepare("INSERT INTO prescriptions (appointment_id, file_path, prescription_notes, issued_by) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("issi", $appointment_id, $path, $notes, $doctorId);
                
                if ($stmt->execute()) {
                    $showSuccessAlert = true;
                    $alertMessage = "Prescription uploaded successfully!";
                } else {
                    unlink($path);
                    $showSuccessAlert = true;
                    $alertMessage = "Error: Database failed to save prescription.";
                }
                $stmt->close();
            } else {
                $showSuccessAlert = true;
                $alertMessage = "Error: Failed to save file on server.";
            }
        } else {
            $showSuccessAlert = true;
            $alertMessage = "Invalid file! Only PDF/JPG/PNG (max 10MB)";
        }
    } else {
        $showSuccessAlert = true;
        $alertMessage = "Please select appointment and file!";
    }

    // PREVENT RESUBMIT ON REFRESH
    $_SESSION['upload_success_msg'] = $alertMessage;  // Save message before redirect
header("Location: " . $_SERVER['PHP_SELF']);
exit();
}

// Only show alert if it was a real upload (not refresh)
// FIXED: Only show alert right after real upload using session
if (isset($_SESSION['upload_success_msg'])) {
    $showSuccessAlert = true;
    $alertMessage = $_SESSION['upload_success_msg'];
    unset($_SESSION['upload_success_msg']);
}

// Fetch appointments for dropdown
$stmt = $conn->prepare("
    SELECT a.id, p.fullname, a.date, a.time 
    FROM appointment a 
    JOIN patients p ON a.patient_id = p.patientId 
    WHERE a.doctor_id = ? 
    ORDER BY a.date DESC, a.time DESC 
    LIMIT 100
");
$stmt->bind_param("i", $doctorId);
$stmt->execute();
$appointments = $stmt->get_result();
?>



<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Doctor Dashboard</title>
<link rel="icon" href="favicon.png">
 <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
 <link rel="stylesheet" href="profile.css">
<style>
body {
    font-family: Arial, sans-serif;
    margin: 0;
    display: flex;
    flex-direction: column;
    background-color: #f9f9f9;
    color: #555;
}

/* Top Bar */
.topbar {
    background-color: #0076ba;
    color: #fff;
    padding: 20px 25px;
    font-size: 20px;
    font-weight: bold;
}

/* Layout wrapper */
.layout {
    display: flex;
    flex: 1;
    min-height: calc(100vh - 50px);
}

/* Sidebar */
.sidebar {
    width: 250px;
    background-color: #f1f1f1;
    padding-top: 20px;
    box-shadow: 2px 0 5px rgba(0,0,0,0.1);
}
.sidebar a {
    display: block;
    padding: 12px 20px;
    text-decoration: none;
    color: #555;
    cursor: pointer;
}
.sidebar a.active { background-color: #0076ba; color: #fff; }
.sidebar a:hover { background: rgba(0,0,0,0.07); }

/* Main Content */
.main {
    flex: 1;
    padding: 20px;
}
.section {
    background: #fff;
    padding: 20px;
    margin-bottom: 20px;
    border-radius: 12px;
    box-shadow: 0 0 10px #ddd;
    display: none;
}
h2 { color: #0076ba; margin-bottom: 15px; }
.details-grid {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 10px;
}
.details-grid div { padding: 8px 0; }

/* Availability styles */
.switch {
    position: relative;
    display: inline-block;
    width: 55px;
    height: 28px;
    margin-left: 10px;
}
.switch input { display: none; }
.slider {
    position: absolute;
    cursor: pointer;
    inset: 0;
    background-color: #ccc;
    transition: .3s;
    border-radius: 34px;
}
.slider:before {
    position: absolute;
    content: "";
    height: 22px;
    width: 22px;
    left: 4px;
    bottom: 3px;
    background-color: white;
    transition: .3s;
    border-radius: 50%;
}
input:checked + .slider { background-color: #0076ba; }
input:checked + .slider:before { transform: translateX(26px); }

.availability-box {
    margin-top: 15px;
    padding: 12px;
    background: #f5faff;
    border-left: 5px solid #0076ba;
    border-radius: 6px;
}
.availability-edit {
    display:none;
    background:#eef7ff;
    padding:20px;
    margin-top:20px;
    border-radius:10px;
    border:1px solid #c4e3ff;
}
.days-grid {
    display:grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 5px;
}

/* Appointment table */
.appt-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    text-align: center;
}
.appt-table th {
    background: #0076ba;
    color: white;
    padding: 10px;
}
.appt-table td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: justify;
}
.dis {
    max-width: 250px;
    word-wrap: break-word;
}

/* Buttons */
.accept-btn { background: #28a745; color: white; padding: 6px 12px; border:none; border-radius:6px; cursor:pointer; font-weight:bold; }
.reject-btn { background: #d9534f; color: white; padding: 6px 12px; border:none; border-radius:6px; cursor:pointer; font-weight:bold; }
.edit-btn, .save-btn, .cancel-btn { background: #0076ba; color: white; padding: 8px 14px; border:none; border-radius:6px; cursor:pointer; font-weight:bold; }
.cancel-btn { background:#555; }
.accept-btn:hover, .reject-btn:hover, .edit-btn:hover, .save-btn:hover, .cancel-btn:hover { opacity:0.85; }

/* Upload Section */

.upload-box {
    border:2px dashed #0076ba;
    border-radius:10px;
    padding:25px;
    text-align:center;
    background:#f9fcff;
    cursor:pointer;
    transition:0.2s;
}
.upload-box:hover { background:#e8f5ff; }
.upload-box input { display:none; }
.file-list { margin-top:20px; }
.file-card {
    background:#f9fcff;
    padding:15px;
    border-radius:8px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:10px;
    border-left:4px solid #0076ba;
    box-shadow:0 1px 5px rgba(0,0,0,0.08);
}
.file-info div { margin:2px 0; }
.badge {
    padding:4px 8px;
    border-radius:4px;
    color:#fff;
    font-size:12px;
    text-transform:uppercase;
    background:#0076ba;
    margin-right:8px;
}
.btn { padding:8px 14px; border:none; border-radius:5px; font-size:13px; cursor:pointer; margin-left:5px; }
.btn-download { background:#0076ba; color:white; }
.btn-download:hover { opacity:0.9; }
.btn-delete { background:#d9534f; color:white; }
.btn-delete:hover { opacity:0.9; }
/* Input & Select Styles */
.upload-section input[type="text"],
.upload-section select,
.upload-section input[type="file"] {
    width: 100%;
    padding: 10px 12px;
    margin: 8px 0 15px 0;
    border: 1.5px solid #ccc;
    border-radius: 8px;
    font-size: 14px;
    transition: 0.3s;
    box-sizing: border-box;
}

/* Focus effect */
.upload-section input[type="text"]:focus,
.upload-section select:focus,
.upload-section input[type="file"]:focus {
    border-color: #0076ba;
    outline: none;
    box-shadow: 0 0 5px rgba(0, 118, 186, 0.3);
}

/* File input styling */
.upload-section input[type="file"]::file-selector-button {
    background: #0076ba;
    color: #fff;
    border: none;
    padding: 8px 14px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: bold;
}
.upload-section input[type="file"]::file-selector-button:hover {
    background: #005f8a;
}

/* Upload Button */
.upload-section button {
    background-color: #0076ba;
    color: white;
    padding: 10px 18px;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    cursor: pointer;
    font-weight: bold;
    transition: 0.3s;
    margin-top: 5px;
}
.upload-section button:hover {
    background-color: #005f8a;
}

/* Optional: spacing between fields */
.upload-section label {
    font-weight: bold;
    margin-top: 10px;
    display: block;
}

/* Search Box */
.search-box {
    display: flex;
    margin-bottom: 20px;
}
.search-box input[type="text"] {
    flex: 1;
    padding: 10px 12px;
    border: 1.5px solid #ccc;
    border-radius: 8px 0 0 8px;
    font-size: 14px;
    outline: none;
    transition: 0.3s;
}
.search-box input[type="text"]:focus {
    border-color: #0076ba;
    box-shadow: 0 0 5px rgba(0,118,186,0.3);
}
.search-box button {
    padding: 10px 18px;
    border: none;
    background-color: #0076ba;
    color: white;
    font-weight: bold;
    border-radius: 0 8px 8px 0;
    cursor: pointer;
    transition: 0.3s;
}
.search-box button:hover {
    background-color: #005f8a;
}

/* Records Table */
.records-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}
.records-table th, .records-table td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}
.records-table th {
    background-color: #0076ba;
    color: white;
}
.records-table td {
    vertical-align: top;
}

/* File Buttons */
.records-table .btn-view {
    background-color: #0076ba;
    color: white;
    padding: 6px 12px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    margin-right: 5px;
    transition: 0.3s;
}
.records-table .btn-view:hover {
    background-color: #005f8a;
}


/* Chat container */
.chat-container {
    display: flex;
    height: 500px;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 0 15px rgba(0,0,0,0.1);
    overflow: hidden;
}

/* Sidebar */
.chat-sidebar {
    width: 250px;
    border-right: 1px solid #ddd;
    background: #f5f5f5;
    padding: 15px;
    display: flex;
    flex-direction: column;
}
.chat-sidebar h3 {
    margin-top: 0;
    color: #0076ba;
}
.chat-sidebar ul {
    list-style: none;
    padding: 0;
    margin: 10px 0 0 0;
    flex: 1;
    overflow-y: auto;
}
.chat-sidebar ul li {
    padding: 10px;
    cursor: pointer;
    border-radius: 8px;
    margin-bottom: 5px;
    transition: 0.3s;
}
.chat-sidebar ul li:hover {
    background: rgba(0,118,186,0.1);
}
.chat-sidebar ul li.active {
    background: #0076ba;
    color: white;
}

/* Chat window */
.chat-window {
    flex: 1;
    display: flex;
    flex-direction: column;
}
.chat-header {
    padding: 15px;
    background: #0076ba;
    color: white;
    font-weight: bold;
    font-size: 16px;
}
.chat-messages {
    flex: 1;
    padding: 15px;
    overflow-y: auto;
    background: #f9f9f9;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

/* Chat bubbles */
.message {
    max-width: 70%;
    padding: 10px 14px;
    border-radius: 12px;
    font-size: 14px;
    line-height: 1.4;
    word-wrap: break-word;
}
.message.patient {
    background: #e8f5ff;
    color: #0076ba;
    align-self: flex-start;
}
.message.doctor {
    background: #0076ba;
    color: white;
    align-self: flex-end;
}

/* Chat input */
.chat-input {
    display: flex;
    border-top: 1px solid #ddd;
    padding: 10px;
    background: #f5f5f5;
}
.chat-input input {
    flex: 1;
    padding: 10px 12px;
    border-radius: 8px;
    border: 1.5px solid #ccc;
    font-size: 14px;
    outline: none;
}
.chat-input input:focus {
    border-color: #0076ba;
}
.chat-input button {
    padding: 10px 18px;
    margin-left: 8px;
    border: none;
    background: #0076ba;
    color: white;
    font-weight: bold;
    border-radius: 8px;
    cursor: pointer;
    transition: 0.3s;
}
.chat-input button:hover {
    background: #005f8a;
}



.fees-box, .schedule-box {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 0 10px #ddd;
}

.fees-box p, .schedule-box p {
    font-size: 16px;
    margin-bottom: 10px;
}
.profile-pic {
  position: relative;
  width: 120px;  /* adjust size */
  height: 120px;
  border-radius: 50%;
  overflow: hidden;
  border: 2px solid #ccc; /* optional border */
}

.profile-pic img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.edit-icon {
  position: absolute;
  bottom: 5px;
  right: 5px;
  background-color: #0076ba;
  color: #fff;
  padding: 6px;
  border-radius: 50%;
  cursor: pointer;
  font-size: 16px;
  transition: background 0.3s, transform 0.3s;

}
.profile-pic-wrapper{
 
  position: relative;
  width: 150px;
  height: 150px;
  margin-bottom: 20px;
  justify-self: center;
  display: flex;
}
#edit-form {
    background: #fff;
    padding: 25px;
    width: 600px;
    height: 700px;
    margin-top: 20px;
    border-radius: 10px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    animation: fadeIn 0.3s ease-in-out;
    border-left: 5px solid #0076ba;
    z-index: 999999; /* force top */
    position: fixed; 
    margin: 0 !important;
    top: 50% !important;
    left: 50% !important;
    transform: translate(-50%, -50%) !important;
    overflow-y: auto;
    max-height: 610;

    
}
#edit-form input{
    width: 95%;
    padding: 10px 12px;
    margin-bottom: 15px;
    border: 1.5px solid #ccc;
    border-radius: 8px;
    font-size: 15px;
    transition: 0.25s ease;
    color: #333;
}









.dashboard-container {
            max-width: 1600px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            height: calc(100vh - 40px);
            display: flex;
            flex-direction: column;
        }

        /* Header */
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-left i {
            font-size: 28px;
        }

        .header-title h1 {
            font-size: 24px;
            font-weight: 600;
        }

        .header-title p {
            font-size: 14px;
            opacity: 0.9;
            margin-top: 2px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .doctor-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 16px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50px;
        }

        .doctor-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid white;
            object-fit: cover;
        }

        .doctor-name {
            font-weight: 600;
            font-size: 14px;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Main Content */
        .main-content {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        /* Conversations Sidebar */
        .conversations-sidebar {
            width: 380px;
            background: var(--bg-light);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
        }

        .sidebar-header {
            padding: 20px;
            background: white;
            border-bottom: 1px solid var(--border);
        }

        .sidebar-header h2 {
            font-size: 18px;
            color: var(--text);
            margin-bottom: 12px;
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 10px 40px 10px 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            outline: none;
        }

        .search-box input:focus {
            border-color: var(--primary);
        }

        .search-box i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
        }

        .conversations-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
        }

        .conversation-item {
            padding: 15px;
            background: white;
            border-radius: 12px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .conversation-item:hover {
            background: #f0f7ff;
            border-color: var(--primary);
        }

        .conversation-item.active {
            background: var(--primary);
            color: white;
        }

        .conversation-item.active .conversation-name,
        .conversation-item.active .last-message,
        .conversation-item.active .message-time {
            color: white;
        }

        .conversation-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
            flex-shrink: 0;
        }

        .conversation-item.active .conversation-avatar {
            border-color: white;
        }

        .conversation-details {
            flex: 1;
            min-width: 0;
        }

        .conversation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
        }

        .conversation-name {
            font-weight: 600;
            font-size: 15px;
            color: var(--text);
        }

        .message-time {
            font-size: 12px;
            color: var(--text-light);
        }

        .last-message {
            font-size: 13px;
            color: var(--text-light);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .unread-badge {
            background: var(--danger);
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: bold;
            flex-shrink: 0;
        }

        .conversation-item.active .unread-badge {
            background: white;
            color: var(--primary);
        }

        .no-conversations {
            text-align: center;
            color: var(--text-light);
            padding: 40px 20px;
        }

        .no-conversations i {
            font-size: 48px;
            opacity: 0.3;
            margin-bottom: 15px;
        }

        /* Chat Area */
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: white;
        }

        .chat-header {
            padding: 20px 30px;
            background: white;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .chat-user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
        }

        .chat-user-info h3 {
            font-size: 18px;
            color: var(--text);
            margin-bottom: 3px;
        }

        .chat-user-info p {
            font-size: 13px;
            color: var(--text-light);
        }

        .online-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            color: var(--success);
        }

        .online-dot {
            width: 8px;
            height: 8px;
            background: var(--success);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 30px;
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .message-group {
            display: flex;
            gap: 10px;
            max-width: 70%;
        }

        .message-group.sent {
            align-self: flex-end;
            flex-direction: row-reverse;
        }

        .message-group.received {
            align-self: flex-start;
        }

        .message-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
        }

        .message-content {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .message-bubble {
            padding: 12px 16px;
            border-radius: 18px;
            font-size: 14.5px;
            line-height: 1.5;
            word-wrap: break-word;
        }

        .message-group.sent .message-bubble {
            background: var(--sent-bg);
            color: #000;
            border-bottom-right-radius: 4px;
        }

        .message-group.received .message-bubble {
            background: var(--received-bg);
            color: var(--text);
            border: 1px solid var(--border);
            border-bottom-left-radius: 4px;
        }

        .message-timestamp {
            font-size: 11px;
            color: var(--text-light);
            padding: 0 5px;
        }

        .message-group.sent .message-timestamp {
            text-align: right;
        }

        .no-chat-selected {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: var(--text-light);
        }

        .no-chat-selected i {
            font-size: 80px;
            opacity: 0.2;
            margin-bottom: 20px;
        }

        .no-chat-selected h3 {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .no-chat-selected p {
            font-size: 14px;
        }

        /* Chat Input */
        .chat-input-area {
            padding: 20px 30px;
            background: white;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .chat-input-wrapper {
            flex: 1;
            display: flex;
            gap: 10px;
            align-items: center;
            background: var(--bg-light);
            border-radius: 25px;
            padding: 5px 5px 5px 20px;
        }

        .chat-input {
            flex: 1;
            border: none;
            background: transparent;
            padding: 10px 0;
            font-size: 14.5px;
            outline: none;
        }

        .send-btn {
            background: var(--primary);
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .send-btn:hover {
            background: var(--primary-dark);
            transform: scale(1.05);
        }

        .send-btn:disabled {
            background: var(--text-light);
            cursor: not-allowed;
            transform: none;
        }

        /* Loading State */
        .loading-spinner {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid var(--border);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Scrollbar Styling */
        .conversations-list::-webkit-scrollbar,
        .chat-messages::-webkit-scrollbar {
            width: 6px;
        }

        .conversations-list::-webkit-scrollbar-track,
        .chat-messages::-webkit-scrollbar-track {
            background: transparent;
        }

        .conversations-list::-webkit-scrollbar-thumb,
        .chat-messages::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 10px;
        }

        .conversations-list::-webkit-scrollbar-thumb:hover,
        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: var(--text-light);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            body {
                padding: 0;
            }

            .dashboard-container {
                border-radius: 0;
                height: 100vh;
            }

            .conversations-sidebar {
                width: 100%;
                display: none;
            }

            .conversations-sidebar.mobile-show {
                display: flex;
            }

            .chat-area.mobile-hide {
                display: none;
            }

            .message-group {
                max-width: 85%;
            }
        }


 /* ==================== UPLOAD SECTION - SAME STYLE AS PATIENT RECORDS TABLE ==================== */
.upload-section {
    background: white;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    margin: 30px auto;
    max-width: 1000px;
}

/* Section Titles */
.upload-section h1 {
    text-align: center;
    color: #0076ba;
    font-size: 26px;
    margin-bottom: 30px;
    font-weight: 600;
}

/* Blue & Green Boxes - Clean Cards */
.report-box, .presc-box {
    background: white;
    border-radius: 14px;
    padding: 28px;
    margin-bottom: 30px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.1);
    border-left: 6px solid #0076ba;
    transition: all 0.3s ease;
}

.presc-box {
    border-left-color: #27ae60;
}

.report-box:hover, .presc-box:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(0,0,0,0.15);
}

.report-box h2, .presc-box h2 {
    color: #0076ba;
    text-align: center;
    margin: 0 0 25px 0;
    font-size: 22px;
    font-weight: 600;
}

.presc-box h2 {
    color: #27ae60;
}

/* Form Fields - Same as Records Table */
.upload-section select,
.upload-section input[type="text"],
.upload-section input[type="file"],
.upload-section textarea {
    width: 100%;
    padding: 14px 16px;
    margin: 12px 0;
    border: 1.8px solid #ddd;
    border-radius: 10px;
    font-size: 15px;
    background: #fafafa;
    transition: all 0.3s;
    box-sizing: border-box;
}

.upload-section select:focus,
.upload-section input:focus,
.upload-section textarea:focus {
    border-color: #0076ba;
    background: white;
    box-shadow: 0 0 8px rgba(0, 118, 186, 0.2);
    outline: none;
}

.presc-box select:focus,
.presc-box input:focus,
.presc-box textarea:focus {
    border-color: #27ae60;
    box-shadow: 0 0 8px rgba(39, 174, 96, 0.2);
}

/* File Input Button - Beautiful */
.upload-section input[type="file"]::file-selector-button {
    background: #0076ba;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    margin-right: 10px;
    transition: 0.3s;
}

.upload-section input[type="file"]::file-selector-button:hover {
    background: #005f8a;
}

.presc-box input[type="file"]::file-selector-button {
    background: #27ae60;
}

.presc-box input[type="file"]::file-selector-button:hover {
    background: #1e8449;
}

/* Upload Buttons - Same as Table Buttons */
.upload-section button {
    width: 100%;
    padding: 16px;
    background: #0076ba;
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 17px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s;
    margin-top: 10px;
}

.upload-section button:hover {
    background: #005f8a;
    transform: translateY(-2px);
}

.presc-box button {
    background: #27ae60;
}

.presc-box button:hover {
    background: #1e8449;
}

/* Message Alert */
.message {
    padding: 16px;
    margin: 20px auto;
    max-width: 900px;
    border-radius: 10px;
    font-weight: bold;
    text-align: center;
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.message span[style*="red"] {
    background: #f8d7da !important;
    color: #721c24 !important;
    border-color: #f5c6cb !important;
}






</style>
</head>
<body>
<div class="topbar">Doctor Dashboard</div>

<div class="layout">
    <div class="sidebar">
        <a class="active" onclick="showSection('profile', this)">Manage Profile</a>
        <a onclick="showSection('availability', this)">My Appointments</a>
        <a onclick="showSection('upload', this)">Upload Reports & Prescriptions</a>
        <a onclick="showSection('records', this)">View Patient Records</a>
        <a href="chat_recieve.php">Secure Communication</a>
        <a onclick="showSection('fees', this)">Update Consultation Fees & Schedules</a>
        <a href="logout.php">Log out &nbsp; <i class="fa fa-sign-out" style="font-size:18px"></i></a>
        <a href="Home.php">Go to Home Page</a>
    </div>

    <div class="main">
        <div class="section" id="profile" style="display:block; position:relative;">

    <!-- Edit Button -->
    <div style="position:absolute; top:15px; right:20px;">
        <button class="edit-btn" onclick="edit()">Edit Profile</button>
    </div>

    <!-- Profile Picture -->
    <!-- PROFILE PICTURE – CLICK TO UPDATE -->
<div class="profile-pic-wrapper" style="text-align:center; margin-bottom:30px; position:relative; display:inline-block;">
    <?php
    $currentPic = !empty($doctors['profile_pic']) && file_exists($doctors['profile_pic'])
                  ? $doctors['profile_pic']
                  : 'user.jpg';
    ?>
    <div style="position:relative; display:inline-block;">
        <img src="<?php echo htmlspecialchars($currentPic); ?>?v=<?php echo time(); ?>" 
             alt="Profile Picture" 
             id="profileDisplay"
             style="width:160px; height:160px; border-radius:50%; object-fit:cover; border:5px solid #0076ba; cursor:pointer; box-shadow:0 8px 25px rgba(0,118,186,0.3); transition:0.3s;"
             onclick="document.getElementById('profilePicInput').click();">

        <!-- Pencil Icon Overlay -->
        <div style="position:absolute; bottom:8px; right:8px; background:rgba(0,118,186,0.9); color:white; width:40px; height:40px; border-radius:50%; display:flex; align-items:center; justify-content:center; cursor:pointer; box-shadow:0 4px 10px rgba(0,0,0,0.3);"
             onclick="document.getElementById('profilePicInput').click();">
            <i class="fa fa-camera" style="font-size:18px;"></i>
        </div>

        <!-- Hidden File Input -->
        <input type="file" 
               id="profilePicInput" 
               name="new_profile_pic" 
               accept="image/*" 
               style="display:none;" 
               onchange="uploadProfilePic(this)">
    </div>

    <div style="margin-top:12px; font-size:14px; color:#666;">
        Click photo to update
    </div>
</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profileDisplay').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

    <h2>Personal Details</h2>

    <div class="details-grid" id="profileDetails">
        <div><strong>Full Name:</strong></div><?php echo $doctors['doc_name']; ?>
        <div><strong>Age:</strong></div><?php echo $doctors['age']; ?>
        <div><strong>Gender:</strong></div><?php echo $doctors['gender']; ?>
        <div><strong>Contact Number:</strong></div><?php echo $doctors['contact']; ?>
        <div><strong>Address:</strong></div><?php echo $doctors['Address']; ?>
        <div><strong>Specialization:</strong></div><?php echo $doctors['specialization']; ?>
        <div><strong>Experience:</strong></div><?php echo $doctors['experience']; ?>
        <div><strong>Qualifications: </strong></div><?php echo $doctors['qualification']; ?>
    </div>

    <!-- Editable Form (Hidden by default) -->
 
</div>

        <!-- Availability Section -->
        <div class="section" id="availability">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h2>Availability & Appointments</h2>
                <!-- <button class="edit-btn" onclick="toggleAvailabilityEdit()">Edit Availability</button> -->
            </div>
            <div class="availability-box">
    <strong>Current Status:</strong>
    <label class="switch">
        <input type="checkbox" id="statusToggle" <?php echo ($doctors['status'] ?? 'Available') === 'Available' ? 'checked' : ''; ?>>
        <span class="slider round"></span>
    </label>
    <span id="statusText" style="font-weight:bold; color:#0076ba;">
        <?php echo ($doctors['status'] ?? 'Available') === 'Available' ? 'Available Now' : 'Not Available Now'; ?>
    </span>

    <p id="currentAvailability" style="margin-top:10px; font-size:15px; color:#333; background:#f0f8ff; padding:10px; border-radius:8px;">
        <?php
        $avail = $doctors['availability'] ?? '';
        if ($avail && preg_match('/^(.+?)\s+from\s+([\d:]+)\s+to\s+([\d:]+)$/', $avail, $m)) {
            echo "<strong>Last Schedule:</strong> " . htmlspecialchars($m[1]) . 
                 " from " . formatTime12($m[2]) . " to " . formatTime12($m[3]);
        } elseif ($avail) {
            echo "<strong>Last Schedule:</strong> " . htmlspecialchars($avail);
        } else {
            echo "No schedule set yet.";
        }
        ?>
    </p>
</div>
            <form method="POST">

            <div id="availabilityEditForm" class="availability-edit">
                <h3>Edit Availability</h3>
                <label><strong>Select Available Days:</strong></label>
                <div class="days-grid">
                    <label><input type="checkbox" checked> Monday</label>
                    <label><input type="checkbox" checked> Tuesday</label>
                    <label><input type="checkbox" checked> Wednesday</label>
                    <label><input type="checkbox" checked> Thursday</label>
                    <label><input type="checkbox" checked> Friday</label>
                    <label><input type="checkbox"> Saturday</label>
                    <label><input type="checkbox"> Sunday</label>
                </div>
                <br>
                <label><strong>Available Time Range:</strong></label><br>
                <input type="time"> to <input type="time"><br><br>
                <button class="save-btn" onclick="saveAvailability()">Save Changes</button>
                <button class="cancel-btn" onclick="toggleAvailabilityEdit()">Cancel</button>
            </div>
  
  
  </form>
<?php
// =============== GET REAL doctor_id (PRIMARY KEY FROM doctors TABLE) ===============
$doc_id_stmt = $conn->prepare("SELECT id FROM doctors WHERE userId = ?");
$doc_id_stmt->bind_param("i", $user_id);
$doc_id_stmt->execute();
$doc_id_stmt->bind_result($doctor_id);
if (!$doc_id_stmt->fetch()) {
    die("Error: Doctor ID not found in database. Please contact admin.");
}
$doc_id_stmt->close();

// =============== FETCH APPOINTMENTS - FINAL FIXED VERSION ===============
$appointments_query = "
    SELECT a.*, p.fullname AS patient_name
    FROM appointment a
    JOIN patients p ON a.patient_id = p.patientId
    WHERE a.doctor_id = ?
    ORDER BY a.date DESC, a.time DESC";

$stmt_appt = $conn->prepare($appointments_query);
if (!$stmt_appt) {
    die("Prepare failed: " . $conn->error);
}

$stmt_appt->bind_param("i", $doctor_id);
$stmt_appt->execute();
$result = $stmt_appt->get_result();
$appointment_rows = $result->fetch_all(MYSQLI_ASSOC);
$stmt_appt->close();

// Debug line - you can remove later
// echo "<!-- Debug: Found " . count($appointment_rows) . " appointments for doctor_id = $doctor_id -->";
?>

<h2 class="section-title">Your Appointments</h2>

<?php if (count($appointment_rows) > 0): ?>
    <table class="appt-table">
        <thead>
            <tr>
                <th>Patient Name</th>
                <th>Date</th>
                <th>Time</th>
                <th>Concern</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($appointment_rows as $appt): ?>
                <tr>
                    <td><?= htmlspecialchars($appt['patient_name']) ?></td>
                    <td><?= date('d M Y', strtotime($appt['date'])) ?></td>
                    <td><?= date('h:i A', strtotime($appt['time'])) ?></td>
                    <td class="dis"><?= htmlspecialchars($appt['brief_concern']) ?></td>
                    <td>
                        <?php
                        $status = $appt['status'];
                        $bg = $status == 'Accepted' ? 'green' : ($status == 'Rejected' ? '#d9534f' : '#ff9800');
                        ?>
                        <span style="padding:6px 12px; border-radius:6px; color:white; background:<?= $bg ?>; font-weight:bold;">
                            <?= ucfirst($status) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($status == 'Pending'): ?>
                            <button class="accept-btn" onclick="updateStatus(<?= $appt['id'] ?>, 'Accepted')">Accept</button>
                            <button class="reject-btn" onclick="updateStatus(<?= $appt['id'] ?>, 'Rejected')">Reject</button>
                        <?php else: ?>
                            <i style="color:#666;"><?= ucfirst($status) ?></i>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <div style="text-align:center; padding:80px 20px; color:#999;">
        <i class="fa fa-calendar-times" style="font-size:80px; opacity:0.3;"></i>
        <h3 style="margin:25px 0 10px; color:#777;">No appointments booked yet</h3>
        <p>Your upcoming appointments will appear here once patients book with you.</p>
    </div>
<?php endif; ?>
</div>
     <?php if ($showSuccessAlert): ?>
    <script>
        alert("<?= addslashes($alertMessage) ?>");
    </script>
<?php endif; ?>

<div class="section" id="upload">
    <div class="upload-section">
        <h1>Upload Medical Reports & Prescriptions</h1>

       

        <!-- Medical Report - Blue -->
        <div class="report-box">
            <h2>Upload Medical Report</h2>
            <form method="POST" enctype="multipart/form-data">
                <select name="appointment_id_report" required>
                    <option value="">-- Select Patient & Appointment --</option>
                    <?php 
                    $appointments->data_seek(0);
                    while ($row = $appointments->fetch_assoc()): ?>
                        <option value="<?= $row['id'] ?>">
                            <?= htmlspecialchars($row['fullname']) ?> - <?= date('d M Y', strtotime($row['date'])) ?> <?= date('h:i A', strtotime($row['time'])) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <input type="text" name="report_name" placeholder="Report Name (e.g. Blood Test Report)" value="Medical Report">
                <input type="file" name="report_file" accept=".pdf,.jpg,.jpeg,.png" required>
                <button type="submit" name="upload_report">Upload Report</button>
            </form>
        </div>

        <!-- Prescription - Green -->
        <div class="presc-box">
            <h2>Upload Prescription</h2>
            <form method="POST" enctype="multipart/form-data">
                <select name="appointment_id_presc" required>
                    <option value="">-- Select Patient & Appointment --</option>
                    <?php 
                    $appointments->data_seek(0);
                    while ($row = $appointments->fetch_assoc()): ?>
                        <option value="<?= $row['id'] ?>">
                            <?= htmlspecialchars($row['fullname']) ?> - <?= date('d M Y', strtotime($row['date'])) ?> <?= date('h:i A', strtotime($row['time'])) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <textarea name="notes" placeholder="Doctor's instructions (optional)" rows="5"></textarea>
                <input type="file" name="presc_file" accept=".pdf,.jpg,.jpeg,.png" required>
                <button type="submit" name="upload_prescription">Upload Prescription</button>
            </form>
        </div>
    </div>
</div>
        <!-- END OF UPLOAD SECTION -->
        <div class="section" id="records">
    <h2>Patient Records</h2>

    <!-- Search Box -->
    <div class="search-box">
        <input type="text" id="searchPatient" placeholder="Search patient by name..." onkeyup="filterPatients()">
        <button><i class="fa fa-search"></i></button>
    </div>

    <!-- Patient Records Table -->
    <table class="records-table">
        <thead>
            <tr>
                <th>Patient Name</th>
                <th>Date of Birth</th>
                <th>Gender</th>
                <th>Contact</th>
                <th>Blood Group</th>
                <th>Allergies</th>
                <th>Home Phone</th>
                <th>Hand Phone</th>
            </tr>
        </thead>
        <tbody id="patientRecordsBody">
            <?php
            // Get current doctor's real ID (primary key from doctors table)
            $stmt_doc = $conn->prepare("SELECT id FROM doctors WHERE userId = ?");
            $stmt_doc->bind_param("i", $user_id);
            $stmt_doc->execute();
            $stmt_doc->bind_result($current_doctor_id);
            $stmt_doc->fetch();
            $stmt_doc->close();

            // Fetch all patients who have appointments with this doctor
            $sql = "
                SELECT DISTINCT
                    p.fullname,
                    p.date_of_birth,
                    p.gender,
                    u.email_phone AS contact,
                    COALESCE(me.blood_group, 'Not Set') AS blood_group,
                    COALESCE(me.allergies, 'None') AS allergies,
                    COALESCE(me.home, 'Not Set') AS home_phone,
                    COALESCE(me.hand_phone, 'Not Set') AS hand_phone,
                    p.patientId
                FROM appointment a
                JOIN patients p ON a.patient_id = p.patientId
                JOIN users u ON p.userId = u.userId
                LEFT JOIN me_and_ec me ON me.patientId = p.userId
                WHERE a.doctor_id = ?
                ORDER BY p.fullname ASC
            ";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $current_doctor_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                echo "<tr><td colspan='8' style='text-align:center; padding:60px; color:#999;'>
                        <i class='fa fa-users' style='font-size:60px; opacity:0.3; display:block; margin-bottom:15px;'></i>
                        No patients have booked appointments with you yet.
                      </td></tr>";
            } else {
                while ($row = $result->fetch_assoc()) {
                    $dob = $row['date_of_birth'] ? date('d M Y', strtotime($row['date_of_birth'])) : 'Not Set';
                    echo "<tr>
                        <td><strong>" . htmlspecialchars($row['fullname']) . "</strong></td>
                        <td>$dob</td>
                        <td>" . htmlspecialchars($row['gender']) . "</td>
                        <td>" . htmlspecialchars($row['contact']) . "</td>
                        <td><span style='background:#d32f2f; color:white; padding:4px 10px; border-radius:12px; font-size:12px;'>" . htmlspecialchars($row['blood_group']) . "</span></td>
                        <td>" . htmlspecialchars($row['allergies']) . "</td>
                        <td>" . htmlspecialchars($row['home_phone']) . "</td>
                        <td>" . htmlspecialchars($row['hand_phone']) . "</td>
                    </tr>";
                }
            }
            $stmt->close();
            ?>
        </tbody>
    </table>
</div>

<script>
// Live Search Filter
function filterPatients() {
    let input = document.getElementById("searchPatient");
    let filter = input.value.toLowerCase();
    let table = document.getElementById("patientRecordsBody");
    let tr = table.getElementsByTagName("tr");

    for (let i = 0; i < tr.length; i++) {
        let td = tr[i].getElementsByTagName("td")[0]; // First column = Name
        if (td) {
            let txtValue = td.textContent || td.innerText;
            tr[i].style.display = txtValue.toLowerCase().indexOf(filter) > -1 ? "" : "none";
        }
    }
}
</script>

<style>
/* Make table responsive on small screens */
@media (max-width: 768px) {
    .records-table {
        font-size: 13px;
    }
    .records-table th, .records-table td {
        padding: 8px 6px;
    }
    .search-box input {
        font-size: 14px;
    }
}
</style>
<!-- <div class="dashboard-container">
        
        <div class="dashboard-header">
            <div class="header-left">
                <i class="fas fa-comments"></i>
                <div class="header-title">
                    <h1>Secure Communication</h1>
                    <p>Manage patient conversations</p>
                </div>
            </div>
            <div class="header-right">
                <div class="doctor-profile">
                    <img src="<?php echo htmlspecialchars($doctorInfo['profile_pic'] ?? 'user.jpg'); ?>" 
                         alt="Doctor" 
                         class="doctor-avatar"
                         onerror="this.src='user.jpg'">
                    <span class="doctor-name">Dr. <?php echo htmlspecialchars($doctorInfo['doc_name'] ?? 'Doctor'); ?></span>
                </div>
                <button class="logout-btn" onclick="window.location.href='logout.php'">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </div>
        </div> -->

      
<div class="section" id="fees">
    <h2>Consultation Fees & Schedules</h2>

    <div class="fees-box">
        <h3>Current Consultation Fees</h3>
        <p id="currentFees">Standard Consultation: <div>Rs <?php echo $doctors['fees']; ?>/=</div> </p>
       
      <form method="POST">
        <div id="feesEditForm" class="availability-edit">
            <label><strong>Update Fee (LKR):</strong></label><br>
            <input type="number" id="feeInput" value="2500" min="0" name="ufee"><br><br>
            <label><strong>Update Date :</strong></label><br>
            <input type="text" id="feeInput" name="udate"><br><br>
            <label><strong>Update time :</strong></label><br>
            <input type="time" id="feeInput" name="utime[]"> to <input type="time" id="feeInput" name="utime[]"><br><br>
            <input class="save-btn" onclick="saveFees()" name="aupdate" type="submit" value="Update">
            <button class="cancel-btn" onclick="toggleFeesEdit()">Cancel</button>
        </div>
     </form>
    

    <div  style="margin-top: 25px;">
        <h3>Available Schedule</h3>
        <p id="currentSchedule">
    <strong>
        <?php 
        if (!empty($doctors['availability'])) {
            // If availability contains "from" and "to", format nicely
            if (preg_match('/(.+) from (.+) to (.+)/', $doctors['availability'], $matches)) {
                $date = $matches[1];
                $from = formatTime12($matches[2]);
                $to = formatTime12($matches[3]);
                echo "$date from $from to $to";
            } else {
                // Fallback: show raw if format is different
                echo htmlspecialchars($doctors['availability']);
            }
        } else {
            echo "Not set";
        }
        ?>
    </strong>
</p>
        <button class="edit-btn" onclick="toggleFeesEdit()">Edit Schedule</button>

          

    </div>
</div>


    </div>
</div>

<form method = "post" style = "display: none;" id = "edit-form">
  <h2>Edit Personal Details</h2>
  <label>Full Name</label><br>
  <input type="text" id="editFullName"  name="ndname"><br>
        <label>Age (years)</label><br>
        <input type="number" id="editDOB" name="ndage"><br>
        <label>Gender</label><br>
        <select id="editGender" name="ndgender"><br>
            <option value="Male" selected>Male</option>
            <option value="Female">Female</option>
        </select><br>
        <label>Contact Number</label><br>
        <input type="text" id="editContact"  name="ndcontact"><br>
        <label>Address</label><br>
        <input type="text" id="editAddress"  name="ndaddress"><br>
        <label>Specialization</label><br>
        <input type="text" id="editSpecialization"  name="ndspec"><br>
        <label>Experience (years)</label><br>
        <input type="number" id="editExperience" name="ndexp"><br>
        <label>Qualification </label><br>
        <input type="text" id="editExperience" name="ndqualify"><br>
        
    <input type="submit" name="update" value="Update">
    <input type="submit" name="cancel" value="Cancel" onclick = "cancel()">
 </form>   

    <script>
    const form = document.getElementById("edit-form");
    function edit(){
        
        
         if (form.style.display = "none"){
            form.style.display = "block";
         }
         else{
            form.style.display = "none";
         }
    }
    function cancel(){
      form.style.display = "none";
    }
   </script>

<script>
function showSection(sectionId, link){
    document.querySelectorAll('.section').forEach(s => s.style.display='none');
    document.getElementById(sectionId).style.display='block';
    document.querySelectorAll('.sidebar a').forEach(a => a.classList.remove('active'));
    link.classList.add('active');
}

function toggleAvailabilityEdit() {
    let form = document.getElementById("availabilityEditForm");
    form.style.display = (form.style.display === "none" || form.style.display === "") ? "block" : "none";
}















function toggleSchedueleEdit() {
    let form = document.getElementById("availabilityEditForm");
    form.style.display = (form.style.display === "none" || form.style.display === "") ? "block" : "none";
}







document.getElementById("statusToggle").addEventListener("change", function() {
    document.getElementById("statusText").innerText = this.checked ? "Available Now" : "Not Available";
});

function saveAvailability() {
    let dayLabels = document.querySelectorAll('.days-grid input[type="checkbox"]');
    let selected = [];
    dayLabels.forEach(d => { if(d.checked) selected.push(d.parentNode.textContent.trim().slice(0,3)); });
    let timeInputs = document.querySelectorAll("#availabilityEditForm input[type='time']");
    let from = timeInputs[0].value;
    let to = timeInputs[1].value;
    function formatTime(t){ let [h,m]=t.split(":"); let hour=parseInt(h); let ampm=hour>=12?"PM":"AM"; hour=hour%12||12; return `${hour}:${m} ${ampm}`;}
    document.getElementById("currentAvailability").innerText = `Available: ${selected.join(" – ")}, ${formatTime(from)} - ${formatTime(to)}`;
    toggleAvailabilityEdit();
}

/* Upload Files */
function fetchAppointments(patientName, dropdownId) {
    const dropdown = document.getElementById(dropdownId);
    dropdown.innerHTML = '<option value="">-- Select Appointment --</option>';
    if(!patientName) return;

    const dummyAppointments = {
        "John Perera": [
            {id:1, date:"2025-11-28 10:00"},
            {id:2, date:"2025-12-01 14:00"}
        ],
        "Malithi Silva": [
            {id:3, date:"2025-11-29 11:30"}
        ]
    };

    const appts = dummyAppointments[patientName] || [];
    appts.forEach(a => {
        let opt = document.createElement("option");
        opt.value = a.id;
        opt.textContent = a.date;
        dropdown.appendChild(opt);
    });
}

document.getElementById("patientNameReport").addEventListener("input", function(){
    fetchAppointments(this.value, "appointmentSelectReport");
});
document.getElementById("patientNamePresc").addEventListener("input", function(){
    fetchAppointments(this.value, "appointmentSelectPresc");
});

function uploadReport(){
    const patient = document.getElementById("patientNameReport").value;
    const apptId = document.getElementById("appointmentSelectReport").value;
    const fileInput = document.getElementById("fileUploadReport");
    if(!patient || !apptId || !fileInput.files.length){
        alert("Please fill all fields and select a file."); return;
    }
    const file = fileInput.files[0];
    const list = document.getElementById("reportList");
    const card = document.createElement("div");
    card.className = "file-card";
    card.innerHTML = `<div class="file-info"><span class="badge">REPORT</span><strong>${file.name}</strong></div>
                      <div><button class="btn btn-download" onclick="alert('Download triggered')">Download</button>
                      <button class="btn btn-delete" onclick="this.parentElement.parentElement.remove()">Delete</button></div>`;
    list.appendChild(card);
    alert(`File '${file.name}' uploaded for appointment ID ${apptId}`);
}

function uploadPrescription(){
    const patient = document.getElementById("patientNamePresc").value;
    const apptId = document.getElementById("appointmentSelectPresc").value;
    const fileInput = document.getElementById("fileUploadPresc");
    if(!patient || !apptId || !fileInput.files.length){
        alert("Please fill all fields and select a file."); return;
    }
    const file = fileInput.files[0];
    const list = document.getElementById("prescList");
    const card = document.createElement("div");
    card.className = "file-card";
    card.innerHTML = `<div class="file-info"><span class="badge">PRESC</span><strong>${file.name}</strong></div>
                      <div><button class="btn btn-download" onclick="alert('Download triggered')">Download</button>
                      <button class="btn btn-delete" onclick="this.parentElement.parentElement.remove()">Delete</button></div>`;
    list.appendChild(card);
    alert(`Prescription '${file.name}' uploaded for appointment ID ${apptId}`);
}
</script>


<script>
// Dummy patient records data
const patientRecords = [
    {
        name: "John Perera",
        dob: "1998-05-14",
        gender: "Male",
        contact: "0711234567",
        reports: ["BloodTest.pdf", "Xray.jpg"],
        prescriptions: ["Prescription1.pdf"]
    },
    {
        name: "Malithi Silva",
        dob: "2000-03-22",
        gender: "Female",
        contact: "0722345678",
        reports: ["MRI.pdf"],
        prescriptions: ["Prescription2.pdf", "Prescription3.pdf"]
    }
];

// Populate table
function populateRecords(records) {
    const tbody = document.getElementById("recordsBody");
    tbody.innerHTML = "";
    records.forEach(patient => {
        const tr = document.createElement("tr");

        const reportsBtns = patient.reports.map(r => 
            `<button class="btn-view" onclick="alert('Download ${r}')">${r}</button>`).join(" ");
        const prescBtns = patient.prescriptions.map(p => 
            `<button class="btn-view" onclick="alert('Download ${p}')">${p}</button>`).join(" ");

        tr.innerHTML = `
            <td>${patient.name}</td>
            <td>${patient.dob}</td>
            <td>${patient.gender}</td>
            <td>${patient.contact}</td>
            <td>${reportsBtns || "-"}</td>
            <td>${prescBtns || "-"}</td>
        `;
        tbody.appendChild(tr);
    });
}

// Initial load
populateRecords(patientRecords);

// Search function
function searchPatientRecords() {
    const query = document.getElementById("searchPatient").value.toLowerCase();
    const filtered = patientRecords.filter(p => p.name.toLowerCase().includes(query));
    populateRecords(filtered);
}
</script>


<script>
// Dummy patient chat data
const patients = [
    {name: "John Perera", id: 1},
    {name: "Malithi Silva", id: 2},
    {name: "Namal Fernando", id: 3}
];

const chats = {
    1: [
        {sender:"patient", text:"Hello Doctor, I need advice."},
        {sender:"doctor", text:"Hi John, sure. How can I help?"}
    ],
    2: [
        {sender:"patient", text:"Doctor, my headache persists."}
    ],
    3: [
        {sender:"patient", text:"I need my test results."},
        {sender:"doctor", text:"I will send them shortly."}
    ]
};

// Populate patient list
const patientList = document.getElementById("patientList");
patients.forEach(p => {
    const li = document.createElement("li");
    li.textContent = p.name;
    li.dataset.id = p.id;
    li.onclick = () => selectPatient(p.id, li);
    patientList.appendChild(li);
});

let selectedPatientId = null;
function selectPatient(id, liElement) {
    selectedPatientId = id;

    // Highlight selected patient
    document.querySelectorAll("#patientList li").forEach(li => li.classList.remove("active"));
    liElement.classList.add("active");

    document.getElementById("chatPatientName").innerText = liElement.textContent;

    // Enable input
    document.getElementById("messageInput").disabled = false;
    document.getElementById("sendBtn").disabled = false;

    // Load chat messages
    loadMessages();
}

function loadMessages() {
    const chatBox = document.getElementById("chatMessages");
    chatBox.innerHTML = "";
    if(!selectedPatientId) return;
    const msgs = chats[selectedPatientId] || [];
    msgs.forEach(m => {
        const div = document.createElement("div");
        div.className = `message ${m.sender}`;
        div.textContent = m.text;
        chatBox.appendChild(div);
    });
    chatBox.scrollTop = chatBox.scrollHeight;
}

// Send message
function sendMessage() {
    const input = document.getElementById("messageInput");
    const text = input.value.trim();
    if(!text || !selectedPatientId) return;
    if(!chats[selectedPatientId]) chats[selectedPatientId] = [];
    chats[selectedPatientId].push({sender:"doctor", text});
    input.value = "";
    loadMessages();
}
</script>



<script>
// Fees Edit
function toggleFeesEdit() {
    const form = document.getElementById("feesEditForm");
    form.style.display = (form.style.display === "none" || form.style.display === "") ? "block" : "none";
}

// function saveFees() {
//     const fee = document.getElementById("feeInput").value;
//     if(fee === "" || fee < 0){ alert("Enter a valid fee."); return; }
//     document.getElementById("currentFees").innerHTML = `Standard Consultation: <strong>LKR ${fee}</strong>`;
//     toggleFeesEdit();
// }

// Schedule Edit
function toggleScheduleEdit() {
    const form = document.getElementById("scheduleEditForm");
    form.style.display = (form.style.display === "none" || form.style.display === "") ? "block" : "none";
}

// function saveSchedule() {
//     let dayLabels = document.querySelectorAll('#scheduleEditForm .days-grid input[type="checkbox"]');
//     let selectedDays = [];
//     dayLabels.forEach(d => { if(d.checked) selectedDays.push(d.parentNode.textContent.trim().slice(0,3)); });

//     let fromTime = document.getElementById("scheduleFrom").value;
//     let toTime = document.getElementById("scheduleTo").value;

//     if(!fromTime || !toTime){ alert("Select valid time range."); return; }

//     function formatTime(t){ 
//         let [h,m] = t.split(":"); 
//         let hour = parseInt(h); 
//         let ampm = hour >= 12 ? "PM" : "AM"; 
//         hour = hour % 12 || 12; 
//         return `${hour}:${m} ${ampm}`; 
//     }

//     document.getElementById("currentSchedule").innerText = `${selectedDays.join("–")}: ${formatTime(fromTime)} - ${formatTime(toTime)}`;
//     toggleScheduleEdit();
// }
</script>



<script>

function toggleProfileEdit() {
    const form = document.getElementById("profileEditForm");
    form.style.display = (form.style.display === "none" || form.style.display === "") ? "block" : "none";
}

function saveProfile() {
    // Update profile display with form values
    document.getElementById("fullName").innerText = document.getElementById("editFullName").value;
    document.getElementById("dob").innerText = document.getElementById("editDOB").value;
    document.getElementById("gender").innerText = document.getElementById("editGender").value;
    document.getElementById("contact").innerText = document.getElementById("editContact").value;
    document.getElementById("address").innerText = document.getElementById("editAddress").value;
    document.getElementById("specialization").innerText = document.getElementById("editSpecialization").value;
    document.getElementById("experience").innerText = document.getElementById("editExperience").value + " Years";

    toggleProfileEdit();
}

// Profile Picture Upload
function uploadProfilePic() {
    document.getElementById("profilePicInput").click();
}

document.getElementById("profilePicInput").addEventListener("change", function() {
    const file = this.files[0];
    if(!file) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        document.querySelector(".profile-pic").src = e.target.result;
        alert("Profile picture updated!");
        // Optional: Here you can also send the file to the server via AJAX to save permanently
    }
    reader.readAsDataURL(file);
});

</script>



<script>
// Toggle Availability Status with AJAX
document.getElementById("statusToggle").addEventListener("change", function() {
    const isChecked = this.checked;
    const newStatus = isChecked ? "Available" : "Not Available";
    
    // Update text instantly
    document.getElementById("statusText").textContent = isChecked ? "Available Now" : "Not Available Now";
    document.getElementById("statusText").style.color = isChecked ? "#0076ba" : "#d9534f";

    // Send to server
    fetch("", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "toggle_status=" + newStatus
    });
});
</script>

<script>
// Auto-upload when doctor selects a new photo
function uploadProfilePic(input) {
    if (!input.files || !input.files[0]) return;

    const file = input.files[0];
    const allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    if (!allowed.includes(file.type)) {
        alert('Only JPG, PNG, or GIF images allowed.');
        return;
    }
    if (file.size > 5 * 1024 * 1024) {
        alert('Image must be under 5MB.');
        return;
    }

    // Preview instantly
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('profileDisplay').src = e.target.result;
    }
    reader.readAsDataURL(file);

    // Upload via AJAX
    const formData = new FormData();
    formData.append('new_profile_pic', file);
    formData.append('upload_profile_pic', 'true');

    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        // Optional: show success
        const img = document.getElementById('profileDisplay');
        img.style.border = '5px solid #28a745';
        setTimeout(() => img.style.border = '5px solid #0076ba', 2000);
    })
    .catch(() => {
        alert('Upload failed. Please try again.');
        location.reload();
    });
}
</script>


















<script>
        class DoctorMessaging {
            constructor() {
                this.currentChatUserId = null;
                this.currentChatUserName = '';
                this.currentChatUserAvatar = 'user.jpg';
                this.conversations = [];
                this.messageCheckInterval = null;
                this.conversationCheckInterval = null;
                
                this.init();
            }

            init() {
                this.loadConversations();
                
                // Refresh conversations every 10 seconds
                this.conversationCheckInterval = setInterval(() => {
                    this.loadConversations(true);
                }, 10000);

                // Search functionality
                document.getElementById('searchConversations').addEventListener('input', (e) => {
                    this.filterConversations(e.target.value);
                });
            }

            async loadConversations(silent = false) {
                try {
                    const response = await fetch('get_doctor_conversations.php');
                    const data = await response.json();

                    if (data.success) {
                        this.conversations = data.conversations;
                        this.renderConversations();
                    } else {
                        if (!silent) {
                            this.showConversationsError('Failed to load conversations');
                        }
                    }
                } catch (error) {
                    console.error('Error loading conversations:', error);
                    if (!silent) {
                        this.showConversationsError('Network error');
                    }
                }
            }

            renderConversations() {
                const container = document.getElementById('conversationsList');
                
                if (this.conversations.length === 0) {
                    container.innerHTML = `
                        <div class="no-conversations">
                            <i class="fas fa-inbox"></i>
                            <p>No conversations yet</p>
                        </div>`;
                    return;
                }

                container.innerHTML = '';
                
                this.conversations.forEach(conv => {
                    const item = document.createElement('div');
                    item.className = `conversation-item ${conv.user_id === this.currentChatUserId ? 'active' : ''}`;
                    item.onclick = () => this.openChat(conv.user_id, conv.name, conv.avatar);
                    
                    item.innerHTML = `
                        <img src="${this.escapeHtml(conv.avatar)}" 
                             alt="${this.escapeHtml(conv.name)}" 
                             class="conversation-avatar"
                             onerror="this.src='user.jpg'">
                        <div class="conversation-details">
                            <div class="conversation-header">
                                <span class="conversation-name">${this.escapeHtml(conv.name)}</span>
                                <span class="message-time">${this.formatTime(conv.last_message_time)}</span>
                            </div>
                            <div class="last-message">${this.escapeHtml(conv.last_message || 'No messages yet')}</div>
                        </div>
                        ${conv.unread_count > 0 ? `<span class="unread-badge">${conv.unread_count}</span>` : ''}
                    `;
                    
                    container.appendChild(item);
                });
            }

            filterConversations(searchTerm) {
                const items = document.querySelectorAll('.conversation-item');
                const term = searchTerm.toLowerCase();
                
                items.forEach(item => {
                    const name = item.querySelector('.conversation-name').textContent.toLowerCase();
                    item.style.display = name.includes(term) ? 'flex' : 'none';
                });
            }

            showConversationsError(message) {
                document.getElementById('conversationsList').innerHTML = `
                    <div class="no-conversations">
                        <i class="fas fa-exclamation-circle"></i>
                        <p>${this.escapeHtml(message)}</p>
                    </div>`;
            }

            openChat(userId, userName, userAvatar) {
                this.currentChatUserId = userId;
                this.currentChatUserName = userName;
                this.currentChatUserAvatar = userAvatar || 'user.jpg';

                // Update active conversation
                document.querySelectorAll('.conversation-item').forEach(item => {
                    item.classList.remove('active');
                });
                event.currentTarget.classList.add('active');

                // Show chat interface
                this.showChatInterface();
                this.loadMessages();

                // Start auto-refresh for messages
                if (this.messageCheckInterval) {
                    clearInterval(this.messageCheckInterval);
                }
                this.messageCheckInterval = setInterval(() => {
                    this.loadMessages(true);
                }, 3000);
            }

            showChatInterface() {
                const chatArea = document.getElementById('chatArea');
                chatArea.innerHTML = `
                    <div class="chat-header">
                        <img src="${this.escapeHtml(this.currentChatUserAvatar)}" 
                             alt="${this.escapeHtml(this.currentChatUserName)}" 
                             class="chat-user-avatar"
                             onerror="this.src='user.jpg'">
                        <div class="chat-user-info">
                            <h3>${this.escapeHtml(this.currentChatUserName)}</h3>
                            <p class="online-status">
                                <span class="online-dot"></span>
                                Active
                            </p>
                        </div>
                    </div>
                    <div class="chat-messages" id="chatMessages">
                        <div class="loading-spinner">
                            <div class="spinner"></div>
                        </div>
                    </div>
                    <div class="chat-input-area">
                        <div class="chat-input-wrapper">
                            <input type="text" 
                                   id="messageInput" 
                                   class="chat-input" 
                                   placeholder="Type your message..."
                                   autocomplete="off">
                            <button class="send-btn" id="sendBtn">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </div>
                `;

                // Attach event listeners
                document.getElementById('sendBtn').addEventListener('click', () => this.sendMessage());
                document.getElementById('messageInput').addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') this.sendMessage();
                });
            }

            async loadMessages(silent = false) {
                if (!this.currentChatUserId) return;

                try {
                    const response = await fetch(`get_messages.php?other_user=${this.currentChatUserId}`);
                    const data = await response.json();

                    if (data.success) {
                        this.renderMessages(data.messages);
                        
                        // Refresh conversations to update unread count
                        if (!silent) {
                            this.loadConversations(true);
                        }
                    } else {
                        if (!silent) {
                            this.showMessagesError('Failed to load messages');
                        }
                    }
                } catch (error) {
                    console.error('Error loading messages:', error);
                    if (!silent) {
                        this.showMessagesError('Network error');
                    }
                }
            }

            renderMessages(messages) {
                const container = document.getElementById('chatMessages');
                
                if (!messages || messages.length === 0) {
                    container.innerHTML = `
                        <div style="text-align:center;color:#999;margin-top:100px;">
                            <i class="fas fa-comments" style="font-size:48px;opacity:0.3;margin-bottom:15px;"></i>
                            <p>No messages yet. Start the conversation!</p>
                        </div>`;
                    return;
                }

                const isScrolledToBottom = container.scrollHeight - container.clientHeight <= container.scrollTop + 1;

                container.innerHTML = '';
                
                messages.forEach(msg => {
                    const messageGroup = document.createElement('div');
                    messageGroup.className = `message-group ${msg.is_sent ? 'sent' : 'received'}`;
                    
                    const avatar = msg.is_sent ? '<?php echo htmlspecialchars($doctorInfo['profile_pic'] ?? 'user.jpg'); ?>' : this.currentChatUserAvatar;
                    
                    messageGroup.innerHTML = `
                        <img src="${this.escapeHtml(avatar)}" 
                             alt="Avatar" 
                             class="message-avatar"
                             onerror="this.src='user.jpg'">
                        <div class="message-content">
                            <div class="message-bubble">${this.escapeHtml(msg.body)}</div>
                            <div class="message-timestamp">${this.formatTimestamp(msg.timestamp)}</div>
                        </div>
                    `;
                    
                    container.appendChild(messageGroup);
                });

                if (isScrolledToBottom || messages.length === 1) {
                    container.scrollTop = container.scrollHeight;
                }
            }

            showMessagesError(message) {
                document.getElementById('chatMessages').innerHTML = `
                    <div style="text-align:center;color:#ef4444;margin-top:100px;">
                        <i class="fas fa-exclamation-circle" style="font-size:48px;opacity:0.5;margin-bottom:15px;"></i>
                        <p>${this.escapeHtml(message)}</p>
                    </div>`;
            }

            async sendMessage() {
                const input = document.getElementById('messageInput');
                const sendBtn = document.getElementById('sendBtn');
                const message = input.value.trim();

                if (!message || !this.currentChatUserId) {
                    if (!message) {
                        alert('Please type a message');
                    }
                    return;
                }

                input.disabled = true;
                sendBtn.disabled = true;

                try {
                    const response = await fetch('send_message.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            to_user: this.currentChatUserId,
                            body: message
                        })
                    });

                    if (!response.ok) {
                        throw new Error(`Server error: ${response.status}`);
                    }

                    const data = await response.json();

                    if (data.success) {
                        input.value = '';
                        await this.loadMessages(true);
                        await this.loadConversations(true);
                    } else {
                        throw new Error(data.message || 'Failed to send message');
                    }
                } catch (error) {
                    console.error('Send message error:', error);
                    alert('Error: ' + error.message);
                } finally {
                    input.disabled = false;
                    sendBtn.disabled = false;
                    input.focus();
                }
            }

            formatTime(timestamp) {
                const date = new Date(timestamp);
                const now = new Date();
                const diff = now - date;

                if (diff < 60000) return 'Just now';
                if (diff < 3600000) return `${Math.floor(diff / 60000)}m ago`;
                if (diff < 86400000 && date.getDate() === now.getDate()) {
                    const hours = date.getHours() % 12 || 12;
                    const minutes = date.getMinutes().toString().padStart(2, '0');
                    const ampm = date.getHours() >= 12 ? 'PM' : 'AM';
                    return `${hours}:${minutes} ${ampm}`;
                }
                if (diff < 172800000) return 'Yesterday';
                
                return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            }

            formatTimestamp(timestamp) {
                const date = new Date(timestamp);
                const hours = date.getHours() % 12 || 12;
                const minutes = date.getMinutes().toString().padStart(2, '0');
                const ampm = date.getHours() >= 12 ? 'PM' : 'AM';
                return `${hours}:${minutes} ${ampm}`;
            }

            escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }
        }

        // Initialize messaging system
        document.addEventListener('DOMContentLoaded', () => {
            window.doctorMessaging = new DoctorMessaging();
        });
    </script>

<?php
if (isset($_POST['update'])) {
    $name          = trim($_POST['ndname']);
    $age           = $_POST['ndage'];        // assuming you're sending date or number
    $gender        = $_POST['ndgender'];
    $contact       = trim($_POST['ndcontact']);
    $address       = trim($_POST['ndaddress']);
    $specialization = trim($_POST['ndspec']);
    $experience    = $_POST['ndexp'];
    $qualification = trim($_POST['ndqualify']);

    // Correct order: matches the ? placeholders in SQL
    $sql = "UPDATE doctors SET 
                doc_name = ?,
                age = ?,
                gender = ?,
                contact = ?,
                Address = ?,
                specialization = ?,
                experience = ?,
                qualification = ?
            WHERE userId = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    // Correct binding: all fields first, then userId at the end
    $stmt->bind_param("ssssssssi",
        $name,
        $age,
        $gender,
        $contact,
        $address,
        $specialization,
        $experience,
        $qualification,
        $user_id
    );

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo "<script>alert('Profile Updated Successfully!'); window.location='doctor profile.php';</script>";
        } else {
            echo "<script>alert('Cannot update the profile'); window.location='doctor profile.php';</script>";
        }
    } else {
        echo "<script>alert('Update Failed: " . $stmt->error . "');</script>";
    }

    $stmt->close();
    exit(); // Important after header redirect
}



   
?>
<?php 
if (isset($_POST['aupdate'])) {  // ← Fixed: lowercase 'a'

    $fee = floatval(trim($_POST['ufee']));
    $date = trim($_POST['udate']);
    $start_time = $_POST['utime'][0] ?? '';
    $end_time = $_POST['utime'][1] ?? '';

    // Validate
    if ($fee < 0 || empty($date) || empty($start_time) || empty($end_time)) {
        echo "<script>alert('Please fill all fields correctly.');</script>";
    } else {
        // Format availability string nicely
        $availability = "$date from $start_time to $end_time";

        $sql = "UPDATE doctors SET fees = ?, availability = ? WHERE userId = ?";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }

        // Correct: d = double, s = string, i = int
        $stmt->bind_param("dsi", $fee, $availability, $user_id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo "<script>
                    alert('Fees and Schedule Updated Successfully!');
                    window.location='doctor profile.php';
                </script>";
            } else {
                echo "<script>alert('No changes made or profile not found.');</script>";
            }
        } else {
            echo "<script>alert('Update failed: " . $stmt->error . "');</script>";
        }
        $stmt->close();
    }
    exit();
}
?>
<?php
// function formatTime12($time24) {
//     if (empty($time24)) return '';
//     $timestamp = strtotime($time24);
//     return date("g:i A", $timestamp); // e.g., 2:00 PM
// }
?>

<?php
// ================== PROFILE PICTURE UPLOAD HANDLER ==================
if (isset($_POST['upload_profile_pic'])) {
    if (!isset($_FILES['new_profile_pic']) || $_FILES['new_profile_pic']['error'] !== UPLOAD_ERR_OK) {
        echo "<script>alert('Error uploading file.');</script>";
        exit();
    }

    $file = $_FILES['new_profile_pic'];
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        echo "<script>alert('Only JPG, JPEG, PNG & GIF files are allowed.');</script>";
        exit();
    }

    if ($file['size'] > 5 * 1024 * 1024) { // 5 MB limit
        echo "<script>alert('File is too large. Max 5MB.');</script>";
        exit();
    }

    // Create folder if not exists
    $uploadDir = 'profile_pics/doctors/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    // Unique filename
    $newFileName = 'doc_' . $user_id . '_' . time() . '.' . $ext;
    $destination = $uploadDir . $newFileName;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        // Update database
        $stmt = $conn->prepare("UPDATE doctors SET profile_pic = ? WHERE userId = ?");
        $stmt->bind_param("si", $destination, $user_id);
        $stmt->execute();
        $stmt->close();

        // Success + refresh
        echo "<script>
                alert('Profile picture updated successfully!');
                window.location.href = 'doctor profile.php';
              </script>";
        exit();
    } else {
        echo "<script>alert('Failed to save the image.');</script>";
    }
}
?>


<script>
// ====================== REAL CHAT SYSTEM (Replaces your dummy one) ======================
let selectedPatientId = null;
let pollInterval = null;

document.addEventListener('DOMContentLoaded', () => {
    loadConversations();
});

async function loadConversations() {
    try {
        const res = await fetch('doctor_get_conversations.php');
        const data = await res.json();

        const list = document.getElementById('patientList');
        list.innerHTML = '';

        if (data.success && data.conversations.length > 0) {
            data.conversations.forEach(c => {
                const li = document.createElement('li');
                li.innerHTML = `
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span>${c.name || 'Patient'}</span>
                        ${c.unread_count > 0 ? `<span style="background:#e63946;color:white;padding:2px 7px;border-radius:12px;font-size:11px;margin-left:8px;">${c.unread_count}</span>` : ''}
                    </div>
                `;
                li.onclick = () => selectPatient(c.user_id, c.name || 'Patient', li);
                list.appendChild(li);
            });
        } else {
            list.innerHTML = '<li style="text-align:center;color:#999;padding:20px;">No conversations yet</li>';
        }
    } catch (e) {
        document.getElementById('patientList').innerHTML = '<li style="color:red;padding:20px;">Failed to load patients</li>';
    }
}

function selectPatient(id, name, li) {
    selectedPatientId = id;
    document.querySelectorAll('#patientList li').forEach(x => x.classList.remove('active'));
    li.classList.add('active');

    document.getElementById('chatPatientName').textContent = name;
    document.getElementById('messageInput').disabled = false;
    document.getElementById('sendBtn').disabled = false;
    document.getElementById('messageInput').focus();

    loadMessages();

    if (pollInterval) clearInterval(pollInterval);
    pollInterval = setInterval(loadMessages, 3000);
}

async function loadMessages() {
    if (!selectedPatientId) return;

    try {
        const res = await fetch(`doctor_get_messages.php?patient_id=${selectedPatientId}`);
        const data = await res.json();

        const box = document.getElementById('chatMessages');
        box.innerHTML = '';

        if (data.success && data.messages.length > 0) {
            data.messages.forEach(m => {
                const div = document.createElement('div');
                div.className = `message ${m.is_sent ? 'doctor' : 'patient'}`;
                const time = new Date(m.timestamp).toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
                div.innerHTML = `${escapeHtml(m.body)}<div style="font-size:10px;opacity:0.7;margin-top:4px;">${time}</div>`;
                box.appendChild(div);
            });
            box.scrollTop = box.scrollHeight;
        } else {
            box.innerHTML = '<div style="text-align:center;color:#999;padding:50px;">No messages yet. Say hello!</div>';
        }
    } catch (e) {
        console.error(e);
    }
}

async function sendMessage() {
    const input = document.getElementById('messageInput');
    const text = input.value.trim();
    if (!text || !selectedPatientId) return;

    try {
        await fetch('doctor_send_message.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ to_user: selectedPatientId, body: text })
        });

        input.value = '';
        loadMessages();
    } catch (e) {
        alert('Failed to send message. Check connection.');
    }
}

document.getElementById('messageInput').addEventListener('keypress', e => {
    if (e.key === 'Enter') sendMessage();
});

document.getElementById('sendBtn').addEventListener('click', sendMessage);

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<script>
// AJAX function to update appointment status
function updateStatus(appointmentId, newStatus) {
    if (!confirm(`Are you sure you want to ${newStatus.toLowerCase()} this appointment?`)) {
        return;
    }

    fetch('update_appointment_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'appointment_id=' + appointmentId + '&status=' + newStatus
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload(); // Refresh to show updated status
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(() => alert('Network error. Please try again.'));
}
</script>

</body>
</html>
