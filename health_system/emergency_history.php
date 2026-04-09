<?php
session_start();
include('db_connect.php');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'health_personnel' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.html");
    exit();
}

// UPDATE NOTES LOGIC
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_notes'])) {
    $report_id = intval($_POST['report_id']);
    $notes = $conn->real_escape_string($_POST['medical_notes']);
    $conn->query("UPDATE emergency_reports SET medical_notes = '$notes' WHERE report_id = $report_id");
    header("Location: emergency_history.php?success=1");
    exit();
}

$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

$sql = "SELECT r.*, u.full_name FROM emergency_reports r JOIN users u ON r.reporter_id = u.user_id WHERE r.status = 'resolved'";
if ($search) $sql .= " AND (u.full_name LIKE '%$search%' OR r.location LIKE '%$search%')";
if ($start_date && $end_date) $sql .= " AND DATE(r.reported_at) BETWEEN '$start_date' AND '$end_date'";
$sql .= " ORDER BY r.reported_at DESC";
$result = $conn->query($sql);

// Design Variable
$current_page = 'archive'; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Archive & Medical Notes | Command Center</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { 
            --sidebar-bg: #0f172a; 
            --sidebar-width: 280px; 
            --primary-blue: #6366f1; 
            --bg-light: #f8fafc; 
            --danger: #ef4444; 
        }
        
        body { margin: 0; font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-light); display: flex; }

        /* Unified Sidebar Style */
        #sidebar {
            width: var(--sidebar-width); background: var(--sidebar-bg); color: white;
            position: fixed; height: 100vh; display: flex; flex-direction: column; z-index: 1000;
        }

        .sidebar-header { padding: 35px 25px; font-size: 1.4rem; font-weight: 800; display: flex; align-items: center; gap: 12px; }
        .sidebar-header i { color: var(--danger); }

        .nav-links { list-style: none; padding: 0 15px; margin: 0; }
        .nav-links li { margin-bottom: 8px; }
        .nav-links a {
            display: flex; align-items: center; gap: 15px; padding: 14px 20px;
            color: #94a3b8; text-decoration: none; border-radius: 12px; transition: 0.3s; font-weight: 600;
        }

        .nav-links li.active a { background: rgba(99, 102, 241, 0.15); color: #818cf8; }
        .nav-links a:hover { background: rgba(255, 255, 255, 0.05); color: #ffffff; }

        /* Layout Fix */
        #main-wrapper {
            margin-left: var(--sidebar-width); padding: 40px;
            width: calc(100% - var(--sidebar-width)); min-height: 100vh;
            box-sizing: border-box;
        }

        /* Archive UI Styling */
        .archive-card { background: white; border-radius: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); overflow: hidden; border: 1px solid #e2e8f0; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f8fafc; padding: 20px; text-align: left; font-size: 0.75rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid #f1f5f9; }
        td { padding: 20px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; color: #1e293b; }

        .btn-notes { background: #eff6ff; color: var(--primary-blue); border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; font-size: 0.8rem; font-weight: 700; transition: 0.2s; }
        .btn-notes:hover { background: var(--primary-blue); color: white; }

        /* Modal Styling */
        .modal { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.7); z-index: 2000; align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .modal-content { background: white; padding: 40px; border-radius: 24px; width: 500px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); }
        textarea { width: 100%; height: 150px; padding: 15px; border: 1px solid #e2e8f0; border-radius: 12px; margin: 20px 0; font-family: inherit; font-size: 0.95rem; box-sizing: border-box; outline: none; transition: 0.3s; }
        textarea:focus { border-color: var(--primary-blue); box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1); }
    </style>
</head>
<body>

<aside id="sidebar">
    <div class="sidebar-header">
        <i class="fas fa-plus-square"></i>
        <span>CLINIC STAFF</span>
    </div>
    <ul class="nav-links">
        <li class="<?= ($current_page == 'dashboard') ? 'active' : '' ?>">
            <a href="health_personnel.php"><i class="fas fa-columns"></i> Dashboard</a>
        </li>
        <li class="<?= ($current_page == 'records') ? 'active' : '' ?>">
            <a href="health_records.php"><i class="fas fa-user-medical"></i> Health Records</a>
        </li>
        <li class="<?= ($current_page == 'archive') ? 'active' : '' ?>">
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
            <h1 style="margin:0; font-size: 2.2rem; font-weight: 800; color: #1e293b;">Medical History</h1>
            <p style="color:#64748b; margin-top: 5px; font-weight: 500;">Review resolved emergency reports and clinical findings.</p>
        </div>
        <button onclick="window.print()" style="background:#10b981; color:white; border:none; padding:12px 25px; border-radius:12px; cursor:pointer; font-weight:800; display:flex; align-items:center; gap:8px;">
            <i class="fas fa-file-pdf"></i> Export
        </button>
    </header>

    <div class="archive-card">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Patient</th>
                    <th>Emergency</th>
                    <th>Location</th>
                    <th>Medical Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><b style="color:#475569;"><?= date('M d, Y', strtotime($row['reported_at'])) ?></b></td>
                    <td>
                        <span style="font-weight:700; color:#1e293b;"><?= htmlspecialchars($row['full_name']) ?></span>
                        <br><small style="color:#64748b; font-weight:600;"><?= ($row['report_for'] == 'self' ? 'Victim: Self' : 'Victim: '.$row['victim_name']) ?></small>
                    </td>
                    <td><span style="color:#ef4444; font-weight:800; font-size:0.75rem; letter-spacing:0.5px; background: #fef2f2; padding: 4px 10px; border-radius: 6px;"><?= strtoupper($row['emergency_type']) ?></span></td>
                    <td style="font-weight:600; color:#64748b;"><?= htmlspecialchars($row['location']) ?></td>
                    <td>
                        <button class="btn-notes" onclick="openNotes(<?= $row['report_id'] ?>, '<?= addslashes($row['medical_notes']) ?>')">
                            <i class="fas fa-file-signature"></i> 
                            <?= empty($row['medical_notes']) ? 'Add Notes' : 'Edit Notes' ?>
                        </button>
                        <?php if(!empty($row['medical_notes'])): ?>
                            <div style="margin-top:8px; font-size:0.75rem; color:#94a3b8; font-style:italic; max-width: 200px;">"<?= substr(htmlspecialchars($row['medical_notes']), 0, 35) ?>..."</div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</main>

<div id="notesModal" class="modal">
    <div class="modal-content">
        <h3 style="margin:0; font-size: 1.5rem; font-weight: 800; color: #1e293b;">Clinical Notes</h3>
        <p style="font-size:0.9rem; color:#64748b; font-weight: 500; margin-top: 8px;">Record treatment given, vitals, or observations for this incident.</p>
        <form method="POST">
            <input type="hidden" name="report_id" id="modal_report_id">
            <textarea name="medical_notes" id="modal_text" placeholder="Example: Applied first aid. Vitals: BP 120/80. Student advised to rest."></textarea>
            <div style="display:flex; gap:12px;">
                <button type="submit" name="save_notes" style="flex:2; background:var(--primary-blue); color:white; border:none; padding:15px; border-radius:12px; cursor:pointer; font-weight:800;">Save Findings</button>
                <button type="button" onclick="closeNotes()" style="flex:1; background:#f1f5f9; color:#475569; border:none; padding:15px; border-radius:12px; cursor:pointer; font-weight:700;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openNotes(id, currentNotes) {
        document.getElementById('modal_report_id').value = id;
        document.getElementById('modal_text').value = currentNotes;
        document.getElementById('notesModal').style.display = 'flex';
    }

    function closeNotes() {
        document.getElementById('notesModal').style.display = 'none';
    }

    window.onclick = function(event) {
        if (event.target == document.getElementById('notesModal')) closeNotes();
    }
</script>

</body>
</html>