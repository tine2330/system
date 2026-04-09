<?php
session_start();
include('db_connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Asian College</title>
    <link rel="stylesheet" href="user_dashboard.css">
    <style>
        .profile-wrapper {
            max-width: 800px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .settings-card {
            background: white;
            border-radius: 30px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            border: 1px solid #f0f0f0;
            display: flex;
            align-items: flex-start;
            gap: 25px;
            transition: transform 0.2s ease;
        }

        .settings-card:hover {
            transform: translateY(-5px);
        }

        .card-icon {
            font-size: 40px;
            background: #fff5f5;
            padding: 20px;
            border-radius: 20px;
        }

        .card-content {
            flex: 1;
        }

        .card-content h2 {
            margin: 0 0 10px 0;
            color: #333dff;
            font-size: 22px;
        }

        .card-content p {
            margin: 0 0 20px 0;
            color: #666;
            font-size: 15px;
            line-height: 1.5;
        }

        .btn-action {
            display: inline-block;
            padding: 12px 25px;
            background: #333dff;
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            transition: opacity 0.3s;
        }

        .btn-action.secondary {
            background: #333dff;
            color: #white;
        }

        .btn-action:hover {
            opacity: 0.9;
        }

        .back-nav {
            margin-bottom: 20px;
        }

        .back-nav a {
            text-decoration: none;
            color: #333dff;
            font-weight: 600;
            font-size: 14px;
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="brand">
            <img src="https://www.asiancollege.edu.ph/wp-content/uploads/2025/10/ac-seal-2023-scaled-e1760765681438-1024x1013.png" alt="AC Logo">
            <h2>Asian College <span style="font-weight:400; color:#666; text-transform:none;">Health Portal</span></h2>
        </div>
        <div class="nav-user">
            <span style="margin-right: 15px; color: #666;">My Account Settings</span>
            <a href="logout.php" class="logout-link">Logout</a>
        </div>
    </nav>

    <div class="profile-wrapper">
        
        <div class="back-nav">
            <a href="dashboard_user.php">← BACK TO HOME</a>
        </div>

        <div class="settings-card">
            <div class="card-icon">📋</div>
            <div class="card-content">
                <h2>Medical Profile</h2>
                <p>Ensure your medical information is up to date. This includes your blood type, allergies, and existing medical conditions to help the clinic assist you better during emergencies.</p>
                <a href="edit_medical_profile.php" class="btn-action">Update Medical Info</a>
            </div>
        </div>

        <div class="settings-card">
            <div class="card-icon">🕒</div>
            <div class="card-content">
                <h2>Incident History</h2>
                <p>Review all your previous emergency reports, clinic visits, and the status of ongoing medical requests.</p>
                <a href="reporting_history.php" class="btn-action secondary">View Records</a>
            </div>
        </div>

    </div>

</body>
</html>