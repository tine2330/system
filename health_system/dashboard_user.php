<?php
session_start();
include('db_connect.php');

// Redirect to login if not authenticated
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
    <title>Dashboard | Asian College Health Portal</title>
    <link rel="stylesheet" href="user_dashboard.css">
    <style>
        /* Ensuring the button looks the same even as an <a> tag */
        .btn-report {
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.2s, background-color 0.2s;
        }
        .btn-report:hover {
            transform: scale(1.02);
            background-color: #c82333; /* Darker red on hover */
        }
        .btn-report:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body>

    <header class="navbar">
        <div class="brand">
            <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ_roDBZw-ewwHimEpr_sgNovZLaF4FnkXZMA&s" alt="Logo">
            <h2>Asian College <span style="font-weight: normal; color: #666;">Health Portal</span></h2>
        </div>
        <div class="nav-user">
            <a href="user_profile.php" class="logout-link" style="color: #333dff; margin-right: 15px;">My Profile</a>
            <a href="logout.php" class="logout-link">Logout</a>
        </div>
    </header>

    <div id="statusToast" class="toast"></div>

    <div class="dashboard-wrapper">
        <div class="container">
            
            <div class="hero-emergency">
                <div class="icon-box">🚑</div>
                <h1>MEDICAL EMERGENCY</h1>
                <p>Click below to provide details and alert the School Clinic</p>

                <a href="report_emergency.php" id="reportBtn" class="btn-report">
                    <span id="btnText">PRESS TO REPORT NOW</span>
                </a>
            </div>

            <div style="margin-top: 30px;">
                <p style="color: #888;">Looking for your medical history or personal records?</p>
                <a href="user_profile.php" class="secondary-link" style="color: #333dff; font-weight: 600; text-decoration: none;">
                    Go to My Profile →
                </a>
            </div>
        </div>
    </div>

    <script>
        const statusToast = document.getElementById('statusToast');

        // Handle URL feedback (e.g., if redirected back with an error)
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('status')) {
            const status = urlParams.get('status');
            statusToast.style.display = "block";
            
            if (status === 'error') {
                statusToast.innerText = "⚠️ Something went wrong. Please try again.";
                statusToast.className = "toast error";
            } else if (status === 'cooldown') {
                statusToast.innerText = "⏳ Please wait a moment before reporting again.";
                statusToast.className = "toast info";
            }

            // Hide toast after 5 seconds
            setTimeout(() => { 
                statusToast.style.opacity = "0";
                setTimeout(() => { statusToast.style.display = "none"; }, 500);
            }, 5000);
        }

        // Visual feedback when clicking the button
        document.getElementById('reportBtn').addEventListener('click', function() {
            const btnText = document.getElementById('btnText');
            btnText.innerText = "LOADING...";
        });
    </script>
</body>
</html>