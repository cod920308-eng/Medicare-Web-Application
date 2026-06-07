<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$isLoggedIn = isset($_SESSION['username']);
require_once 'dbconnect.php';


if (!isset($_SESSION['patient_id'])) {
    echo "<script>alert('Please login first'); window.location='login.php';</script>";
    exit;
}


// Get doctors grouped by specialization
$doctors_query = "SELECT id, doc_name, specialization FROM doctors WHERE status = 'Available' ORDER BY specialization";
$doctors_result = $conn->query($doctors_query);
$doctors_by_spec = [];
while ($doc = $doctors_result->fetch_assoc()) {
    $doctors_by_spec[$doc['specialization']][] = $doc;
}

// Load feedbacks
$feedbacks_query = "SELECT r.*, p.fullname, p.profile_pic, d.doc_name, d.specialization 
                    FROM ratings r 
                    JOIN patients p ON r.patient_id = p.patientId 
                    LEFT JOIN doctors d ON r.doctor_id = d.id 
                    ORDER BY r.created_at DESC";
$feedbacks_result = $conn->query($feedbacks_query);
$all_feedbacks = $feedbacks_result->fetch_all(MYSQLI_ASSOC);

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
    <meta name="viewport" content="width-width=1.0">
    <title>Feedbacks & Reviews | Medicare Plus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="upperPart.css">
    <link rel="icon" href="favicon.png">
    <style>
        body{
            font-family: Roboto, sans-serif;
        }
        .feedback-show { max-width: 1600px; margin: 40px auto; padding: 20px; }
        .section-title { font-size: 2.5em; color: #0076ba; text-align: center; margin: 50px 0 30px; }
        .review-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); 
            gap: 25px; 
            margin-bottom: 50px;
        }
        .review-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .review-card:hover { transform: translateY(-8px); }
        .review-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        .review-avatar {
            width: 70px; height: 70px; border-radius: 50%; object-fit: cover; border: 3px solid #0076ba;
        }
        .review-name { font-size: 1.4em; font-weight: bold; color: #333; margin: 0; }
        .review-stars { color: #ffc107; font-size: 1.4em; }
        .doctor-tag { color: #0076ba; font-weight: bold; font-size: 1.1em; margin: 8px 0; }
        .review-text {
            line-height: 1.7;
            color: #555;
            margin: 15px 0 0;
        }
        .open-btn {
            display: block;
            margin: 40px auto;
            background: #0076ba;
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 50px;
            font-size: 18px;
            cursor: pointer;
        }
        .modal-bg { 
            display: none; 
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.7); justify-content: center; align-items: center; z-index: 999;
        }
        .modal-box { 
            background: white; padding: 35px; border-radius: 20px; width: 100%; 
        }
        .close-btn { float: right; font-size: 30px; cursor: pointer; color: #999; }
        .input, select, textarea {
            width: 100%; padding: 14px; margin: 10px 0; border-radius: 12px; border: 1px solid #ddd;
        }
        .submit-btn {
            background: #0076ba; color: white; padding: 15px; border: none; border-radius: 50px;
            width: 100%; font-size: 18px; cursor: pointer; margin-top: 20px;
        }
    </style>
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
        <a href="#" style="color: #0076ba;">Feedbacks</a>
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
                if (input.value.trim() === "Abous us" || input.value.trim() === "about us" || input.value.trim() === "ABOUT US" || input.value.trim() === "About Us" || input.value.trim() === "Medicare Plus" || input.value.trim() === "medicare plus" || input.value.trim() === "medicareplus") {
                    window.location.href = "about.html";
                } else {
                    alert("No results found under keyword " + input.value);
                }
            }

            searchIcon.addEventListener("click", searchB);

            form.addEventListener("submit", function(e) {
                e.preventDefault();  
                searchB();           
            });
        </script> 

        <script>
            const hamburger = document.getElementById("hamburger");
            const navMenu = document.querySelector(".navbar2 ul");

            hamburger.addEventListener("click", () => {
                if(navMenu.style.display === "flex" || navMenu.style.display === "block") {
                    navMenu.style.display = "none";
                } else {
                    navMenu.style.display = "flex";
                    navMenu.style.flexDirection = "column";
                }
            });
        </script>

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


    

    <section>
        <div class="sec-img">
            <img src="feedback pic.jpg" width="100%" height="620px" alt="Feedback Banner">
            <div class="about-overlay"><p>Your Voice Helps Us Heal Better</p></div>
        </div>
    </section>

    <div class="feedback-show">
        <h1 class="section-title">Hospital & Service Reviews</h1>
        <div class="review-grid">
            <?php foreach ($all_feedbacks as $f): if (!$f['doctor_id']): ?>
                <div class="review-card">
                    <div class="review-header">
                        <img src="<?= $f['profile_pic'] ?? 'user.jpg' ?>" class="review-avatar">
                        <div>
                            <div class="review-name"><?= htmlspecialchars($f['fullname']) ?></div>
                            <div class="review-stars"><?= str_repeat('★', $f['hospital_rating']) ?></div>
                        </div>
                    </div>
                    <p class="review-text"><?= nl2br(htmlspecialchars($f['comment'])) ?></p>
                </div>
            <?php endif; endforeach; ?>
        </div>

        <h1 class="section-title">Doctor Reviews</h1>
        <div class="review-grid">
            <?php foreach ($all_feedbacks as $f): if ($f['doctor_id']): ?>
                <div class="review-card">
                    <div class="review-header">
                        <img src="<?= $f['profile_pic'] ?? 'user.jpg' ?>" class="review-avatar">
                        <div>
                            <div class="review-name"><?= htmlspecialchars($f['fullname']) ?></div>
                            <div class="review-stars"><?= str_repeat('★', $f['hospital_rating']) ?></div>
                            <div class="doctor-tag">Dr. <?= htmlspecialchars($f['doc_name']) ?> — <?= htmlspecialchars($f['specialization']) ?></div>
                        </div>
                    </div>
                    <p class="review-text"><?= nl2br(htmlspecialchars($f['comment'])) ?></p>
                </div>
            <?php endif; endforeach; ?>
        </div>
    </div>

<button id="openFeedbackBtn" class="open-btn"><span>Create Feedback</span></button>

    <!-- Modal -->
    <div id="feedbackModal" class="modal-bg">
        <div class="modal-box">
            <span id="closeFeedbackBtn" class="close-btn">×</span>
            <h2 style="text-align:center;color:#0076ba;">Submit Your Feedback</h2>
            <form id="feedbackForm">
                <label>Rating Type</label>
                <select id="ratingType" class="input" required>
                    <option value="">-- Choose --</option>
                    <option value="hospital">Hospital & Service</option>
                    <option value="doctor">Specific Doctor</option>
                </select>

                <div id="doctorSection" style="display:none;">
                    <label>Specialization</label>
                    <select id="specialization" class="input" onchange="loadDoctors()">
                        <option value="">-- Select --</option>
                        <?php foreach (array_keys($doctors_by_spec) as $spec): ?>
                            <option><?= htmlspecialchars($spec) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label>Doctor</label>
                    <select id="doctorList" class="input">
                        <option value="">-- Select Doctor --</option>
                    </select>
                </div>

                <label>Your Rating</label>
                <select id="ratingSelect" class="input" required>
                    <option value="5">★★★★★ Excellent</option>
                    <option value="4">★★★★ Good</option>
                    <option value="3">★★★ Average</option>
                    <option value="2">★★ Poor</option>
                    <option value="1">★ Very Poor</option>
                </select>

                <label>Your Feedback</label>
                <textarea id="feedbackText" class="input" rows="5" placeholder="Share your experience..." required></textarea>

                <button type="submit" class="submit-btn"><span>Submit Feedback</span></button>
            </form>
        </div>
    </div>

<script>
// Wait for page to load
document.addEventListener('DOMContentLoaded', function () {
    const doctorsBySpec = <?= json_encode($doctors_by_spec) ?>;

    // Open modal
    document.getElementById('openFeedbackBtn').addEventListener('click', () => {
        document.getElementById('feedbackModal').style.display = 'flex';
    });

    // Close modal
    document.getElementById('closeFeedbackBtn').addEventListener('click', () => {
        document.getElementById('feedbackModal').style.display = 'none';
    });

    // Close when clicking outside
    window.addEventListener('click', (e) => {
        if (e.target === document.getElementById('feedbackModal')) {
            document.getElementById('feedbackModal').style.display = 'none';
        }
    });

    // Show/hide doctor fields
    document.getElementById('ratingType').addEventListener('change', function () {
        const doctorSection = document.getElementById('doctorSection');
        doctorSection.style.display = this.value === 'doctor' ? 'block' : 'none';
        if (this.value !== 'doctor') {
            document.getElementById('specialization').value = '';
            document.getElementById('doctorList').innerHTML = '<option value="">-- Select Doctor --</option>';
        }
    });

    // Load doctors by specialization
    window.loadDoctors = function () {
        const spec = document.getElementById('specialization').value;
        const list = document.getElementById('doctorList');
        list.innerHTML = '<option value="">-- Select Doctor --</option>';
        if (doctorsBySpec[spec]) {
            doctorsBySpec[spec].forEach(d => {
                list.add(new Option(d.doc_name, d.id));
            });
        }
    };

    // Submit feedback
    document.getElementById('feedbackForm').addEventListener('submit', function (e) {
        e.preventDefault();

        const type = document.getElementById('ratingType').value;
        const doctorId = type === 'doctor' ? document.getElementById('doctorList').value : null;
        const rating = document.getElementById('ratingSelect').value;
        const comment = document.getElementById('feedbackText').value.trim();

        if (!type || !rating || !comment || (type === 'doctor' && !doctorId)) {
            alert('Please fill all required fields');
            return;
        }

        const fd = new FormData();
        fd.append('doctor_id', doctorId);
        fd.append('hospital_rating', rating);
        fd.append('comment', comment);

        fetch('submit_feedback.php', {
            method: 'POST',
            body: fd
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Server returned ' + response.status);
            }
            return response.text(); // Get as text first
        })
        .then(text => {
            try {
                const data = JSON.parse(text);
                if (data.success) {
                    alert(data.message);
                    document.getElementById('feedbackModal').style.display = 'none';
                    document.getElementById('feedbackForm').reset();
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (e) {
                console.error('Response was not JSON:', text);
                alert('Server error. Please try again.');
            }
        })
        .catch(err => {
            console.error('Fetch error:', err);
            alert('Connection failed. Please check your internet connection and try again.');
        });
    });
});
</script>
</body>
</html>