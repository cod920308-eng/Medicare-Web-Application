<?php
// bulk_insert_doctors.php
// Run this file ONCE to insert all doctors into database

include('dbconnect.php');

// Array of doctors to insert
$doctors = [
    [
        'email_phone' => 'dr.silva@hospital.lk',
        'password' => 'doctor123', // Will be hashed
        'doc_name' => 'Dr. Nimal Silva',
        'age' => 45,
        'gender' => 'Male',
        'contact' => '0771234567',
        'address' => 'Colombo 07',
        'specialization' => 'Cardiologist',
        'experience' => 20,
        'qualification' => 'MBBS, MD (Cardiology), FRCP',
        'fees' => 3500,
        'availability' => 'Monday to Friday from 09:00 to 17:00',
        'status' => 'Available',
        'profile_pic' => 'uploads/doctors/silva.jpg'
    ],
    [
        'email_phone' => 'dr.perera@hospital.lk',
        'password' => 'doctor123',
        'doc_name' => 'Dr. Saman Perera',
        'age' => 38,
        'gender' => 'Male',
        'contact' => '0772345678',
        'address' => 'Kandy',
        'specialization' => 'Neurologist',
        'experience' => 15,
        'qualification' => 'MBBS, MD (Neurology)',
        'fees' => 3000,
        'availability' => 'Monday to Thursday from 10:00 to 16:00',
        'status' => 'Available',
        'profile_pic' => 'uploads/doctors/perera.jpg'
    ],
    [
        'email_phone' => 'dr.fernando@hospital.lk',
        'password' => 'doctor123',
        'doc_name' => 'Dr. Malini Fernando',
        'age' => 42,
        'gender' => 'Female',
        'contact' => '0773456789',
        'address' => 'Galle',
        'specialization' => 'Pediatrician',
        'experience' => 18,
        'qualification' => 'MBBS, DCH, MD (Pediatrics)',
        'fees' => 2800,
        'availability' => 'Monday to Saturday from 08:00 to 14:00',
        'status' => 'Available',
        'profile_pic' => 'uploads/doctors/fernando.jpg'
    ],
    [
        'email_phone' => 'dr.jayawardena@hospital.lk',
        'password' => 'doctor123',
        'doc_name' => 'Dr. Ravi Jayawardena',
        'age' => 50,
        'gender' => 'Male',
        'contact' => '0774567890',
        'address' => 'Negombo',
        'specialization' => 'Orthopedic Surgeon',
        'experience' => 25,
        'qualification' => 'MBBS, MS (Orthopedics), FRCS',
        'fees' => 4000,
        'availability' => 'Tuesday to Friday from 14:00 to 18:00',
        'status' => 'Available',
        'profile_pic' => 'uploads/doctors/jayawardena.jpg'
    ],
    [
        'email_phone' => 'dr.wickramasinghe@hospital.lk',
        'password' => 'doctor123',
        'doc_name' => 'Dr. Chamari Wickramasinghe',
        'age' => 35,
        'gender' => 'Female',
        'contact' => '0775678901',
        'address' => 'Kurunegala',
        'specialization' => 'Dermatologist',
        'experience' => 10,
        'qualification' => 'MBBS, MD (Dermatology)',
        'fees' => 2500,
        'availability' => 'Monday to Wednesday from 09:00 to 15:00',
        'status' => 'Available',
        'profile_pic' => 'uploads/doctors/wickramasinghe.jpg'
    ],
    [
        'email_phone' => 'dr.mendis@hospital.lk',
        'password' => 'doctor123',
        'doc_name' => 'Dr. Sunil Mendis',
        'age' => 48,
        'gender' => 'Male',
        'contact' => '0776789012',
        'address' => 'Matara',
        'specialization' => 'General Physician',
        'experience' => 22,
        'qualification' => 'MBBS, MRCP',
        'fees' => 2000,
        'availability' => 'Monday to Saturday from 08:00 to 12:00',
        'status' => 'Available',
        'profile_pic' => '' // Will use default user.jpeg
    ]
];

// Counter for success/failure
$success = 0;
$failed = 0;
$errors = [];

// Start transaction
$conn->begin_transaction();

try {
    foreach ($doctors as $doctor) {
        // Step 1: Insert into users table first
        $hashedPassword = password_hash($doctor['password'], PASSWORD_DEFAULT);
        $role = 'doctor';
        
        $userSql = "INSERT INTO users (email_phone, password, role) VALUES (?, ?, ?)";
        $userStmt = $conn->prepare($userSql);
        $userStmt->bind_param("sss", $doctor['email_phone'], $hashedPassword, $role);
        
        if ($userStmt->execute()) {
            // Get the newly created userId
            $userId = $conn->insert_id;
            
            // Step 2: Insert into doctors table with the userId
            $doctorSql = "INSERT INTO doctors (userId, doc_name, age, gender, contact, Address, 
                          specialization, experience, qualification, fees, availability, status, profile_pic) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $doctorStmt = $conn->prepare($doctorSql);
            $doctorStmt->bind_param("isissssisdss",
                $userId,
                $doctor['doc_name'],
                $doctor['age'],
                $doctor['gender'],
                $doctor['contact'],
                $doctor['address'],
                $doctor['specialization'],
                $doctor['experience'],
                $doctor['qualification'],
                $doctor['fees'],
                $doctor['availability'],
                $doctor['status'],
                $doctor['profile_pic']
            );
            
            if ($doctorStmt->execute()) {
                $success++;
                echo "✅ Successfully added: {$doctor['doc_name']} (User ID: {$userId})<br>";
            } else {
                $failed++;
                $errors[] = "Failed to insert doctor data for {$doctor['doc_name']}: " . $doctorStmt->error;
            }
            
            $doctorStmt->close();
        } else {
            $failed++;
            $errors[] = "Failed to create user account for {$doctor['doc_name']}: " . $userStmt->error;
        }
        
        $userStmt->close();
    }
    
    // Commit transaction if all successful
    if ($failed == 0) {
        $conn->commit();
        echo "<br><strong>🎉 All doctors inserted successfully!</strong><br>";
        echo "Total: {$success} doctors added.<br>";
    } else {
        $conn->rollback();
        echo "<br><strong>⚠️ Some insertions failed. Transaction rolled back.</strong><br>";
        echo "Successful: {$success}, Failed: {$failed}<br><br>";
        echo "<strong>Errors:</strong><br>";
        foreach ($errors as $error) {
            echo "❌ {$error}<br>";
        }
    }
    
} catch (Exception $e) {
    $conn->rollback();
    echo "<br><strong>❌ Error occurred: " . $e->getMessage() . "</strong><br>";
}

$conn->close();

echo "<br><br><strong>⚠️ IMPORTANT: Delete this file after running it once!</strong>";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Insert Doctors</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        .warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .success {
            color: #10b981;
        }
        .error {
            color: #ef4444;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏥 Bulk Insert Doctors</h1>
        <div class="warning">
            <strong>⚠️ WARNING:</strong> Run this script only once! 
            It will create user accounts and doctor profiles for all doctors in the array.
            <br><br>
            <strong>Delete this file immediately after successful insertion!</strong>
        </div>
        <hr>
        <h2>Insertion Results:</h2>
    </div>
</body>
</html>