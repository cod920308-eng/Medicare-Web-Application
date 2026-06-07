<?php
session_start();
require_once 'dbconnect.php';

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
$isLoggedIn = isset($_SESSION['username']);

// Get unique specializations
$specializations = [];
$result_spec = mysqli_query($conn, "SELECT DISTINCT specialization FROM doctors WHERE specialization IS NOT NULL AND specialization != '' ORDER BY specialization");
while ($row = mysqli_fetch_assoc($result_spec)) {
    $specializations[] = $row['specialization'];
}

// AJAX: Get doctors by specialization
if (isset($_GET['specialization']) && !empty($_GET['specialization'])) {
    header('Content-Type: application/json');
    $spec = mysqli_real_escape_string($conn, $_GET['specialization']);
    $sql = "SELECT id, doc_name, experience, fees FROM doctors WHERE specialization = '$spec' AND status = 'Available' ORDER BY doc_name";
    $result = mysqli_query($conn, $sql);
    $doctors = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $doctors[] = $row;
    }
    echo json_encode($doctors);
    exit;
}

// Handle booking
$booking_success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_appointment'])) {
    if (!isset($_POST['payment_done']) || $_POST['payment_done'] !== '1') {
        $error = "Please complete payment or select Cash first!";
    } else {
        // Continue with booking...
        $doctor_id   = mysqli_real_escape_string($conn, $_POST['doctor_id']);
    $doctor_id   = mysqli_real_escape_string($conn, $_POST['doctor_id']);
    $patient_id  = $_SESSION['patient_id'] ?? 1;
    $date        = mysqli_real_escape_string($conn, $_POST['date']);
    $time        = mysqli_real_escape_string($conn, $_POST['time']); // Now captured
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    if (empty($doctor_id) || empty($date) || empty($time) || empty($description)) {
        $error = "Please fill all required fields!";
    } else {
        $check = mysqli_query($conn, "SELECT id FROM doctors WHERE id = '$doctor_id' AND status = 'Available'");
        if (mysqli_num_rows($check) == 0) {
            $error = "Doctor is no longer available.";
        } else {
            // NOW INSERTING TIME ALSO
            $insert = mysqli_query($conn, "INSERT INTO appointment 
                (patient_id, doctor_id, date, time, brief_concern, status) 
                VALUES ('$patient_id', '$doctor_id', '$date', '$time', '$description', 'Pending')");

            if ($insert) {
                $booking_success = true;
            } else {
                $error = "Database error: " . mysqli_error($conn);
            }
        }
    }
}
}

require_once 'dbconnect.php';   // Make sure this file is in the same folder or adjust path

// Fetch website settings (safe even if table is empty)
$settings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM website_settings WHERE id = 1"));

// Set all variables with fallbacks (so your site never breaks)
$site_name     = $settings['website_name']       ?? 'Medicare Plus Health Care Provider';
$logo          = !empty($settings['website_logo']) ? $settings['website_logo'] : 'Logo-removebg-preview (1).png';
$favicon       = !empty($settings['favicon'])      ? $settings['favicon']      : 'favicon.png';
$address       = $settings['hospital_address']   ?? 'No 102/1 Main Street Kandy<br>No 82 King Street Colombo';
$footer_desc   = $settings['footer_description'] ?? 'Medicare Plus Health Care is committed to providing reliable, compassionate, and high-quality medical services.';
$facebook      = $settings['facebook_link']      ?? 'https://www.facebook.com/';
$instagram     = $settings['instagram_link']     ?? 'https://www.instagram.com/';
$youtube       = $settings['youtube_link']       ?? 'https://www.youtube.com/';
$whatsapp      = $settings['whatsapp_link']      ?? 'https://wa.me/94771234567';
$phone         = $settings['main_contact_number'] ?? '081 426 7751';
$email         = $settings['primary_contact_email'] ?? 'MedicarePlus@gmail.com';
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - Medicare Plus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="appointment.css">
    <link rel="stylesheet" href="upperpart.css">
    <link rel="icon" href="favicon.png">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f7fa; margin: 0; }
        .container { 
           
            margin: 50px auto; 
            background: white; 
            padding: 30px; 
            border-radius: 15px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: fixed;
            top: 40%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 10000;
            display: none;
            max-height: 100vh;
           
            max-width: 750px !important;   /* ← your new width */
            width: 90%; 
            
            padding: 40px; 
        }
        h2 { text-align: center; color: #0076ba; }
        label { display: block; margin: 15px 0 5px; font-weight: bold; }
        select, textarea, input[type="date"], input[type="time"] {
            width: 100%; 
            padding: 12px; 
            border: 1px solid #555; 
            border-radius: 8px; 
            font-size: 16px; 
            box-sizing: border-box;
        }
        select:focus, textarea:focus, input:focus {
            border: 2px solid #0076ba;
            outline: none;
        }
        .form button {
            border: 3px solid #0076ba; 
            color: #0076ba; 
            padding: 14px; 
            width: 100%; 
            
            border-radius: 8px; 
            font-size: 18px; 
            cursor: pointer; 
            margin-top: 20px;
        }
        button:hover { 
            color: white;
            font-weight: bold;
         }
        

        /* Blur overlay */
        #modalOverlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.75);
            backdrop-filter: blur(6px);
            z-index: 9999;
        }
      

    </style>
