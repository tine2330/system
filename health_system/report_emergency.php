<?php
session_start();
include('db_connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

// 1. DATABASE LOGIC: Only runs when the RED "Submit" button is clicked
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $reporter_id    = $_SESSION['user_id'];
        $emergency_type = $_POST['emergency_type'] ?? 'Other';
        $location       = $_POST['location'] ?? 'Unknown';
        $description    = $_POST['description'] ?? '';
        $report_for     = $_POST['report_for'] ?? 'self';
        $victim_name    = ($report_for === 'self') ? 'Self' : ($_POST['victim_name'] ?? 'Unknown');
        $latitude       = !empty($_POST['lat']) ? $_POST['lat'] : NULL;
        $longitude      = !empty($_POST['lng']) ? $_POST['lng'] : NULL;

        $image_path = NULL;
        if (isset($_FILES['emergency_image']) && $_FILES['emergency_image']['error'] == 0) {
            $target_dir = "uploads/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $image_path = $target_dir . time() . "_" . basename($_FILES["emergency_image"]["name"]);
            move_uploaded_file($_FILES["emergency_image"]["tmp_name"], $image_path);
        }

        $sql = "INSERT INTO emergency_reports 
                (reporter_id, emergency_type, location, description, status, image_path, latitude, longitude, report_for, victim_name) 
                VALUES (?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssssdds", 
            $reporter_id, $emergency_type, $location, $description, 
            $image_path, $latitude, $longitude, $report_for, $victim_name
        );

        if ($stmt->execute()) {
            // 2. REDIRECT: This refreshes the page and adds '?sent=1' to the URL
            header("Location: report_emergency.php?sent=1");
            exit();
        }
    } catch (Exception $e) {
        $error_msg = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Emergency | AC Health</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; background: #f0f2f5; margin: 0; padding: 15px; }
        .container { max-width: 500px; margin: auto; background: white; padding: 25px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        .top-nav { display: flex; align-items: center; margin-bottom: 20px; }
        .back-link { text-decoration: none; color: #666; font-size: 14px; font-weight: 600; }
        h2 { color: #dc3545; margin: 0 0 20px 0; font-size: 22px; text-align: center; }
        label { display: block; margin-top: 15px; font-weight: 600; font-size: 13px; color: #4a5568; }
        input, select, textarea { width: 100%; padding: 12px; margin-top: 6px; border: 1px solid #e2e8f0; border-radius: 10px; box-sizing: border-box; font-family: inherit; font-size: 14px; background: #f8fafc; }
        .button-group { display: flex; gap: 12px; margin-top: 25px; }
        .btn-submit { flex: 2; background: #dc3545; color: white; border: none; padding: 15px; border-radius: 12px; font-weight: 700; font-size: 15px; cursor: pointer; }
        .btn-cancel { flex: 1; background: #edf2f7; color: #4a5568; border: none; padding: 15px; border-radius: 12px; font-weight: 600; font-size: 15px; cursor: pointer; text-align: center; text-decoration: none; }
        .geo-status { background: #fffaf0; color: #9c4221; padding: 10px; border-radius: 8px; margin-top: 15px; font-size: 12px; text-align: center; border: 1px solid #feebc8; }
        .victim-box { display: none; background: #f7fafc; padding: 15px; border-radius: 12px; margin-top: 10px; border: 1px dashed #cbd5e0; }
    </style>
</head>
<body>

<div class="container">
    <div class="top-nav">
        <a href="dashboard_user.php" class="back-link">← Back to Home</a>
    </div>

    <h2>🚨 Report Emergency</h2>

    <form action="report_emergency.php" method="POST" enctype="multipart/form-data">
        <label>Who is the victim?</label>
        <select name="report_for" id="report_for" onchange="toggleVictim()" required>
            <option value="self">I am the victim</option>
            <option value="others">Reporting for someone else</option>
        </select>

        <div id="victim_input" class="victim-box">
            <label>Victim's Full Name:</label>
            <input type="text" name="victim_name" placeholder="John Doe / Unknown">
        </div>

        <label>Incident Type:</label>
        <select name="emergency_type" required>
            <option value="">-- Choose Type --</option>
            <option value="Medical">Medical / Fainting</option>
            <option value="Injury">Physical Injury</option>
            <option value="Breathing">Difficulty Breathing</option>
            <option value="Other">Other</option>
        </select>

        <label>Location:</label>
        <input type="text" name="location" placeholder="e.g. Canteen, 2nd Flr" required>

        <label>Description (Optional):</label>
        <textarea name="description" rows="2" placeholder="Brief details..."></textarea>

        <label>Photo (Optional):</label>
        <input type="file" name="emergency_image" accept="image/*" capture="environment">

        <input type="hidden" name="lat" id="lat">
        <input type="hidden" name="lng" id="lng">
        <div id="geo_label" class="geo-status">📡 Fetching location...</div>

        <div class="button-group">
            <a href="dashboard_user.php" class="btn-cancel">Cancel</a>
            <button type="submit" class="btn-submit">Submit Report</button>
        </div>
    </form>
</div>

<script>
function toggleVictim() {
    const box = document.getElementById('victim_input');
    box.style.display = (document.getElementById('report_for').value === 'others') ? 'block' : 'none';
}

window.onload = function() {
    // 3. GPS logic runs immediately
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition((p) => {
            document.getElementById('lat').value = p.coords.latitude;
            document.getElementById('lng').value = p.coords.longitude;
            document.getElementById('geo_label').innerHTML = "✅ Location Attached";
            document.getElementById('geo_label').style.background = "#f0fff4";
        });
    }

    // 4. POP-UP TRIGGER: Only runs if URL has "?sent=1"
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('sent')) {
        Swal.fire({
            title: 'Report Submitted!',
            text: 'The clinic has received your alert. Please stay calm while we acknowledge your report.',
            icon: 'success',
            confirmButtonText: 'Understood',
            confirmButtonColor: '#333dff'
        }).then(() => {
            window.location.href = 'dashboard_user.php'; 
        });
    }

    <?php if (isset($error_msg)): ?>
    Swal.fire({ title: 'Error', text: '<?php echo addslashes($error_msg); ?>', icon: 'error' });
    <?php endif; ?>
};
</script>
</body>
</html>