<?php
session_start();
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
    <title><?php echo htmlspecialchars($site_name); ?></title>
    <link rel="stylesheet" href="Home.css">
<!-- Font Awesome 6 (Free) - Supports fa-solid, fa-regular, fa-brands -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" 
      integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg==" 
      crossorigin="anonymous" referrerpolicy="no-referrer" />

    <link rel="stylesheet" href="upperPart.css">
    <link rel="icon" href="favicon.png">
    <link rel="stylesheet" href="report.css">
</head>
<body>
    <header>
        <div class="hamburger" id="hamburger">
            <i class="fa-solid fa-bars"></i>
        </div>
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
        <script>
           const input = document.getElementById("search");
           const forms = document.getElementById("searchForm");
           const searchIcon = document.getElementById("search-icon");


            function searchB() {
                if (input.value.trim() === "Mayo") {
                    alert("Welcome to Mayo Clinic");
                } else {
                    alert("No results found for keyword " + input.value);
                }
            }


            searchIcon.addEventListener("click", searchB);

            
            form.addEventListener("submit", function(e) {
                e.preventDefault();  
                searchB();           
            });




        </script>

        

    <nav class="navbar2">
        <ul>
            
            <li class="about"><a href="about.php">What is Medicare  <span class="Plus">Plus</span></a></li>
            <li><a href="services.php">Our Services</a></li>
            <li><a href="doctor.php">Doctor Details</a></li>
            <li><a href="appointment.php">Appointment Details</a></li>
            <li><a href="#"    style="border-bottom: 4px solid #0076ba;color: #0076ba;">Diseases and Cures</a></li>

            
            
        </ul>
    </nav>
   
    </header>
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
        <section>
        <div class="sec-img">
        <img src="disease.jpg" width="100%" height="580px">
         <div class="about-overlay">
                 
                <p>
                     Best Cure to all kind of diseases
                </p>
            </div>
        </div>
    </section>
  
 <h1 class="page-title">Common <span class="Medicare">Diseases</span> <span class="Plus">&</span> Treatments</h1>
    <p class="intro">
        At Medicare Plus, we believe knowledge is the first step to prevention and recovery. 
        Below are some of the most common health conditions we treat, along with symptoms and standard treatment approaches.
    </p>

    <div class="diseases-grid">

        <!-- Diabetes -->
        <div class="disease-card">
            <img src="diabetes.jpg" alt="Diabetes">
            <div class="card-content">
                <h3>Diabetes (Type 1 & Type 2)</h3>
                <div class="symptoms">
                    Frequent urination • Excessive thirst • Unexplained weight loss • Fatigue • Blurred vision
                </div>
                <div class="treatment">
                    <h4>Common Treatments</h4>
                    <ul>
                        <li>Blood sugar monitoring & insulin therapy (Type 1)</li>
                        <li>Oral medications & lifestyle changes (Type 2)</li>
                        <li>Healthy diet and regular exercise</li>
                        <li>Regular HbA1c and foot/eye check-ups</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Hypertension -->
        <div class="disease-card">
            <img src="hypertension.jpg" alt="Hypertension">
            <div class="card-content">
                <h3>Hypertension (High Blood Pressure)</h3>
                <div class="symptoms">
                    Often silent • Headaches • Shortness of breath • Nosebleeds • Dizziness
                </div>
                <div class="treatment">
                    <h4>Common Treatments</h4>
                    <ul>
                        <li>ACE inhibitors, Beta-blockers, Diuretics</li>
                        <li>Low-sodium diet & weight management</li>
                        <li>Regular physical activity</li>
                        <li>Stress reduction techniques</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Asthma -->
        <div class="disease-card">
            <img src="asthma.jpg" alt="Asthma">
            <div class="card-content">
                <h3>Asthma</h3>
                <div class="symptoms">
                    Wheezing • Chest tightness • Shortness of breath • Chronic cough
                </div>
                <div class="treatment">
                    <h4>Common Treatments</h4>
                    <ul>
                        <li>Inhalers (Reliever & Preventer)</li>
                        <li>Avoiding triggers (dust, pollen, smoke)</li>
                        <li>Allergy testing & immunotherapy when needed</li>
                        <li>Asthma action plan with your doctor</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Dengue Fever -->
        <div class="disease-card">
            <img src="dengue.jpg" alt="Dengue">
            <div class="card-content">
                <h3>Dengue Fever</h3>
                <div class="symptoms">
                    High fever • Severe headache • Joint & muscle pain • Rash • Mild bleeding
                </div>
                <div class="treatment">
                    <h4>Common Treatments</h4>
                    <ul>
                        <li>Supportive care & hydration (IV fluids if needed)</li>
                        <li>Paracetamol for fever and pain (avoid NSAIDs)</li>
                        <li>Daily blood tests to monitor platelet count</li>
                        <li>Hospital admission in severe cases</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Thyroid Disorders -->
        <div class="disease-card">
            <img src="thyroid.jpg" alt="Thyroid">
            <div class="card-content">
                <h3>Thyroid Disorders (Hypo/Hyperthyroidism)</h3>
                <div class="symptoms">
                    Fatigue • Weight changes • Hair loss • Mood swings • Intolerance to cold/heat
                </div>
                <div class="treatment">
                    <h4>Common Treatments</h4>
                    <ul>
                        <li>Levothyroxine (for hypothyroidism)</li>
                        <li>Anti-thyroid drugs or radioactive iodine (hyperthyroidism)</li>
                        <li>Regular TSH blood tests</li>
                        <li>Dietary iodine management</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Gastric & Acid Reflux -->
        <div class="disease-card">
            <img src="gastric.jpg" alt="Gastric">
            <div class="card-content">
                <h3>Acid Reflux / Gastritis</h3>
                <div class="symptoms">
                    Heartburn • Upper abdominal pain • Bloating • Nausea • Bad breath
                </div>
                <div class="treatment">
                    <h4>Common Treatments</h4>
                    <ul>
                        <li>Proton pump inhibitors (PPIs) & antacids</li>
                        <li>Avoid spicy, oily, and late-night meals</li>
                        <li>Small, frequent meals</li>
                        <li>Endoscopy if symptoms persist</li>
                    </ul>
                </div>
            </div>
        </div>

    </div>

    <p class="note">
        <strong>Important:</strong> This information is for educational purposes only. Always consult a qualified doctor at Medicare Plus for proper diagnosis and personalized treatment. Early detection can make all the difference.
    </p>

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


