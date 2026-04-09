<?php
session_start();
include('db_connect.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    exit("Access Denied: Admin Only");
}

// Get Search Parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date   = $_GET['end_date']   ?? date('Y-m-d');
$search     = mysqli_real_escape_string($conn, $_GET['search'] ?? '');

// Build the Query
$where_clause = "WHERE (DATE(reported_at) BETWEEN '$start_date' AND '$end_date')";
if (!empty($search)) {
    $where_clause .= " AND (emergency_type LIKE '%$search%' 
                        OR location LIKE '%$search%' 
                        OR victim_name LIKE '%$search%' 
                        OR status LIKE '%$search%')";
}

$query = "SELECT * FROM emergency_reports $where_clause ORDER BY reported_at DESC";
$result = $conn->query($query);

// --- EXPORT TO CSV LOGIC ---
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="Medical_Reports_'.date('Y-m-d').'.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, array('Date', 'Time', 'Type', 'Location', 'Victim', 'Status', 'Description'));
    
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, array(
            date('Y-m-d', strtotime($row['reported_at'])),
            date('h:i A', strtotime($row['reported_at'])),
            $row['emergency_type'],
            $row['location'],
            $row['victim_name'],
            $row['status'],
            $row['description']
        ));
    }
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Records | Asian College</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap');
        body { font-family: 'Poppins', sans-serif; background: #f4f7f6; margin: 0; padding: 20px; }
        .container { max-width: 1100px; margin: auto; background: white; padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        
        .no-print { background: #f8faff; padding: 20px; border-radius: 15px; margin-bottom: 25px; border: 1px solid #e0e6ed; }
        .filter-grid { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        
        input, button { padding: 12px; border: 1px solid #dce1e7; border-radius: 10px; font-family: inherit; }
        input[type="text"] { flex: 1; min-width: 200px; }
        
        .btn { cursor: pointer; font-weight: 600; border: none; transition: 0.3s; }
        .btn-search { background: #333dff; color: white; }
        .btn-excel { background: #1d6f42; color: white; text-decoration: none; padding: 12px 20px; border-radius: 10px; font-size: 14px; display: inline-block; }
        .btn-print { background: #6c757d; color: white; }
        .btn:hover { opacity: 0.9; transform: translateY(-1px); }

        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { text-align: left; padding: 15px; background: #f1f3f5; color: #333dff; font-size: 12px; text-transform: uppercase; }
        td { padding: 15px; border-bottom: 1px solid #f0f0f0; font-size: 14px; color: #444; }
        
        .status { font-weight: bold; color: #dc3545; }
        .status.resolved { color: #28a745; }

        @media print {
            .no-print { display: none; }
            body { background: white; padding: 0; }
            .container { box-shadow: none; max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #dc3545; padding-bottom: 15px; margin-bottom: 20px;">
        <h2 style="margin:0; color:#333;">Medical Incident Logs</h2>
        <a href="admin_dashboard.php" class="no-print" style="text-decoration:none; color:#666; font-size:14px;">← Back to Dashboard</a>
    </div>

    <div class="no-print">
        <form method="GET" class="filter-grid">
            <div style="flex: 2;">
                <label style="font-size:11px; font-weight:600; color:#333dff;">SEARCH KEYWORD</label><br>
                <input type="text" name="search" placeholder="Search Name, Injury, or Location..." value="<?php echo htmlspecialchars($search); ?>" style="width:100%;">
            </div>
            <div>
                <label style="font-size:11px; font-weight:600;">FROM</label><br>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>">
            </div>
            <div>
                <label style="font-size:11px; font-weight:600;">TO</label><br>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>">
            </div>
            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn btn-search">FILTER</button>
                <a href="?export=csv&search=<?php echo $search; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="btn-excel">EXCEL</a>
                <button type="button" class="btn btn-print" onclick="window.print()">PRINT</button>
            </div>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date & Time</th>
                <th>Type</th>
                <th>Victim</th>
                <th>Location</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            // Reset result pointer if it was used for export
            $result = $conn->query($query);
            if ($result->num_rows > 0): 
                while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <strong><?php echo date('M d, Y', strtotime($row['reported_at'])); ?></strong><br>
                        <small style="color:#888;"><?php echo date('h:i A', strtotime($row['reported_at'])); ?></small>
                    </td>
                    <td style="font-weight:600;"><?php echo $row['emergency_type']; ?></td>
                    <td><?php echo $row['victim_name']; ?></td>
                    <td><?php echo $row['location']; ?></td>
                    <td class="status <?php echo ($row['status'] == 'resolved') ? 'resolved' : ''; ?>">
                        <?php echo strtoupper($row['status']); ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" style="text-align:center; padding:50px; color:#999;">No matching records found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>