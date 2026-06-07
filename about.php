<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.
$isLoggedIn = isset($_SESSION['username']);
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
    <title>What is Medicare Plus</title>
    <link rel="stylesheet" href="upperPart.css">
    <link rel="stylesheet" href="about.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="icon" href="favicon.png">
</head>
<body>
    <header>
        <!-- <div class="hamburger" id="hamburger">
            <i class="fa-solid fa-bars"></i>
        </div> -->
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
            
            <li class="about"><a href="#" style="border-bottom: 4px solid #0076ba;color: #0076ba;">What is Medicare <span>Plus</span></a></li>
            <li><a href="services.php">Our Services</a></li>
            <li><a href="doctor.php">Doctor Details</a></li>
            <li><a href="appointment.php">Appointment Details</a></li>
            <li><a href="reports.php">Diseases and Cures</a></li>

            
            
        </ul>
    </nav>
    
    </header>

    
    <section>
        
        <div class="sec-img">
        <img src="about us pic.jpg" width="100%" height="560px">
         <div class="about-overlay">
                 
                <p>
                     Empowering Health Through Exceptional Care
                </p>
            </div>
        </div>
    </section>
    <article>
        <h1><span class="Medicare">Medicare</span> <span class="Plus"> Plus</span>  Health Care Provider Since 1998</h1>
        <div class="since-content">
        <img src="doctor with kid.jpg"  alt="doctor treating a kid">
        <div class="since-para">
            
            <p>Since 1998, Medicare Plus has been dedicated to providing dependable healthcare built on trust and compassion. 
               With a team of highly experienced consultants and skilled doctors, we ensure every patient receives expert 
               guidance and attentive care. Our commitment to quality services, modern facilities, and a patient-focused 
               approach has helped us grow into a trusted healthcare name for families seeking reliable and compassionate
               treatment.</p>
        </div>
        <img src="docs 2.jpg"  alt="doctor treating a kid">
        </div>
    </article>

    <div class="vm-container">
        <div class="vission">
            <div class="content">
            <img src="v-n.png" width="100px" height="100px" class="m-pic">
            <h2>Mission</h2>
            <p class="v-state">Delivering compassionate care with excellence</p>
            <p class="para">Providing reliable, patient-focused healthcare through 
               modern practices, skilled professionals, and a commitment 
               to improving every life we touch.</p>

               <button class="vis-btn"><span><a href="#">Register now</a></span></button>
        </div>
    </div>

       <div class="mission">
            <div class="m-content">
            <img src="m-n.png" width="95px" height="95px" class="m-pic">
            <h2>Vission</h2>
            <p class="m-state">To be a trusted leader in quality healthcare</p>
            <p class="m-para">Striving to build a healthier community with advanced treatment, 
                accessible care, and continuous innovation driven by global medical standards..</p>

               <a href="#"><button class="mis-btn"><span>Login now</span></button></a>
        </div>
    </div>
    </div>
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
    <section id="why">
    <br><br>
    <section class="lower-sec">
    <div class="why">
        <div class="img-con">
        <img src="choose.jpg" alt="doctors selecting things" width="600px" height="380px">
        </div>
        <div class="why-content">
            <div class="h-content">
            <h1>Why Choose <span class="Medicare">Medicare</span>  <span class="Plus">Plus</span></h1>
            <p>At Medicare Plus, we are committed to providing advanced medical care with your well-being as our priority. Our center delivers quality service at every step, from consultation to treatment. With an easy registration process and a simple, efficient appointment system, your visit is smooth and stress-free.

               Our team of experienced and skilled doctors ensures accurate diagnoses, reliable treatment plans, and precise test results. Combined with fair and transparent costs, we provide professional care you can fully trust.</p>
        </div>

    </div>
    </div>
    
    <br><br>
    </section>
    <h1 class="lower-sec-h1"><span class="Medicare">Medicare</span> <span class="Plus">Plus</span> Hospitals </h1>

    <div class="why" id="hospitals">
         <div class="why-content">
            <h1> <span class="Medicare">Medicare</span>  <span class="Plus">Plus</span>   Colombo Main Branch</h1>
            <p class="e-sum">The Colombo Branch of Medicare Plus is our main and most advanced center, offering reliable
                 healthcare with modern facilities and skilled medical staff. Located in the heart of Colombo, it delivers
                  essential services including consultations, diagnostics, emergency care, and specialized treatments. 
                  With experienced doctors, efficient patient handling, and a comfortable environment, the Colombo branch 
                  provides accessible and affordable medical care for the city and surrounding areas.<br>

            <p class="Hotline"><i class="fa-solid fa-phone"></i> Hotline: 011-488 5689 <br> 
              <a href="https://mail.google.com/mail/u/0/#inbox?compose=CllgCJNstdLMRnnZRqFNfvKthTlkwjSjPplSlNSdLHFLNHSlcQqgfLNsbsVgqtsgqMFZWPhkfsq"><i class="fa-solid fa-envelope"></i> MedicarePlusColombo01@gmail.com</a><br>
              <a href="#"><i class="fas fa-location-dot"></i> No 82 King Street Colombo</a>  
            </p>
                
            </p> 
                
            
        </div>
        <div class="img-con">
        <img src="Location 1.png" alt="doctors selecting things" width="600px" height="380px">
        </div>
       

    </div>
    <section id="Kandy">
<br><br><br>
    <div class="why">
            
         <div class="why-content">
         
            <h1> <span class="Medicare">Medicare</span>  <span class="Plus">Plus</span>   Kandy  Branch</h1>
            <p class="e-sum">The Kandy Branch of Medicare Plus is a key center providing reliable healthcare with modern facilities 
                and skilled medical staff. Situated in the heart of Kandy, it offers essential services including consultations, 
                diagnostics, emergency care, and specialized treatments. With experienced doctors, smooth patient management, and a 
                comfortable environment, the Kandy branch ensures accessible and affordable medical care for the city and nearby 
                regions<br>

            <p class="Hotline"><i class="fa-solid fa-phone"></i> Hotline: 011-345 6789 <br> 
              <a href="https://mail.google.com/mail/u/0/#inbox?compose=CllgCJNstdLMRnnZRqFNfvKthTlkwjSjPplSlNSdLHFLNHSlcQqgfLNsbsVgqtsgqMFZWPhkfsq"><i class="fa-solid fa-envelope"></i>  MedicarePlusKandy02@gmail.com</a><br>
              <a href="#"><i class="fas fa-location-dot"></i>  No 102/1 Main Street Kandy</a> 
            </p>
                
            </p> 
                
            
        </div>
       <div class="img-con">
        <img src="Location 2.png" alt="doctors selecting things" width="600px" height="380px">
        </div>
       

    </div>
    </section>  
</section>

    <script>
// Smooth scroll if URL has hash
window.addEventListener("load", () => {
    const hash = window.location.hash;
    if (hash) {
        const target = document.querySelector(hash);
        if (target) {
            // Wait a tiny bit to ensure page is fully rendered
            setTimeout(() => {
                target.scrollIntoView({ behavior: "smooth" });
            }, 100);
        }
    }
});

</script>

   <br><br><br>
    <div class="team-container">
        
       <img src="team 2.jpg" width="100%" height="540px">
         <div class="team-overlay">
                 
                <p class="team-p">
                     A Dedicated Team Committed to Your Well-Being
                </p>
            </div>
    </div>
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