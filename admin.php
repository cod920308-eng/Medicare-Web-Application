
<?php
session_start();
session_regenerate_id(true);
include('dbconnect.php');
include('log_activity.php');

// === 2. AJAX REQUESTS HANDLER (BEFORE ANY HTML OUTPUT!) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Search Patients
    if (isset($_POST['search_patient'])) {
        $query = '%' . trim($_POST['search_patient']) . '%';
        $stmt = $conn->prepare("SELECT p.userId, p.fullname FROM patients p 
                                INNER JOIN users u ON p.userId = u.userId 
                                WHERE u.role = 'patient' AND p.fullname LIKE ? 
                                ORDER BY p.fullname");
        $stmt->bind_param("s", $query);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            echo '<table class="patient-list-table" style="width:100%; margin-top:15px;">
                    <thead style="background:#0076ba; color:white;">
                        <tr>
                            <th style="padding:12px;">Patient Name</th>
                            <th style="padding:12px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>';
            while ($row = $result->fetch_assoc()) {
                $name = htmlspecialchars($row['fullname']);
                $id   = $row['userId'];
                echo "<tr style='border-bottom:1px solid #eee;'>
                        <td style='padding:12px;'><strong>$name</strong></td>
                        <td style='padding:12px;'>
                            <button class='delete-btn' onclick='deletePatient($id)'>Delete</button>
                        </td>
                      </tr>";
            }
            echo '</tbody></table>';
        } else {
            echo '<p style="text-align:center; color:#e74c3c; padding:30px; font-style:italic;">No patients found.</p>';
        }
        $stmt->close();
        exit;
    }

    // Search Doctors
    if (isset($_POST['search_doctor'])) {
        $query = '%' . trim($_POST['search_doctor']) . '%';
        $stmt = $conn->prepare("SELECT d.userId, d.doc_name FROM doctors d 
                                INNER JOIN users u ON d.userId = u.userId 
                                WHERE u.role = 'doctor' AND d.doc_name LIKE ? 
                                ORDER BY d.doc_name");
        $stmt->bind_param("s", $query);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            echo '<table class="doctor-list-table" style="width:100%; margin-top:15px;">
                    <thead style="background:#0076ba; color:white;">
                        <tr>
                            <th style="padding:12px;">Doctor Name</th>
                            <th style="padding:12px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>';
            while ($row = $result->fetch_assoc()) {
                $name = htmlspecialchars($row['doc_name']);
                $id   = $row['userId'];
                echo "<tr style='border-bottom:1px solid #eee;'>
                        <td style='padding:12px;'><strong>$name</strong></td>
                        <td style='padding:12px;'>
                            <button class='delete-btn' onclick='deleteDoctor($id)'>Delete</button>
                        </td>
                      </tr>";
            }
            echo '</tbody></table>';
        } else {
            echo '<p style="text-align:center; color:#e74c3c; padding:30px; font-style:italic;">No doctors found.</p>';
        }
        $stmt->close();
        exit;
    }

    // Delete Patient
    if (isset($_POST['delete_patient'])) {
        $userId = (int)$_POST['delete_patient'];
        $conn->autocommit(false);
        try {
            $conn->query("DELETE FROM patients WHERE userId = $userId");
            $conn->query("DELETE FROM users WHERE userId = $userId AND role = 'patient'");
            $conn->commit();
            echo "Patient deleted successfully!";
        }catch (Exception $e) {
            $conn->rollback();
            echo "Error deleting patient.";
        }
        $conn->autocommit(true);
        exit;
    }

    // Delete Doctor
    if (isset($_POST['delete_doctor'])) {
        $userId = (int)$_POST['delete_doctor'];
        $conn->autocommit(false);
        try {
            $conn->query("DELETE FROM doctors WHERE userId = $userId");
            $conn->query("DELETE FROM users WHERE userId = $userId AND role = 'doctor'");
            $conn->commit();
            echo "Doctor deleted successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            echo "Error deleting doctor.";
        }
        $conn->autocommit(true);
        exit;
    }
}

// === 3. NORMAL PAGE LOGIC (ONLY RUNS ON FULL PAGE LOAD) ===
// Check login
if (!isset($_SESSION['userId'])) {
    echo '<script>
            alert("You haven\'t logged in yet, Login from your account first");
            window.location.href = "login.php";
          </script>';
    exit;
}


$settings_result = $conn->query("SELECT * FROM website_settings WHERE id = 1");
$settings = $settings_result && $settings_result->num_rows > 0 
    ? $settings_result->fetch_assoc() 
    : [];


    $settings_result = $conn->query("SELECT * FROM website_settings WHERE id = 1");
$settings = $settings_result && $settings_result->num_rows > 0 
    ? $settings_result->fetch_assoc() 
    : [
        'website_name' => 'Medicare Plus',
        'website_logo' => 'Logo-removebg-preview (1).png',
        'favicon' => 'favicon.png',
        'hospital_address' => '123 Main Road, Kandy, Sri Lanka',
        'footer_description' => 'Your trusted Medicare system offering 24/7 services.',
        'facebook_link' => 'https://facebook.com/medicare',
        'instagram_link' => 'https://instagram.com/medicare',
        'youtube_link' => 'https://youtube.com/medicare',
        'whatsapp_link' => 'https://wa.me/94771234567',
        'primary_contact_email' => 'support@medicare.com',
        'main_contact_number' => '+94 11 234 5678'
    ];
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="icon" href="favicon.png">
    <link rel = "stylesheet" href = "admin.css">
 
<style>
    
    #websiteSettingsSection .settings-box {
    background: white;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

#websiteSettingsSection h3 {
    margin-bottom: 10px;
    color: #0076ba;
}

#websiteSettingsSection label {
    display: block;
    margin-top: 10px;
    font-weight: 600;
}

#websiteSettingsSection input,
#websiteSettingsSection select,
#websiteSettingsSection textarea {
    width: 100%;
    padding: 10px;
    margin-top: 4px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 14px;
}

#websiteSettingsSection .btn {
    background: #0076ba;
    color: white;
    padding: 12px 20px;
    border-radius: 10px;
    border: none;
    font-weight: bold;
    cursor: pointer;
    margin-top: 10px;
    width: 200px;
}

#websiteSettingsSection .btn:hover {
    background: #005f95;
}

#websiteSettingsSection input:active{
    outline: none;
    border: 1px solid #0076ba;
}
/* MAIN WRAPPER */
#systemLogsSection {
    padding: 20px;
}

/* FILTER UI */
.log-controls {
    background: white;
    padding: 15px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.08);
    margin-bottom: 20px;
}

.log-controls label {
    font-weight: 600;
}

/* LOG TABLE */
.log-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.log-table th {
    background: #0076ba;
    color: white;
    padding: 12px;
    text-align: left;
}

.log-table td {
    padding: 12px;
    border-bottom: 1px solid #eee;
}

/* LOG TAGS */
.tag {
    padding: 4px 8px;
    color: white;
    border-radius: 6px;
    font-size: 12px;
    font-weight: bold;
}

.tag.login { background: #3498db; }      /* green */
.tag.activity { background: #3498db; }   /* blue */
.tag.warning { background: #3498db; }    /* orange */
.tag.error { background: #3498db; }      /* red */

/* GENERATE REPORTS SUBSECTION */
#systemOverseeSection .report-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 15px;
    align-items: center;
}

#systemOverseeSection .report-filters label {
    font-weight: 600;
}

#systemOverseeSection .report-filters select,
#systemOverseeSection .report-filters input[type="date"] {
    padding: 6px 8px;
    border-radius: 6px;
    border: 1px solid #ccc;
}

#systemOverseeSection .report-table-container {
    margin-top: 15px;
    overflow-x: auto;
}

#systemOverseeSection table#reportTable {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 6px rgba(0,0,0,0.08);
}

#systemOverseeSection table#reportTable th {
    background: #0076ba;
    color: white;
    padding: 10px;
    text-align: left;
}

#systemOverseeSection table#reportTable td {
    padding: 10px;
    border-bottom: 1px solid #eee;
}

#systemOverseeSection .report-actions {
    margin-top: 15px;
    display: flex;
    gap: 10px;
}
.appt-form {
    background: white;
    padding: 20px;
    margin-bottom: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 600px;
}

.appt-form h3 { color: #0076ba; margin-bottom: 15px; }
.appt-form label { font-weight: bold; display: block; margin-top: 12px; }
.appt-form input, .appt-form select, .appt-form textarea {
    width: 100%; padding: 10px; margin-top: 4px;
    border-radius: 6px; border: 1px solid #ccc; font-size: 14px;
}

/* Appointment Table */
.appt-table {
    width: 100%; border-collapse: collapse; background: white;
    border-radius: 10px; overflow: hidden;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1); margin-top: 15px;
}

