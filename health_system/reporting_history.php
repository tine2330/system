<?php
session_start();
include('db_connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch reports using the correct column names from your database
$query = "SELECT * FROM emergency_reports WHERE reporter_id = ? ORDER BY reported_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporting History | Asian College Health</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');
        
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fc; margin: 0; padding: 0; }
        
        .navbar { background: white; padding: 15px 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; align-items: center; }
        .btn-back { text-decoration: none; color: #666; font-weight: 600; font-size: 18px; margin-right: 15px; }

        .history-container { max-width: 1000px; margin: 40px auto; padding: 0 20px; }

        .history-card { 
            background: white; padding: 40px; border-radius: 30px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.05); border-top: 10px solid #333dff; 
        }

        .history-header {
            border-left: 6px solid #f43333; padding-left: 20px;
            margin-bottom: 35px; display: flex;
            justify-content: space-between; align-items: center;
        }

        .history-header h1 { margin: 0; font-size: 26px; color: #1a1a1a; }

        .history-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .history-table th {
            text-align: left; padding: 15px; background: #f9faff;
            color: #333dff; font-size: 12px; text-transform: uppercase;
            letter-spacing: 1px; border-bottom: 2px solid #edf2f7;
        }

        .history-table td { padding: 20px 15px; border-bottom: 1px solid #f0f0f0; font-size: 14px; color: #444; }

        /* Status Badges */
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 11px; font-weight: 700; display: inline-block; }
        .status-pending { background: #fff5f5; color: #f43333; } 
        .status-resolved { background: #eef2ff; color: #333dff; } 
        .status-responded { background: #fff9e6; color: #d69e2e; } 

        .img-thumbnail { width: 45px; height: 45px; border-radius: 8px; object-fit: cover; border: 1px solid #eee; }
        .empty-state { padding: 60px; text-align: center; color: #a0aec0; }
        
        @media (max-width: 768px) {
            .history-table th:nth-child(1), .history-table td:nth-child(1) { display: none; } /* Hide photo on small mobile */
        }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="dashboard_user.php" class="btn-back">←</a>
    <h2 style="margin:0; font-size: 20px; color: #333;">Incident Records</h2>
</nav>

<div class="history-container">
    <div class="history-card">
        
        <div class="history-header">
            <div>
                <h1>Emergency Log</h1>
                <p style="color:#666; margin: 5px 0 0 0;">Review your reported medical cases and their current status.</p>
            </div>
            <div style="font-size: 40px;">🕒</div>
        </div>

        <?php if ($result->num_rows > 0): ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Date & Time</th>
                        <th>Emergency</th>
                        <th>Victim</th>
                        <th>Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <?php 
                            $status = strtolower($row['status']);
                            $status_class = 'status-pending';
                            if($status == 'resolved') $status_class = 'status-resolved';
                            if($status == 'responded' || $status == 'in progress') $status_class = 'status-responded';
                        ?>
                        <tr>
                            <td>
                                <?php if(!empty($row['image_path'])): ?>
                                    <img src="<?php echo $row['image_path']; ?>" class="img-thumbnail">
                                <?php else: ?>
                                    <div style="font-size:18px; color:#ccc;">📷</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo date('M d, Y', strtotime($row['reported_at'])); ?></strong><br>
                                <small style="color:#888;"><?php echo date('h:i A', strtotime($row['reported_at'])); ?></small>
                            </td>
                            <td>
                                <span style="font-weight:600;"><?php echo $row['emergency_type']; ?></span><br>
                                <small style="color:#666;">📍 <?php echo $row['location']; ?></small>
                            </td>
                            <td><?php echo $row['victim_name']; ?></td>
                            <td>
                                <span class="badge <?php echo $status_class; ?>">
                                    ● <?php echo strtoupper($row['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="view_report.php?id=<?php echo $row['report_id']; ?>" style="color:#333dff; text-decoration:none; font-weight:600; font-size:13px;">View →</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <div style="font-size: 50px; margin-bottom: 20px;">📂</div>
                <p>No incidents reported yet.</p>
                <a href="report_emergency.php" style="color:#333dff; text-decoration:none; font-weight:bold;">File a Report</a>
            </div>
        <?php endif; ?>

    </div>
</div>

</body>
</html>