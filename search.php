<?php
session_start();
require_once 'dbconnect.php';

// Get search query
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if (!empty($search)) {
    $searchLower = strtolower($search);
    
    // Static About Us keywords
    $aboutKeywords = ['about', 'about us', 'medicare plus', 'medicareplus', 'hospital', 'who are you', 
                      'what is medicare', 'history', 'mission', 'vision', 'since 1998', '1998', 
                      'colombo branch', 'kandy branch', 'team', 'dedicated team', 'choose us', 
                      'why choose', 'location', 'branch', 'main branch', 'empowering health'];
    
    // Static Appointment keywords
    $appointmentKeywords = ['appointment', 'appointments', 'book', 'booking', 'schedule', 'visit', 
                           'channeling', 'consultation time', 'book doctor', 'reserve', 
                           'book appointment', 'appointment system'];
    
    // Static Doctor keywords
    $doctorKeywords = ['doctor', 'doctors', 'consultant', 'consultants', 'specialist', 'specialists', 
                      'physician', 'surgeon', 'cardiologist', 'neurologist', 'pediatrician', 
                      'gynecologist', 'dermatologist', 'orthopedic'];
    
    // Static Diseases/Reports keywords
    $diseaseKeywords = ['disease', 'diseases', 'illness', 'sickness', 'cure', 'cures', 'symptom', 
                       'symptoms', 'treatment', 'diagnosis', 'condition', 'fever', 'diabetes', 
                       'cancer', 'heart', 'covid', 'flu', 'cold', 'pain', 'medical report'];
    
    // Check static About keywords first
    foreach ($aboutKeywords as $keyword) {
        if (stripos($searchLower, $keyword) !== false) {
            header("Location: about.php");
            exit();
        }
    }
    
    // Check static Appointment keywords
    foreach ($appointmentKeywords as $keyword) {
        if (stripos($searchLower, $keyword) !== false) {
            header("Location: appointment.php");
            exit();
        }
    }
    
    // Check static Doctor keywords
    foreach ($doctorKeywords as $keyword) {
        if (stripos($searchLower, $keyword) !== false) {
            header("Location: doctor.php");
            exit();
        }
    }
    
    // Check static Disease keywords
    foreach ($diseaseKeywords as $keyword) {
        if (stripos($searchLower, $keyword) !== false) {
            header("Location: reports.php");
            exit();
        }
    }
    
    // Fetch and check Services from database
    $searchPattern = "%$search%";
    
    // Check if services table exists
    $tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'services'");
    if (mysqli_num_rows($tableCheck) > 0) {
        // Get column names
        $columnCheck = mysqli_query($conn, "SHOW COLUMNS FROM services");
        $columns = [];
        while ($col = mysqli_fetch_assoc($columnCheck)) {
            $columns[] = $col['Field'];
        }
        
        // Determine column names
        $nameColumn = in_array('service_name', $columns) ? 'service_name' : 
                     (in_array('name', $columns) ? 'name' : 'service_name');
        
        $categoryColumn = in_array('category', $columns) ? 'category' : 
                         (in_array('service_category', $columns) ? 'service_category' : 'category');
        
        $descriptionColumn = in_array('description', $columns) ? 'description' : 
                            (in_array('details', $columns) ? 'details' : null);
        
        // Build query
        $serviceQuery = "SELECT $nameColumn as name, $categoryColumn as category";
        if ($descriptionColumn) {
            $serviceQuery .= ", $descriptionColumn as description";
        }
        $serviceQuery .= " FROM services WHERE $nameColumn LIKE ?";
        
        // Add category search if column exists
        if (in_array($categoryColumn, $columns)) {
            $serviceQuery .= " OR $categoryColumn LIKE ?";
        }
        
        // Add description search if column exists
        if ($descriptionColumn && in_array($descriptionColumn, $columns)) {
            $serviceQuery .= " OR $descriptionColumn LIKE ?";
        }
        
        $serviceQuery .= " LIMIT 1";
        
        // Prepare statement based on available columns
        $stmt = mysqli_prepare($conn, $serviceQuery);
        
        if ($descriptionColumn && in_array($descriptionColumn, $columns) && in_array($categoryColumn, $columns)) {
            mysqli_stmt_bind_param($stmt, "sss", $searchPattern, $searchPattern, $searchPattern);
        } elseif (in_array($categoryColumn, $columns)) {
            mysqli_stmt_bind_param($stmt, "ss", $searchPattern, $searchPattern);
        } else {
            mysqli_stmt_bind_param($stmt, "s", $searchPattern);
        }
        
        mysqli_stmt_execute($stmt);
        $serviceResult = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($serviceResult) > 0) {
            // Found in services table - redirect to services page
            header("Location: services.php");
            exit();
        }
    }
    
    // If no match found anywhere, show "no results" message
    $noMatch = true;
}

