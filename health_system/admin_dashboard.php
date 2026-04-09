<?php
session_start();
include('db_connect.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit();
}

// 1. ACCOUNT DELETION LOGIC
if (isset($_GET['delete_user'])) {
    $id = intval($_GET['delete_user']);
    if ($id !== $_SESSION['user_id']) {
        $conn->query("DELETE FROM users WHERE user_id = $id");
        header("Location: admin_dashboard.php?tab=accounts&msg=deleted");
        exit();
    }
}

$current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'monitor';

// SEARCH PARAMETERS (For the new Detailed Records tab)
$search_query = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$location_filter = isset($_GET['location_focus']) ? $conn->real_escape_string($_GET['location_focus']) : '';

// ANALYTICS DATA
$total_reports = $conn->query("SELECT COUNT(*) as count FROM emergency_reports")->fetch_assoc()['count'] ?: 1;
$location_data = $conn->query("SELECT location, COUNT(*) as count FROM emergency_reports GROUP BY location ORDER BY count DESC LIMIT 5");
$locations = []; $counts = [];
while($row = $location_data->fetch_assoc()){ $locations[] = $row['location']; $counts[] = $row['count']; }
$type_data = $conn->query("SELECT emergency_type, COUNT(*) as count FROM emergency_reports GROUP BY emergency_type ORDER BY count DESC LIMIT 3");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Command Center | AC Health</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --sidebar-bg: #0f172a; --sidebar-width: 280px; --primary-blue: #6366f1; --bg-light: #f8fafc; --danger: #ef4444; }
        body { margin: 0; font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-light); display: flex; color: #1e293b; }

        /* Sidebar Styling */
        #sidebar { width: var(--sidebar-width); background: var(--sidebar-bg); color: white; position: fixed; height: 100vh; display: flex; flex-direction: column; z-index: 1000; }
        .sidebar-header { padding: 35px 25px; font-size: 1.4rem; font-weight: 800; display: flex; align-items: center; gap: 12px; }
        .nav-links { list-style: none; padding: 20px 15px; margin: 0; }
        .nav-links li { margin-bottom: 8px; }
        .nav-links a { display: flex; align-items: center; gap: 15px; padding: 14px 20px; color: #94a3b8; text-decoration: none; border-radius: 12px; font-weight: 600; transition: 0.3s; }
        .nav-links li.active a { background: rgba(99, 102, 241, 0.15); color: #818cf8; }
        .nav-links a:hover { color: white; background: rgba(255,255,255,0.05); }

        #main-wrapper { margin-left: var(--sidebar-width); padding: 40px; width: calc(100% - var(--sidebar-width)); min-height: 100vh; box-sizing: border-box; }

        /* Search Bar Styling */
        .search-bar { background: white; padding: 25px; border-radius: 20px; border: 1px solid #e2e8f0; display: flex; gap: 15px; align-items: flex-end; margin-bottom: 30px; }
        .input-group { display: flex; flex-direction: column; gap: 8px; flex-grow: 1; }
        .input-group label { font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase; }
        .search-input { padding: 12px; border: 1px solid #e2e8f0; border-radius: 10px; font-family: inherit; font-weight: 600; }

        /* Layout Cards */
        .analytics-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; margin-bottom: 30px; }
        .chart-card { background: white; padding: 30px; border-radius: 24px; border: 1px solid #e2e8f0; }
        .insight-card { background: #1e293b; color: white; padding: 30px; border-radius: 24px; }
        .card { background: white; border-radius: 20px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; background: #f8fafc; padding: 20px; color: #64748b; font-size: 0.75rem; text-transform: uppercase; font-weight: 800; border-bottom: 1px solid #e2e8f0; }
        td { padding: 20px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; }

        .btn { padding: 12px 20px; border-radius: 10px; border: none; cursor: pointer; font-weight: 800; font-size: 0.85rem; transition: 0.3s; }
        .btn-primary { background: var(--primary-blue); color: white; }
    </style>
</head>
<body>

    <aside id="sidebar">
        <div class="sidebar-header"><i class="fas fa-shield-alt" style="color:var(--danger)"></i><span>AC ADMIN</span></div>
        <ul class="nav-links">
            <li class="<?= ($current_tab == 'monitor') ? 'active' : '' ?>"><a href="?tab=monitor"><i class="fas fa-chart-pie"></i> Monitoring</a></li>
            <li class="<?= ($current_tab == 'all_records') ? 'active' : '' ?>"><a href="?tab=all_records"><i class="fas fa-file-medical-alt"></i> Detailed Records</a></li>
            <li class="<?= ($current_tab == 'accounts') ? 'active' : '' ?>"><a href="?tab=accounts"><i class="fas fa-users-cog"></i> User Accounts</a></li>
            <li style="margin-top: auto; padding-bottom: 30px;"><a href="logout.php" style="color: #f87171;"><i class="fas fa-power-off"></i> Logout</a></li>
        </ul>
    </aside>

    <main id="main-wrapper">
        <?php if ($current_tab == 'monitor'): ?>
            <header style="margin-bottom:40px;">
                <h1 style="margin:0; font-size: 2.2rem; font-weight: 800;">Analytics Dashboard</h1>
                <p style="color:#64748b; font-weight: 500;">Click on a bar to see incidents from that location.</p>
            </header>

            <div class="analytics-grid">
                <div class="chart-card">
                    <h3 style="margin:0 0 20px 0; font-weight: 800;">Incident Hotspots</h3>
                    <canvas id="locationChart" height="150"></canvas>
                </div>
                <div class="insight-card">
                    <h3 style="margin:0 0 15px 0; font-weight: 800; color: #818cf8;">Prevalent Emergencies</h3>
                    <?php while($type = $type_data->fetch_assoc()): ?>
                    <div style="margin-top: 20px;">
                        <div style="display:flex; justify-content:space-between; font-weight: 800; font-size: 0.85rem; margin-bottom: 8px;">
                            <span><?= strtoupper($type['emergency_type']) ?></span>
                            <span><?= round(($type['count']/$total_reports)*100) ?>%</span>
                        </div>
                        <div style="width: 100%; background: #334155; height: 6px; border-radius: 10px;">
                            <div style="width: <?= ($type['count']/$total_reports)*100 ?>%; background: var(--primary-blue); height: 100%; border-radius: 10px;"></div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <?php if($location_filter): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                    <h2 style="font-weight: 800;">Results for: <?= htmlspecialchars($location_filter) ?></h2>
                    <a href="?tab=monitor" style="color: var(--primary-blue); font-weight: 800; text-decoration: none;">Clear Filter</a>
                </div>
                <div class="card">
                    <table>
                        <thead><tr><th>Time</th><th>Reporter</th><th>Emergency</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php
                            $drill = $conn->query("SELECT r.*, u.full_name FROM emergency_reports r JOIN users u ON r.reporter_id = u.user_id WHERE r.location = '$location_filter' ORDER BY reported_at DESC");
                            while($row = $drill->fetch_assoc()): ?>
                                <tr>
                                    <td><b><?= date('h:i A', strtotime($row['reported_at'])) ?></b></td>
                                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                                    <td style="color:var(--danger); font-weight:800;"><?= strtoupper($row['emergency_type']) ?></td>
                                    <td><?= $row['status'] == 'pending' ? '🔴 PENDING' : '🟢 RESOLVED' ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        <?php elseif ($current_tab == 'all_records'): ?>
            <header style="margin-bottom:40px;">
                <h1 style="margin:0; font-size: 2.2rem; font-weight: 800;">System Logs</h1>
                <p style="color:#64748b; font-weight: 500;">Search through all historical incident data.</p>
            </header>

            <form class="search-bar" method="GET">
                <input type="hidden" name="tab" value="all_records">
                <div class="input-group">
                    <label>Keyword Search</label>
                    <input type="text" name="search" class="search-input" placeholder="Name or Location..." value="<?= $search_query ?>">
                </div>
                <div class="input-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="search-input" value="<?= $start_date ?>">
                </div>
                <div class="input-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="search-input" value="<?= $end_date ?>">
                </div>
                <button type="submit" class="btn btn-primary" style="height: 48px;"><i class="fas fa-search"></i> Apply</button>
            </form>

            <div class="card">
                <table>
                    <thead><tr><th>Date & Time</th><th>Patient</th><th>Incident</th><th>Location</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php
                        $sql = "SELECT r.*, u.full_name FROM emergency_reports r JOIN users u ON r.reporter_id = u.user_id WHERE 1=1";
                        if($search_query) $sql .= " AND (u.full_name LIKE '%$search_query%' OR r.location LIKE '%$search_query%')";
                        if($start_date && $end_date) $sql .= " AND DATE(r.reported_at) BETWEEN '$start_date' AND '$end_date'";
                        $sql .= " ORDER BY reported_at DESC";
                        
                        $result = $conn->query($sql);
                        while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><b><?= date('M d, Y', strtotime($row['reported_at'])) ?></b><br><small><?= date('h:i A', strtotime($row['reported_at'])) ?></small></td>
                            <td><b><?= htmlspecialchars($row['full_name']) ?></b></td>
                            <td><span style="background:#fef2f2; color:var(--danger); padding:4px 8px; border-radius:6px; font-weight:800; font-size:0.75rem;"><?= strtoupper($row['emergency_type']) ?></span></td>
                            <td style="color:#64748b; font-weight:600;"><?= htmlspecialchars($row['location']) ?></td>
                            <td><?= $row['status'] == 'pending' ? '🔴' : '🟢' ?> <?= strtoupper($row['status']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($current_tab == 'accounts'): ?>
            <header style="display:flex; justify-content: space-between; align-items:center; margin-bottom:40px;">
                <h1 style="margin:0; font-size: 2.2rem; font-weight: 800;">User Management</h1>
                <button onclick="document.getElementById('addModal').style.display='flex'" class="btn btn-primary"><i class="fas fa-user-plus"></i> Create Access</button>
            </header>

            <div class="card">
                <table>
                    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php
                        $users = $conn->query("SELECT * FROM users ORDER BY role ASC");
                        while($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td style="font-weight: 700;"><?= $u['full_name'] ?></td>
                            <td style="color: #64748b;"><?= $u['email'] ?></td>
                            <td><span style="background:#f1f5f9; padding:5px 12px; border-radius:8px; font-size:0.7rem; font-weight:800;"><?= strtoupper($u['role']) ?></span></td>
                            <td>
                                <?php if($u['user_id'] != $_SESSION['user_id']): ?>
                                    <a href="?tab=accounts&delete_user=<?= $u['user_id'] ?>" style="color:var(--danger)" onclick="return confirm('Delete?')"><i class="fas fa-trash-alt"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <?php if($current_tab == 'monitor'): ?>
    <script>
        const ctx = document.getElementById('locationChart').getContext('2d');
        const locationChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($locations) ?>,
                datasets: [{ label: 'Incidents', data: <?= json_encode($counts) ?>, backgroundColor: '#6366f1', borderRadius: 8 }]
            },
            options: {
                onClick: (event, elements) => {
                    if (elements.length > 0) {
                        const location = locationChart.data.labels[elements[0].index];
                        window.location.href = `admin_dashboard.php?tab=monitor&location_focus=${encodeURIComponent(location)}`;
                    }
                },
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, grid: { display: false } }, x: { grid: { display: false } } }
            }
        });
    </script>
    <?php endif; ?>

</body>
</html>