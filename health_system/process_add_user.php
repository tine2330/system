<?php
session_start();
include('db_connect.php');

// 1. SECURITY: Only allow 'admin' to create users
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Unauthorized access.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize inputs to prevent SQL Injection
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $email     = $conn->real_escape_string($_POST['email']);
    $password  = $_POST['password'];
    $role      = $conn->real_escape_string($_POST['role']);

    // Check if email already exists
    $checkEmail = $conn->query("SELECT email FROM users WHERE email = '$email'");
    if ($checkEmail->num_rows > 0) {
        header("Location: admin_dashboard.php?tab=accounts&msg=email_exists");
        exit();
    }

    // Hash the password (using BCRYPT)
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    // Insert into database
    $sql = "INSERT INTO users (full_name, email, password, role) 
            VALUES ('$full_name', '$email', '$hashed_password', '$role')";

    if ($conn->query($sql)) {
        // Success: Redirect back to the accounts tab
        header("Location: admin_dashboard.php?tab=accounts&msg=success");
    } else {
        // Error: Show the error (useful for debugging)
        echo "Error: " . $conn->error;
    }
} else {
    // If accessed directly without POST
    header("Location: admin_dashboard.php");
}
?>