</head>
<body>
    <div class="modal" id="instructionsModal">
    <div class="instructions-header">
        <h2><i class="fa-solid fa-circle-info"></i> How to Use Medicare Plus</h2>
        <span class="instructions-close">&times;</span>
    </div>

    <div class="instructions-body">
        <div class="instruction-intro">
            <p><i class="fa-solid fa-hand-point-right"></i> Welcome to Medicare Plus! Follow these simple instructions to make the most of our healthcare services and website features.</p>
        </div>

        <ul class="instructions-list">
            <li class="instruction-item">
                <div class="instruction-number">1</div>
                <div class="instruction-text">
                    <strong>Create Your Account</strong>
                    <p>Register with your personal details to access appointments, medical records, and secure messaging with doctors.</p>
                </div>
            </li>

            <li class="instruction-item">
                <div class="instruction-number">2</div>
                <div class="instruction-text">
                    <strong>Book Appointments Online</strong>
                    <p>Select your preferred doctor, date, and time slot. You'll receive instant confirmation via email or SMS.</p>
                </div>
            </li>

            <li class="instruction-item">
                <div class="instruction-number">3</div>
                <div class="instruction-text">
                    <strong>Browse Doctor Profiles</strong>
                    <p>View detailed information about our specialists, their qualifications, experience, and available consultation hours.</p>
                </div>
            </li>

            <li class="instruction-item">
                <div class="instruction-number">4</div>
                <div class="instruction-text">
                    <strong>Secure Messaging System</strong>
                    <p>Use our HIPAA-compliant messaging to communicate directly with your doctor for follow-ups, prescription queries, or medical advice.</p>
                </div>
            </li>

            <li class="instruction-item">
                <div class="instruction-number">5</div>
                <div class="instruction-text">
                    <strong>Access Medical Reports</strong>
                    <p>Download lab results, prescriptions, and medical certificates directly from your patient dashboard anytime, anywhere.</p>
                </div>
            </li>

            <li class="instruction-item">
                <div class="instruction-number">6</div>
                <div class="instruction-text">
                    <strong>Emergency Services</strong>
                    <p>For urgent care, call our 24/7 hotline or visit the nearest Medicare Plus location. Online booking is for scheduled appointments only.</p>
                </div>
            </li>

            <li class="instruction-item">
                <div class="instruction-number">7</div>
                <div class="instruction-text">
                    <strong>Read Health Tips & Blogs</strong>
                    <p>Stay informed with our expert health articles, disease prevention tips, and wellness guides updated regularly.</p>
                </div>
            </li>

            <li class="instruction-item">
                <div class="instruction-number">8</div>
                <div class="instruction-text">
                    <strong>Payment & Insurance</strong>
                    <p>Pay securely online or at the hospital. We accept major insurance providers—verify coverage before your visit.</p>
                </div>
            </li>
        </ul>
    </div>

    <div class="instructions-footer">
        <p><i class="fa-solid fa-phone"></i> Need help? Contact us at <strong>081 426 7751</strong> or email <strong>MedicarePlus@gmail.com</strong></p>
    </div>
</div>

