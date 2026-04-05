<?php
// Database credentials
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'linkedin_clone'; // Make sure this DB exists

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}else{
    // echo "connection successful ✅";
}

date_default_timezone_set('Africa/Lagos');

// After creating $conn (the mysqli connection object)
if (isset($conn) && $conn instanceof mysqli) {
    $conn->query("SET time_zone = '+01:00'"); // Africa/Lagos is UTC+1
}
?>