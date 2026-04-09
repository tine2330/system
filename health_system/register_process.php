<?php
// Include the database connection you created in the previous step
include('db_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Collect and sanitize input
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $contact = mysqli_real_escape_string($conn, $_POST['contact_number']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    
    // 2. Hash the password for security
    $plain_password = $_POST['password'];
    $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

    // 3. Check if email already exists
    $checkEmail = "SELECT email FROM users WHERE email = '$email'";
    $result = $conn->query($checkEmail);

    if ($result->num_rows > 0) {
        echo "Error: This email is already registered.";
    } else {
        // 4. Insert into database
        $sql = "INSERT INTO users (full_name, email, password, role, contact_number) 
                VALUES ('$full_name', '$email', '$hashed_password', '$role', '$contact')";

        if ($conn->query($sql) === TRUE) {
            echo "Registration successful! <a href='login.html'>Click here to login</a>";
        } else {
            echo "Error: " . $sql . "<br>" . $conn->error;
        }
    }
    
    $conn->close();
}
?>