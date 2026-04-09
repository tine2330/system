<?php
session_start();
include('db_connect.php');

$user_id = intval($_GET['id']);

// 1. Get User and Medical Profile Info
$u_sql = "SELECT u.*, m.blood_type, m.allergies, m.existing_conditions, m.emergency_contact_name, m.emergency_contact_num 
          FROM users u 
          LEFT JOIN medical_profiles m ON u.user_id = m.user_id 
          WHERE u.user_id = $user_id";
$user = $conn->query($u_sql)->fetch_assoc();

// 2. Get Incident History
$h_sql = "SELECT * FROM emergency_reports WHERE reporter_id = $user_id ORDER BY reported_at DESC";
$history = $conn->query($h_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile | <?= htmlspecialchars($user['full_name']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8fafc; padding: 40px; margin: 0; }
        .container { max-width: 800px; margin: auto; }
        .card { background: white; border-radius: 15px; padding: 30px; margin-bottom: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        .label { font-size: 0.7rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }
        .value { font-size: 1rem; color: #1e293b; margin-bottom: 15px; font-weight: 500; }
        .incident-item { border-left: 3px solid #e2e8f0; padding-left: 15px; margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="container">
    <a href="manage_records.php" style="text-decoration:none; color:#2563eb; font-weight:700;"><i class="fas fa-arrow-left"></i> Back to Directory</a>
    
    <div class="card" style="margin-top:20px; border-top: 5px solid #2563eb;">
        <h2 style="margin-top:0;">Medical Profile</h2>
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <div class="label">Patient Name</div>
                <div class="value"><?= $user['full_name'] ?></div>
                <div class="label">Blood Type</div>
                <div class="value" style="color:#dc2626;"><?= $user['blood_type'] ?: 'Not Declared' ?></div>
                <div class="label">Known Allergies</div>
                <div class="value"><?= $user['allergies'] ?: 'No recorded allergies' ?></div>
            </div>
            <div>
                <div class="label">Existing Conditions</div>
                <div class="value"><?= $user['existing_conditions'] ?: 'No chronic conditions recorded' ?></div>
                <div class="label">Emergency Contact</div>
                <div class="value"><?= $user['emergency_contact_name'] ?> (<?= $user['emergency_contact_num'] ?>)</div>
            </div>
        </div>
    </div>

    <div class="card">
        <h3>Incident History</h3>
        <?php if($history->num_rows > 0): ?>
            <?php while($h = $history->fetch_assoc()): ?>
                <div class="incident-item">
                    <div style="font-size:0.8rem; color:#64748b;"><?= date('M d, Y', strtotime($h['reported_at'])) ?></div>
                    <div style="font-weight:700;"><?= strtoupper($h['emergency_type']) ?> - <?= $h['location'] ?></div>
                    <?php if($h['medical_notes']): ?>
                        <div style="font-size:0.85rem; background:#f1f5f9; padding:8px; border-radius:5px; margin-top:5px;">
                            <strong>Note:</strong> <?= htmlspecialchars($h['medical_notes']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="color:#94a3b8;">No emergency incidents on record for this patient.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>