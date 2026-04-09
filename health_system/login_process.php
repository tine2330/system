<?php
session_start();
include('db_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Sanitize input to prevent SQL Injection
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    // 2. Fetch user from database
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // 3. Verify the hashed password
        if (password_verify($password, $user['password'])) {
            
            // 4. Store user info in SESSION
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            // 5. ROLE-BASED REDIRECTION (The 3 Dashboards)
            if ($user['role'] == 'admin') {
                // School Administrator: History, Search, and Print (No Names)
                header("Location: admin_dashboard.php");
            } 
            elseif ($user['role'] == 'health_personnel') {
                // Health Staff: Real-time Siren, Maps, and Victim Names
                header("Location: health_personnel.php");
            } 
            else {
                // Campus Users (Student/Faculty): Emergency Reporting Form
                header("Location: dashboard_user.php");
            }
            exit(); // Ensure script stops after redirect
            
        } else {
            echo "<script>alert('Invalid Password'); window.location='login.html';</script>";
        }
    } else {
        echo "<script>alert('No account found with that email'); window.location='login.html';</script>";
    }
}
?>