// Fetch website settings
$settings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM website_settings WHERE id = 1"));
$site_name = $settings['website_name'] ?? 'Medicare Plus Health Care Provider';
$logo = !empty($settings['website_logo']) ? $settings['website_logo'] : 'Logo-removebg-preview (1).png';
$isLoggedIn = isset($_SESSION['username']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - <?php echo htmlspecialchars($site_name); ?></title>
    
    <link rel="stylesheet" href="upperPart.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" />
    <style>
        .search-container {
            max-width: 1200px;
            margin: 100px auto;
            padding: 0 20px;
            min-height: 60vh;
        }
        
        .no-results {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .no-results i {
            font-size: 80px;
            color: #0076ba;
            margin-bottom: 20px;
        }
        
        .no-results h2 {
            color: #333;
            margin-bottom: 15px;
            font-size: 28px;
        }
        
        .no-results p {
            color: #666;
            margin-bottom: 20px;
            font-size: 16px;
        }
        
        .search-query {
            background: #f0f8ff;
            padding: 10px 20px;
            border-radius: 5px;
            display: inline-block;
            margin: 10px 0;
            color: #0076ba;
            font-weight: 600;
        }
        
        .suggestions {
            margin-top: 30px;
            text-align: left;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .suggestions h3 {
            color: #0076ba;
            margin-bottom: 15px;
            font-size: 22px;
        }
        
        .suggestion-list {
            list-style: none;
            padding: 0;
        }
        
        .suggestion-list li {
            padding: 15px;
            margin: 10px 0;
            background: #f8f9fa;
            border-left: 4px solid #0076ba;
            border-radius: 4px;
            transition: all 0.3s ease;
            cursor: default;
        }
        
        .suggestion-list li:hover {
            background: #e3f2fd;
            transform: translateX(5px);
        }
        
        .suggestion-list li i {
            margin-right: 10px;
            color: #0076ba;
            width: 20px;
        }
        
        .suggestion-list strong {
            color: #0076ba;
            font-size: 16px;
        }
        
        .suggestion-examples {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
            display: block;
        }
        
        .back-button {
            display: inline-block;
            padding: 12px 30px;
            background: #0076ba;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 30px;
            transition: background 0.3s ease;
            font-weight: 600;
        }
        
        .back-button:hover {
            background: #005a8f;
        }
        
        .back-button i {
            margin-right: 8px;
        }
    </style>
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
            <div class="right-side">
                <form action="search.php" method="GET" id="searchForm">
                    <input type="text" placeholder="Search anything you want here..." 
                           id="search" name="search" value="<?php echo htmlspecialchars($search); ?>"/> 
                    <button type="submit" style="background: none; border: none; cursor: pointer;">
                        <i class="fa-solid fa-magnifying-glass" id="search-icon"></i>
                    </button>
                </form>
                <div class="upper-nav">
                    <a href="health.php">Health Blogs & Tips</a>
                    <a href="#">Feedbacks</a>
                    <a href="#">Instructions</a>
                </div>
                <?php if ($isLoggedIn): ?>
                    <a href="profile.php" style="text-decoration: none;">
                        <button class="login-btn" style="font-size: 16px;">
                            <span><i class="fa-regular fa-user"></i>Profile</span>
                        </button>
                    </a>
                <?php else: ?>
                    <a href="login.php" style="text-decoration: none;">
                        <button class="login-btn">
                            <span><i class="fa-regular fa-user"></i>Login</span>
                        </button>
                    </a>
                <?php endif; ?>
            </div>
        </nav>
        
        <nav class="navbar2">
            <ul>
                <li><a href="about.php">What is <span class="Medicare">Medicare</span> <span class="plus">Plus</span></a></li>
                <li><a href="services.php">Our Services</a></li>
                <li><a href="doctor.php">Doctor Details</a></li>
                <li><a href="appointment.php">Appointment Details</a></li>
                <li><a href="reports.php">Diseases and Cures</a></li>
            </ul>
        </nav>
    </header>

    <div class="search-container">
        <?php if (empty($search)): ?>
            <div class="no-results">
                <i class="fa-solid fa-search"></i>
                <h2>Please enter a search term</h2>
                <p>Use the search bar above to find what you're looking for.</p>
                <a href="Home.php" class="back-button">
                    <i class="fa-solid fa-arrow-left"></i> Go Back Home
                </a>
            </div>
        <?php elseif (isset($noMatch)): ?>
            <div class="no-results">
                <i class="fa-solid fa-search"></i>
                <h2>No results found</h2>
                <div class="search-query">"<?php echo htmlspecialchars($search); ?>"</div>
                <p>We couldn't find anything matching your search.</p>
                
                <div class="suggestions">
                    <h3><i class="fa-solid fa-lightbulb"></i> Try searching for:</h3>
                    <ul class="suggestion-list">
                        <li>
                            <i class="fa-solid fa-info-circle"></i> 
                            <strong>About Us</strong>
                            <span class="suggestion-examples">
                                Examples: about, medicare plus, history, mission, vision, colombo branch, kandy branch, team
                            </span>
                        </li>
                        <li>
                            <i class="fa-solid fa-hospital"></i> 
                            <strong>Services</strong>
                            <span class="suggestion-examples">
                                Examples: emergency care, radiology, pathology lab, cardiology, pediatrics, orthopedics, pharmacy, minor procedures
                            </span>
                        </li>
                        <li>
                            <i class="fa-solid fa-user-doctor"></i> 
                            <strong>Doctors</strong>
                            <span class="suggestion-examples">
                                Examples: doctor, consultant, specialist, physician, surgeon
                            </span>
                        </li>
                        <li>
                            <i class="fa-solid fa-calendar-check"></i> 
                            <strong>Appointments</strong>
                            <span class="suggestion-examples">
                                Examples: book appointment, schedule, booking, visit, channeling
                            </span>
                        </li>
                        <li>
                            <i class="fa-solid fa-notes-medical"></i> 
                            <strong>Diseases & Cures</strong>
                            <span class="suggestion-examples">
                                Examples: disease, symptoms, cure, treatment, illness, diagnosis
                            </span>
                        </li>
                    </ul>
                </div>
                
                <button>
                    <i class="fa-solid fa-arrow-left"></i> Back to Home
                </a>
        </button>
            </div>
        <?php endif; ?>
    </div>

    <br><br>
</body>
</html>