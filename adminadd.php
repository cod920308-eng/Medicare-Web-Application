<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="login.css">
    <link rel="icon" href="favicon.png">
    <title>User Authentications | Medicare Plus Private Healthcare</title>
</head>

<body>

    <div class="container" id="container">
       
        <div class="form-container sign-up">
            <form name="myform" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <h1>Patient Registration</h1>
                
                <input type="text" placeholder="Fullname" name = "fname" required>
                <input type="date" placeholder="Date of birth" name = "dob" required>
                <input type="text" placeholder="Gender" name = "sex" required>
                <input type="text" placeholder="NIC no" name = "nic" required>
                <input type="text" placeholder="Username" name = "name" required>
                <input type="text" placeholder="Email or Phone number" name = "mailpho" required>
                <input type="password" placeholder="Password" name = "pass" id = "pass1" required>
                <input type="password" placeholder="Confirm Password" name = "cpass" id = "pass2" required>
                <label id = "match"></label><br>
                <input class="register-btn" type = "submit" name = "register" value = "Register" style = " background-color: #0076ba;
    color: white; font-weight: bold;">
            </form>
        </div>
        <div class="form-container sign-in" style = "margin-top: 0px;">
             <!-- <div class = "logo"><img src = "Logo-removebg-preview (1).png" width = "220px" height = "120px"></div> -->
            <form method="POST">
                <h1>User Logins</h1>
                  <input type="hidden" name="role" id="roleInput" value="patient">
                <div class="social-icons">
                   <label onclick="setRole('patient')">Patient</label>
                   <label onclick="setRole('doctor')">Doctor</label>
                   <label onclick="setRole('admin')">Admin</label>
                   <div class="role-indicator"></div>
                </div>
                
                <input type="text" placeholder="Username" name = "name">
                <input type="password" placeholder="Password" name = "pass">
                <label id = "matchL"></label><br>
                <input class="register-btn" type = "submit" name = "log" value = "Log In" style = " background-color: #0076ba; color: white; font-weight: bold;" onclick = "match()">
            </form>
            <script>
function setRole(role) {
    document.getElementById("roleInput").value = role;
}
</script>

        </div>
        <div class="toggle-container">
            <div class="toggle">
                <div class="toggle-panel toggle-left">
                    <h1>Medicare Plus Private Healthcare User Logins</h1>
                    <p>Login to Medicare Plus and access quality healthcare services with our experienced doctors</p>
                    <button class="hidden" id="login">Log In</button>
                </div>
                <div class="toggle-panel toggle-right">
                    <h1 id = "h1">Register your patient now</h1>
                    <p id = "doc">Register your patient today with Medicare Plus and experience quality healthcare from our team of experienced doctors</p>
                    <button class="hidden" id="register">Register</button>
                    <a href = "home.php">back</a>
                </div>
            </div>
        </div>
    </div>

    <script src="login.js"></script>






<?php 
session_start();
session_regenerate_id(true);
include('dbconnect.php');
error_reporting(E_ALL);

if (isset($_POST['register'])) {
    $usern = trim($_POST['name']);
    $mailp = trim($_POST['mailpho']);
    $pass1 = trim($_POST['pass']);
    $pass2 = trim($_POST['cpass']);
    $user_type = 'admin';

    $fulln = trim($_POST['fname']);
    $DOBn = trim($_POST['dob']);
    $gender = trim($_POST['sex']);
    $NIC = trim($_POST['nic']);
    


    if ($pass1 !== $pass2) {
        echo '<script>
            document.addEventListener("DOMContentLoaded", function() {
                let match = document.getElementById("match");
                match.innerHTML = "Password Doesn\'t Match*";
                match.style.color = "red";
                match.style.marginbottom = "0px";
                match.style.height = "10px";
            });
        </script>';
        exit(); // stop execution — do NOT insert into DB
    }


 

    // Hash the password before storing it in the database
    $hashed_pass = password_hash($pass1, PASSWORD_DEFAULT);

    // Prepare SQL query
// Insert into users
$stmt = $conn->prepare("INSERT INTO users (username, email_phone, password, role) 
                        VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $usern, $mailp, $hashed_pass, $user_type);

if ($stmt->execute()) {

    // get the auto incremented userId
    $userId = $conn->insert_id;

    // Insert into patients
    $stmt2 = $conn->prepare("INSERT INTO patients 
                            (userId, fullname, date_of_birth, gender, NIC) 
                            VALUES (?, ?, ?, ?, ?)");
    
    $stmt2->bind_param("issss", $userId, $fulln, $DOBn, $gender, $NIC);

    if ($stmt2->execute()) {
        echo '<script>alert("Registration Successful!");</script>';
    } else {
        echo "Error inserting into patients: " . $stmt2->error;
    }

} else {
    echo "Error inserting into users: " . $stmt->error;
}



    $stmt->close();
}



?>

<?php 

 

if (isset($_POST["log"])) {

    if (empty($_POST["name"]) || empty($_POST["pass"])) {
        echo "<p style='color:red;'>Please fill username and password.</p>";
    } else {

        $L_user = $_POST["name"];
        $L_pass = $_POST["pass"];
        $role   = $_POST["role"]; // patient / doctor / admin

        // SQL BASED ON SELECTED ROLE
        $sql = "SELECT * FROM users WHERE username=? AND role=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $L_user, $role);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        // CHECK USER + PASSWORD
        if ($row && password_verify($L_pass, $row['password'])) {

            // CREATE SESSION
            $_SESSION['userId'] = $row['userId'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];

            // REDIRECT BY ROLE
            if ($row['role'] === "admin") {
                echo '<script>
                    alert("Admin Login Successful!");
                    window.location.href = "admin.php";
                </script>';
                exit;
            }

            if ($row['role'] === "doctor") {
                echo '<script>
                    alert("Doctor Login Successful!");
                    window.location.href = "doc.php";
                </script>';
                exit;
            }

            // DEFAULT = PATIENT
            echo '<script>
                alert("Patient Login Successful!");
                window.location.href = "home.php";
            </script>';
            exit;

        } else {
            echo '<script>
                document.addEventListener("DOMContentLoaded", function() {
                    let Lmatch = document.getElementById("matchL");
                    Lmatch.innerHTML = "Wrong Username or Password*";
                    Lmatch.style.color = "red";
                });
            </script>';
            exit();
        }
    }
}




$conn->close();
?>




 <script>
document.addEventListener("DOMContentLoaded", function () {
    const form = document.forms["myform"];
    const pass1 = form["pass"];
    const pass2 = form["cpass"];
    const matchLabel = document.getElementById("match");

    form.addEventListener("submit", function (e) {
        matchLabel.innerHTML = ""; // clear previous message
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              
        if (pass1.value !== pass2.value) {
            e.preventDefault(); // stop form submit
            matchLabel.innerHTML = "Password Doesn't Match*";
            matchLabel.style.color = "red";
        }
     });
 });</script>


</body>
</html>