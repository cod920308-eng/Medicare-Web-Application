<?php
// test_db_connection.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";

// Try to include dbconnect.php
echo "<p><strong>Step 1: Including dbconnect.php...</strong></p>";
if (file_exists('dbconnect.php')) {
    echo "✓ dbconnect.php file exists<br>";
    include('dbconnect.php');
} else {
    echo "✗ dbconnect.php file NOT FOUND<br>";
    exit;
}

// Check connection
echo "<p><strong>Step 2: Checking connection...</strong></p>";
if ($conn->connect_error) {
    echo "✗ Connection failed: " . $conn->connect_error . "<br>";
    exit;
} else {
    echo "✓ Connected successfully<br>";
}

// Check database
echo "<p><strong>Step 3: Checking database...</strong></p>";
$result = $conn->query("SELECT DATABASE()");
if ($result) {
    $row = $result->fetch_row();
    echo "✓ Current database: " . $row[0] . "<br>";
} else {
    echo "✗ Query failed: " . $conn->error . "<br>";
}

// Check messages table exists
echo "<p><strong>Step 4: Checking 'messages' table...</strong></p>";
$result = $conn->query("SHOW TABLES LIKE 'messages'");
if ($result && $result->num_rows > 0) {
    echo "✓ Messages table exists<br>";
} else {
    echo "✗ Messages table NOT FOUND<br>";
    echo "Available tables:<br>";
    $tables = $conn->query("SHOW TABLES");
    while ($row = $tables->fetch_row()) {
        echo "  - " . $row[0] . "<br>";
    }
    exit;
}

// Check table structure
echo "<p><strong>Step 5: Checking table structure...</strong></p>";
$result = $conn->query("DESCRIBE messages");
if ($result) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "✗ DESCRIBE query failed: " . $conn->error . "<br>";
}

// Test prepared statement
echo "<p><strong>Step 6: Testing prepared statement...</strong></p>";
$sql = "INSERT INTO messages (from_user, to_user, body, timestamp) VALUES (?, ?, ?, NOW())";
$stmt = $conn->prepare($sql);

if ($stmt) {
    echo "✓ Statement prepared successfully<br>";
    
    // Test bind
    $from_user = 1;
    $to_user = 7;
    $body = "Test message";
    
    if ($stmt->bind_param("iis", $from_user, $to_user, $body)) {
        echo "✓ Parameters bound successfully<br>";
        
        // Test execute
        if ($stmt->execute()) {
            echo "✓ Test message inserted successfully (ID: " . $stmt->insert_id . ")<br>";
            echo "<span style='color: green;'><strong>✓ ALL TESTS PASSED - System is working!</strong></span>";
        } else {
            echo "✗ Execute failed: " . $stmt->error . "<br>";
        }
    } else {
        echo "✗ Bind failed: " . $stmt->error . "<br>";
    }
    $stmt->close();
} else {
    echo "✗ Prepare failed: " . $conn->error . "<br>";
}

$conn->close();
?>