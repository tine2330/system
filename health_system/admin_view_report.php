<?php
session_start();
include('db_connect.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit();
}

$report_id = $_GET['id'] ?? null;

if (!$report_id) {
    die("Error: No report ID provided.");
}

// Fetch report details + reporter name
$sql = "SELECT r.*, u.full_name as reporter_name, u.contact_number 
        FROM emergency_reports r 
        JOIN users u ON r.reporter_id = u.user_id 
        WHERE r.report_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();
$report = $result->fetch_assoc();

if (!$report) {
    die("Error: Report not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Incident Detail | AC Admin</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; background: #f0f2f5; margin: 0; padding: 40px; }
        .container { max-width: 900px; margin: auto; background: white; border-radius: 25px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        
        /* Header Section */
        .report-header { background: #1a1c23; color: white; padding: 30px; display: flex; justify-content: space-between; align-items: center; }
        .btn-back { color: white; text-decoration: none; font-size: 14px; opacity: 0.8; }
        .status-badge { padding: 8px 20px; border-radius: 30px; font-weight: 700; text-transform: uppercase; font-size: 12px; }
        .status-pending { background: #dc3545; color: white; }
        .status-resolved { background: #28a745; color: white; }

        .main-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 30px; padding: 40px; }
        
        /* Left Column: Data */
        .info-label { font-size: 11px; color: #718096; text-transform: uppercase; letter-spacing: 1px; font-weight: 700; margin-bottom: 5px; }
        .info-value { font-size: 16px; color: #2d3748; margin-bottom: 25px; font-weight: 500; }
        .emergency-title { color: #dc3545; font-size: 24px; font-weight: 700; margin-bottom: 20px; }

        /* Right Column: Media */
        .photo-container { background: #f8f9fa; border-radius: 15px; border: 2px dashed #cbd5e0; min-height: 300px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .report-photo { width: 100%; height: auto; display: block; border-radius: 10px; }
        
        .map-box { margin-top: 20px; background: #edf2f7; padding: 15px; border-radius: 15px; font-size: 13px; color: #4a5568; }
        .btn-map { display: inline-block; margin-top: 10px; color: #333dff; text-decoration: none; font-weight: 600; }

        .description-box { grid-column: span 2; background: #f7fafc; padding: 25px; border-radius: 15px; border-left: 5px solid #333dff; }
    </style>
</head>
<body>

<div class="container">
    <div class="report-header">
        <a href="admin_dashboard.php" class="btn-back">← Back to Dashboard</a>
        <div class="status-badge <?php echo ($report['status'] == 'pending') ? 'status-pending' : 'status-resolved'; ?>">
            Status: <?php echo $report['status']; ?>
        </div>
    </div>

    <div class="main-grid">
        <div class="details">
            <div class="emergency-title"><?php echo $report['emergency_type']; ?></div>
            
            <div class="info-label">Victim Name</div>
            <div class="info-value"><?php echo $report['victim_name']; ?></div>

            <div class="info-label">Reported By</div>
            <div class="info-value"><?php echo $report['reporter_name']; ?> (<?php echo $report['contact_number']; ?>)</div>

            <div class="info-label">Location</div>
            <div class="info-value">📍 <?php echo $report['location']; ?></div>

            <div class="info-label">Time of Incident</div>
            <div class="info-value"><?php echo date('M d, Y | h:i A', strtotime($report['reported_at'])); ?></div>
        </div>

        <div class="media">
            <div class="info-label">Evidence / Photo</div>
            <div class="photo-container">
                <?php if ($report['image_path']): ?>
                    <img src="<?php echo $report['image_path']; ?>" class="report-photo" alt="Incident Photo">
                <?php else: ?>
                    <div style="color: #a0aec0; text-align: center;">No photo attached</div>
                <?php endif; ?>
            </div>

            <?php if ($report['latitude'] != 0): ?>
                <div class="map-box">
                    <strong>GPS Coordinates Detected</strong><br>
                    Lat: <?php echo $report['latitude']; ?>, Lng: <?php echo $report['longitude']; ?><br>
                    <a href="https://www.google.com/maps?q=<?php echo $report['latitude']; ?>,<?php echo $report['longitude']; ?>" target="_blank" class="btn-map">View on Google Maps →</a>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($report['description'])): ?>
            <div class="description-box">
                <div class="info-label" style="margin-bottom: 10px;">Case Description / Notes</div>
                <div style="color: #4a5568; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($report['description'])); ?></div>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>