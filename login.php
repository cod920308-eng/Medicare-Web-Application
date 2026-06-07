<?php
session_start();
session_regenerate_id(true);
include('dbconnect.php');
error_reporting(E_ALL);


if (isset($_POST['check_username'])) {
    $username = trim($_POST['check_username']);
    
    $stmt = $conn->prepare("SELECT userId FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    header('Content-Type: application/json');
    echo json_encode(['exists' => $result->num_rows > 0]);
    $stmt->close();
    exit(); 
}
?>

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
                <input type="text" placeholder="Email or Phone" name="mailpho" required>

                <input type="text" placeholder="Username" name="name" id="reg_username" required>
                <span id="username_msg" style="font-size:14px; margin-top:5px; display:block;"></span>
                <input type="hidden" id="username_ok" value="0">
                <input type="password" placeholder="Password" name = "pass" id = "pass1" required>
                <input type="password" placeholder="Confirm Password" name = "cpass" id = "pass2" required>
                <label id = "match"></label><br>
                <input class="register-btn" type = "submit" name = "register" value = "Register" style = " background-color: #0076ba;
    color: white; font-weight: bold;">
            </form>
        </div>
        <div class="form-container sign-in" style = "margin-top: 0px;">
            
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
                   <a href = "home.php"> <button class="hidden" id="back">back</button> </a> 
                </div>
            </div>
        </div>
    </div>

    <script src="login.js"></script>






<?php 



function logLoginActivity($conn, $userId, $username, $role, $ip, $status = 'Success') {
    $role = ucfirst(strtolower($role));
    $action = ($status === 'Success') ? 'Login' : 'Login Failed';

    $stmt = $conn->prepare("INSERT INTO system_logs 
        (userId, username, role, action, ip_address, status) 
        VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $userId, $username, $role, $action, $ip, $status);
    $stmt->execute();
    $stmt->close();
}

if (isset($_POST['register'])) {
    $usern = trim($_POST['name']);
    
$check = $conn->prepare("SELECT userId FROM users WHERE username = ?");
$check->bind_param("s", $usern);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    echo '<script>
        document.getElementById("username_msg").innerHTML = "This username is already taken!";
        document.getElementById("username_msg").style.color = "red";
        alert("Username already exists!");
    </script>';
    
    exit();
}

    $mailp = trim($_POST['mailpho']);
    $pass1 = trim($_POST['pass']);
    $pass2 = trim($_POST['cpass']);
    $user_type = 'patient';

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
        exit(); 
    }


 

   
    $hashed_pass = password_hash($pass1, PASSWORD_DEFAULT);

   
$stmt = $conn->prepare("INSERT INTO users (username, email_phone, password, role) 
                        VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $usern, $mailp, $hashed_pass, $user_type);

if ($stmt->execute()) {

    
    $userId = $conn->insert_id;

    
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
        echo "<p style='color:red;text-align:center;'>Please fill username and password.</p>";
    } else {

        $L_user = trim($_POST["name"]);
        $L_pass = $_POST["pass"];
        $role   = strtolower($_POST["role"]);

        
        $sql = "SELECT * FROM users WHERE username = ? AND LOWER(role) = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $L_user, $role);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($L_pass, $user['password'])) {

            
            $_SESSION['userId']   = $user['userId'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

           
           
$ip = $_SERVER['REMOTE_ADDR'];
logLoginActivity($conn, $user['userId'], $user['username'], $user['role'], $ip, 'Success');

           
            if (strtolower($user['role']) === 'doctor') {

                
                $doc_sql = "SELECT id, doc_name FROM doctors WHERE userId = ?";
                $doc_stmt = $conn->prepare($doc_sql);
                $doc_stmt->bind_param("i", $user['userId']);
                $doc_stmt->execute();
                $doc_result = $doc_stmt->get_result();

                if ($doc_result->num_rows > 0) {
                    $doctor = $doc_result->fetch_assoc();

                   
                    $_SESSION['is_doctor']  = true;
                    $_SESSION['doctor_id']  = $doctor['id'];        
                    $_SESSION['doctor_name'] = $doctor['doc_name'];
                }

                $doc_stmt->close();

                echo '<script>
                    alert("Doctor Login Successful!");
                    window.location.href = "doctor profile.php";
                </script>';
                exit();
            }

            
            elseif (strtolower($user['role']) === 'admin') {
                echo '<script>
                    alert("Admin Login Successful!");
                    window.location.href = "admin.php";
                </script>';
                exit();
            }

else {
    $_SESSION['is_patient'] = true;

 
    $patient_sql = "SELECT patientId FROM patients WHERE userId = ?";
    $patient_stmt = $conn->prepare($patient_sql);
    $patient_stmt->bind_param("i", $user['userId']);
    $patient_stmt->execute();
    $patient_result = $patient_stmt->get_result();

    if ($patient_result->num_rows > 0) {
        $patient = $patient_result->fetch_assoc();
        $_SESSION['patient_id'] = $patient['patientId']; 
    }
    $patient_stmt->close();
   

    echo '<script>
        alert("Patient Login Successful!");
        window.location.href = "home.php";
    </script>';
    exit();
}

        } else {
            echo '<script>
                document.addEventListener("DOMContentLoaded", function() {
                    let Lmatch = document.getElementById("matchL");
                    Lmatch.innerHTML = "Wrong Username or Password!";
                    Lmatch.style.color = "red";
                });
            </script>';
        }
        $stmt->close();
    }
}
?>






<script>

document.addEventListener("DOMContentLoaded", function () {
    const usernameInput = document.getElementById("reg_username");
    const msgSpan       = document.getElementById("username_msg");
    const okFlag        = document.getElementById("username_ok");
    const registerBtn   = document.querySelector('input[name="register"]');
    const form          = document.forms["myform"];

    if (!usernameInput) return;

    let timer;

    usernameInput.addEventListener("input", function () {
        clearTimeout(timer);
        const username = this.value.trim();

        msgSpan.textContent = "";
        okFlag.value = "0";
        registerBtn.disabled = false;

        if (username.length < 3) {
            msgSpan.textContent = "Username too short";
            msgSpan.style.color = "red";
            registerBtn.disabled = true;
            return;
        }

        timer = setTimeout(() => {
            
            fetch("", {  
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "check_username=" + encodeURIComponent(username)
            })
            .then(r => r.json())
            .then(data => {
                if (data.exists) {
                    msgSpan.innerHTML = "This username is already taken!";
                    msgSpan.style.color = "red";
                    okFlag.value = "0";
                    registerBtn.disabled = true;
                    alert("Username already exists! Please choose another.");
                } else {
                    msgSpan.innerHTML = "Perfect Username !";
                    msgSpan.style.color = "green";
                    okFlag.value = "1";
                    registerBtn.disabled = false;
                }
            })
            .catch(() => {
                msgSpan.textContent = "Check failed";
            });
        }, 600);
    });

    
    form.addEventListener("submit", function(e) {
        if (okFlag.value !== "1") {
            e.preventDefault();
            alert("Please choose an available username first!");
        }
    });
});
</script>


</body>
</html>