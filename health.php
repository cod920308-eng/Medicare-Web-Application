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
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Health & Blog Reports</title>
  <link rel="stylesheet" href="health.css">
  <link rel="stylesheet" href="upperPart.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
        <a href="health.php"  style="color: #0076ba;">Health Blogs & Tips</a>
        <a href="feedback.php">Feedbacks</a>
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
           const form = document.getElementById("searchForm");
           const searchIcon = document.getElementById("search-icon");


            function searchB() {
                if (input.value.trim() === "Mayo") {
                    alert("Welcome to Mayo Clinic");
                } else {
                    alert("No results found");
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
            
            <li class="about"><a href="#">What is Medicare <span>Plus</span></a></li>
            <li><a href="services.php">Our Services</a></li>
            <li><a href="doctor.php">Doctor Details</a></li>
            <li><a href="appointment.php">Appointment Details</a></li>
            <li><a href="reports.php">Diseases and Cures</a></li>

            
            
        </ul>
    </nav>
    
    </header>
        <section>
        <div class="sec-img">
        <img src="health.jpg" width="100%" height="590px">
         <div class="about-overlay">
                 
                <p>
                    Your Guide to Better Health
                </p>
            </div>
        </div>
    </section>



 <article class="heading" id="healthb">
    <h1 class="title"><span class="Medicare"><span class="Plus">H</span>ealth Blogs & <span class="Plus">T</span>ips</span> </h1>
    <p class="subtitle">Insights, updates, and expert advice to support your well-being.</p>
</article>
  

  <section class="report-section">
    <article class="report-card">
      <h2 class="report-title">Managing Chronic Conditions</h2>
      <p class="report-text">Explore strategies and treatments that help patients live better with long-term health issues.</p>
    
    </article>

    <article class="report-card">
      <h2 class="report-title">Nutrition Tips for Recovery</h2>
      <p class="report-text">Discover how balanced meals and hydration accelerate healing and improve outcomes.</p>
      
    </article>

    <article class="report-card">
      <h2 class="report-title">Mental Health Matters</h2>
      <p class="report-text">Learn how emotional support and therapy contribute to holistic patient care.</p>
     
    </article>
  </section>

  <div class="social-media"><div class="media"><a href="https://www.youtube.com/" style="color: #555;"><i class="fa-brands fa-youtube"></i></a> <a href="https://www.facebook.com/" style="color: #555;"> <i class="fa-brands fa-facebook-f"></i> </a><a href="https://www.instagram.com/" style="color: #555;"> <i class="fa-brands fa-instagram"></i> </a> <a href="https://www.tiktok.com/" style="color: #555;"><i class="fa-brands fa-tiktok"></i> </a> <a href="https://www.whatsapp web.com/" style="color: #555;"><i class="fa-brands fa-whatsapp"></i></a></div></div> 
<br><br>
<footer>
    <div class="footer-content">
        <div class="medicare-content">
            <h1><a href="Home.html">Medicare Plus</a></h1>
            <p>
                Medicare Plus Health Care is committed to providing reliable, compassionate, and high-quality medical services. 
                We ensure every patient receives the best care and support for a healthier tomorrow.
            </p>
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
                <i class="fas fa-map-marker-alt"></i> No 102/1 Main Street Kandy<br><br>
                <i class="fas fa-map-marker-alt"></i> No 82 King Street Colombo<br><br>
                <i class="fa-solid fa-phone"></i> 081 426 7751 / 081 741 6747<br><br>
                <a href="mailto:MedicarePlus02@gmail.com"><i class="fa-solid fa-envelope"></i> MedicarePlus02@gmail.com</a>
            </p>
        </div>
    </div>

    <div class="line"></div>
    <div class="lst-footer">
        <p>© 2025 Medicare Plus Private Health Care Center. All Rights Reserved.</p>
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