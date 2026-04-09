<?php
session_start();
include('db_connect.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit();
}

// Handle search for specific users
$search = $_GET['search'] ?? '';
$search_query = "";
if (!empty($search)) {
    $search_query = " WHERE full_name LIKE '%$search%' OR email LIKE '%$search%' OR role LIKE '%$search%'";
}

$sql = "SELECT user_id, full_name, email, role, contact_number, created_at FROM users $search_query ORDER BY created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Management | AC Admin</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap');
        body { font-family: 'Poppins', sans-serif; background: #f0f2f5; margin: 0; padding: 40px; }
        .container { max-width: 1100px; margin: auto; background: white; padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #333dff; padding-bottom: 15px; margin-bottom: 25px; }
        .search-box { padding: 10px; border: 1px solid #ddd; border-radius: 8px; width: 250px; }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; background: #f8f9fa; color: #718096; font-size: 12px; text-transform: uppercase; }
        td { padding: 15px; border-bottom: 1px solid #edf2f7; font-size: 14px; color: #2d3748; }

        .role-badge { padding: 4px 10px; border-radius: 5px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .role-student { background: #eef2ff; color: #333dff; }
        .role-faculty { background: #fff9e6; color: #d69e2e; }
        .role-admin { background: #fff5f5; color: #dc3545; }

        .btn-action { text-decoration: none; font-size: 12px; font-weight: 600; color: #333dff; margin-right: 10px; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h2 style="margin:0;">School User Directory</h2>
        <form method="GET">
            <input type="text" name="search" class="search-box" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" style="padding: 10px; border-radius: 8px; border: none; background: #333dff; color: white; cursor: pointer;">Search</button>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Contact</th>
                <th>Role</th>
                <th>Joined Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while($user = $result->fetch_assoc()): ?>
                <tr>
                    <td>#<?php echo $user['user_id']; ?></td>
                    <td><strong><?php echo $user['full_name']; ?></strong></td>
                    <td><?php echo $user['email']; ?></td>
                    <td><?php echo $user['contact_number'] ?: '<span style="color:#ccc">N/A</span>'; ?></td>
                    <td>
                        <?php 
                            $role_class = 'role-student';
                            if($user['role'] == 'admin') $role_class = 'role-admin';
                            if($user['role'] == 'faculty') $role_class = 'role-faculty';
                        ?>
                        <span class="role-badge <?php echo $role_class; ?>"><?php echo $user['role']; ?></span>
                    </td>
                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center; padding:40px; color:#999;">No users found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div style="margin-top: 25px;">
        <a href="admin_dashboard.php" style="text-decoration:none; color: #718096; font-size: 14px;">← Back to Dashboard</a>
    </div>
</div>

</body>
</html>