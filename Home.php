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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" 
          integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg==" 
          crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="upperPart.css">
    <link rel="icon" href="favicon.png">
</head>
<body>
<header>
    <div class="hamburger" id="hamburger">
        <span></span>
        <span></span>
        <span></span>
    </div>
    
    <nav class="nav-bar1">
        <a href="Home.php">
            <img src="<?php echo htmlspecialchars($logo); ?>" width="230px" height="100px" class="logo" alt="Logo">
        </a>
        
        <!-- Search form stays here for desktop -->
        <form action="search.php" method="GET" id="searchForm" class="desktop-search">
            <input type="text" placeholder="Search doctors, services, diseases..." id="search" name="search" required/> 
            <button type="submit" style="background: none; border: none; cursor: pointer; color: #0076ba;">
                <i class="fa-solid fa-magnifying-glass" id="search-icon"></i>
            </button>
        </form>
        
        <div class="right-side">
            <div class="upper-nav">
                <a href="health.php">Health Blogs & Tips</a>
                <a href="feedback.php">Feedbacks</a>
                <a href="#" onclick="openInstructionsModal(); return false;">Instructions</a>
            </div>

            <?php if ($isLoggedIn): ?>
                <a href="profile.php" style="text-decoration: none;" class="desktop-login">
                    <button class="login-btn" style="font-size: 16px;">
                        <span>
                            <i class="fa-regular fa-user"></i>Profile
                        </span>
                    </button>
                </a>
            <?php else: ?>
                <a href="login.php" style="text-decoration: none;" class="desktop-login">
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
            <li><a href="about.php" class="about.php">What is <span class="Medicare">Medicare</span> <span class="plus">Plus</span></a></li>
            <li><a href="services.php">Our Services</a></li>
            <li><a href="doctor.php">Doctor Details</a></li>
            <li><a href="appointment.php">Appointment Details</a></li>
            <li><a href="reports.php">Diseases and Cures</a></li>
        </ul>
    </nav>
</header>

    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay"></div>

    <!-- Mobile Menu -->
   <!-- Mobile Menu -->
<div class="mobile-menu" id="mobileMenu">
    <div class="mobile-menu-header">
        Menu
    </div>
    
    <!-- Mobile Search Form -->
    <div class="mobile-search-container">
        <form action="search.php" method="GET" id="mobileSearchForm">
            <input type="text" placeholder="Search doctors, services, diseases..." name="search" required/> 
            <button type="submit">
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>
        </form>
    </div>
    
    <ul>
        <li><a href="Home.php"><i class="fa-solid fa-house"></i> Home</a></li>
        <li><a href="about.php"><i class="fa-solid fa-circle-info"></i> What is Medicare Plus</a></li>
        <li><a href="services.php"><i class="fa-solid fa-briefcase-medical"></i> Our Services</a></li>
        <li><a href="doctor.php"><i class="fa-solid fa-user-doctor"></i> Doctor Details</a></li>
        <li><a href="appointment.php"><i class="fa-solid fa-calendar-check"></i> Appointment Details</a></li>
        <li><a href="reports.php"><i class="fa-solid fa-file-medical"></i> Diseases and Cures</a></li>
        <li><a href="health.php"><i class="fa-solid fa-heart-pulse"></i> Health Blogs & Tips</a></li>
        <li><a href="feedback.php"><i class="fa-solid fa-comment"></i> Feedbacks</a></li>
        <li><a href="#" onclick="openInstructionsModal(); closeMobileMenu(); return false;"><i class="fa-solid fa-circle-info"></i> Instructions</a></li>
        
        <!-- Mobile Login/Profile -->
        <?php if ($isLoggedIn): ?>
            <li><a href="profile.php"><i class="fa-regular fa-user"></i> Profile</a></li>
        <?php else: ?>
            <li><a href="login.php"><i class="fa-solid fa-right-to-bracket"></i> Login</a></li>
        <?php endif; ?>
    </ul>
