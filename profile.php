<?php
session_start();
include ('dbconnect.php'); // your DB connection file

// Check login
if(!isset($_SESSION['userId'])){
  echo'<script type = text/javascript>
  alert("You havent logged in yet, Login from your account first");
  window.location.href = "login.php";
  </script>';
    
    
}

$user_id = $_SESSION['userId'];

$sql = "SELECT p.fullname, p.date_of_birth, p.gender, p.NIC, p.profile_pic, u.email_phone
        FROM patients p
        JOIN users u ON p.userId = u.userId
        WHERE p.userId = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$patient = $result->fetch_assoc();

// safety check
if(!$patient){
    $patient = ['fullname'=>'', 'date_of_birth'=>'', 'gender'=>'', 'email_phone'=>''];
}


// Fetch Medical Essentials + Emergency Contacts
$me_sql = "SELECT * FROM me_and_ec WHERE patientId = ?";
$me_stmt = $conn->prepare($me_sql);
$me_stmt->bind_param("i", $user_id);
$me_stmt->execute();
$me_result = $me_stmt->get_result();
$me_ec = $me_result->fetch_assoc();

// If user has no record yet
if(!$me_ec){
    $me_ec = [
        'blood_group' => "Not updated yet",
        'allergies' => "Not updated yet",
        'home' => "Not updated yet",
        'hand_phone' => "Not updated yet"
    ];
}

// -------------------------
// UPDATE MEDICAL ESSENTIALS
// -------------------------
if(isset($_POST['updateME'])){
    $blood = $_POST['blood_grp'];
    $allergy = $_POST['allergy'];

    // Check if record exists first
    $check = $conn->prepare("SELECT * FROM me_and_ec WHERE patientId = ?");
    $check->bind_param("i", $user_id);
    $check->execute();
    $exists = $check->get_result()->num_rows > 0;

    if($exists){
        // UPDATE
        $update = $conn->prepare("UPDATE me_and_ec 
            SET blood_group=?, allergies=? WHERE patientId=?");
        $update->bind_param("ssi", $blood, $allergy, $user_id);
        $update->execute();
    } else {
        // INSERT
        $insert = $conn->prepare("INSERT INTO me_and_ec 
            (patientId, blood_group, allergies) VALUES (?, ?, ?)");
        $insert->bind_param("iss", $user_id, $blood, $allergy);
        $insert->execute();
    }
    if($stmt->error){
    echo "SQL ERROR: " . $stmt->error;
}
else{

    echo "<script>alert('Medical essentials updated successfully!'); window.location.href='profile.php';</script>";

}
}

// -------------------------
// UPDATE EMERGENCY CONTACTS
// -------------------------
if(isset($_POST['updateEC'])){
    $home = $_POST['home'];
    $mobile = $_POST['handPhone'];

    $check = $conn->prepare("SELECT * FROM me_and_ec WHERE patientId = ?");
    $check->bind_param("i", $user_id);
    $check->execute();
    $exists = $check->get_result()->num_rows > 0;

    if($exists){
        // Correct UPDATE
        $update = $conn->prepare("UPDATE me_and_ec 
            SET home=?, hand_phone=? WHERE patientId=?");
        $update->bind_param("ssi", $home, $mobile, $user_id);
        $update->execute();
    } else {
        // Correct INSERT **USE REAL COLUMN NAMES**
        $insert = $conn->prepare("INSERT INTO me_and_ec 
            (patientId, home, hand_phone) VALUES (?, ?, ?)");
        $insert->bind_param("iss", $user_id, $home, $mobile);
        $insert->execute();
    }
    if($stmt->error){
    echo "SQL ERROR: " . $stmt->error;
}
else{

    echo "<script>alert('Emergency Contacts updated successfully!'); window.location.href='profile.php';</script>";


}
}
$reports = [];
$stmt_pid = $conn->prepare("SELECT patientId FROM patients WHERE userId = ?");
$stmt_pid->bind_param("i", $user_id);
$stmt_pid->execute();
$result_pid = $stmt_pid->get_result();

if ($result_pid->num_rows > 0) {
    $patient_data = $result_pid->fetch_assoc();
    $patient_id = $patient_data['patientId'];
    
    // Fetch medical reports
    $query = "SELECT 
                mr.id,
                mr.report_name,
                mr.file_path,
                mr.uploaded_at,
                d.doc_name as doctor_name,
                a.date as appointment_date,
                a.time as appointment_time
              FROM medical_reports mr
              INNER JOIN appointment a ON mr.appointment_id = a.id
              INNER JOIN doctors d ON a.doctor_id = d.id
              WHERE a.patient_id = ?
              ORDER BY mr.uploaded_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }
    $stmt->close();
}
$stmt_pid->close();


$prescriptions = [];
if (isset($patient_id)) {
    $presc_query = "SELECT 
                        p.id,
                        p.file_path,
                        p.prescription_notes,
                        p.uploaded_at,
                        d.doc_name as doctor_name,
                        d.specialization,
                        a.date as appointment_date
                    FROM prescriptions p
                    INNER JOIN appointment a ON p.appointment_id = a.id
                    INNER JOIN doctors d ON a.doctor_id = d.id
                    WHERE a.patient_id = ?
                    ORDER BY p.uploaded_at DESC";
    
    $stmt_presc = $conn->prepare($presc_query);
    $stmt_presc->bind_param("i", $patient_id);
    $stmt_presc->execute();
    $result_presc = $stmt_presc->get_result();
    
    while ($row = $result_presc->fetch_assoc()) {
        $prescriptions[] = $row;
    }
    $stmt_presc->close();
}

?>



<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Patient Profile</title>
  <link rel="icon" href="favicon.png">
  <link rel="stylesheet" href="profile.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
  <style>
    /* Popup container */
#edit-form,
#edit-form2 {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 380px;

    background: white;
    padding: 25px;
    border-radius: 12px;

    box-shadow: 0 5px 25px rgba(0,0,0,0.25);
    z-index: 9999;

    display: none; /* stays hidden until JS shows it */
}

/* Input styling */
.edit-inputs,
.gender-selection {
    width: 100%;
    padding: 10px;
    margin-top: 5px;
    margin-bottom: 15px;
    border-radius: 8px;
    border: 1px solid #bbb;
    font-size: 15px;
}

/* Buttons */
#edit-form input[type="submit"],
#edit-form2 input[type="submit"] {
    width: 48%;
    padding: 10px;
    margin-top: 10px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    background: #0076ba;
    color: white;
    font-weight: bold;
}

#edit-form input[value="Cancel"],
#edit-form2 input[value="Cancel"] {
    background: #555;
}