<script>
    
    const instructionsModal = document.getElementById('instructionsModal');
    const instructionsClose = document.querySelector('.instructions-close');

    
    function openInstructionsModal() {
        instructionsModal.classList.add('active');
        document.getElementById('overlay').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    
    instructionsClose.addEventListener('click', function() {
        instructionsModal.classList.remove('active');
        document.getElementById('overlay').style.display = 'none';
        document.body.style.overflow = 'auto';
    });

   
    document.getElementById('overlay').addEventListener('click', function() {
        if (instructionsModal.classList.contains('active')) {
            instructionsModal.classList.remove('active');
            this.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });

    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && instructionsModal.classList.contains('active')) {
            instructionsModal.classList.remove('active');
            document.getElementById('overlay').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });
</script>


    <header>
        <nav class="nav-bar1">
            <a href="Home.php"><img src="Logo-removebg-preview (1).png" width="230px" height="100px" class="logo" alt="Medicare Plus Logo"></a>
            <div class="right-side">
              <form action="search.php" method="GET" id="searchForm" class="desktop-search">
            <input type="text" placeholder="Search doctors, services, diseases..." id="search" name="search" required/> 
            <button type="submit" style="background: none; border: none; cursor: pointer; color: #0076ba;">
                <i class="fa-solid fa-magnifying-glass" id="search-icon"></i>
            </button>
        </form>
                <div class="upper-nav">
                    <a href="health.html">Health Blogs & Tips</a>
                    <a href="register.html">Patient Registration</a>
                     <a href="#" onclick="openInstructionsModal(); return false;">Instructions</a>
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
                <li><a href="reports.php">Diseases and Cures</a></li>
            </ul>
        </nav>
    </header>

    <section class="hero-section">
        <div class="hero-content">
            <div class="hero-text">
                <h1>Welcome to Medicare Plus</h1>
                <p>Your health is our top priority. Book an appointment with our experienced doctors or check your scheduled appointments easily.</p>
                <div class="hero-buttons">
                    <button class="btn btn-primary" onclick="openAppointment()"><span>Book an Appointment</span></button>
                    <a href="view_appointments.php"><button class="btn btn-secondary"><span>View Appointment Details</span></button>
</a>
                </div>
            </div>
            <div class="hero-image">
                <img src="team 4.jpg" alt="Doctors & Patients" />
            </div>
        </div>
    </section>

    <!-- Blur Overlay -->
    <div class="popup-bg" id="modalOverlay" onclick="closeAppointment()"></div>

    <!-- Appointment Form (Your original design - centered popup) -->
    <div class="popup-content container form" id="container">
    <span class="close-btn" onclick="closeAppointment()">×</span>
        <h2>Book Your Appointment</h2>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

  <form method="POST" id="appointmentForm">
    <label>Choose Specialization</label>
    <select name="specialization" id="specialization" required>
        <option value="">-- Select Specialization --</option>
        <?php foreach ($specializations as $spec): ?>
            <option value="<?php echo htmlspecialchars($spec); ?>">
                <?php echo htmlspecialchars($spec); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Choose Doctor</label>
    <select name="doctor_id" id="doctor_id" required>
        <option value="">-- First select specialization --</option>
    </select>

    <!-- Auto-filled Doctor Fee -->
    <label>Consultation Fee</label>
    <input type="text" id="doctor_fee" value="" readonly 
           style="color:#555; font-size:18px; text-align:center;">

    <label>Date</label>
    <input type="date" name="date" required min="<?php echo date('Y-m-d'); ?>">

    <label>Preferred Time</label>
    <input type="time" name="time" required>

    <label>Payment Method</label>
    <select name="payment_method" id="payment_method" required onchange="toggleCardFields()">
        <option value="NO" disabled selected>Select Payment Method</option>
        <option value="cash">Cash (Pay at Hospital)</option>
        <option value="card">Credit/Debit Card</option>
    </select>

    <!-- CARD PAYMENT FIELDS – NO CARD NUMBER ANYMORE -->
    <div id="card_fields" style="display:none; margin-top:15px; padding:20px; border:2px solid #0076ba; border-radius:12px; background:#f8fbff;">
        <h3 style="margin-top:0; color:#0076ba;">Enter Card Details</h3>

        <label>Card Holder Name</label>
        <input type="text" id="card_holder_name" placeholder="e.g. W.A Aloka Dewranga" required>

        <label>CVV (3 or 4 digits)</label>
        <input type="text" id="cvv" placeholder="e.g. 999" maxlength="4" required 
               style="width:100px; font-size:18px; text-align:center; letter-spacing:3px;">

        <label>Expiry Date (MM/YY)</label>
        <input type="text" id="exp_date" placeholder="03/28" maxlength="5" required 
               style="width:120px; font-size:16px; text-align:center;">

        <button type="button" onclick="processCardPayment()" 
                style="margin-top:20px; padding:12px 30px; background:#0076ba; color:white; border:none; border-radius:10px; font-size:16px; font-weight:bold;">
            Pay Now → LKR <span id="pay_amount">0</span>
        </button>

        <div id="payment_status" style="margin-top:15px; font-weight:bold; font-size:18px;"></div>
    </div>

    <label>Brief Concern / Symptoms</label>
    <textarea name="description" rows="4" placeholder="e.g. fever for 3 days, headache..." required></textarea>

    <input type="hidden" name="payment_done" id="payment_done" value="0">

    <button type="submit" name="book_appointment" id="book_btn" disabled><span>
        Book Appointment</span>
    </button>