</div>

    <script>
    // Mobile Menu Toggle
    const hamburger = document.getElementById('hamburger');
    const mobileMenu = document.getElementById('mobileMenu');
    const mobileOverlay = document.getElementById('mobileOverlay');

    hamburger.addEventListener('click', function() {
        this.classList.toggle('active');
        mobileMenu.classList.toggle('active');
        mobileOverlay.classList.toggle('active');
        document.body.style.overflow = this.classList.contains('active') ? 'hidden' : 'auto';
    });

    // Close mobile menu when overlay is clicked
    mobileOverlay.addEventListener('click', function() {
        closeMobileMenu();
    });

    // Close mobile menu function
    function closeMobileMenu() {
        hamburger.classList.remove('active');
        mobileMenu.classList.remove('active');
        mobileOverlay.classList.remove('active');
        document.body.style.overflow = 'auto';
    }

    // Close menu when a link is clicked
    document.querySelectorAll('.mobile-menu a').forEach(link => {
        link.addEventListener('click', function() {
            closeMobileMenu();
        });
    });
    </script>



        <div class="image-slider">
            
            
            <img src="medi care img 1.jpg" width="100%" height="560px">
            <div class="overlay">
                 
                <p>
                     Your Health is our Highest Priority
                </p>
            </div>
            </div>
</section>
<article class="text_pic">
    <div class="text">
        <h1><span style="color: #0076ba;">Medicare </span> <span class="span-p">Plus</span> Health Care Provider</h1>
        <p>
            At Medicare Plus, we believe every patient deserves clarity, compassion, and care that truly heals from the very first visit.<br><br>
           Our experienced doctors and medical specialists combine modern technology with personalized attention to ensure<br> accurate diagnoses and effective
           treatments for every<br> individual.<br>

           <button class="why" onclick="gotoslide()"><span>Why Choose Us ?</span></button>
           <a href="login.php"> <button class="register"><span>Register Now</span></button></a>
        </p>    

    </div>

    <div class="text-image">
        <img src="medi care img 3.jpg" width="100%" height="550px">
    </div>

</article>

<script>
  function gotoslide() {
    
    window.location.href = "about.php#why";
   
}

</script>


<div class="cards">
    
    <div class="doctor">
        <a href="doctor.php"> <div class="img-bg">  </div></a><img src="doc.jpg" width="400px" height="230px" alt="doctor image">
        <h1 class="cardH"><span class="c">C</span>onsultants</h1>
    <p class="cardP">Our team of experienced specialists are ready to provide expert care for any illness or condition</p>

   <button class="cardB" onclick="doc()"><span>Details</span></button>
    </div>
     <div class="doctor">
        <a href="appointment.php"> <div class="img-bg">  </div></a><img src="appointment.jpg" width="400px" height="230px" alt="appointment representation image">
        <h1 class="cardH"><span class="c">A</span>ppointments</h1>
    <p class="cardP">Schedule your visit with our specialists at your convenience.</p>

    <button class="cardB"  onclick="scheduele()"><span>Schedule Now</span></button>
    </div>
     <div class="doctor">
        <a href="health.php"> <div class="img-bg">  </div></a><img src="blog.jpg" width="400px" height="230px">
        <h1 class="cardH"><span class="c">H</span>ealth Blogs & <span class="c">T</span>ips</h1>
    <p class="cardP">Explore our Health Blogs & Tips to improve and maintain good health with better practices.</p>

    <button class="cardB" onclick="health()"><span>Explore</span></button>
    </div>
    
<script>
  function scheduele() {
    
    window.location.href = "appointment.#popup";
   
}

  function doc() {
    
    window.location.href = "doctor.php#doc-details";
   
}

  function health() {
    
    window.location.href = "health.php#healthb";
   
}
</script>


</div>
<div class="emergeny">
    <img src="emergency.jpg" width="40%" height="350px" alt="Emergeny Medicare image">

<div class="emergency-txt">
    <h1 class="e-h1"><span class="e-s">24/</span><span class="plus"> 7</span> Emergency Support and Quality Service</h1>
    <p class="e-p"> Medicare Plus provides 24/7 emergency support with quick, reliable, and compassionate medical care. Staffed 
        by experienced doctors and nurses, we ensure patients receive prompt attention using modern facilities. Our commitment is
         to deliver high-quality healthcare services that prioritize safety, satisfaction, and trusted patient-centered care
         
        </p>
     <button class="whyn" onclick="emergency()"><span>Emergency Services</span></button>
          <a href="services.html"><button class="registern"><span>Our Services</span></button></a> 
</div>
</div>
<script>
    function emergency(){
        window.location.href = "services.php#GHS"
    }
</script>


<div class="location">
    <div class="loc-card" id="loc1">
        <h1>Where you can Visit us <i class='fas fa-map-marker-alt'></i></h1>
        <p>Get your patient to the closest Medicare Plus Location</p>
        <button onclick="hospital()"><span>Explore Now</span></button>

    </div>

     <div class="loc-card">
        
        <div class="bg"></div><img src="Location 1.png" width="420px" height="272px">
         <div class="colombo-overlay">
    <h2>Medicare Plus Colombo</h2>
 </div>

    </div>
    <div class="loc-card">
        <div class="bg"></div><img src="location 2.png" width="420px" height="272px">
              <div class="colombo-overlay">
    <h2>Medicare Plus Kandy</h2>
 </div>



    </div>