.appt-table th { background: #0076ba; color: white; padding: 12px; font-size: 14px; font-weight: bold; }
.appt-table td { padding: 10px; border-bottom: 1px solid #eee; font-size: 14px; }
.appt-table tr:hover { background: #f2f8ff; }

/* Buttons */
.accept-btn, .reject-btn {
    padding: 6px 10px; border-radius: 6px; border: none; cursor: pointer;
    font-size: 13px; margin-right: 5px; transition: 0.2s;
}
.accept-btn { background: #2ecc71; color: white; }
.accept-btn:hover { background: #27ae60; }
.reject-btn { background: #e74c3c; color: white; }
.reject-btn:hover { background: #c0392b; }

.dis { max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.sys-op-box {
    background: white;
    padding: 20px;
    margin-bottom: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.sys-op-box h3 {
    color: #0076ba;
    margin-bottom: 10px;
}

.sys-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

.sys-table th, .sys-table td {
    padding: 12px;
    border-bottom: 1px solid #eee;
    text-align: left;
    font-size: 14px;
}

.status {
    font-weight: bold;
    padding: 4px 8px;
    border-radius: 6px;
    color: white;
    font-size: 13px;
}

.status.online { background: #2ecc71; }
.status.offline { background: #e74c3c; }
.status.completed { background: #27ae60; }
.status.pending { background: #f39c12; }

.run-backup, #restartServerBtn {
    background: #0076ba;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    border: none;
    cursor: pointer;
    font-weight: bold;
    margin-top: 8px;
}

.run-backup:hover, #restartServerBtn:hover {
    background: #005f95;
}

.patient-list-box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-top: 30px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.patient-list-box h3 {
    color: #0076ba;
    margin-bottom: 15px;
}

.patient-list-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.patient-list-table th {
    background: #0076ba;
    color: white;
    padding: 12px;
    text-align: left;
    font-weight: bold;
}

.patient-list-table td {
    padding: 12px;
    border-bottom: 1px solid #eee;
}

.patient-list-table tr:hover {
    background: #f2f8ff;
}

.no-patients {
    text-align: center;
    padding: 30px;
    color: #999;
    font-style: italic;
}



.doctor-list-box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-top: 30px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.doctor-list-box h3 {
    color: #0076ba;
    margin-bottom: 15px;
}

.doctor-list-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.doctor-list-table th {
    background: #0076ba;
    color: white;
    padding: 12px;
    text-align: left;
    font-weight: bold;
    font-size: 14px;
}

.doctor-list-table td {
    padding: 12px;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}

.doctor-list-table tr:hover {
    background: #f2f8ff;
}

.no-doctors {
    text-align: center;
    padding: 30px;
    color: #999;
    font-style: italic;
}

.status-badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.status-available {
    background: #d4edda;
    color: #155724;
}

.status-not-available {
    background: #f8d7da;
    color: #721c24;
}





.edit-btn, .delete-btn {
    padding: 6px 12px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
    margin-right: 5px;
    transition: background-color 0.3s;
}

.edit-btn {
    background-color: #3498db;
    color: white;
}

.edit-btn:hover {
    background-color: #2980b9;
}

.delete-btn {
    background-color: #e74c3c;
    color: white;
}

.delete-btn:hover {
    background-color: #c0392b;
}

.sub-section {
    background: white;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.sub-section h3 {
    color: #0076ba;
    margin-bottom: 15px;
}


.preview img { max-height: 80px; margin-top: 10px; border: 1px solid #ddd; border-radius: 4px; }
.success { color: green; font-weight: bold; }

.report-filters { 
    display: flex; flex-wrap: wrap; gap: 15px; align-items: center; margin-bottom: 20px; padding: 20px; background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
.report-input, #generateBtn, #exportPDF {
    padding: 12px 16px; border-radius: 8px; border: 1px solid #ddd; font-size: 15px;
}
.report-input { min-width: 180px; }
#generateBtn { background: #0076ba; color: white; border: none; cursor: pointer; }
#generateBtn:hover { background: #005a8c; }

.report-table {
    width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1); margin-top: 10px;
}
.report-table th {
    background: #0076ba; color: white; padding: 15px; text-align: left;
}
.report-table td {
    padding: 12px 15px; border-bottom: 1px solid #eee;
}
.report-table tr:hover { background: #f8f9fa; }

.tag {
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: bold;
    color: white;
}
.tag.login    { background: #28a745;  }
.tag.logout   { background: #0076ba; }  /* GREEN FOR LOGOUT */
.tag.warning  { background: #fd7e14; }
.tag.error    { background: #dc3545; }
.tag.activity { background: #6c757d; }


.report-input {
    width:100%;padding:12px 16px;border-radius:12px;border:2px solid #e0e0e0;font-size:15px;transition:all 0.3s;
}
.report-input:focus { border-color:#0076ba;outline:none;box-shadow:0 0 0 3px rgba(0,118,186,0.1); }
#generateBtn:hover { background:#005a8c;transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,118,186,0.3); }
#exportPDF:hover { background:#c82333; }
#reportTable th { padding:15px;background:#0076ba;color:white;font-weight:600; }
#reportTable td { padding:12px;border-bottom:1px solid #eee; }
#reportTable tr:hover { background:#f8f9fa; }
@media (max-width: 768px) {
    .report-input, #generateBtn { font-size:16px; }
}
</style>





</head>
<body>

<div id="topbar">Admin Dashboard</div>

<div id="layout">

    <!-- SIDEBAR -->
    <div id="sidebar">
        <div class="side-item side-active">Overview</div>
        <div class="side-item">Add Doctors</div>
        <div class="side-item">Add Patients</div>
        <div class="side-item">Appointments</div>
        <div class="side-item">Services Management</div>

        <!-- SYSTEM OVERSEE WITH DROPDOWN -->
        <div id="system-box" onclick="toggleDrop()" style = "color: #555;">
            System Oversee 
            <i class="fa fa-caret-down"></i>
        </div>

        <div id="dropdown">
            <div class="drop-item">Oversee System Operations</div>
            <div class="drop-item">Generate Reports</div>
            <div class="drop-item">Manage Users</div>
            <div class="drop-item">Website Settings</div>
            <div class="drop-item">System Logs</div>
           
        </div>
         <a href = "logout.php" style = "text-decoration: none;"> <div class="side-item">Log out &nbsp; <i class="fa fa-sign-out" style="font-size:18px"></i></div></a>

    </div>

    <!-- CONTENT -->
 <!-- CONTENT -->
<div id="content">
   <div id="appointmentsSection" style="display:none;">
    <h2>Manage Appointments</h2>

    <!-- Filters -->
    <div style="margin-bottom:20px; background:white; padding:15px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.1);">
        <label>Filter by Status: </label>
        <select id="statusFilter" onchange="filterAppointments()" style="padding:8px; border-radius:6px;">
            <option value="all">All Appointments</option>
            <option value="Pending">Pending</option>
            <option value="Confirmed">Confirmed</option>
            <option value="Rejected">Rejected</option>
            <option value="Completed">Completed</option>
            <option value="Cancelled">Cancelled</option>
            
        </select>
    </div>

    <!-- Appointments Table -->
    <table class="appt-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Patient Name</th>
                <th>Doctor Name</th>
                <th>Date</th>
                <th>Time</th>
                <th>Concern</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="adminApptBody">
            <?php
            $appt_query = "
                SELECT 
                    a.id, 
                    a.date, 
                    a.time, 
                    a.brief_concern, 
                    a.status,
                    p.fullname AS patient_name,
                    d.doc_name AS doctor_name
                FROM appointment a
                JOIN patients p ON a.patient_id = p.patientId
                JOIN doctors d ON a.doctor_id = d.id
                ORDER BY 
                    CASE 
                        WHEN a.status = 'Pending' THEN 1
                        WHEN a.status = 'Confirmed' THEN 2
                        ELSE 3 
                    END,
                    a.date ASC, a.time ASC
            ";

            $result = $conn->query($appt_query);
            $count = 1;

            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $status = $row['status'];
                    $statusColor = match($status) {
                        'Pending'    => '#f39c12',
                        'Confirmed'  => '#27ae60',
                        'Rejected'   => '#e74c3c',
                        'Cancelled'  => '#95a5a6',
                        'Completed'  => '#3498db',
                        default      => '#7f8c8d'
                    };

                    $statusBadge = "<span style='padding:6px 12px; border-radius:20px; color:white; background:$statusColor; font-weight:bold; font-size:13px;'>$status</span>";

                    echo "<tr data-status='" . strtolower($status) . "'>
                        <td><strong>$count</strong></td>
                        <td>" . htmlspecialchars($row['patient_name']) . "</td>
                        <td><strong>" . htmlspecialchars($row['doctor_name']) . "</strong></td>
                        <td>" . date('d M Y', strtotime($row['date'])) . "</td>
                        <td>" . date('h:i A', strtotime($row['time'])) . "</td>
                        <td class='dis'>" . htmlspecialchars($row['brief_concern']) . "</td>
                        <td>$statusBadge</td>
                        <td>";

                    if ($status == 'Pending') {
                        echo "
                            <button class='accept-btn' onclick='updateStatus({$row['id']}, \"Confirmed\")'>Confirm</button>
                            <button class='reject-btn' onclick='updateStatus({$row['id']}, \"Rejected\")'>Reject</button>
                        ";
                    } elseif ($status == 'Confirmed') {
                        echo "
                            <button class='reject-btn' onclick='updateStatus({$row['id']}, \"Cancelled\")'>Cancel</button>
                            <button style='background:#3498db; color:white; padding:6px 10px; border:none; border-radius:6px; cursor:pointer;' 
                                    onclick='updateStatus({$row['id']}, \"Completed\")'>Mark Completed</button>
                        
                    ";
                    } elseif (in_array($status, ['Rejected', 'Cancelled'])) {
                        echo "<button style='background:#8e44ad; color:white; padding:6px 10px; border:none; border-radius:6px; cursor:pointer;' 
                                 onclick='updateStatus({$row['id']}, \"Pending\")'>Re-open</button>";
                    } else {
                        echo "<span style='color:#7f8c8d;'>No action</span>";
                    }

                    echo "</td></tr>";
                    $count++;
                }
            } else {
                echo "<tr><td colspan='8' style='text-align:center; padding:40px; color:#95a5a6; font-style:italic;'>No appointments found.</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<!-- JavaScript for Status Update & Filter -->
<script>
    function updateStatus(apptId, newStatus) {
    if (!confirm(`Are you sure you want to change status to "${newStatus}"?`)) return;

    fetch('admin_appointment_action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `appt_id=${apptId}&status=${encodeURIComponent(newStatus)}`  // ← FIXED!
    })
    .then(r => r.text())
    .then(response => {
        if (response.trim() === "success") {  // ← better check
            location.reload();
        } else {
            alert("Error: " + response);
        }
    })
    .catch(err => {
        console.error(err);
        alert("Network error. Check console.");
    });
}

function filterAppointments() {
    const filter = document.getElementById("statusFilter").value.toLowerCase();
    const rows = document.querySelectorAll("#adminApptBody tr");

    rows.forEach(row => {
        const status = row.getAttribute("data-status");
        if (filter === "all" || status === filter) {
            row.style.display = "";
        } else {
            row.style.display = "none";
        }
    });
}
</script>


    <!-- OVERVIEW SECTION -->
    <div id="overviewSection">
        <div class="section-title">Overview</div>

        <div class="cards">
            <?php
        // Total Doctors
        $docRes = $conn->query("SELECT COUNT(*) AS total FROM doctors");
        $totalDoctors = $docRes ? $docRes->fetch_assoc()['total'] : 0;

        // Total Patients (from users table)
        $patRes = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'patient'");
        $totalPatients = $patRes ? $patRes->fetch_assoc()['total'] : 0;
        ?>
         <div class="card">
            <h3>Total Doctors</h3>
            <p><?php echo (int)$totalDoctors; ?></p>
        </div>

        <div class="card">
            <h3>Total Patients</h3>
            <p><?php echo (int)$totalPatients; ?></p>
        </div>

            <!-- <div class="card">
                <h3>Appointments Today</h3>
                <p>32</p>
            </div>

            <div class="card">
                <h3>Pending Reports</h3>
                <p>7</p>
            </div> -->
        </div>

       <div class="section-title" style="margin-top: 30px;">Recent Activity</div>

<?php
// Fetch last 10 activities
$activity_query = "SELECT username, role, action, timestamp 
                   FROM activity_logs 
                   ORDER BY timestamp DESC 
                   LIMIT 10";
$activity_result = $conn->query($activity_query);
?>

<table>
    <tr>
        <th>User</th>
        <th>Action</th>
        <th>Time</th>
    </tr>
    <?php
    if ($activity_result && $activity_result->num_rows > 0) {
        while ($activity = $activity_result->fetch_assoc()) {
            $timeAgo = timeAgo($activity['timestamp']);
            $roleIcon = match($activity['role']) {
                'admin' => '👨‍💼',
                'doctor' => '👨‍⚕️',
                'patient' => '👤',
                default => '•'
            };
            
            echo "<tr>
                    <td>{$roleIcon} <strong>" . htmlspecialchars($activity['username']) . "</strong> <span style='color:#999;font-size:12px;'>(" . htmlspecialchars($activity['role']) . ")</span></td>
                    <td>" . htmlspecialchars($activity['action']) . "</td>
                    <td style='color:#666;'>{$timeAgo}</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='3' style='text-align:center;color:#999;padding:30px;'>No recent activity</td></tr>";
    }
    ?>
</table>

<?php
// Helper function for "time ago" format
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return $diff . ' sec ago';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hour' . (floor($diff / 3600) > 1 ? 's' : '') . ' ago';
    if ($diff < 604800) return floor($diff / 86400) . ' day' . (floor($diff / 86400) > 1 ? 's' : '') . ' ago';
    return date('M j, Y', $timestamp);
}
?>

<button class="btn" onclick="showSection('systemLogsSection')">View Full Report</button>
</div>

    <!-- DOCTOR FORM -->
    <div id="doctorForm" style="display:none;">
        <div class="section-title">Add Doctor</div>
        <form class="form" method = "POST" style= "background:white;padding:25px;border-radius:12px;max-width:500px;box-shadow:0 4px 12px rgba(0,0,0,0.1);">
            <label>Doctor Name</label><br>
            <input type="text" placeholder="Enter doctor name" required name="Dname" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br>
            

            <label>Age</label><br>
            <input type="text" placeholder="Ex: 56" required name="Dage" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br>
            <label>Gender</label><br>
            <input type="text" placeholder="Ex: Male/Female" required name="Dgender" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br>
            <label>Email or Contact Number</label><br>
            <input type="text" placeholder="Ex: 077-4410444/cod3402@gmail.com" required name="Dno" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br>
            <label>Address</label><br>
            <input type="text" placeholder="Ex: 102/A Main street Kandy" required name="Daddress" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br>
            
             <label>Specialization</label><br>
            <input type="text" placeholder="Ex: Cardiologist" required name="Dspec"style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br>
            <label>Fees</label><br>
            <input type="number" placeholder="Rs 5000/=" required name="fee" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br>

            <label>Availability</label><br>
            <input type="text" placeholder="Ex: Mon–Fri, 8am–4pm" required name="available" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br>
            <label>Expirience</label><br>
            <input type="text" placeholder="Ex: 7 years" required name="experience" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br>
            <label>Qualification</label><br>
            <input type="text" placeholder="Ex: Mbbs Cardiology at University Kelaniya" required name="qualify" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br>
            <label>Username</label><br>
            <input type="text" placeholder="Ex: doctor" required name="Duser" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br>
            <label>Password</label><br>
            <input type="text" placeholder="Ex: doctor123" required name="Dpass" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br>

            <input class="btn" type="submit" value="Add Doctor" name="addD" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;">
        </form>
        <div class="doctor-list-box">
    <h3>👨‍⚕️ Registered Doctors</h3>
    
    <?php
    // Fetch all doctors with their details
    $doctorQuery = "SELECT d.doc_name, d.age, d.gender, d.contact, d.specialization, 
                           d.experience, d.qualification, d.fees, d.availability, d.status
                    FROM doctors d 
                    INNER JOIN users u ON d.userId = u.userId 
                    WHERE u.role = 'doctor' 
                    ORDER BY d.doc_name ASC";
    
    $doctorResult = $conn->query($doctorQuery);
    
    if ($doctorResult && $doctorResult->num_rows > 0) {
        echo '<table class="doctor-list-table">
                <thead>
                    <tr>
                        <th>Doctor Name</th>
                        <th>Age</th>
                        <th>Gender</th>
                        <th>Contact</th>
                        <th>Specialization</th>
                        <th>Experience</th>
                        <th>Qualification</th>
                        <th>Fees (Rs)</th>
                        <th>Availability</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>';
        
        while ($row = $doctorResult->fetch_assoc()) {
            // Format status badge
            $statusClass = ($row['status'] == 'Available') ? 'status-available' : 'status-not-available';
            $statusBadge = '<span class="status-badge ' . $statusClass . '">' . htmlspecialchars($row['status']) . '</span>';
            
            echo '<tr>
                    <td><strong>' . htmlspecialchars($row['doc_name']) . '</strong></td>
                    <td>' . htmlspecialchars($row['age']) . '</td>
                    <td>' . htmlspecialchars($row['gender']) . '</td>
                    <td>' . htmlspecialchars($row['contact']) . '</td>
                    <td>' . htmlspecialchars($row['specialization']) . '</td>
                    <td>' . htmlspecialchars($row['experience']) . '</td>
                    <td>' . htmlspecialchars($row['qualification']) . '</td>
                    <td>Rs ' . number_format($row['fees'], 2) . '</td>
                    <td>' . htmlspecialchars($row['availability']) . '</td>
                    <td>' . $statusBadge . '</td>
                  </tr>';
        }
        
        echo '</tbody></table>';
    } else {
        echo '<p class="no-doctors">No doctors registered yet.</p>';
    }
    ?>
</div>

    </div>

<!-- PATIENT FORM - FIXED GENDER SELECT -->
<div id="patientForm" style="display:none;">
    <div class="section-title">Add Patient</div>
    <form class="form" method="POST" style="background:white;padding:25px;border-radius:12px;max-width:500px;box-shadow:0 4px 12px rgba(0,0,0,0.1);">
        
        <label>Full Name</label><br>
        <input type="text" name="fname" required placeholder="ex: Kusal Perera" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br><br>

        <label>Date of Birth</label><br>
        <input type="date" name="dob" required style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br><br>

        <!-- FIXED GENDER SELECT -->
        <label>Gender</label><br>
        <select name="gender" required style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;">
            <option value="">-- Select Gender --</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
        </select><br><br>

        <label>National Identity Card (NIC)</label><br>
        <input type="text" name="nic" required placeholder="ex: 2000756123V" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br><br>

        <label>Email or Phone Number</label><br>
        <input type="text" name="mailpho" required placeholder="0712345678 or kusal@gmail.com" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br><br>

        <label>Username (for login)</label><br>
        <input type="text" name="user" required placeholder="ex: kusal123" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br><br>

        <label>Password (for login)</label><br>
        <input type="password" name="pass" required placeholder="ex: patient123" style="width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;"><br><br>

        <button type="submit" name="addp" class="btn">Add Patient</button>
    </form>
    <div class="patient-list-box">
    <h3>📋 Registered Patients</h3>
    
    <?php
    // Fetch all patients with their contact info from users table
    $patientQuery = "SELECT p.fullname, p.date_of_birth, p.NIC, p.gender, u.email_phone 
                     FROM patients p 
                     INNER JOIN users u ON p.userId = u.userId 
                     WHERE u.role = 'patient' 
                     ORDER BY p.fullname ASC";
    
    $patientResult = $conn->query($patientQuery);
    
    if ($patientResult && $patientResult->num_rows > 0) {
        echo '<table class="patient-list-table">
                <thead>
                    <tr>
                        <th>Patient Name</th>
                        <th>Date of Birth</th>
                        <th>NIC</th>
                        <th>Gender</th>
                        <th>Email/Phone</th>
                    </tr>
                </thead>
                <tbody>';
        
        while ($row = $patientResult->fetch_assoc()) {
            echo '<tr>
                    <td>' . htmlspecialchars($row['fullname']) . '</td>
                    <td>' . htmlspecialchars($row['date_of_birth']) . '</td>
                    <td>' . htmlspecialchars($row['NIC']) . '</td>
                    <td>' . htmlspecialchars($row['gender']) . '</td>
                    <td>' . htmlspecialchars($row['email_phone']) . '</td>
                  </tr>';
        }
        
        echo '</tbody></table>';
    } else {
        echo '<p class="no-patients">No patients registered yet.</p>';
    }
    ?>
</div>
</div>
    <!-- SERVICES MANAGEMENT SECTION -->
<div id="servicesSection" style="display:none;">
    <div class="section-title">Manage Services & Category Images</div>

    <!-- 1. MANAGE INDIVIDUAL SERVICES (NO IMAGE) -->
    <div style="background:white;padding:30px;border-radius:15px;box-shadow:0 8px 25px rgba(0,0,0,0.1);margin:20px auto;max-width:700px;">
        <h3 style="color:#0076ba;margin-top:0;">Add / Edit Services</h3>
        <form id="serviceForm">
            <input type="hidden" id="editId" value="">

            <div style="margin-bottom:15px;">
                <label style="font-weight:bold;">Service Name</label>
                <input type="text" id="serviceName" required style="width:100%;padding:12px;border-radius:8px;border:1px solid #ccc;">
            </div>

            <div style="margin-bottom:15px;">
                <label style="font-weight:bold;">Description</label>
                <textarea id="serviceDesc" rows="4" required style="width:100%;padding:12px;border-radius:8px;border:1px solid #ccc;resize:vertical;"></textarea>
            </div>

            <div style="margin-bottom:15px;">
                <label style="font-weight:bold;">Category</label>
                <select id="serviceCategory" required style="width:100%;padding:12px;border-radius:8px;border:1px solid #ccc;">
                    <option value="">Choose Category</option>
                    <option value="General_Healthcare_Service">General Healthcare Services</option>
                    <option value="Diagnosis_Labotary">Diagnosis and Laboratory</option>
                    <option value="Specialized_Medical_Services">Specialized Medical Services</option>
                    <option value="Surgical_services">Surgical Services</option>
                    <option value="Pharmacy_and_Medical_Services">Pharmacy & Medication Services</option>
                    <option value="Patient_Support_and_Convinience">Patient Support & Convenience</option>
                </select>
            </div>

            <div style="text-align:center;">
                <button type="submit" style="background:#0076ba;color:white;padding:12px 30px;border:none;border-radius:50px;font-size:16px;cursor:pointer;">
                    <span id="submitBtnText">Add Service</span>
                </button>
                <button type="button" id="cancelEdit" style="background:#6c757d;color:white;margin-left:10px;display:none;padding:12px 20px;border:none;border-radius:50px;cursor:pointer;">Cancel</button>
            </div>
        </form>
    </div>

    <!-- 2. CATEGORY IMAGE MANAGER -->
    <div style="background:white;padding:30px;border-radius:15px;box-shadow:0 8px 25px rgba(0,0,0,0.1);margin:40px auto;max-width:900px;">
        <h3 style="color:#0076ba;margin-top:0;">Category Images (One per Category)</h3>
        <div id="categoryImagesGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px;margin-top:20px;">
            <!-- Filled by JS -->
        </div>
    </div>

    <!-- 3. SERVICES TABLE -->
    <div style="margin-top:40px;">
        <input type="text" id="searchInput" placeholder="Search services..." style="width:100%;max-width:500px;padding:12px;border-radius:50px;border:1px solid #ccc;margin-bottom:20px;">
        <table id="serviceTable" style="width:100%;border-collapse:collapse;background:white;box-shadow:0 5px 15px rgba(0,0,0,0.1);border-radius:12px;overflow:hidden;">
            <thead style="background:#0076ba;color:white;">
                <tr>
                    <th style="padding:15px;">Service Name</th>
                    <th style="padding:15px;">Category</th>
                    <th style="padding:15px;">Actions</th>
                </tr>
            </thead>
            <tbody id="serviceTbody"></tbody>
        </table>
    </div>
</div>

<script>
const CATEGORY_IMAGES = {
    'General_Healthcare_Service': 'general.jpg',
    'Diagnosis_Labotary': 'diagnosis.jpg',
    'Specialized_Medical_Services': 'specialized.jpg',
    'Surgical_services': 'surgical.jpg',
    'Pharmacy_and_Medical_Services': 'pharmacy.jpg',
    'Patient_Support_and_Convinience': 'support.jpg'
};

document.addEventListener('DOMContentLoaded', function() {
    loadServices();
    loadCategoryImages();

    // Submit service (no image)
    document.getElementById('serviceForm').onsubmit = function(e) {
        e.preventDefault();
        const formData = new FormData();
        formData.append('id', document.getElementById('editId').value);
        formData.append('name', document.getElementById('serviceName').value);
        formData.append('description', document.getElementById('serviceDesc').value);
        formData.append('category', document.getElementById('serviceCategory').value);

        fetch('admin_service_handler.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                alert(d.message || 'Saved!');
                loadServices();
                this.reset();
                document.getElementById('editId').value = '';
                document.getElementById('formTitle').textContent = 'Add New Service';
                document.getElementById('submitBtnText').textContent = 'Add Service';
                document.getElementById('cancelEdit').style.display = 'none';
            }
        });
    };

    // Cancel edit
    document.getElementById('cancelEdit').onclick = function() {
        document.getElementById('serviceForm').reset();
        document.getElementById('editId').value = '';
        document.getElementById('formTitle').textContent = 'Add New Service';
        document.getElementById('submitBtnText').textContent = 'Add Service';
        this.style.display = 'none';
    };

    // Search
    document.getElementById('searchInput').oninput = function() {
        const term = this.value.toLowerCase();
        document.querySelectorAll('#serviceTbody tr').forEach(r => {
            r.style.display = r.textContent.toLowerCase().includes(term) ? '' : 'none';
        });
    };
});

function loadServices() {
    fetch('admin_service_handler.php?action=list')
    .then(r => r.json())
    .then(services => {
        const tbody = document.getElementById('serviceTbody');
        tbody.innerHTML = '';
        services.forEach(s => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td style="padding:15px;font-weight:600;">${s.name}</td>
                <td style="padding:15px;color:#0076ba;">${formatCategory(s.category)}</td>
                <td style="padding:15px;">
                    <button onclick="editService(${s.serviceId})" style="background:#28a745;color:white;border:none;padding:8px 16px;border-radius:8px;margin-right:5px;cursor:pointer;">Edit</button>
                    <button onclick="deleteService(${s.serviceId})" style="background:#dc3545;color:white;border:none;padding:8px 16px;border-radius:8px;cursor:pointer;">Delete</button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    });
}

function loadCategoryImages() {
    const grid = document.getElementById('categoryImagesGrid');
    grid.innerHTML = '';
    Object.entries(CATEGORY_IMAGES).forEach(([key, filename]) => {
        const div = document.createElement('div');
        div.style.cssText = 'border:2px dashed #0076ba;border-radius:12px;padding:15px;text-align:center;background:#f8f9fa;';
        div.innerHTML = `
            <p style="margin:0 0 10px;font-weight:bold;color:#0076ba;">${formatCategory(key)}</p>
            <img src="uploads/services/${filename}?v=${Date.now()}" 
                 onerror="this.src='images/default-category.jpg'" 
                 style="width:100%;height:180px;object-fit:cover;border-radius:8px;margin-bottom:10px;">
            <input type="file" accept="image/*" onchange="uploadCategoryImage('${key}', this.files[0])" 
                   style="margin-top:10px;">
            <small style="color:#666;display:block;margin-top:5px;">Recommended: 1200x800px</small>
        `;
        grid.appendChild(div);
    });
}

function uploadCategoryImage(categoryKey, file) {
    if (!file) return;
    const formData = new FormData();
    formData.append('category_image', file);
    formData.append('category', categoryKey);

    fetch('admin_service_handler.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            alert('Category image updated!');
            loadCategoryImages();
        } else {
            alert('Error: ' + d.error);
        }
    });
}

function editService(id) {
    fetch(`admin_service_handler.php?action=get&id=${id}`)
    .then(r => r.json())
    .then(s => {
        document.getElementById('editId').value = s.serviceId;
        document.getElementById('serviceName').value = s.name;
        document.getElementById('serviceDesc').value = s.description;
        document.getElementById('serviceCategory').value = s.category;
        document.getElementById('formTitle').textContent = 'Edit Service';
        document.getElementById('submitBtnText').textContent = 'Update Service';
        document.getElementById('cancelEdit').style.display = 'inline-block';
        window.scrollTo(0, 0);
    });
}

function deleteService(id) {
    if (confirm('Delete this service?')) {
        const fd = new FormData();
        fd.append('delete', id);
        fetch('admin_service_handler.php', { method: 'POST', body: fd })
        .then(() => loadServices());
    }
}

function formatCategory(cat) {
    const map = {
        'General_Healthcare_Service': 'General Healthcare',
        'Diagnosis_Labotary': 'Diagnosis & Laboratory',
        'Specialized_Medical_Services': 'Specialized Services',
        'Surgical_services': 'Surgical Services',
        'Pharmacy_and_Medical_Services': 'Pharmacy & Medication',
        'Patient_Support_and_Convinience': 'Patient Support'
    };
    return map[cat] || cat;
}
</script>
<!-- OVERSEE SYSTEM OPERATIONS -->
<div id="systemOperationsSection" style="display:none;">
    <h2>System Operations</h2>

    <!-- Server Status -->
    <div class="sys-op-box">
        <h3>Server Status</h3>
        <p>Status: <span id="serverStatus" class="status online">Online</span></p>
        <button class="btn" id="restartServerBtn">Restart Server</button>
    </div>

    <!-- Scheduled Tasks -->
    <div class="sys-op-box">
        <h3>Scheduled Tasks</h3>
        <table class="sys-table">
            <thead>
                <tr>
                    <th>Task Name</th>
                    <th>Next Run</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="tasksBody">
                <tr>
                    <td>Daily Backup</td>
                    <td>2025-11-25 02:00 AM</td>
                    <td class="status completed">Completed</td>
                </tr>
                <tr>
                    <td>Update Reports</td>
                    <td>2025-11-25 03:00 AM</td>
                    <td class="status pending">Pending</td>
                </tr>
                <tr>
                    <td>Cleanup Logs</td>
                    <td>2025-11-25 04:00 AM</td>
                    <td class="status pending">Pending</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Backups -->
    <div class="sys-op-box">
        <h3>Backups</h3>
        <table class="sys-table">
            <thead>
                <tr>
                    <th>Backup Name</th>
                    <th>Last Run</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="backupBody">
                <tr>
                    <td>Database Backup</td>
                    <td>2025-11-24 01:00 AM</td>
                    <td class="status completed">Completed</td>
                    <td><button class="btn run-backup">Run Backup</button></td>
                </tr>
                <tr>
                    <td>Files Backup</td>
                    <td>2025-11-23 11:00 PM</td>
                    <td class="status completed">Completed</td>
                    <td><button class="btn run-backup">Run Backup</button></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div id="generateReportsSection" style="display:none;">
    <h3 style="color:#0076ba;font-size:24px;margin-bottom:25px;text-align:center;">Generate Reports</h3>

<div style="background:white;padding:30px;border-radius:15px;box-shadow:0 8px 30px rgba(0,0,0,0.12);max-width:1500px;margin:0 auto 80px;">
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:55px;align-items:end;">
        <!-- Report Type -->
        <div>
            <label style="display:block;margin-bottom:8px;font-weight:600;color:#333;">Report Type</label>
            <select id="reportType" class="report-input">
                <option value="" selected disabled>Choose Report</option>
                <option value="daily_patients">Daily Patient Summary</option>
                <option value="monthly_revenue">Monthly Revenue Report</option>
                <option value="doctor_load">Doctor-wise Patient Load</option>
                <option value="popular_services">Most Popular Services</option>
                
                <option value="patient_demographics">Patient Demographics</option>
            </select>
        </div>

        <!-- From Date -->
        <div>
            <label style="display:block;margin-bottom:8px;font-weight:600;color:#333;">From</label>
            <input type="date" id="fromDate" class="report-input">
        </div>

        <!-- To Date -->
        <div>
            <label style="display:block;margin-bottom:8px;font-weight:600;color:#333;">To</label>
            <input type="date" id="toDate" class="report-input">
        </div>

        <!-- Generate Button -->
        <div>
            <button id="generateBtn" style="background:#0076ba;color:white;padding:14px 30px;border:none;border-radius:50px;font-size:16px;cursor:pointer;width:100%;font-weight:600;height:54px;">
                Generate Report
            </button>
        </div>
    </div>
</div>

    <div id="reportResult" style="max-width:1100px;margin:0 auto;">
        <div id="reportContainer" style="background:white;border-radius:15px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,0.1);display:none;">
            <div style="background:#0076ba;color:white;padding:20px;text-align:center;font-size:20px;font-weight:600;" id="reportTitle"></div>
            <div style="padding:20px;">
                <table id="reportTable" style="width:100%;border-collapse:collapse;">
                    <thead style="background:#f1f5f9;">
                        <tr id="reportHeader"></tr>
                    </thead>
                    <tbody id="reportBody" style="text-align:center;"></tbody>
                </table>
            </div>
            <div style="padding:20px;text-align:center;background:#f8f9fa;border-top:1px solid #eee;">
                <button id="exportPDF" style="background:#0076ba;color:white;padding:12px 30px;border:none;border-radius:50px;font-size:16px;cursor:pointer;">
                    Download PDF
                </button>
            </div>
        </div>

        <div id="noData" style="text-align:center;padding:60px;color:#999;font-size:18px;background:white;border-radius:15px;box-shadow:0 8px 25px rgba(0,0,0,0.1);">
            Please select a report type and click "Generate Report"<br>
            <small style="color:#777;">Use date range to filter results</small>
        </div>
    </div>
</div>



<script>
document.getElementById('generateBtn').onclick = function() {
    const type = document.getElementById('reportType').value;
    const from = document.getElementById('fromDate').value;
    const to = document.getElementById('toDate').value;

    if (!type) {
        alert('Please select a report type');
        return;
    }

    const params = new URLSearchParams({ type });
    if (from) params.append('from', from);
    if (to) params.append('to', to);

    fetch(`generate_report.php?${params}`)
    .then(r => r.json())
    .then(res => {
        const container = document.getElementById('reportContainer');
        const noData = document.getElementById('noData');
        const title = document.getElementById('reportTitle');
        const header = document.getElementById('reportHeader');
        const body = document.getElementById('reportBody');

        if (!res.success || res.data.length === 0) {
            container.style.display = 'none';
            noData.innerHTML = 'No data found for selected filters.<br><small>Try different dates or report type</small>';
            return;
        }

        // Show report
        container.style.display = 'block';
        noData.style.display = 'none';
        title.textContent = document.querySelector('#reportType option:checked').text;

        // Build table
        header.innerHTML = Object.keys(res.data[0])
            .map(key => `<th>${key.replace(/_/g, ' ')}</th>`)
            .join('');

        body.innerHTML = res.data.map(row => 
            `<tr>${Object.values(row).map(val => `<td>${val ?? '-'}</td>`).join('')}</tr>`
        ).join('');

        // PDF button
        document.getElementById('exportPDF').onclick = () => {
            window.open(`generate_report.php?${params}&pdf=1`, '_blank');
        };
    })
    .catch(() => alert('Error loading report. Check console.'));
};
</script>

<!-- MANAGE USERS -->
<div id="manageUsersSection" style="display:none;">
    <div class="section-title">Manage Users</div>

    <!-- DELETE PATIENTS ONLY -->
    <div class="sub-section">
        <h3>Delete Patients</h3>
        <label>Search Patient by Name</label><br>
        <input type="text" id="searchPatient" placeholder="Enter patient name..." style="width:350px; height:40px; padding:10px; border-radius:8px; border:1px solid #ccc;">
        <button id="searchPatientBtn" style="height:44px; width:100px; background:#0076ba; color:white; border:none; border-radius:8px; cursor:pointer;">Search</button>
        <br><br>

        <div id="patientResults"></div>
    </div>

    <hr>

    <!-- DELETE DOCTORS ONLY -->
    <div class="sub-section">
        <h3>Delete Doctors</h3>
        <label>Search Doctor by Name</label><br>
        <input type="text" id="searchDoctor" placeholder="Enter doctor name..." style="width:350px; height:40px; padding:10px; border-radius:8px; border:1px solid #ccc;">
        <button id="searchDoctorBtn" style="height:44px; width:100px; background:#0076ba; color:white; border:none; border-radius:8px; cursor:pointer;">Search</button>
        <br><br>

        <div id="doctorResults"></div>
    </div>
</div>

<!-- WEBSITE SETTINGS -->
<div id="websiteSettingsSection" style="display:none;">
    <div class="section-title">Website Settings</div>

    <!-- GENERAL SETTINGS -->
<!-- GENERAL SETTINGS -->
<div class="settings-box">
    <h3>General Settings</h3>

    <label>Website Name</label>
    <input type="text" 
           data-field="website_name" 
           value="<?= htmlspecialchars($settings['website_name'] ?? 'Medicare Plus') ?>" 
           placeholder="e.g. Medicare Health System">

   

    <label>Primary Contact Email</label>
    <input type="email" 
           data-field="primary_contact_email" 
           value="<?= htmlspecialchars($settings['primary_contact_email'] ?? '') ?>" 
           placeholder="support@medicare.com">

    <label>Main Contact Number</label>
    <input type="text" 
           data-field="main_contact_number" 
           value="<?= htmlspecialchars($settings['main_contact_number'] ?? '') ?>" 
           placeholder="+94 11 234 5678">
</div>

    <hr>



    <!-- LOGO & BRAND IDENTITY -->
<!-- Website Logo -->
<!-- Website Logo -->
<label>Upload Website Logo</label>
<input type="file" accept="image/*" data-field="website_logo">
<?php if (!empty($settings['website_logo'])): ?>
    <div class="preview">
        <img src="<?= htmlspecialchars($settings['website_logo']) ?>" alt="Current Logo">
        <small>Current logo</small>
    </div>
<?php endif; ?>

<!-- Favicon -->
<label>Upload Favicon</label>
<input type="file" accept=".ico,.png,.jpg,.jpeg,.gif" data-field="favicon">
<?php if (!empty($settings['favicon'])): ?>
    <div class="preview">
        <img src="<?= htmlspecialchars($settings['favicon']) ?>" alt="Current Favicon" style="max-height:40px;">
        <small>Current favicon</small>
    </div>
<?php endif; ?>
    <hr>



    <!-- CONTACT & FOOTER DETAILS -->
<!-- GENERAL SETTINGS -->


<!-- CONTACT & FOOTER DETAILS -->
<div class="settings-box">
    <h3>Footer & Contact Details</h3>

    <label>General Hospital Address</label>
    <textarea data-field="hospital_address" rows="3"><?= htmlspecialchars($settings['hospital_address'] ?? '') ?></textarea>

    <label>Footer Description</label>
    <textarea data-field="footer_description" rows="3"><?= htmlspecialchars($settings['footer_description'] ?? '') ?></textarea>

    <label>Facebook Link</label>
    <input type="text" data-field="facebook_link" value="<?= htmlspecialchars($settings['facebook_link'] ?? '') ?>">

    <label>Instagram Link</label>
    <input type="text" data-field="instagram_link" value="<?= htmlspecialchars($settings['instagram_link'] ?? '') ?>">

    <label>Youtube</label>
    <input type="text" data-field="youtube_link" value="<?= htmlspecialchars($settings['youtube_link'] ?? '') ?>">

    <label>Whatsapp</label>
    <input type="text" data-field="whatsapp_link" value="<?= htmlspecialchars($settings['whatsapp_link'] ?? '') ?>">
</div>

    <hr>



    <!-- SYSTEM PREFERENCES -->
    <div class="settings-box">
        <h3>System Preferences</h3>

        <label>Enable Appointment Booking</label>
        <select>
            <option>Enabled</option>
            <option>Disabled</option>
        </select>

        <label>Enable Online Payment</label>
        <select>
            <option>Enabled</option>
            <option>Disabled</option>
        </select>

        <label>Default Time Zone</label>
        <select>
            <option>GMT +5:30 (Sri Lanka)</option>
            <option>GMT</option>
            <option>GMT +5:00</option>
            <option>GMT +6:00</option>
        </select>

        <label>Maintenance Mode</label>
        <select>
            <option>Off</option>
            <option>On</option>
        </select>
    </div>

    <hr>




    <hr>



    <!-- SAVE BUTTON -->
    <button type="button" class="btn" onclick="saveAll()" style="background:#28a745;">Save All Changes</button>
</div>


<!-- SYSTEM LOGS -->
<div id="systemLogsSection" style="display:none;">
    <div class="section-title">System Logs</div>

    <!-- FILTER CONTROLS -->
    <div class="log-controls">
        <label>Filter by Type:</label>
        <select id="logFilter">
            <option value="all">All</option>
            <option value="login">Login</option>
            <option value="activity">Activity</option>
            <option value="warning">Warning</option>
            <option value="error">Error</option>
        </select>

        <label>Search:</label>
        <input type="text" id="logSearch" placeholder="Search logs...">
    </div>

    <!-- LOG TABLE -->
    <table class="log-table">
        <thead>
            <tr>
                <th>Type</th>
                <th>User</th>
                <th>Action</th>
                <th>Timestamp</th>
                <th>IP Address</th>
            </tr>
        </thead>
        <tbody id="logsBody">

            <!-- SAMPLE LOGS -->
            <tr data-type="login">
                <td><span class="tag login">LOGIN</span></td>
                <td>Admin</td>
                <td>Successfully logged in</td>
                <td>2025-11-24 09:30 AM</td>
                <td>192.168.1.22</td>
            </tr>

            <tr data-type="activity">
                <td><span class="tag activity">ACTIVITY</span></td>
                <td>Doctor John</td>
                <td>Updated patient report</td>
                <td>2025-11-24 10:05 AM</td>
                <td>192.168.1.45</td>
            </tr>

            <tr data-type="warning">
                <td><span class="tag warning">WARNING</span></td>
                <td>System</td>
                <td>Multiple failed login attempts</td>
                <td>2025-11-24 08:42 AM</td>
                <td>192.168.1.199</td>
            </tr>

            <tr data-type="error">
                <td><span class="tag error">ERROR</span></td>
                <td>System</td>
                <td>Database connection timeout</td>
                <td>2025-11-24 07:20 AM</td>
                <td>192.168.1.200</td>
            </tr>

        </tbody>
    </table>
</div>

<script>
// Load logs when page loads
document.addEventListener('DOMContentLoaded', function() {
    loadLogs();

    // Filter & Search functionality
    document.getElementById('logFilter').addEventListener('change', filterLogs);
    document.getElementById('logSearch').addEventListener('input', filterLogs);
});

function loadLogs() {
    fetch('fetch_logs.php')
        .then(response => response.json())
        .then(data => {
            window.allLogs = data;  // store for filtering
            renderLogs(data);
        })
        .catch(err => {
            document.getElementById('logsBody').innerHTML = '<tr><td colspan="5">Error loading logs</td></tr>';
            console.error(err);
        });
}

function renderLogs(logs) {
    const tbody = document.getElementById('logsBody');
    tbody.innerHTML = '';

    if (logs.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:#999;padding:30px;">No logs found</td></tr>';
        return;
    }

    logs.forEach(log => {
        const tr = document.createElement('tr');
        tr.dataset.type = log.type || 'activity';

        // FIX: Check log.action first!
        let tagClass = 'activity';
        let tagText = 'ACTIVITY';

        if (log.action === 'Logout') {
            tagClass = 'logout';
            tagText = 'LOGOUT';
        } else if (log.action === 'Login' || log.type === 'login') {
            tagClass = 'login';
            tagText = 'LOGIN';
        } else if (log.type === 'warning') {
            tagClass = 'warning';
            tagText = 'WARNING';
        } else if (log.type === 'error') {
            tagClass = 'error';
            tagText = 'ERROR';
        }

        tr.innerHTML = `
            <td><span class="tag ${tagClass}">${tagText}</span></td>
            <td>${escapeHtml(log.username)} (${escapeHtml(log.role)})</td>
            <td>${escapeHtml(log.action)}</td>
            <td>${escapeHtml(log.timestamp)}</td>
            <td>${escapeHtml(log.ip)}</td>
        `;
        tbody.appendChild(tr);
    });
}

function filterLogs() {
    const filter = document.getElementById('logFilter').value;
    const search = document.getElementById('logSearch').value.toLowerCase();

    const filtered = window.allLogs.filter(log => {
        const matchesType = (filter === 'all' || log.type === filter);
        const matchesSearch = log.username.toLowerCase().includes(search) ||
                              log.role.toLowerCase().includes(search) ||
                              log.action.toLowerCase().includes(search) ||
                              log.ip.includes(search);
        return matchesType && matchesSearch;
    });

    renderLogs(filtered);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>


</div>
<script>
    // ================== SYSTEM OPERATIONS JS ==================

// Server Status toggle
const serverStatusEl = document.getElementById("serverStatus");
const restartServerBtn = document.getElementById("restartServerBtn");

restartServerBtn.addEventListener("click", () => {
    serverStatusEl.textContent = "Restarting...";
    serverStatusEl.classList.remove("online", "offline");
    serverStatusEl.classList.add("offline");

    setTimeout(() => {
        serverStatusEl.textContent = "Online";
        serverStatusEl.classList.remove("offline");
        serverStatusEl.classList.add("online");
        alert("Server restarted successfully!");
    }, 2000);
});

// Run Backup buttons
document.querySelectorAll(".run-backup").forEach(btn => {
    btn.addEventListener("click", () => {
        const row = btn.closest("tr");
        const statusTd = row.querySelector(".status");
        statusTd.textContent = "Running...";
        statusTd.classList.remove("completed", "pending");
        statusTd.classList.add("pending");

        setTimeout(() => {
            statusTd.textContent = "Completed";
            statusTd.classList.remove("pending");
            statusTd.classList.add("completed");
            alert("Backup completed successfully!");
        }, 2000);
    });
});

</script>

<!-- JS for sidebar -->
<script>
// ================== TOGGLE SYSTEM OVERSEE DROPDOWN ==================
function toggleDrop() {
    const drop = document.getElementById("dropdown");
    drop.style.display = (drop.style.display === "flex") ? "none" : "flex";
}

// ================== SHOW/HIDE SECTIONS ==================
function showSection(sectionId) {
    const sections = [
        "overviewSection",
        "doctorForm",
        "patientForm",
        "servicesSection",
        "appointmentsSection",
        "systemOperationsSection",
        "generateReportsSection",
        "manageUsersSection",
        "websiteSettingsSection",
        "systemLogsSection"
    ];

    sections.forEach(id => {
        document.getElementById(id).style.display = "none";
    });

    const sec = document.getElementById(sectionId);
    if(sec) sec.style.display = "block";
}

// ================== SIDEBAR CLICK ==================
document.querySelectorAll(".side-item").forEach(item => {
    item.addEventListener("click", () => {
        document.querySelectorAll(".side-item, .drop-item").forEach(i => i.classList.remove("side-active"));
        item.classList.add("side-active");

        // Hide dropdown when sidebar clicked
        document.getElementById("dropdown").style.display = "none";

        const text = item.innerText.trim();
        switch(text){
            case "Overview": showSection("overviewSection"); break;
            case "Add Doctors": showSection("doctorForm"); break;
            case "Add Patients": showSection("patientForm"); break;
            case "Appointments": showSection("appointmentsSection"); break;
            case "Services Management": showSection("servicesSection"); break;
            case "Log out": alert("Logging out..."); break;
        }
    });
});

// ================== DROPDOWN ITEM CLICK ==================
document.querySelectorAll(".drop-item").forEach(item => {
    item.addEventListener("click", () => {
        document.querySelectorAll(".side-item, .drop-item").forEach(i => i.classList.remove("side-active"));
        item.classList.add("side-active");

        const text = item.innerText.trim();
        switch(text){
            case "Oversee System Operations": showSection("systemOperationsSection"); break;
            case "Generate Reports": showSection("generateReportsSection"); break;
            case "Manage Users": showSection("manageUsersSection"); break;
            case "Website Settings": showSection("websiteSettingsSection"); break;
            case "System Logs": showSection("systemLogsSection"); break;
        }

        // Close dropdown after click
        document.getElementById("dropdown").style.display = "none";
    });
});

// ================== GENERATE REPORT ==================
document.getElementById("generateReportBtn").addEventListener("click", function() {
    const type = document.getElementById("reportType").value;
    const from = document.getElementById("reportFrom").value;
    const to = document.getElementById("reportTo").value;

    const tbody = document.querySelector("#reportTable tbody");
    tbody.innerHTML = ""; // Clear previous rows

    for(let i=1; i<=5; i++){
        const row = document.createElement("tr");
        row.innerHTML = `
            <td>${i}</td>
            <td>${type} Name ${i}</td>
            <td>Details for ${type} ${i}</td>
            <td>${from || '2025-11-01'} to ${to || '2025-11-24'}</td>
            <td>${type==='financial'? '$'+(i*100) : 'Active'}</td>
        `;
        tbody.appendChild(row);
    }
});
</script>













<script>
// Search Patients
document.getElementById("searchPatientBtn").addEventListener("click", function() {
    const query = document.getElementById("searchPatient").value.trim();
    if (!query) {
        document.getElementById("patientResults").innerHTML = "<p style='color:#e74c3c;'>Please enter a name</p>";
        return;
    }

    fetch("admin.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "search_patient=" + encodeURIComponent(query)
    })
    .then(res => res.text())
    .then(data => {
        document.getElementById("patientResults").innerHTML = data;
    });
});

// Search Doctors
document.getElementById("searchDoctorBtn").addEventListener("click", function() {
    const query = document.getElementById("searchDoctor").value.trim();
    if (!query) {
        document.getElementById("doctorResults").innerHTML = "<p style='color:#e74c3c;'>Please enter a name</p>";
        return;
    }

    fetch("admin.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "search_doctor=" + encodeURIComponent(query)
    })
    .then(res => res.text())
    .then(data => {
        document.getElementById("doctorResults").innerHTML = data;
    });
});

// Delete Patient Function
function deletePatient(userId) {
    if (!confirm("Are you sure you want to delete this patient? This cannot be undone.")) return;

    fetch("admin.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "delete_patient=" + userId
    })
    .then(res => res.text())
    .then(response => {
        alert(response);
        document.getElementById("searchPatientBtn").click(); // Refresh results
    });
}

// Delete Doctor Function
function deleteDoctor(userId) {
    if (!confirm("Are you sure you want to delete this doctor? This cannot be undone.")) return;

    fetch("admin.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "delete_doctor=" + userId
    })
    .then(res => res.text())
    .then(response => {
        alert(response);
        document.getElementById("searchDoctorBtn").click(); // Refresh results
    });
}
</script>












<script>
// Auto-save any text/select field when changed
document.querySelectorAll('input[data-field], textarea[data-field], select[data-field]').forEach(el => {
    el.addEventListener('change', function() {
        const field = this.getAttribute('data-field');
        let value = this.value;

        // Special case for file inputs
        if (this.type === 'file') {
            const file = this.files[0];
            if (!file) return;

            const formData = new FormData();
            formData.append(field, file);
            formData.append('field', field);

            fetch('admin_save_settings.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                showMessage(data.message, data.success);
                if (data.success && field === 'website_logo') {
                    document.querySelector('.logo').src = data.value + '?t=' + new Date().getTime();
                }
                if (data.success && field === 'favicon') {
                    document.querySelector('link[rel="icon"]').href = data.value + '?t=' + new Date().getTime();
                }
            });
            return;
        }

        // For text, textarea, select
        saveField(field, value);
    });
});

function saveField(field, value) {
    const formData = new FormData();
    formData.append('field', field);
    formData.append('value', value);

    fetch('admin_save_settings.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => showMessage(data.message, data.success));
}

function showMessage(msg, success = true) {
    const notif = document.createElement('div');
    notif.textContent = msg;
    notif.style.cssText = `
        position:fixed; top:20px; right:20px; padding:15px 25px; 
        background:${success?'#4CAF50':'#f44336'}; color:white; 
        border-radius:5px; z-index:9999; font-weight:bold;
    `;
    document.body.appendChild(notif);
    setTimeout(() => notif.remove(), 3000);
}

// Optional: Save All button (you can keep or remove)
function saveAll() {
    document.querySelectorAll('[data-field]').forEach(el => {
        if (el.type !== 'file') el.dispatchEvent(new Event('change'));
    });
    showMessage("Saved !");
}
</script>




<?php
// ============================== ADD DOCTOR - 100% FIXED ==============================
if (isset($_POST["addD"])) {
    $d_name        = trim($_POST['Dname']);
    $d_age         = trim($_POST['Dage']);
    $d_gender      = trim($_POST['Dgender']);
    $d_contact     = trim($_POST['Dno']);
    $d_address     = trim($_POST['Daddress']);
    $special       = trim($_POST['Dspec']);
    $fees          = trim($_POST['fee']);
    $avail         = trim($_POST['available']);
    $experience    = trim($_POST['experience']);
    $qualification = trim($_POST['qualify']);   // ← correct field name
    $username      = trim($_POST['Duser']);
    $password      = trim($_POST['Dpass']);
    $role          = 'doctor';

    // Validation
    if (empty($d_name) || empty($d_age) || empty($d_gender) || empty($d_contact) ||
        empty($d_address) || empty($special) || empty($experience) || empty($qualification) ||
        empty($fees) || empty($avail) || empty($username) || empty($password)) {
        echo "<script>alert('All fields are required!'); history.back();</script>";
        exit;
    }

    if (!is_numeric($fees) || $fees < 0) {
        echo "<script>alert('Invalid fee amount!'); history.back();</script>";
        exit;
    }

    // Check duplicate username
    $check = $conn->prepare("SELECT userId FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $check->close();
        echo "<script>alert('Username already taken!'); history.back();</script>";
        exit;
    }
    $check->close();

    $hashedPwd = password_hash($password, PASSWORD_DEFAULT);
    $conn->autocommit(FALSE);

    try {
        // 1. Insert into users
        $stmt = $conn->prepare("INSERT INTO users (username, email_phone, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $d_contact, $hashedPwd, $role);
        $stmt->execute();
        $userId = $conn->insert_id;
        $stmt->close();

        // 2. Insert into doctors - THIS IS THE 100% CORRECT VERSION
        $sql = "INSERT INTO doctors 
                (userId, doc_name, age, gender, contact, Address, specialization, experience, qualification, fees, availability) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt2 = $conn->prepare($sql);

        // CRITICAL FIX: qualification = string (9th), fees = double (10th)
        $stmt2->bind_param(
            "issssssssds",    // ← 9 × s, then d, then s → FIXED!
            $userId,
            $d_name,
            $d_age,
            $d_gender,
            $d_contact,
            $d_address,
            $special,
            $experience,
            $qualification,   // ← now bound as string
            $fees,            // ← double
            $avail
        );

        if (!$stmt2->execute()) {
            throw new Exception("Doctor insert failed: " . $stmt2->error);
        }

        $stmt2->close();
        $conn->commit();
        $conn->autocommit(TRUE);
        // After successful doctor addition
logActivity($conn, $_SESSION['userId'], "Added new doctor: " . $d_name);

         echo '<script>
                alert("Patient added successfully!\nUsername: ' . htmlspecialchars($username) . '\nThey can now log in.");
                window.location = "admin.php";
              </script>';

    } catch (Exception $e) {
        $conn->rollback();
        $conn->autocommit(TRUE);
        echo '<script>
                alert("Error: ' . addslashes($e->getMessage()) . '");
                history.back();
              </script>';
    }
}
?>


<?php
// ============================== ADD PATIENT - WITH ACTIVITY LOGGING ==============================
if (isset($_POST["addp"])) {
    $fullname = trim($_POST['fname']);
    $dob      = trim($_POST['dob']);
    $gender   = trim($_POST['gender']);
    $nic      = trim($_POST['nic']);
    $contact  = trim($_POST['mailpho']);
    $username = trim($_POST['user']);
    $password = trim($_POST['pass']);
    $role     = 'patient';

   
    if (empty($fullname) || empty($dob) || empty($gender) || empty($nic) || 
        empty($contact) || empty($username) || empty($password)) {
        echo "<script>alert('All fields are required!'); history.back();</script>";
        exit;
    }

    // Check if username already exists
    $check = $conn->prepare("SELECT userId FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $check->close();
        echo "<script>alert('Username already taken! Please choose another.'); history.back();</script>";
        exit;
    }
    $check->close();

    // Hash password
    $hashedPwd = password_hash($password, PASSWORD_DEFAULT);
    $conn->autocommit(FALSE);

    try {
        // 1. Insert into users table (same as doctors)
        $stmt = $conn->prepare("INSERT INTO users (username, email_phone, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $contact, $hashedPwd, $role);
        $stmt->execute();
        $userId = $conn->insert_id;  // This userId links patient to login
        $stmt->close();

        // 2. Insert patient details into patients table
        $sql = "INSERT INTO patients (userId, fullname, date_of_birth, gender, NIC) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt2 = $conn->prepare($sql);
        $stmt2->bind_param("issss", $userId, $fullname, $dob, $gender, $nic);

        if (!$stmt2->execute()) {
            throw new Exception("Failed to save patient details.");
        }
        $stmt2->close();

        $conn->commit();
        $conn->autocommit(TRUE);

        // ✅ LOG THE ACTIVITY - ADD THIS LINE
        logActivity($conn, $_SESSION['userId'], "Added new patient: " . $fullname, "Username: $username, NIC: $nic");

        echo '<script>
                alert("Patient added successfully!\nUsername: ' . htmlspecialchars($username) . '\nThey can now log in.");
                window.location = "admin.php";
              </script>';

    } catch (Exception $e) {
        $conn->rollback();
        $conn->autocommit(TRUE);
        
        // ✅ LOG THE ERROR - ADD THIS LINE
        logActivity($conn, $_SESSION['userId'], "Failed to add patient: " . $fullname, "Error: " . $e->getMessage());
        
        echo '<script>
                alert("Error: ' . addslashes($e->getMessage()) . '");
                history.back();
              </script>';
    }
}
?>


</body>
</html>