</form>
        </div>


        <script>
// Toggle card fields
function toggleCardFields() {
    const method = document.getElementById("payment_method").value;
    const cardFields = document.getElementById("card_fields");
    const bookBtn = document.getElementById("book_btn");

    if (method === "card") {
        cardFields.style.display = "block";
        bookBtn.disabled = true;
        document.getElementById("payment_done").value = "0";  // Need card payment
    } else if (method === "cash") {
        cardFields.style.display = "none";
        document.getElementById("payment_done").value = "1";  // Cash = paid

        // Enable button immediately
        bookBtn.disabled = false;
        bookBtn.style.background = "#0066a1";
        bookBtn.innerHTML = "Book Appointment (Cash)";

        // Optional: Add nice message
        cardFields.innerHTML = `
            <div style="text-align:center; padding:30px; background:#f0f8ff; border:2px solid #0076ba; border-radius:12px;">
                <h3 style="color:#0076ba; margin:10px 0;">Cash Payment Selected</h3>
                <p style="color:#0066a1; font-size:16px;">Pay at hospital reception</p>
            </div>
        `;
    }
}

// Format card number with spaces
document.getElementById("card_number").addEventListener("input", function(e) {
    let v = e.target.value.replace(/\s/g, '').replace(/[^0-9]/gi, '');
    let matches = v.match(/\d{4,16}/g);
    let match = matches && matches[0] || '';
    let parts = [];
    for (let i = 0, len = match.length; i < len; i += 4) {
        parts.push(match.substring(i, i + 4));
    }
    if (parts.length) {
        e.target.value = parts.join(' ');
    } else {
        e.target.value = v;
    }
});

