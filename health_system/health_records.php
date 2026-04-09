<?php
session_start();
include('db_connect.php');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'health_personnel' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.html");
    exit();
}

// Search and View Logic
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$show_all = isset($_GET['view_all']);
$result = null;

if ($search || $show_all) {
    $sql = "SELECT u.user_id, u.full_name, u.email, u.role, u.contact_number, m.blood_type 
            FROM users u
            LEFT JOIN medical_profiles m ON u.user_id = m.user_id
            WHERE u.role != 'admin'";
    if ($search) $sql .= " AND (u.full_name LIKE '%$search%' OR u.email LIKE '%$search%')";
    $result = $conn->query($sql);
}

// Unified Design Variables
$page_title = "Health Records";
$page_subtitle = "Management of student and staff medical profiles";
$current_page = 'records'; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Records | Command Center</title>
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

        /* Unified Sidebar */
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

        /* Main Content Wrapper */
        #main-wrapper {
            margin-left: var(--sidebar-width); padding: 40px;
            width: calc(100% - var(--sidebar-width)); min-height: 100vh;
            box-sizing: border-box;
        }

        /* Search Section */
        .search-container { 
            background: white; padding: 50px; border-radius: 24px; text-align: center;
            box-shadow: 0 10px 25px rgba(0,0,0,0.02); border: 1px solid #e2e8f0; margin-bottom: 40px;
        }

        .search-bar { 
            width: 400px; padding: 15px 25px; border: 1px solid #e2e8f0; 
            border-radius: 12px; font-size: 1rem; font-weight: 600; outline: none; transition: 0.3s;
        }
        .search-bar:focus { border-color: var(--primary-blue); box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1); }

        /* Grid & Cards */
        .record-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; }
        
        .patient-card { 
            background: white; padding: 25px; border-radius: 20px; border: 1px solid #e2e8f0; 
            transition: 0.3s; box-shadow: 0 4px 6px rgba(0,0,0,0.02); 
        }
        .patient-card:hover { transform: translateY(-5px); border-color: var(--primary-blue); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }

        .avatar { 
            width: 50px; height: 50px; background: #eff6ff; color: var(--primary-blue); 
            border-radius: 15px; display: flex; align-items: center; justify-content: center; 
            font-weight: 800; font-size: 1.2rem; margin-bottom: 15px; 
        }

        .btn-view {
            display: block; text-align: center; background: var(--primary-blue); color: white; 
            text-decoration: none; padding: 12px; border-radius: 10px; margin-top: 20px; 
            font-weight: 800; font-size: 0.9rem; transition: 0.3s;
        }
        .btn-view:hover { background: #4f46e5; }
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
            <h1 style="margin:0; font-size: 2.2rem; font-weight: 800; color: #1e293b;"><?= $page_title ?></h1>
            <p style="color:#64748b; margin-top: 5px; font-weight: 500;"><?= $page_subtitle ?></p>
        </div>
        <div style="background: white; padding: 10px 20px; border-radius: 12px; font-weight: 700; color: var(--primary-blue); box-shadow: 0 4px 6px rgba(0,0,0,0.02);">
            <i class="far fa-calendar-alt"></i> <?= date('F d, Y') ?>
        </div>
    </header>

    <div class="search-container">
        <h2 style="font-size: 2rem; font-weight: 800; margin: 0 0 10px 0;">Health Record Directory</h2>
        <p style="color: #64748b; margin-bottom: 30px;">Find profiles by typing a name or institutional email.</p>
        
        <form method="GET" style="display:flex; justify-content:center; gap:12px;">
            <input type="text" name="search" class="search-bar" placeholder="Enter Name or Email..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" style="background:var(--primary-blue); color:white; border:none; padding:0 30px; border-radius:12px; cursor:pointer; font-weight:800;">Search</button>
        </form>
        
        <div style="margin-top:25px;">
            <a href="?view_all=1" style="color: var(--primary-blue); font-weight: 800; text-decoration: none; font-size: 0.95rem;">
                <i class="fas fa-list-ul"></i> Browse All Records
            </a>
        </div>
    </div>

    <?php if ($result): ?>
        <div class="record-grid">
            <?php if ($result->num_rows > 0): ?>
                <?php while($user = $result->fetch_assoc()): ?>
                    <div class="patient-card">
                        <div style="display:flex; justify-content:space-between; align-items:start;">
                            <div class="avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                            <?php if($user['blood_type']): ?>
                                <span style="background:#fee2e2; color:#dc2626; padding:4px 10px; border-radius:8px; font-size:11px; font-weight:800;">
                                    TYPE <?= $user['blood_type'] ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <h3 style="margin:0; font-size: 1.1rem; color: #1e293b;"><?= htmlspecialchars($user['full_name']) ?></h3>
                        <p style="color:#64748b; font-size:0.8rem; margin:5px 0; font-weight: 600;"><?= strtoupper($user['role']) ?></p>
                        <p style="color:#94a3b8; font-size:0.75rem; margin-bottom: 10px;"><?= htmlspecialchars($user['email']) ?></p>
                        <a href="view_patient.php?id=<?= $user['user_id'] ?>" class="btn-view">View Full Profile</a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column:1/-1; text-align:center; padding:100px; color:#94a3b8; font-weight: 600;">
                    <i class="fas fa-search-minus fa-3x" style="display:block; margin-bottom: 15px; opacity: 0.5;"></i>
                    No profiles found matching your search.
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

</body>
</html>