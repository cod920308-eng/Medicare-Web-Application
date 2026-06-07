
<?php
session_start();
include('dbconnect.php');
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.
$isLoggedIn = isset($_SESSION['username']);

// Check if user is logged in
if (!isset($_SESSION['userId'])) {
    // User is NOT logged in - redirect to login or set as guest
    // Option 1: Redirect to login page
    header("Location: login.php");
    exit;
    
    // Option 2: If you want to allow guests, comment the redirect above and use:
    // $_SESSION['userId'] = null; // No user logged in
}

// If we reach here, user is logged in with $_SESSION['userId']

// Fetch all doctors from database with profile picture
$sql = "SELECT d.*, u.email_phone, d.profile_pic 
        FROM doctors d 
        JOIN users u ON d.userId = u.userId 
        ORDER BY d.doc_name";

$result = $conn->query($sql);

// Function to generate random rating based on fees and experience
function generateRating($fees, $experience) {
    $baseRating = min(5, 3 + ($fees / 5000));
    $expBonus = min(0.5, $experience / 40);
    $randomVariation = (rand(-30, 30) / 100);
    $finalRating = $baseRating + $expBonus + $randomVariation;
    $finalRating = max(3.0, min(5.0, $finalRating));
    return round($finalRating, 1);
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
    <title>Doctor Details</title>
    <link rel="stylesheet" href="upperPart.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="doctor.css">
    <link rel="icon" href="favicon.png">

    <style>
    :root {
      --primary: #0076ba;
      --text: #555;
      --sent-bg: #e3f2fd;
      --received-bg: #ffffff;
    }
    body{
      font-family: Roboto, sans-serif;
    }

    /* Floating Chat Button */
    #chatToggle {
      position: fixed;
      bottom: 25px;
      right: 25px;
      width: 60px;
      height: 60px;
      background: var(--primary);
      color: white;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 28px;
      box-shadow: 0 4px 15px rgba(0, 118, 186, 0.4);
      cursor: pointer;
      z-index: 9999;
      transition: all 0.3s ease;
    }

    #chatToggle:hover { transform: scale(1.1); }

    /* Chat Container - Fixed at bottom right */
    #chatContainer {
      position: fixed;
      bottom: 100px;
      right: 25px;
      width: 380px;
      height: 580px;
      background: white;
      border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.2);
      display: none;
      flex-direction: column;
      z-index: 9998;
      font-family: 'Segoe UI', sans-serif;
      overflow: hidden;
    }

    #chatContainer.active { display: flex; }

    .chat-header {
      background: var(--primary);
      color: white;
      padding: 16px;
      text-align: center;
      font-size: 18px;
      font-weight: 600;
      position: relative;
    }

    .close-chat {
      position: absolute;
      top: 16px;
      right: 16px;
      background: none;
      border: none;
      color: white;
      font-size: 24px;
      cursor: pointer;
    }

    #chatBox {
      flex: 1;
      padding: 20px;
      overflow-y: auto;
      background: #f8f9fa;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .msg {
      max-width: 80%;
      padding: 10px 14px;
      border-radius: 18px;
      font-size: 14.5px;
      line-height: 1.4;
      word-wrap: break-word;
    }

    .msg.sent {
      align-self: flex-end;
      background: var(--sent-bg);
      color: #000;
      border-bottom-right-radius: 4px;
    }

    .msg.received {
      align-self: flex-start;
      background: var(--received-bg);
      color: var(--text);
      border: 1px solid #e0e0e0;
      border-bottom-left-radius: 4px;
    }

    .timestamp {
      font-size: 11px;
      color: gray;
      margin-top: 4px;
      text-align: right;
      display: block;
    }

    .chat-input-area {
      padding: 12px;
      background: white;
      border-top: 1px solid #eee;
      display: flex;
      gap: 10px;
      align-items: center;
    }

    #chatInput {
      flex: 1;
      padding: 12px 16px;
      border: 1px solid #ddd;
      border-radius: 25px;
      font-size: 14.5px;
      outline: none;
    }

    #chatInput:focus { border-color: var(--primary); }

    #sendBtn {
      background: var(--primary);
      color: white;
      border: none;
      width: 42px;
      height: 42px;
      border-radius: 50%;
      cursor: pointer;
      font-size: 18px;
    }

    @media (max-width: 480px) {
      #chatContainer {
        width: 100%;
        height: 100%;
        bottom: 0;
        right: 0;
        border-radius: 0;
      }
    }

    .container {
        max-width: 1400px;
        margin: 0 auto;
    }

    h1 {
        text-align: center;
        color: #0076ba;
        margin-bottom: 40px;
        font-size: 2.5em;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
    }

    .doctors-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 30px;
        padding: 20px;
    }

    .doctor-card {
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        transition: transform 0.3s, box-shadow 0.3s;
        position: relative;
        overflow: hidden;
    }

    .doctor-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    }

    .doctor-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 5px;
        background: linear-gradient(90deg, #0076ba, #005a8c);
    }

    .doctor-profile-pic {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid #0076ba;
        margin: 0 auto 20px;
        display: block;
        box-shadow: 0 4px 10px rgba(0, 118, 186, 0.2);
    }

    .status-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
        text-transform: uppercase;
    }

    .status-available {
        background: #10b981;
        color: white;
    }

    .status-unavailable {
        background: #ef4444;
        color: white;
    }

    .doctor-header {
        margin-bottom: 20px;
        text-align: center;
    }

    .doctor-name {
        font-size: 1.8em;
        color: #2d3748;
        margin-bottom: 5px;
        font-weight: 600;
    }

    .doctor-specialty {
        color: #0076ba;
        font-size: 1.1em;
        font-weight: 500;
        margin-bottom: 10px;
    }

    .rating {
        display: flex;
        align-items: center;
        gap: 5px;
        margin-bottom: 15px;
        justify-content: center;
    }

    .stars {
        color: #fbbf24;
        font-size: 18px;
    }

    .rating-number {
        color: #6b7280;
        font-weight: 600;
    }

    .doctor-info {
        margin: 15px 0;
        padding: 15px 0;
        border-top: 1px solid #e5e7eb;
        border-bottom: 1px solid #e5e7eb;
    }

    .info-item {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        font-size: 14px;
    }

    .info-label {
        color: #6b7280;
        font-weight: 500;
    }

    .info-value {
        color: #2d3748;
        font-weight: 600;
    }

    .qualification {
        color: #4b5563;
        font-size: 14px;
        line-height: 1.6;
        margin: 15px 0;
        padding: 10px;
        background: #f9fafb;
        border-radius: 8px;
    }

    .availability {
        color: #059669;
        font-size: 13px;
        margin: 10px 0;
        padding: 8px;
        background: #ecfdf5;
        border-radius: 6px;
        font-weight: 500;
    }

    .action-buttons {
        display: flex;
        gap: 10px;
        margin-top: 20px;
    }

    .btn {
        flex: 1;
        padding: 12px 20px;
        border: none;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        text-align: center;
        text-decoration: none;
        display: inline-block;
    }

    .btn-primary {
        background: linear-gradient(135deg, #0076ba 0%, #005a8c 100%);
        color: white;
    }

    .btn-primary:hover {
        transform: scale(1.05);
        box-shadow: 0 5px 15px rgba(0, 118, 186, 0.4);
    }

    .btn-secondary {
        background: #f3f4f6;
        color: #4b5563;
    }

    .btn-secondary:hover {
        background: #e5e7eb;
    }

    .btn-disabled {
        background: #d1d5db;
        color: #9ca3af;
        cursor: not-allowed;
    }

    .btn-disabled:hover {
        transform: none;
        box-shadow: none;
    }

    .no-doctors {
        text-align: center;
        color: white;
        font-size: 1.5em;
        padding: 60px 20px;
    }

    @media (max-width: 768px) {
        .doctors-grid {
            grid-template-columns: 1fr;
        }

        h1 {
            font-size: 2em;
        }
    }
    </style>
</head>
<body>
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
    <a href = "profile.php" style = "text-decoration: none; color: #0076ba;"> 
    <button class="login-btn" id="login-btn" style = "width: 100px;">
        <span> 
            <i class="far fa-user-circle" style="font-size:18px;"></i>
            Profile
        </span>
    </button>
    </a>
<?php else: ?>
    <a href = "login.php" style = "text-decoration: none; color: #0076ba;"> 
    <button class="login-btn" id="login-btn">
        <span> 
            <i class="fa-solid fa-user" id="log-icon" style = "margin-right: 0px;"></i>&nbsp;&nbsp;
           Login 
        </span>
    </button>
    </a>
<?php endif; ?>

</div>

        </nav>
        </nav>

    <nav class="navbar2">
        <ul>
            <li class="about"><a href="about.php">What is <span class="Medicare">Medicare <span class="Plus">Plus</span></a></li>
            <li><a href="services.php">Our Services</a></li>
            <li><a href="doctor.php" style="border-bottom: 4px solid #0076ba;color: #0076ba;">Doctor Details</a></li>
            <li><a href="appointment.php">Appointment Details</a></li>
            <li><a href="reports.php">Diseases and Cures</a></li>
        </ul>
    </nav>
    </header>

    <section>
        <div class="sec-img">
        <img src="doctors.jpg" width="100%" height="560px">
         <div class="about-overlay">
                <p>Healing Hands and Trusted Minds</p>
            </div>
        </div>
    </section>
    <br>
 
    <div class="container">
        <h1>🩺 Find Your Doctor</h1>

        <div class="doctors-grid">
            <?php
            if ($result->num_rows > 0) {
                while ($doctor = $result->fetch_assoc()) {
                    $fees = floatval($doctor['fees'] ?? 2500);
                    $experience = intval($doctor['experience'] ?? 5);
                    $rating = generateRating($fees, $experience);
                    
                    $status = $doctor['status'] ?? 'Available';
                    $isAvailable = (strtolower($status) === 'available');
                    $availability = $doctor['availability'] ?? 'Schedule not set';
                    
                    $defaultPic = 'user.jpg';
                    $profilePic = $defaultPic;

                    if (!empty($doctor['profile_pic'])) {
                        $dbPath = trim($doctor['profile_pic']);
                        if (file_exists($dbPath) && is_file($dbPath)) {
                            $profilePic = $dbPath;
                        }
                    }

                    $finalProfilePic = file_exists($profilePic) ? $profilePic : $defaultPic;
                    $fullStars = floor($rating);
                    $hasHalfStar = ($rating - $fullStars) >= 0.5;
                    ?>
                    
                    <div class="doctor-card" data-doctor-id="<?php echo $doctor['userId']; ?>">
                        <span class="status-badge <?php echo $isAvailable ? 'status-available' : 'status-unavailable'; ?>">
                            <?php echo $isAvailable ? '● Available' : '● Not Available'; ?>
                        </span>

                        <img src="<?php echo htmlspecialchars($profilePic); ?>" 
                             alt="<?php echo htmlspecialchars($doctor['doc_name']); ?>" 
                             class="doctor-profile-pic"
                             onerror="this.src='user.jpeg'">

                        <div class="doctor-header">
                            <h2 class="doctor-name"><?php echo htmlspecialchars($doctor['doc_name']); ?></h2>
                            <div class="doctor-specialty"><?php echo htmlspecialchars($doctor['specialization']); ?></div>
                            
                            <div class="rating">
                                <span class="stars">
                                    <?php
                                    for ($i = 0; $i < $fullStars; $i++) {
                                        echo '★';
                                    }
                                    if ($hasHalfStar) {
                                        echo '⯨';
                                    }
                                    for ($i = $fullStars + ($hasHalfStar ? 1 : 0); $i < 5; $i++) {
                                        echo '☆';
                                    }
                                    ?>
                                </span>
                                <span class="rating-number"><?php echo $rating; ?>/5</span>
                            </div>
                        </div>

                        <div class="doctor-info">
                            <div class="info-item">
                                <span class="info-label">Experience:</span>
                                <span class="info-value"><?php echo $experience; ?> years</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Consultation Fee:</span>
                                <span class="info-value">Rs <?php echo number_format($fees); ?>/=</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Contact:</span>
                                <span class="info-value"><?php echo htmlspecialchars($doctor['contact'] ?? 'N/A'); ?></span>
                            </div>
                        </div>

                        <div class="qualification">
                            <strong>Qualifications:</strong><br>
                            <?php echo htmlspecialchars($doctor['qualification'] ?? 'Not specified'); ?>
                        </div>

                        <div class="availability">
                             <?php echo htmlspecialchars($availability); ?>
                        </div>

                        <div class="action-buttons">
                            <?php if ($isAvailable): ?>
                                <a href="appointment.php?doctor_id=<?php echo $doctor['id']; ?>" 
                                   class="btn btn-primary">
                                     Book Appointment
                                </a>
                            <?php else: ?>
                                <button class="btn btn-disabled" 
                                        onclick="alert('Doctor is not available at the moment. Please try again later.')">
                                     Book Appointment
                                </button>
                            <?php endif; ?>
                            
                            <button class="btn btn-secondary chat-now-btn" 
                                    data-doctor-name="<?php echo htmlspecialchars($doctor['doc_name']); ?>">
                                <span> Chat Now </span>
                            </button>
                        </div>
                    </div>

                    <?php
                }
            } else {
                echo '<div class="no-doctors">No doctors available at the moment.</div>';
            }
            
            $conn->close();
            ?>
        </div>
    </div>
    <br><br>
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

    <!-- Chat Toggle Button -->
    <div id="chatToggle">
        <i class="fas fa-comments"></i>
    </div>

    <!-- Chat Widget -->
    <div id="chatContainer">
        <div class="chat-header">
            <span id="currentDoctorName">Chat with Doctor</span>
            <button class="close-chat" id="closeChat"><span>×</span></button>
        </div>
        <div id="chatBox"></div>
        <div class="chat-input-area">
            <input type="text" id="chatInput" placeholder="Type a message..." autocomplete="off" />
            <button id="sendBtn"><span><i class="fas fa-paper-plane"></i></span></button>
        </div>
    </div>

    <script>
   class ChatWidget {
  constructor() {
    this.currentDoctor = '';
    this.currentDoctorId = null;
    this.currentUserId = null;
    this.messageCheckInterval = null;
    
    this.chatToggle = document.getElementById('chatToggle');
    this.container = document.getElementById('chatContainer');
    this.closeBtn = document.getElementById('closeChat');
    this.chatBox = document.getElementById('chatBox');
    this.input = document.getElementById('chatInput');
    this.sendBtn = document.getElementById('sendBtn');
    this.doctorNameEl = document.getElementById('currentDoctorName');

    this.init();
  }

  init() {
    this.chatToggle.addEventListener('click', () => this.toggle());
    this.closeBtn.addEventListener('click', () => this.close());
    this.sendBtn.addEventListener('click', () => this.send());
    this.input.addEventListener('keypress', e => e.key === 'Enter' && this.send());

    document.addEventListener('click', e => {
      if (this.container.classList.contains('active') &&
          !this.container.contains(e.target) &&
          !this.chatToggle.contains(e.target)) {
        this.close();
      }
    });

    this.attachChatButtons();
  }

  toggle() {
    this.container.classList.toggle('active');
    if (this.container.classList.contains('active')) this.input.focus();
  }

  open() { 
    this.container.classList.add('active'); 
    this.input.focus(); 
  }
  
  close() { 
    this.container.classList.remove('active');
    if (this.messageCheckInterval) {
      clearInterval(this.messageCheckInterval);
    }
  }

  openWithDoctor(name, doctorId) {
    this.currentDoctor = name;
    this.currentDoctorId = doctorId;
    this.doctorNameEl.textContent = `Chat with ${name}`;

    this.open();
    this.loadMessages();
    
    if (this.messageCheckInterval) {
      clearInterval(this.messageCheckInterval);
    }
    this.messageCheckInterval = setInterval(() => {
      this.loadMessages(true);
    }, 3000);
  }

  async loadMessages(silent = false) {
    if (!this.currentDoctorId) return;

    try {
      const response = await fetch(`get_messages.php?other_user=${this.currentDoctorId}`);
      
      // Check if response is ok
      if (!response.ok) {
        const text = await response.text();
        console.error('Response status:', response.status, 'Body:', text);
        if (!silent) {
          this.showError(`Server error: ${response.status}`);
        }
        return;
      }

      const data = await response.json();

      if (data.success) {
        if (!silent) {
          this.showLoading(false);
        }
        this.renderMessages(data.messages);
      } else {
        if (!silent) {
          this.showError(data.message || 'Failed to load messages');
        }
      }
    } catch (error) {
      if (!silent) {
        this.showError('Network error: ' + error.message);
      }
      console.error('Load messages error:', error);
    }
  }

  async send() {
    const msg = this.input.value.trim();
    if (!msg || !this.currentDoctorId) {
      if (!msg) {
        alert('Please type a message');
      }
      return;
    }

    this.input.disabled = true;
    this.sendBtn.disabled = true;

    try {
      const payload = {
        to_user: this.currentDoctorId,
        body: msg
      };

      console.log('Sending message:', payload); // Debug

      const response = await fetch('send_message.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload)
      });

      // Log response details
      console.log('Response status:', response.status);
      console.log('Response ok:', response.ok);

      // Check if response is ok
      if (!response.ok) {
        const text = await response.text();
        console.error('Error response text:', text);
        
        // Try to parse as JSON
        try {
          const data = JSON.parse(text);
          throw new Error(data.message || `Server error: ${response.status}`);
        } catch (e) {
          throw new Error(`Server error: ${response.status} - ${text}`);
        }
      }

      const data = await response.json();

      if (data.success) {
        this.input.value = '';
        await this.loadMessages(true);
        console.log('Message sent successfully');
      } else {
        throw new Error(data.message || 'Failed to send message');
      }
    } catch (error) {
      console.error('Send message error:', error);
      alert('Error: ' + error.message);
    } finally {
      this.input.disabled = false;
      this.sendBtn.disabled = false;
      this.input.focus();
    }
  }

  renderMessages(messages) {
    if (!messages || messages.length === 0) {
      this.chatBox.innerHTML = `
        <div style="text-align:center;color:#999;margin-top:100px;padding:20px;">
          <i class="fas fa-comments" style="font-size:48px;margin-bottom:10px;opacity:0.3;"></i>
          <p>No messages yet. Start the conversation!</p>
        </div>`;
      return;
    }

    const isScrolledToBottom = this.chatBox.scrollHeight - this.chatBox.clientHeight <= this.chatBox.scrollTop + 1;

    this.chatBox.innerHTML = '';
    
    messages.forEach(m => {
      const div = document.createElement('div');
      div.className = `msg ${m.is_sent ? 'sent' : 'received'}`;
      
      const time = this.formatTimestamp(m.timestamp);
      div.innerHTML = `${this.escapeHtml(m.body)}<span class="timestamp">${time}</span>`;
      
      this.chatBox.appendChild(div);
    });

    if (isScrolledToBottom || messages.length === 1) {
      this.chatBox.scrollTop = this.chatBox.scrollHeight;
    }
  }

  showLoading(show = true) {
    if (show) {
      this.chatBox.innerHTML = `
        <div style="text-align:center;color:#999;margin-top:100px;">
          <i class="fas fa-spinner fa-spin" style="font-size:32px;"></i>
          <p>Loading messages...</p>
        </div>`;
    }
  }

  showError(message) {
    this.chatBox.innerHTML = `
      <div style="text-align:center;color:#ef4444;margin-top:100px;padding:20px;">
        <i class="fas fa-exclamation-circle" style="font-size:48px;margin-bottom:10px;"></i>
        <p>${this.escapeHtml(message)}</p>
      </div>`;
  }

  formatTimestamp(timestamp) {
    const date = new Date(timestamp);
    const now = new Date();
    const diff = now - date;
    
    if (diff < 86400000 && date.getDate() === now.getDate()) {
      const hours = date.getHours() % 12 || 12;
      const minutes = date.getMinutes().toString().padStart(2, '0');
      const ampm = date.getHours() >= 12 ? 'PM' : 'AM';
      return `${hours}:${minutes} ${ampm}`;
    }
    
    if (diff < 172800000 && date.getDate() === now.getDate() - 1) {
      return 'Yesterday';
    }
    
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
  }

  escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  attachChatButtons() {
    document.querySelectorAll('.chat-now-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        
        const doctorName = btn.getAttribute('data-doctor-name');
        const doctorCard = btn.closest('.doctor-card');
        const doctorId = doctorCard ? doctorCard.getAttribute('data-doctor-id') : null;
        
        if (doctorName && doctorId) {
          this.openWithDoctor(doctorName, doctorId);
        } else {
          alert('Unable to open chat. Please try again.');
        }
      });
    });
  }
}

document.addEventListener('DOMContentLoaded', () => {
  window.chat = new ChatWidget();
});

async function updateUnreadCount() {
  try {
    const response = await fetch('get_conversations.php');
    const data = await response.json();
    
    if (data.success) {
      const totalUnread = data.conversations.reduce((sum, conv) => sum + conv.unread_count, 0);
      
      const chatToggle = document.getElementById('chatToggle');
      let badge = chatToggle.querySelector('.unread-badge');
      
      if (totalUnread > 0) {
        if (!badge) {
          badge = document.createElement('span');
          badge.className = 'unread-badge';
          badge.style.cssText = `
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
          `;
          chatToggle.appendChild(badge);
        }
        badge.textContent = totalUnread > 99 ? '99+' : totalUnread;
      } else if (badge) {
        badge.remove();
      }
    }
  } catch (error) {
    console.error('Error updating unread count:', error);
  }
}

setInterval(updateUnreadCount, 30000);
setTimeout(updateUnreadCount, 2000);
    </script>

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