// Process Card Payment (checks against DB via AJAX)
// Process Card Payment → Hide card fields & show success message
function processCardPayment() {
    const holder = document.getElementById("card_holder_name").value.trim();
    const cvv    = document.getElementById("cvv").value.trim();
    const exp    = document.getElementById("exp_date").value.trim();
    const feeText = document.getElementById("doctor_fee").value;
    const fee = parseFloat(feeText.replace(/[^0-9.-]+/g, ""));

    if (!holder || !cvv || !exp || !feeText || isNaN(fee)) {
        alert("Please fill all card details and select a doctor first!");
        return;
    }

    // Update button with correct amount
    document.getElementById("pay_amount").textContent = fee.toLocaleString();

    fetch('check_card.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `holder=${encodeURIComponent(holder)}&cvv=${cvv}&exp=${exp}&amount=${fee}`
    })
    .then(response => response.json())
    .then(data => {
        const cardFieldsDiv = document.getElementById("card_fields");

        if (data.success) {
            // SUCCESS → Replace entire card section with nice green box
            cardFieldsDiv.innerHTML = `
                <div style="text-align:center; padding:40px 20px; background:#e8f5e8; border:3px solid #4caf50; border-radius:15px;">
                    <h2 style="color:#2e7d32; margin:0 0 15px 0; font-size:26px;">Payment Successful!</h2>
                    <p style="font-size:20px; color:#1b5e20; margin:10px 0;">
                        LKR ${fee.toLocaleString()}.00 paid
                    </p>
                    <p style="color:#2e7d32; font-weight:bold; font-size:18px;">
                        You can now complete your booking
                    </p>
                </div>
            `;

            // Enable booking button
            document.getElementById("payment_done").value = "1";
            document.getElementById("book_btn").disabled = false;
            document.getElementById("book_btn").style.background = "#0066a1";
            document.getElementById("book_btn").innerHTML = "Book Appointment Now";

        } else {
            // FAILED
            cardFieldsDiv.querySelector("#payment_status").innerHTML = 
                `<span style="color:red; font-size:18px;">Payment Failed: ${data.message || 'Invalid card'}</span>`;
        }
    })
    .catch(err => {
        console.error(err);
        alert("Connection error! Make sure check_card.php is in the same folder.");
    });
}
</script>

    <script>
        function openAppointment() {
            document.getElementById("container").style.display = "block";
            document.getElementById("modalOverlay").style.display = "block";
            document.body.style.overflow = "hidden";
        }

        function closeAppointment() {
            document.getElementById("container").style.display = "none";
            document.getElementById("modalOverlay").style.display = "none";
            document.body.style.overflow = "auto";
        }

        // Load doctors via AJAX
        document.getElementById("specialization").addEventListener("change", function() {
            const spec = this.value;
            const doctorSelect = document.getElementById("doctor_id");

            if (!spec) {
                doctorSelect.innerHTML = '<option value="">-- First select specialization --</option>';
                return;
            }

            doctorSelect.innerHTML = '<option>Loading doctors...</option>';

            fetch(`appointment.php?specialization=${encodeURIComponent(spec)}`)
                .then(r => r.json())
                .then(doctors => {
                    doctorSelect.innerHTML = '<option value="">-- Select Doctor --</option>';
                             doctors.forEach(doc => {
                        const opt = new Option(
                            `Dr. ${doc.doc_name} • ${doc.experience} yrs exp • LKR ${parseFloat(doc.fees).toLocaleString()}.00`,
                            doc.id
                        );
                        opt.setAttribute("data-fee", doc.fees);  // This saves the fee
                        doctorSelect.add(opt);
                    });

                    if (doctors.length === 0) {
                        doctorSelect.innerHTML = '<option disabled>No available doctors</option>';
                    }

                    // Auto-fill fee when doctor is selected
                    doctorSelect.addEventListener("change", function() {
                        const selectedOption = this.options[this.selectedIndex];
                        const fee = selectedOption.getAttribute("data-fee");
                        const feeInput = document.getElementById("doctor_fee");
                        if (fee && fee > 0) {
                            feeInput.value = "LKR " + parseFloat(fee).toLocaleString() + ".00";
                        } else {
                            feeInput.value = "";
                        }
                    });
                })
                .catch(() => {
                    doctorSelect.innerHTML = '<option disabled>Error loading doctors</option>';
                });
        });

        // Success: Alert + close modal + clean reload
        <?php if ($booking_success): ?>
            alert("Appointment booked successfully!\nWe will contact you soon for confirmation.");
            closeAppointment();
            setTimeout(() => location.href = "appointment.php", 300);
        <?php endif; ?>
    </script>
    <br> <br>  
  <div class="social-media"><div class="media"><a href="https://www.youtube.com/" style="color: #555;"><i class="fa-brands fa-youtube"></i></a> <a href="https://www.facebook.com/" style="color: #555;"> <i class="fa-brands fa-facebook-f"></i> </a><a href="https://www.instagram.com/" style="color: #555;"> <i class="fa-brands fa-instagram"></i> </a> <a href="https://www.tiktok.com/" style="color: #555;"><i class="fa-brands fa-tiktok"></i> </a> <a href="https://www.whatsapp web.com/" style="color: #555;"><i class="fa-brands fa-whatsapp"></i></a></div></div> 
<br><br>

    <footer>
    <div class="footer-content">
        <div class="medicare-content">
           <h1><a href="Home.php"><?php echo htmlspecialchars($site_name); ?></a></h1>