/* Optional: Background blur when popup is open */
.popup-blur {
    filter: blur(3px);
    pointer-events: none;
    user-select: none;
}




#edit-form,
#edit-form3 {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 380px;

    background: white;
    padding: 25px;
    border-radius: 12px;

    box-shadow: 0 5px 25px rgba(0,0,0,0.25);
    z-index: 9999;

    display: none; /* stays hidden until JS shows it */
}

/* Input styling */
.edit-inputs,
.gender-selection {
    width: 100%;
    padding: 10px;
    margin-top: 5px;
    margin-bottom: 15px;
    border-radius: 8px;
    border: 1px solid #bbb;
    font-size: 15px;
}

/* Buttons */
#edit-form input[type="submit"],
#edit-form3 input[type="submit"] {
    width: 48%;
    padding: 10px;
    margin-top: 10px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    background: #0076ba;
    color: white;
    font-weight: bold;
}

#edit-form input[value="Cancel"],
#edit-form2 input[value="Cancel"] {
    background: #555;
}

/* Optional: Background blur when popup is open */
.popup-blur {
    filter: blur(3px);
    pointer-events: none;
    user-select: none;
}
.status {
    padding: 7px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: bold;
    color: white;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status.accepted  { background: #65af56; }  /* Blue */
.status.pending   { background: #0076ba }  /* Orange */
.status.rejected  { background: #e74c3c; }

  </style>
</head>
<body>

<!-- Top Bar -->
<div class="topbar">
    Patient Profile
</div>

<div class="layout">

    <!-- Sidebar -->
    <div class="sidebar">
      <a href="#" class="active" id="personal-detail">Personal Details</a>
      <a href="#" id="appointment">Appointment History</a>
      <a href="#" id="prescriptionsBtn">Prescriptions</a>
      <a href="#" id="reportsBtn">Medical Reports</a>
      
      <a href="http://localhost/Medicare%20Plus/home.php">Back to Home</a>
      <a href="logout.php">Log Out &nbsp; <i class="fa fa-sign-out" style="font-size:18px"></i></a>
    </div>

    <!-- MAIN CONTENT AREA -->
    <div class="main">

      <!-- PERSONAL DETAILS -->
      <div class="section" id="profileSection">
        
        <div class="edit-option">
            <button onclick="edit()">Edit</button>
        </div>

        <!-- PATIENT PROFILE PICTURE – CLICK TO CHANGE -->
<div class="profile-pic-wrapper" style="text-align:center; margin:30px 0; position:relative; display:inline-block;">
    <?php
    // Get current profile pic from patients table (add profile_pic column if not exists)
    $patientPic = 'user.jpg'; // default
    if (!empty($patient['profile_pic']) && file_exists($patient['profile_pic'])) {
        $patientPic = $patient['profile_pic'];
    }
    ?>
    <div style="position:relative; display:inline-block;">
        <img src="<?php echo htmlspecialchars($patientPic); ?>?v=<?php echo time(); ?>" 
             alt="Profile Picture" 
             id="patientProfilePic"
             style="width:170px; height:170px; border-radius:50%; object-fit:cover; border:6px solid #0076ba; cursor:pointer; box-shadow:0 10px 30px rgba(0,118,186,0.35); transition:all 0.3s;"
             onclick="document.getElementById('patientPicInput').click();">

        <!-- Camera Icon Overlay -->
        <div style="position:absolute; bottom:10px; right:10px; background:rgba(0,118,186,0.95); color:white; width:48px; height:48px; border-radius:50%; display:flex; align-items:center; justify-content:center; cursor:pointer; box-shadow:0 5px 15px rgba(0,0,0,0.3); transition:0.3s;"
             onclick="document.getElementById('patientPicInput').click();"
             onmouseover="this.style.transform='scale(1.15)'"
             onmouseout="this.style.transform='scale(1)'">
            <i class="fa fa-camera" style="font-size:22px;"></i>
        </div>

        <!-- Hidden File Input -->
        <input type="file" 
               id="patientPicInput" 
               accept="image/*" 
               style="display:none;" 
               onchange="uploadPatientPic(this)">
    </div>

    <div style="margin-top:15px; font-size:15px; color:#555; font-weight:500;">
        Click photo to update
    </div>
</div>

        <h2>Personal Details</h2>

        <div class="details-grid">
          <div><strong>Full Name:</strong></div><div><?php echo $patient['fullname']; ?></div>                     
          <div><strong>Date of Birth:</strong></div><div><?php echo $patient['date_of_birth']; ?></div>
          <div><strong>Gender:</strong></div><div><?php echo $patient['gender']; ?></div>
          <div><strong>NIC no:</strong></div><div><?php echo $patient['NIC']; ?></div>
          <div><strong>Email / Phone Number:</strong></div><div><?php echo $patient['email_phone']; ?></div>

         
         
        </div>

        <!-- Medical -->
        <div class="section">
           <div class="edit-option">
            <button onclick="editMA()">Edit</button>
        </div>
          <h2>Medical Essentials</h2>
          <div class="details-grid">
            <div><strong>Blood Group:</strong></div><div><?php echo $me_ec['blood_group']; ?></div>
            <div><strong>Allergies:</strong></div><div><?php echo $me_ec['allergies']; ?></div>

          </div>
        </div>

        <!-- Emergency -->
        <div class="section">
           <div class="edit-option">
            <button onclick="editEC()">Edit</button>
        </div>
          <h2>Emergency Contacts</h2>
          <div class="details-grid">
            <div><strong>Home:</strong></div><div><?php echo $me_ec['home']; ?></div>
            <div><strong>Hand Phone:</strong></div><div><?php echo $me_ec['hand_phone']; ?></div>

          
          </div>
        </div>

      </div> <!-- END PROFILE SECTION -->

      <!-- PRESCRIPTION SECTION -->
      <div class="container" id="prescriptionSection" style="display:none;">
    <h2>📋 Prescription Download</h2>
    <table>
        <thead>
            <tr>
                <th>Doctor Name</th>
                <th>Specialization</th>
                <th>Date</th>
                <th>Instructions</th>
                <th>Download</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($prescriptions) > 0): ?>
                <?php foreach ($prescriptions as $prescription): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($prescription['doctor_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($prescription['specialization'] ?? 'General Consultation'); ?></td>
                        <td>
                            <?php 
                                $presc_date = date('d M Y', strtotime($prescription['appointment_date']));
                                echo $presc_date;
                            ?>
                        </td>
                        <td>
                            <?php if (!empty($prescription['prescription_notes'])): ?>
                                <div class="tooltip">Notes
                                    <span class="tooltiptext"><?php echo htmlspecialchars($prescription['prescription_notes']); ?></span>
                                </div>
                            <?php else: ?>
                                <span style="color:#999; font-style:italic;">No notes</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="download_prescription.php?id=<?php echo $prescription['id']; ?>" 
                               class="btn" 
                               target="_blank">Download PDF</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="no-reports">
                        <i>📄</i>
                        <div>No prescriptions found</div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
      </div>

      <!-- APPOINTMENT SECTION -->
      <div class="container" id="appointmentSection" style="display:none; width:70%;">
        <h2>Appointment History</h2>
        <table>
          <thead>
            <tr>
              <th>Doctor Name</th>
              <th>Specialization</th>
              <th>Date</th>
              <th>Time</th>
              <th>Status</th>
            </tr>
          </thead>
         <tbody>
    <?php
    if (!isset($_SESSION['userId'])) {
        echo "<tr><td colspan='5' style='text-align:center; color:#e74c3c;'>Please log in to view appointments.</td></tr>";
    } else {
        $patientUserId = $_SESSION['userId'];

        // Get patientId
        $stmt = $conn->prepare("SELECT patientId FROM patients WHERE userId = ?");
        $stmt->bind_param("i", $patientUserId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 0) {
            echo "<tr><td colspan='5' style='text-align:center; color:#95a5a6; font-style:italic;'>No patient record found.</td></tr>";
        } else {
            $patientId = $result->fetch_assoc()['patientId'];

            // Fetch appointments
            $query = "
                SELECT a.date, a.time, a.status, d.doc_name AS doctor_name, d.specialization AS service_name
                FROM appointment a
                JOIN doctors d ON a.doctor_id = d.id
                WHERE a.patient_id = ?
                ORDER BY a.date DESC, a.time DESC
            ";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $patientId);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $date = date('d M Y', strtotime($row['date']));
                    $time = date('h:i A', strtotime($row['time']));
                    $status = strtolower($row['status']);

                    // Only 3 statuses allowed
                    if ($status == 'confirmed' || $status == 'accepted') {
                        $statusClass = 'accepted';
                        $statusText  = 'Accepted';
                    } elseif ($status == 'rejected' || $status == 'cancelled') {
                        $statusClass = 'rejected';
                        $statusText  = 'Rejected';
                    } else {
                        $statusClass = 'pending';
                        $statusText  = 'Pending';
                    }

                    echo "<tr>
                        <td><strong>" . htmlspecialchars($row['doctor_name']) . "</strong></td>
                        <td>" . htmlspecialchars($row['service_name'] ?? 'Consultation') . "</td>
                        <td>$date</td>
                        <td>$time</td>
                        <td><span class='status $statusClass'>$statusText</span></td>
                    </tr>";
                }
            } else {
                echo "<tr><td colspan='5' style='text-align:center; padding:50px; color:#95a5a6; font-style:italic;'>
                        No appointments found.
                      </td></tr>";
            }
        }
        $stmt->close();
    }
    ?>
</tbody>
        </table>
      </div>

      <!-- REPORT SECTION -->
      <div class="container" id="reportSection" style="display:none; width:70%;">
       <h1>📋 Medical Reports</h1>
        
        <table id="reportsTable">
            <thead>
                <tr>
                    <th>Report Name</th>
                    <th>Doctor</th>
                    <th>Appointment Date</th>
                    <th>Date Issued</th>
                    <th>Download</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($reports) > 0): ?>
                    <?php foreach ($reports as $report): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($report['report_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($report['doctor_name']); ?></td>
                            <td>
                                <?php 
                                    $apt_date = date('d M Y', strtotime($report['appointment_date']));
                                    echo $apt_date;
                                ?>
                                <div class="date-info"><?php echo date('h:i A', strtotime($report['appointment_time'])); ?></div>
                            </td>
                            <td>
                                <?php 
                                    $issued_date = date('d M Y', strtotime($report['uploaded_at']));
                                    echo $issued_date;
                                ?>
                                <div class="date-info"><?php echo date('h:i A', strtotime($report['uploaded_at'])); ?></div>
                            </td>
                            <td>
                                <a href="download_report.php?id=<?php echo $report['id']; ?>" 
                                   class="btn" 
                                   target="_blank">Download PDF</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="no-reports">
                            <i>📄</i>
                            <div>No medical reports found</div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
      </div>

      

    </div> <!-- END MAIN -->

</div> <!-- END LAYOUT -->
<script>
        // Add smooth loading animation
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach((row, index) => {
                row.style.opacity = '0';
                row.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    row.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    row.style.opacity = '1';
                    row.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Optional: Add confirmation before download
        document.querySelectorAll('.btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                // You can add analytics or tracking here
                console.log('Downloading report...');
            });
        });
    </script>



  </div>
<!-- EDIT PERSONAL DETAILS POPUP -->
<div id="edit-form" style="display:none;">
    <h2 style="text-align:center; color:#0076ba; margin-top:0;">Edit Personal Details</h2>
    
    <form method="POST">
        <label>Full Name</label><br>
        <input type="text" name="nfulln" class="edit-inputs" value="<?php echo htmlspecialchars($patient['fullname']); ?>" required><br>

        <label>Date of Birth</label><br>
        <input type="date" name="ndob" class="edit-inputs" value="<?php echo $patient['date_of_birth']; ?>" required><br>

        <label>Gender</label><br>
        <select name="npgender" class="gender-selection" required>
            <option value="Male"   <?php echo ($patient['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
            <option value="Female" <?php echo ($patient['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
        </select><br>

        <label>NIC No</label><br>
        <input type="text" name="nic" class="edit-inputs" value="<?php echo htmlspecialchars($patient['NIC']); ?>" required><br>

        <label>Email / Phone Number</label><br>
        <input type="text" name="nemopho" class="edit-inputs" value="<?php echo htmlspecialchars($patient['email_phone']); ?>" required><br>

     

        <div style="text-align:center; margin-top:20px;">
            <input type="submit" name="update" value="Update" style="background:#0076ba; color:white; padding:12px 30px; border:none; border-radius:8px; font-weight:bold; cursor:pointer;">
            <input type="button" value="Cancel" onclick="cancel()" style="background:#777; color:white; padding:12px 30px; border:none; border-radius:8px; font-weight:bold; cursor:pointer; margin-left:10px;">
        </div>
    </form>
</div>
 <form method = "post" style = "display: none;" id = "edit-form2">
  <h2>Medical Essentials</h2>
  <label>Blood Group</label>
    <select class="gender-selection" name="blood_grp">
        <option value="A+">A+</option>
        <option value="A-">A-</option>
        <option value="B+">B+</option>
        <option value="B-">B-</option>
        <option value="AB+">AB+</option>
        <option value="AB-">AB-</option>
        <option value="O+">O+</option>
        <option value="O-">O-</option>

    </select><br>
  
    <label>Allegies</label><br>
    <input type="text" name="allergy" class="edit-inputs"><br>
    <input type="submit" name="updateME" value="Update">
    <input type="submit"  value="Cancel" onclick = "cancel2()" style="background-color: #0076ba;">
 </form>  
 
 <form method = "post" style = "display: none;" id = "edit-form3">
  <h2>Emergency Contacts</h2>
  <label>Home</label>
  <input type="text" name="home" class = "edit-inputs"><br>
 
  
    <label>Hand Phone</label><br>
    <input type="text" name="handPhone" class="edit-inputs"><br>
    <input type="submit" name="updateEC" value="Update">
    <input type="submit"  value="Cancel" onclick = "cancel3()">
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
  const form2 = document.getElementById("edit-form2");

  function editMA() {
      if (form2.style.display === "none" || form2.style.display === "") {
          form2.style.display = "block";
      } else {
          form2.style.display = "none";
      }
  }

  function cancel2() {
      form2.style.display = "none";
  }
</script>


<script>
  const form3 = document.getElementById("edit-form3");

  function editEC() {
      if (form3.style.display === "none" || form3.style.display === "") {
          form3.style.display = "block";
      } else {
          form3.style.display = "none";
      }
  }

  function cancel3() {
      form3.style.display = "none";
  }
</script>





  <!-- JavaScript Section Switching -->
<script>
  const sections = {
    "personal-detail": "profileSection",
    "appointment": "appointmentSection",
    "prescriptionsBtn": "prescriptionSection",
    "reportsBtn": "reportSection",
    "paymentsBtn": "paymentSection"
  };

  const sidebarLinks = document.querySelectorAll('.sidebar a');

  function hideAllSections() {
    Object.values(sections).forEach(id => {
      const sec = document.getElementById(id);
      if (sec) sec.style.display = "none";
    });
  }

  function showSection(buttonId) {
    hideAllSections();
    document.getElementById(sections[buttonId]).style.display = "block";
    sidebarLinks.forEach(a => a.classList.remove("active"));
    document.getElementById(buttonId).classList.add("active");
  }

  sidebarLinks.forEach(link => {
    const id = link.id;
    if (sections[id]) {
      link.addEventListener('click', e => {
        e.preventDefault();
        showSection(id);
      });
    }
  });

  showSection("personal-detail");
</script>








<script>
  function uploadPfp() {
    const fileInput = document.getElementById('pfpInput');
    fileInput.click(); // opens file chooser
}

// Preview the selected image (optional)
const fileInput = document.getElementById('pfpInput');
const profilePic = document.querySelector('.profile-pic');

fileInput.addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            profilePic.src = e.target.result; // show preview
        }
        reader.readAsDataURL(file);
    }
});

</script>


<script>
// Auto upload when patient selects a new photo
function uploadPatientPic(input) {
    if (!input.files || !input.files[0]) return;

    const file = input.files[0];
    if (file.size > 5 * 1024 * 1024) {
        alert('Image must be under 5MB');
        return;
    }

    // Instant preview
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('patientProfilePic').src = e.target.result;
    }
    reader.readAsDataURL(file);

    // Upload via AJAX
    const formData = new FormData();
    formData.append('patient_profile_pic', file);

    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(() => {
        const img = document.getElementById('patientProfilePic');
        img.style.border = '6px solid #28a745';
        setTimeout(() => img.style.border = '6px solid #0076ba', 2000);
    })
    .catch(() => alert('Upload failed. Try again.'));
}
</script>


<?php
// ============================ UPDATE PERSONAL DETAILS (FULLY FIXED) ============================
if (isset($_POST['update'])) {
    $fullname = trim($_POST['nfulln']);
    $dob      = $_POST['ndob'];           // date field, no trim needed
    $gender   = $_POST['npgender'];
    $contact  = trim($_POST['nemopho']);
    
    $nic      = trim($_POST['nic']);

    // Validation
    if (empty($fullname) || empty($dob) || empty($gender) || empty($contact) || empty($nic)) {
        echo "<script>alert('Please fill all required fields!');</script>";
    } else {
        try {
            $conn->begin_transaction(); // safer than autocommit

            // 1. Update patients table (includes Address and NIC)
            $sql1 = "UPDATE patients 
                     SET fullname = ?, date_of_birth = ?, gender = ?, NIC = ? 
                     WHERE userId = ?";
            $stmt1 = $conn->prepare($sql1);
            $stmt1->bind_param("ssssi", $fullname, $dob, $gender, $nic,  $user_id);

            // 2. Update users table (email_phone)
            $sql2 = "UPDATE users 
                     SET email_phone = ? 
                     WHERE userId = ?";
            $stmt2 = $conn->prepare($sql2);
            $stmt2->bind_param("si", $contact, $user_id);

            $success1 = $stmt1->execute();
            $success2 = $stmt2->execute();

            if ($success1 && $success2) {
                $conn->commit();
                echo "<script>
                        alert('Profile updated successfully!');
                        window.location.href = 'profile.php';  // Change to your actual filename
                      </script>";
                exit();
            } else {
                $conn->rollback();
                echo "<script>alert('Update failed. Please try again.');</script>";
            }

            $stmt1->close();
            $stmt2->close();

        } catch (Exception $e) {
            $conn->rollback();
            echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
        }
    }
}
?>

<?php
// ====================== PATIENT PROFILE PICTURE UPLOAD HANDLER ======================
if (isset($_FILES['patient_profile_pic']) && $_FILES['patient_profile_pic']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['patient_profile_pic'];
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        echo "<script>alert('Only JPG, PNG, or GIF images allowed!');</script>";
        exit();
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        echo "<script>alert('Image must be under 5MB!');</script>";
        exit();
    }

    // Create upload directory
    $uploadDir = 'profile_pics/patients/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $newFileName = 'patient_' . $user_id . '_' . time() . '.' . $ext;
    $destination = $uploadDir . $newFileName;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        // Save path to database
        $stmt = $conn->prepare("UPDATE patients SET profile_pic = ? WHERE userId = ?");
        $stmt->bind_param("si", $destination, $user_id);
        $stmt->execute();
        $stmt->close();

        // Success feedback
        echo "<script>
                alert('Profile picture updated successfully!');
                document.getElementById('patientProfilePic').src = '$destination?v=' + new Date().getTime();
              </script>";
    } else {
        echo "<script>alert('Failed to save image on server.');</script>";
    }
    exit(); // Important: stop script after upload
}
?>






</body>
</html>
