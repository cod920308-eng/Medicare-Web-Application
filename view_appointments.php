<?php
session_start();
require_once 'dbconnect.php';
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
$isLoggedIn = isset($_SESSION['username']);

// Redirect if not logged in
if (!isset($_SESSION['patient_id']) && !isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$patient_id = $_SESSION['patient_id'] ?? 1; // Adjust if needed

// Fetch patient's appointments with doctor details
$query = "SELECT a.*, d.doc_name, d.specialization 
          FROM appointment a 
          JOIN doctors d ON a.doctor_id = d.id 
          WHERE a.patient_id = ? 
          ORDER BY a.date DESC, a.time DESC";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $patient_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$appointments = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - Medicare Plus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="upperpart.css">
    <link rel="icon" href="favicon.png">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f7fa;
            margin: 0;
        }

        /* YOUR EXACT ANIMATED BUTTON STYLE */
        .back-btn {
            position: relative;
            display: inline-block;
            padding: 14px 32px;
            font-size: 18px;
            color: #0076ba;
            background: transparent;
            border: 3px solid #0076ba;
            border-radius: 10px;
            cursor: pointer;
            overflow: hidden;
            transition: color 0.4s ease;
            font-weight: 500;
            text-decoration: none;
            text-align: center;
        }

        .back-btn::before {
            content: "";
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: #0076ba;
            transform: translateX(-100%);
            transition: transform 0.4s ease;
            z-index: -1;
        }

        .back-btn:hover::before {
            transform: translateX(0);
        }

        .back-btn:hover {
            color: white !important;
            font-weight: bold;
        }

        .back-btn span {
            position: relative;
            z-index: 1;
        }

        /* Page Styling */
        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        h1 {
            text-align: center;
            color: #0076ba;
            font-size: 32px;
            margin: 20px 0 40px;
        }

        .appointments-grid {
            display: grid;
            gap: 25px;
            grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
        }

        .appointment-card {
            background: white;
            border-radius: 18px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border-left: 6px solid #0076ba;
            transition: transform 0.3s;
        }

        .appointment-card:hover {
            transform: translateY(-5px);
        }

        .doc-name {
            font-size: 22px;
            font-weight: bold;
            color: #0076ba;
            margin-bottom: 8px;
        }

        .details {
            font-size: 16px;
            line-height: 1.8;
            color: #444;
            margin: 15px 0;
        }

        .concern {
            background: #f0f8ff;
            padding: 12px;
            border-radius: 10px;
            font-style: italic;
            color: #333;
            margin: 15px 0;
        }

        .status {
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 14px;
            display: inline-block;
        }

        .status.pending    { background: #fff3cd; color: #856404; }
        .status.confirmed   { background: #d4edda; color: #155724; }
        .status.cancelled   { background: #f8d7da; color: #721c24; }

        .no-appointments {
            text-align: center;
            padding: 80px 20px;
            color: #666;
            font-size: 20px;
        }

        .no-appointments  {
            font-size: 80px;
            color: #ddd;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<header>
        <nav class="nav-bar1">
            <a href="Home.php"><img src="Logo-removebg-preview (1).png" width="230px" height="100px" class="logo" alt="Medicare Plus Logo"></a>
            <div class="right-side">
                <form id="searchForm">
                    <input type="text" placeholder="Search anything you want here..." id="search" name="search"/> 
                    <i class="fa-solid fa-magnifying-glass" id="search-icon" onclick="searchB()"></i>
                </form>
                <div class="upper-nav">
                    <a href="health.html">Health Blogs & Tips</a>
                    <a href="register.html">Patient Registration</a>
                    <a href="#">Instructions</a>
                </div>
                <?php if ($isLoggedIn): ?>
                    <a href="profile.php" style="text-decoration: none; color: #0076ba;">
                        <button class="login-btn" style="width: 100px;"><span>
                            <i class="far fa-user-circle" style="font-size:18px;"></i> Profile</span>
                        </button>
                    </a>
                <?php else: ?>
                    <a href="login.php" style="text-decoration: none; color: #0076ba;"><span>
                        <button class="login-btn">
                            <i class="fa-solid fa-user"></i>&nbsp;&nbsp;Login</span>
                        </button>
                    </a>
                <?php endif; ?>
            </div>
        </nav>

        <nav class="navbar2">
            <ul>
                <li class="about"><a href="about.php">What is <span class="Medicare">Medicare <span class="Plus">Plus</span></a></li>
                <li><a href="services.php">Our Services</a></li>
                <li><a href="doctor.php">Doctor Details</a></li>
                <li><a href="appointment.php" style="border-bottom: 4px solid #0076ba;color: #0076ba;">Appointment Details</a></li>
                <li><a href="reports.php">Medical Reports</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h1>My Appointments</h1>

        <?php if (empty($appointments)): ?>
            <div class="no-appointments">
                <i class="fas fa-calendar-times"></i><br><br>
                No appointments booked yet.
                <br><br>
                <a href="appointment.php" class="back-btn">
                    <span>Book Your First Appointment</span>
                </a>
            </div>
        <?php else: ?>
            <div class="appointments-grid">
                <?php foreach ($appointments as $appt): ?>
                    <div class="appointment-card">
                        <div class="doc-name">
                            <i class="fas fa-user-md"></i> Dr. <?= htmlspecialchars($appt['doc_name']) ?>
                        </div>
                        <div style="color:#555; margin-bottom:10px;">
                            <?= htmlspecialchars($appt['specialization']) ?>
                        </div>

                        <div class="details">
                            <strong>Date:</strong> <?= date('d M Y', strtotime($appt['date'])) ?><br>
                            <strong>Time:</strong> <?= date('h:i A', strtotime($appt['time'])) ?>
                        </div>

                        <div class="concern">
                            <?= nl2br(htmlspecialchars($appt['brief_concern'])) ?>
                        </div>

                        <div class="status <?= strtolower($appt['status']) ?>">
                            <?= htmlspecialchars($appt['status']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div style="text-align:center; margin-top:50px;">
            <a href="appointment.php" class="back-btn">
                <span>Back to Book Appointment</span>
            </a>
        </div>
    </div>

</body>
</html>