<p><?php echo nl2br(htmlspecialchars($footer_desc)); ?></p>
        </div>
        

        <div class="f-nav">
            <p>Navigations</p>
            <div class="nav-list">
                <ul>
                    <li><a href="about.php">What is Medicare Plus</a></li>
                    <li><a href="services.php">Our Services</a></li>
                    <li><a href="doctor.php">Doctor Details</a></li>
                    <li><a href="appointment.php">Appointment Details</a></li>
                    <li><a href="reports.php">Diseases and Cures</a></li>
                </ul>
                <ul>
                    <li><a href="health.php">Health & Blog Tips</a></li>
                    <li><a href="login.php">Feedbacks</a></li>
                    <li><a href="#">Instructions</a></li>
                    <li><a href="#" class="footer-link" data-modal="privacyModal">Privacy and Policy</a></li>
                    <li><a href="#" class="footer-link" data-modal="termsModal">Terms and Services</a></li>
                </ul>
            </div>
        </div>
        
        <div class="contact">
            <h2>Reach us Below</h2>
            <p>
                <i class="fas fa-map-marker-alt"></i> <?php echo nl2br(htmlspecialchars($address)); ?><br><br>
<i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($phone); ?><br><br>
<a href="mailto:<?php echo htmlspecialchars($email); ?>">
    <i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($email); ?>
</a>
            </p>
        </div>
    </div>

    <div class="line"></div>
    <div class="lst-footer">
        <p>© <?php echo date("Y"); ?> <?php echo htmlspecialchars($site_name); ?>. All Rights Reserved.</p>
    </div>
</footer>
<div id="overlay"></div>

<!-- Privacy Modal -->
<div class="modal" id="privacyModal">
  <div class="modal-content">
    <span class="close">&times;</span>
    <h2><span class = "Medicare"><span class = "Plus"> P</span>rivacy & <span class = "Plus">P</span>olicy</span></h2>
    <p>
      At <strong>Medicare Plus</strong>, your privacy and the confidentiality of your personal information 
are our top priorities. We are committed to protecting patient data with secure systems, 
responsible practices, and complete transparency.
</p>

<h3>1. Information We Collect</h3>
<p>We collect the following types of information when you interact with our website or receive medical services:</p>
<ul>
    <li>Personal details (name, age, gender, contact information)</li>
    <li>Medical history and health-related records</li>
    <li>Appointment details and doctor consultations</li>
    <li>Payment information (for online transactions)</li>
    <li>Website usage data (searches, clicks, browser type)</li>
</ul>

<h3>2. How We Use Your Information</h3>
<p>Your information is used to:</p>
<ul>
    <li>Provide medical services and manage appointments</li>
    <li>Maintain accurate patient records</li>
    <li>Improve our website and digital services</li>
    <li>Process payments securely</li>
    <li>Offer personalized health support</li>
    <li>Contact you regarding reports, reminders, or health updates</li>
</ul>

<h3>3. Data Protection & Security</h3>
<p>
We use secure encryption, firewalls, and restricted access to ensure your data is safe.  
All patient information is stored confidentially and accessed only by authorized healthcare professionals.
</p>

<h3>4. Sharing of Information</h3>
<p>We do not sell or rent your personal data to third parties. Information may be shared only with:</p>
<ul>
    <li>Authorized medical staff for treatment purposes</li>
    <li>Legal authorities when required by law</li>
    <li>Technology providers who support our secure systems</li>
</ul>
<h3>5. Your Rights</h3>
<p>You have the right to:</p>
<ul>
    <li>Access your personal or medical records</li>
    <li>Request updates or corrections to your information</li>
    <li>Request deletion of unnecessary data</li>
    <li>Withdraw consent for communication services</li>
</ul>

<h3>6. Cookies & Website Tracking</h3>
<p>Our website uses cookies to:</p>
<ul>
    <li>Improve your browsing experience</li>
    <li>Remember preferences and search terms</li>
    <li>Enhance website performance</li>
</ul>
    </p>
  </div>
</div>

<!-- Terms of Service Modal -->
<div class="modal" id="termsModal">
  <div class="modal-content">
    <span class="close">&times;</span>
    
    <h2>
  <span class="Plus">T</span><span class="Medicare">erms of <span class="Plus">S</span>ervice</span>
</h2>

<p>
  Welcome to <strong>Medicare Plus Private Healthcare</strong>. By accessing or using our website, registering as a patient, booking appointments, or receiving medical services, you agree to comply with and be bound by the following Terms of Service. Please read them carefully.
