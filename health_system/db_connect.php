<?php
$servername = "localhost";
$username = "root";
$password = ""; // Must be empty for default XAMPP
$dbname = "health_emergency_db"; // Ensure this matches your phpMyAdmin exactly

// Line 8 - The connection attempt
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>