</div>
<script>

  function hospital() {
    
    window.location.href = "about.php#hospitals";
   
}
</script>
<br><br><br>
<div class="feedback-show">
    <h1>What we hear from our patients</h1>

    <div class="profile">
        <div class="profile-card" id="luffy">
            <div class="section">
            <div class="img-column">
                <img src="g5 luffy.jpg" width="150px" height="150px" class="pfp">
            </div>

            <div class="user-column">
                <h2>Monkey D Luffy</h2>
                <div class="stars"> 
                <i class="fa-solid fa-star"></i> 
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
</div>
                <div class="feedback">
                    <p>Excellent healthcare service! From skilled doctors to well-trained staff, everyone at Medicare Plus ensures patients receive proper attention and quality treatment. Their advanced medical machines and <span id="remainL"></span> <b style="color: #0076ba; cursor: pointer;" onclick="showmoreL()" id="clickL">see more</b></p>
                                             
                </div>
            </div>
            
                
            </div>
        </div>
    

         <div class="profile-card" id="mihawk">
            <div class="section">
            <div class="img-column">
                <img src="mihawk.jfif" width="150px" height="150px" class="pfp">
            </div>

            <div class="user-column">
                <h2>Paint D Sword</h2>
                <div class="stars"> 
                <i class="fa-solid fa-star"></i> 
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
</div>
                <div class="feedback">
                    <p> The online website of Medicare Plus is very helpful and easy to use. Booking appointments and finding information about services is quick and smooth. It shows how much they care about patient <span id="remainM"></span> <b onclick="showmoreM()" id="clickM" style="color: #0076ba; cursor: pointer;">see more</b></p>
                       
                        
            </div>
            
                
            </div>
        </div>

    </div>
</div>



 <div class="profile">
        <div class="profile-card" id="sri">
            <div class="section">
            <div class="img-column">
                <img src="sanji.jpg" width="150px" height="150px" class="pfp">
            </div>

            <div class="user-column" >
                <h2>Sri D Sundareshan</h2>
                <div class="stars"> 
                <i class="fa-solid fa-star"></i> 
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
</div>
                <div class="feedback">
                    <p>I'm really impressed with how Medicare Plus combines modern medicine with compassionate care. Their advanced diagnostic systems and high-quality medicines make treatment faster and more <span id="remainS"></span>   <b style="color: #0076ba; cursor: pointer;" onclick="showmoreS()" id="clickS">see more</b></p>
                </div>      
                   
            </div>
            
                
            </div>
        </div>
    

         <div class="profile-card" id="aloka">
            <div class="section">
            <div class="img-column">
                <img src="luffy.jpg" width="150px" height="150px" class="pfp">
            </div>

        <div class="user-column" >
                <h2>Aloka D Dewranga</h2>
            <div class="stars"> 
                <i class="fa-solid fa-star"></i> 
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
            </div>
                <div class="feedback">
                    <p>  Medicare Plus truly stands out for its advanced medical technologies and modern facilities. The hospital uses the latest machines and equipment to ensure accurate and efficient treatments.<span id="remain"></span><!--The doctors and nurses are professional, caring, and always ready to help patients feel comfortable and safe -->  <b onclick="showmore()" id="click" style="color: #0076ba; cursor: pointer;">see more</b></p>
                      
                     
                </div>
        </div>
            
                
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
<!-- END OF MODAL HTML -->

<!-- ADD THIS JAVASCRIPT BEFORE YOUR CLOSING </body> TAG (AFTER THE MODAL HTML) -->
<script>
    // Get instructions modal elements
    const instructionsModal = document.getElementById('instructionsModal');
    const instructionsClose = document.querySelector('.instructions-close');

    // Function to open instructions modal
    function openInstructionsModal() {
        instructionsModal.classList.add('active');
        document.getElementById('overlay').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    // Close button click
    instructionsClose.addEventListener('click', function() {
        instructionsModal.classList.remove('active');
        document.getElementById('overlay').style.display = 'none';
        document.body.style.overflow = 'auto';
    });

    // Close when clicking overlay
    document.getElementById('overlay').addEventListener('click', function() {
        if (instructionsModal.classList.contains('active')) {
            instructionsModal.classList.remove('active');
            this.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });

    // Close with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && instructionsModal.classList.contains('active')) {
            instructionsModal.classList.remove('active');
            document.getElementById('overlay').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });
</script>

    <script>
function showmore(){
    let option = document.getElementById("click");
    let profileF = document.getElementById("aloka");
    let remaining = document.getElementById("remain");

   

    if (option.innerHTML === "see more"){
        remaining.style.display = "inline";
        remaining.innerHTML = "The doctors and nurses are professional, caring, and always ready to help patients feel comfortable and safe, The overall service is quick, organized, and supported by modern digital tools that make patient care smooth and reliable. Their commitment to upgrading medical technology truly reflects their dedication to quality health care.";
        profileF.style.height = "320px";
        option.innerHTML = "see less";
    }
    else if(option.innerHTML === "see less"){
        remaining.style.display = "none";
        profileF.style.height = "200px";
        option.innerHTML = "see more"; 
    }



   
}
function showmoreS(){
     let profileS = document.getElementById("sri");
    let remainingS = document.getElementById("remainS");
    let optionS = document.getElementById("clickS");


     if (optionS.innerHTML === "see more"){
        remainingS.style.display = "inline";
        remainingS.innerHTML = "reliable. The staff is friendly, and the overall environment is clean, calm, and well-organized. The hospital also focuses on maintaining hygiene and patient comfort, ensuring that every visit feels safe and reassuring. Their medical team communicates clearly, keeping patients informed and confident throughout treatment.";
        profileS.style.height = "350px";
        optionS.innerHTML = "see less";
    }
    else if(optionS.innerHTML === "see less"){
        remainingS.style.display = "none";
        profileS.style.height = "200px";
        optionS.innerHTML = "see more"; 
    }

}

function showmoreM(){
     let profileM = document.getElementById("mihawk");
    let remainingM = document.getElementById("remainM");
    let optionM = document.getElementById("clickM");


     if (optionM.innerHTML === "see more"){
        remainingM.style.display = "inline";
        remainingM.innerHTML = "convenience and adapting to modern digital healthcare solutions. The site also provides detailed descriptions of services, specialist doctors, and emergency contacts, making it simple for anyone to get the help they need instantly. It’s one of the most user-friendly hospital sites I’ve ever used.";
        profileM.style.height = "350px";
        optionM.innerHTML = "see less";
    }
    else if(optionM.innerHTML === "see less"){
        remainingM.style.display = "none";
        profileM.style.height = "200px";
        optionM.innerHTML = "see more"; 
    }

}

function showmoreL(){
     let profileL = document.getElementById("luffy");
    let remainingL = document.getElementById("remainL");
    let optionL = document.getElementById("clickL");


     if (optionL.innerHTML === "see more"){
        remainingL.style.display = "inline";
        remainingL.innerHTML = "technologies make them one of the most trusted health care centers in the area. The hospital continues to improve its facilities and introduce new treatment options, making healthcare more accessible to everyone. Their focus on efficiency and patient satisfaction truly sets them apart from others.";
        profileL.style.height = "350px";
        optionL.innerHTML = "see less";
    }
    else if(optionL.innerHTML === "see less"){
        remainingL.style.display = "none";
        profileL.style.height = "200px";
        optionL.innerHTML = "see more"; 
    }

}
</script>





 <a href = "feedback.php">  <div class="rev"><button class="rev-button"><span>See more Reviews</span></button></div></a>



<br><br><br>
</div>
</div>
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
                    <li><a href="reports.php">Diseases and Cures</a></li>
                </ul>
                <ul>
                    <li><a href="health.php">Health & Blog Tips</a></li>
                    <li><a href="login.php">Feedbacks</a></li>
                    <li><a href="#" onclick="openInstructionsModal(); return false;">Instructions</a></li>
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
    
document.querySelectorAll(".footer-link").forEach(link => {
  link.addEventListener("click", function (e) {
    e.preventDefault();
    let modalId = this.getAttribute("data-modal");
    document.getElementById(modalId).classList.add("active");
    document.getElementById("overlay").style.display = "block";
  });
});


document.querySelectorAll(".close").forEach(button => {
  button.addEventListener("click", () => {
    closeModals();
  });
});


document.getElementById("overlay").addEventListener("click", () => {
  closeModals();
});


function closeModals() {
  document.querySelectorAll(".modal").forEach(m => m.classList.remove("active"));
  document.getElementById("overlay").style.display = "none";
}



</script>

</body>
</html>