</p>

<h3>1. Acceptance of Terms</h3>
<p>
  These Terms of Service constitute a legally binding agreement between you and Medicare Plus Private Healthcare. If you do not agree with any part of these terms, you may not use our services.
</p>

<h3>2. Use of Services</h3>
<p>You agree to:</p>
<ul>
  <li>Use our website and services only for lawful purposes</li>
  <li>Provide accurate and complete information during registration and appointments</li>
  <li>Keep your account credentials secure and confidential</li>
  <li>Notify us immediately of any unauthorized use of your account</li>
  <li>Be responsible for all activity that occurs under your account</li>
</ul>

<h3>3. Medical Services & Appointments</h3>
<p>
  Medicare Plus strives to provide high-quality medical care. However:
</p>
<ul>
  <li>Online appointments are subject to doctor availability and confirmation</li>
  <li>We reserve the right to reschedule or cancel appointments when necessary</li>
  <li>Emergency cases must visit the hospital directly — online booking is not for emergencies</li>
  <li>All medical advice is provided by licensed professionals; final decisions remain with the treating doctor</li>
</ul>

<h3>4. Payments & Fees</h3>
<p>
  By using paid services (consultations, tests, procedures, etc.), you agree:
</p>
<ul>
  <li>To pay all applicable fees at the time of service or as agreed</li>
  <li>That consultation fees are non-refundable once the session begins</li>
  <li>To be responsible for any additional charges due to insurance rejection or non-coverage</li>
  <li>That Medicare Plus reserves the right to update fees with prior notice</li>
</ul>

<h3>5. Patient Responsibilities</h3>
<p>You are expected to:</p>
<ul>
  <li>Arrive on time for scheduled appointments</li>
  <li>Provide complete and honest medical history</li>
  <li>Follow prescribed treatment plans and medication instructions</li>
  <li>Inform doctors of any allergies, conditions, or ongoing treatments</li>
  <li>Treat staff and other patients with respect and courtesy</li>
</ul>

<h3>6. Limitation of Liability</h3>
<p>
  Medicare Plus provides medical services with professional care but cannot guarantee specific health outcomes. We are not liable for:
</p>
<ul>
  <li>Delays caused by technical issues or emergencies</li>
  <li>Health complications arising from incomplete or inaccurate patient information</li>
  <li>Indirect or consequential damages</li>
</ul>

<h3>7. Intellectual Property</h3>
<p>
  All content on this website — including text, images, logos, and design — is the property of Medicare Plus Private Healthcare and protected by copyright laws. Unauthorized use is prohibited.
</p>

<h3>8. Termination of Access</h3>
<p>
  We reserve the right to suspend or terminate your access to our services at any time if you violate these terms, engage in abusive behavior, or pose a risk to staff or patients.
</p>

<h3>9. Changes to Terms</h3>
<p>
  Medicare Plus may update these Terms of Service from time to time. Continued use of our services after changes constitutes acceptance of the new terms.
</p>

<h3>10. Governing Law</h3>
<p>
  These terms shall be governed by the laws of Sri Lanka. Any disputes will be resolved in the courts of Colombo.
</p>

<h3>Contact Us</h3>
<p>
  If you have any questions about these Terms of Service, please contact us at:<br>
  <strong>Email:</strong> MedicarePlus02@gmail.com<br>
  <strong>Phone:</strong> 081 426 7751 / 081 741 6747
</p>


  </div>
</div>
<script>
    // Open modal when footer link is clicked
// Open modal when footer link is clicked
// Open modal when footer link is clicked
document.querySelectorAll(".footer-link").forEach(link => {
  link.addEventListener("click", function (e) {
    e.preventDefault();
    let modalId = this.getAttribute("data-modal");
    document.getElementById(modalId).classList.add("active");
    document.getElementById("overlay").style.display = "block";
  });
});

// Close modals
document.querySelectorAll(".close").forEach(button => {
  button.addEventListener("click", () => {
    closeModals();
  });
});

// Close when clicking outside
document.getElementById("overlay").addEventListener("click", () => {
  closeModals();
});

// Close function
function closeModals() {
  document.querySelectorAll(".modal").forEach(m => m.classList.remove("active"));
  document.getElementById("overlay").style.display = "none";
}



</script>
</body>
</html>