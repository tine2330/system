<?php
session_start();
include('db_connect.php');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'health_personnel' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.html");
    exit();
}

// Stats for Header
$pending_res = $conn->query("SELECT COUNT(*) as total FROM emergency_reports WHERE status = 'pending'");
$pending_count = $pending_res->fetch_assoc()['total'];

$resolved_today_res = $conn->query("SELECT COUNT(*) as total FROM emergency_reports WHERE status = 'resolved' AND DATE(reported_at) = CURDATE()");
$resolved_today = $resolved_today_res->fetch_assoc()['total'];

// Page Variable Definitions for Header
$page_title = "Command Center";
$page_subtitle = "Live Monitor • Real-time Emergency Response";
$current = 'dashboard';

// View Logic
$view_mode = $_GET['view'] ?? 'today_active';
if ($view_mode === 'all_ongoing') {
    $sql = "SELECT r.*, u.full_name FROM emergency_reports r JOIN users u ON r.reporter_id = u.user_id WHERE r.status = 'pending' ORDER BY r.reported_at DESC";
    $view_title = "Ongoing Alerts";
} elseif ($view_mode === 'cleared_today') {
    $sql = "SELECT r.*, u.full_name FROM emergency_reports r JOIN users u ON r.reporter_id = u.user_id WHERE r.status = 'resolved' AND DATE(r.reported_at) = CURDATE() ORDER BY r.reported_at DESC";
    $view_title = "Cleared Today";
} else {
    $sql = "SELECT r.*, u.full_name FROM emergency_reports r JOIN users u ON r.reporter_id = u.user_id WHERE r.status = 'pending' AND DATE(r.reported_at) = CURDATE() ORDER BY r.reported_at DESC";
    $view_title = "Today's Alerts";
}
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Monitoring Pro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-bg: #0f172a;
            --sidebar-width: 280px;
            --primary-blue: #6366f1;
            --bg-light: #f8fafc;
            --danger: #ef4444;
            --success: #10b981;
        }

        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-light);
            display: flex;
        }

        /* Sidebar Design */
        #sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            color: white;
            position: fixed;
            height: 100vh;
            display: flex;
            flex-direction: column;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 35px 25px;
            font-size: 1.4rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-links { list-style: none; padding: 0 15px; margin: 0; }
        .nav-links li { margin-bottom: 8px; }
        .nav-links a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 14px 20px;
            color: #94a3b8;
            text-decoration: none;
            border-radius: 12px;
            transition: 0.3s;
            font-weight: 600;
        }

        .nav-links li.active a { background: rgba(99, 102, 241, 0.15); color: #818cf8; }

        /* Content Wrapper */
        #main-wrapper {
            margin-left: var(--sidebar-width);
            padding: 40px;
            width: calc(100% - var(--sidebar-width));
            min-height: 100vh;
        }

        /* Stats Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 25px; margin-bottom: 40px; }
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 24px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            text-decoration: none;
            transition: 0.3s;
            border-bottom: 4px solid transparent;
        }
        .stat-card.ongoing { border-bottom-color: var(--danger); }
        .stat-card.cleared { border-bottom-color: var(--success); }
        .stat-card:hover { transform: translateY(-5px); }

        /* Table Design */
        .table-container {
            background: white;
            border-radius: 24px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.02);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        table { width: 100%; border-collapse: collapse; }
        th { background: #f8fafc; padding: 20px; text-align: left; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; }
        td { padding: 20px; border-bottom: 1px solid #f1f5f9; font-weight: 600; font-size: 0.9rem; }

        .status-pill { padding: 6px 14px; border-radius: 100px; font-size: 0.75rem; font-weight: 800; }
        .status-pill.pending { background: #fef2f2; color: #ef4444; }

        /* Emergency Overlay Animation */
        @keyframes police-flash {
            0% { background: rgba(255, 0, 0, 0.9); }
            50% { background: rgba(0, 0, 255, 0.9); }
            100% { background: rgba(255, 0, 0, 0.9); }
        }

        #emergencyOverlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 9999;
            animation: police-flash 0.2s linear infinite;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
        }
    </style>
</head>
<body>

<div id="emergencyOverlay">
    <div style="background: rgba(0,0,0,0.7); padding: 50px; border-radius: 30px; border: 5px solid white; backdrop-filter: blur(10px);">
        <i class="fas fa-exclamation-triangle" style="font-size: 5rem; margin-bottom: 20px;"></i>
        <h1 style="font-size: 3rem; font-weight: 900; margin: 0;">NEW EMERGENCY</h1>
        <p style="font-size: 1.2rem; margin: 20px 0;">Personnel Attention Required Immediately!</p>
        <button onclick="stopSiren()" style="background: white; color: #d00; padding: 15px 40px; border: none; border-radius: 50px; font-size: 1.5rem; font-weight: 800; cursor: pointer;">ACKNOWLEDGE</button>
    </div>
</div>

<audio id="alertSound" loop preload="auto">
    <source src="siren.mp3" type="audio/mpeg">
</audio>

<aside id="sidebar">
    <div class="sidebar-header">
        <i class="fas fa-plus-square" style="color: var(--danger);"></i>
        <span>CLINIC STAFF</span>
    </div>
    <ul class="nav-links">
        <li class="<?php echo ($current == 'dashboard') ? 'active' : ''; ?>">
            <a href="health_personnel.php"><i class="fas fa-columns"></i> Dashboard</a>
        </li>
        <li class="<?php echo ($current == 'records') ? 'active' : ''; ?>">
            <a href="health_records.php"><i class="fas fa-user-medical"></i> Health Records</a>
        </li>
        <li class="<?php echo ($current == 'archive') ? 'active' : ''; ?>">
            <a href="emergency_history.php"><i class="fas fa-history"></i> Archive</a>
        </li>
        <li style="margin-top: auto; padding-bottom: 30px;">
            <a href="logout.php" style="color: #f87171;"><i class="fas fa-power-off"></i> Logout</a>
        </li>
    </ul>
</aside>

<main id="main-wrapper">
    <header style="display:flex; justify-content: space-between; align-items:flex-end; margin-bottom:40px;">
        <div>
            <h1 style="margin:0; font-size: 2.2rem; font-weight: 800; color: #1e293b;"><?php echo $page_title; ?></h1>
            <p style="color:#64748b; margin-top: 5px; font-weight: 500;"><?php echo $page_subtitle; ?></p>
        </div>
        <div style="background: white; padding: 10px 20px; border-radius: 12px; font-weight: 700; color: var(--primary-blue); box-shadow: 0 4px 6px rgba(0,0,0,0.02);">
            <i class="far fa-calendar-alt"></i> <?php echo date('F d, Y'); ?>
        </div>
    </header>

    <section class="stats-grid">
        <a href="?view=all_ongoing" class="stat-card ongoing">
            <div>
                <p style="color:#64748b; font-size: 0.75rem; font-weight: 800; margin:0; letter-spacing: 0.5px;">ONGOING TOTAL</p>
                <h2 style="font-size: 3.5rem; margin:10px 0; color: var(--danger);"><?php echo $pending_count; ?></h2>
            </div>
            <i class="fas fa-headset fa-3x" style="opacity:0.1; color: var(--danger)"></i>
        </a>
        <a href="?view=cleared_today" class="stat-card cleared">
            <div>
                <p style="color:#64748b; font-size: 0.75rem; font-weight: 800; margin:0; letter-spacing: 0.5px;">CLEARED TODAY</p>
                <h2 style="font-size: 3.5rem; margin:10px 0; color: var(--success);"><?php echo $resolved_today; ?></h2>
            </div>
            <i class="fas fa-check-circle fa-3x" style="opacity:0.1; color: var(--success)"></i>
        </a>
    </section>

    <div class="table-container">
        <div style="padding: 25px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
            <span style="font-weight: 800; font-size: 1.1rem; color: #1e293b;"><?php echo $view_title; ?></span>
            <?php if($view_mode !== 'today_active'): ?>
                <a href="health_personnel.php" style="text-decoration: none; background: #eff6ff; color: #6366f1; padding: 8px 16px; border-radius: 10px; font-size: 0.85rem; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-arrow-left"></i> Back to Live Reports
                </a>
            <?php endif; ?>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Time & Date</th>
                    <th>Reporter</th>
                    <th>Type</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo date('h:i A', strtotime($row['reported_at'])); ?><br><small style="color:#94a3b8"><?php echo date('M d', strtotime($row['reported_at'])); ?></small></td>
                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td style="color: var(--danger)"><?php echo strtoupper($row['emergency_type']); ?></td>
                    <td><i class="fas fa-location-dot" style="color:var(--primary-blue)"></i> <?php echo htmlspecialchars($row['location']); ?></td>
                    <td><span class="status-pill pending">PENDING</span></td>
                    <td>
                        <form action="update_status.php" method="POST">
                            <input type="hidden" name="report_id" value="<?php echo $row['report_id']; ?>">
                            <select name="new_status" onchange="this.form.submit()" style="padding:8px; border-radius:10px; border: 1px solid #e2e8f0; font-weight: 600; cursor: pointer;">
                                <option value="">Actions</option>
                                <option value="resolved">Mark Resolved</option>
                            </select>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</main>

<script>
    // System Scripts
    let lastKnown = <?php echo $pending_count; ?>;
    const alertSound = document.getElementById('alertSound');

    function checkReports() {
        fetch('check_new_reports.php').then(r => r.text()).then(count => {
            if (parseInt(count) > lastKnown) {
                alertSound.play();
                document.getElementById('emergencyOverlay').style.display = 'flex';
                if (Notification.permission === "granted") {
                    new Notification("🚨 CRITICAL EMERGENCY", {
                        body: "A new medical report requires immediate attention!",
                        vibrate: [200, 100, 200]
                    });
                }
            }
            lastKnown = parseInt(count);
        });
    }

    function stopSiren() {
        alertSound.pause();
        document.getElementById('emergencyOverlay').style.display = 'none';
        location.reload();
    }

    setInterval(checkReports, 5000);

    if ("Notification" in window) { Notification.requestPermission(); }
</script>
</body>
</html>