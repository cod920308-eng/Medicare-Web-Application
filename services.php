<?php
session_start();
include('dbconnect.php');

$sql = "SELECT * FROM services ORDER BY category, serviceId";
$result = $conn->query($sql);

$services = [];
while ($row = $result->fetch_assoc()) {
    $services[$row['category']][] = $row;
}

$categories = [
    'General_Healthcare_Service' => [
        'title' => 'General Healthcare Services',
        'icon' => 'fa-stethoscope',
        'image' => 'general.jpg' // Put your image in uploads/services/
    ],
    'Diagnosis_Labotary' => [
        'title' => 'Diagnosis and Laboratory',
        'icon' => 'fa-microscope',
        'image' => 'diagnosis.jpg'
    ],
    'Specialized_Medical_Services' => [
        'title' => 'Specialized Medical Services',
        'icon' => 'fa-heart-pulse',
        'image' => 'specialized.jpg'
    ],
    'Surgical_services' => [
        'title' => 'Surgical Services',
        'icon' => 'fa-scalpel',
        'image' => 'surgical.jpg'
    ],
    'Pharmacy_and_Medical_Services' => [
        'title' => 'Pharmacy & Medication Services',
        'icon' => 'fa-pills',
        'image' => 'pharmacy.jpg'
    ],
    'Patient_Support_and_Convinience' => [
        'title' => 'Patient Support & Convenience',
        'icon' => 'fa-house-medical',
        'image' => 'support.jpg'
    ]
];

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$isLoggedIn = isset($_SESSION['username']);

// Include your DB connection (this replaces the old $conn code)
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
    <title>Our Services | Medicare Plus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="upperPart.css">
    <link rel="stylesheet" href="services.css">
    <link rel="icon" href="favicon.png">
  
</head>
<body>

<header>
        
        <nav class="nav-bar1">
            <a href="Home.php">
    <img src="<?php echo htmlspecialchars($logo); ?>" width="230px" height="100px" class="logo" alt="Logo">
</a>
            <div class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        <div class="right-side">
   <form action="search.php" method="GET" id="searchForm" class="desktop-search">
            <input type="text" placeholder="Search doctors, services, diseases..." id="search" name="search" required/> 
            <button type="submit" style="background: none; border: none; cursor: pointer; color: #0076ba;">
                <i class="fa-solid fa-magnifying-glass" id="search-icon"></i>
            </button>
        </form>
    <div class="upper-nav">
        <a href="health.php">Health Blogs & Tips</a>
        <a href="#">Feedbacks</a>
        <a href="#" onclick="openInstructionsModal(); return false;">Instructions</a>
    </div>

<?php if ($isLoggedIn): ?>
    <a href="profile.php" style="text-decoration: none;">
        <button class="login-btn" style="font-size: 16px;">
            <span>
                <i class="fa-regular fa-user"></i>Profile
            </span>
        </button>
    </a>
<?php else: ?>
    <a href="login.php" style="text-decoration: none;">
        <button class="login-btn">
            <span>
                <i class="fa-regular fa-user"></i>Login
            </span>
        </button>
    </a>
<?php endif; ?>

</div>

        </nav>
        <nav class="navbar2">
            <ul>
                <li><a href="about.php" class="about.php">What is <span class="Medicare">Medicare</span> <span class="Plus">Plus</span></a></li>
                <li><a href="services.php" style="border-bottom: 4px solid #0076ba;color: #0076ba;">Our Services</a></li>
                <li><a href="doctor.php">Doctor Details</a></li>
                <li><a href="appointment.php">Appointment Details</a></li>
                <li><a href="reports.php">Diseases and Cures</a></li>
            </ul>
        </nav>
    </header>


<section>
        
        <div class="sec-img">
        <img src="services.jpg" width="100%" height="560px">
         <div class="about-overlay">
                 
                <p>
                     Empowering Health Through Exceptional Care
                </p>
            </div>
        </div>
    </section>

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
<h1 class="page-title">Explore the <span class="Medicare">Medicare</span> <span class="Plus">Plus</span> Services</h1>
<select class="category-select" id="choose">
    <option value="">Choose Category</option>
    <?php foreach ($categories as $key => $info): ?>
        <option value="<?= $key ?>"><?= $info['title'] ?></option>
    <?php endforeach; ?>
</select>

<script>
document.getElementById('choose').addEventListener('change', function() {
    const id = this.value;
    if (id) document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
});
</script>

<!-- Categories with ONE image each -->
<?php foreach ($categories as $catKey => $cat): ?>
    <?php if (!empty($services[$catKey])): ?>
        <section id="<?= $catKey ?>" class="category-block">
            <div class="category-img">
                <?php
                $imgPath = "uploads/services/" . $cat['image'];
                if ($cat['image'] && file_exists($imgPath)) {
                    echo "<img src='$imgPath' alt='{$cat['title']}'>";
                } else {
                    echo "<img src='images/default-category.jpg' alt='{$cat['title']}'>";
                }
                ?>
            </div>
            <div class="category-content">
                <h2>
                    <i class="fas <?= $cat['icon'] ?>"></i>
                    <?= $cat['title'] ?>
                </h2>
                <?php foreach ($services[$catKey] as $service): ?>
                    <div class="service-item">
                        <strong><?= htmlspecialchars($service['name']) ?></strong>
                        <?= nl2br(htmlspecialchars($service['description'])) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
<?php endforeach; ?>

<div class="social-media">
    <div class="media">
        <a style="text-decoration: none; color: #555;" href="<?php echo htmlspecialchars($youtube); ?>" target="_blank"><i class="fa-brands fa-youtube"></i></a>
        <a style="text-decoration: none; color: #555;" href="<?php echo htmlspecialchars($facebook); ?>" target="_blank"><i class="fa-brands fa-facebook-f"></i></a>
        <a style="text-decoration: none; color: #555;" href="<?php echo htmlspecialchars($instagram); ?>" target="_blank"><i class="fa-brands fa-instagram"></i></a>
        <a style="text-decoration: none; color: #555;" href="<?php echo htmlspecialchars($whatsapp); ?>" target="_blank"><i class="fa-brands fa-whatsapp"></i></a>
    </div>
</div>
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
                    <li><a href="reports.php">Medical Reports</a></li>
                </ul>
                <ul>
                    <li><a href="health.php">Health & Blog Tips</a></li>
                    <li><a href="login.php">Patient Registration</a></li>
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
    <h2>Terms of Service</h2>
    <p>
      <h1><span class = "Medicare"><span class = "Plus">P</span>rivacy & <span class = "Plus">P</span>olicy</span></h1>

        <h3>1. Information Collection</h3>
        <p>We collect only essential information, including name, contact details, medical history, appointment records, and payment details, to provide better healthcare services.</p>

        <h3>2. Use of Information</h3>
        <p>Your information is used to manage appointments, deliver medical services, communicate updates, and improve our website and healthcare experience.</p>

        <h3>3. Data Security</h3>
        <p>We protect your information using secure encryption, access restrictions, and other measures to ensure confidentiality and prevent unauthorized access.</p>

        <h3>4. Information Sharing</h3>
        <p>Personal information is never sold. It is shared only with authorized medical staff, legal authorities (if required), or trusted service providers to enhance patient care.</p>

        <h3>5. Your Rights</h3>
        <p>You can access, update, or request deletion of your personal data. You may also withdraw consent for communications at any time.</p>

        <h3>6. Cookies & Tracking</h3>
        <p>Our website uses cookies to enhance browsing experience, remember preferences, and improve performance. You can disable cookies in your browser settings.</p>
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