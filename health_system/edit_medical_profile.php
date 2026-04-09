<?php
session_start();
include('db_connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_msg = "";

// 1. Fetch existing profile data
$query = "SELECT * FROM medical_profiles WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$profile = $result->fetch_assoc();

// 2. Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $blood = $_POST['blood_type'];
    $allergies = $_POST['allergies'];
    $conditions = $_POST['conditions'];
    $e_name = $_POST['e_name'];
    $e_num = $_POST['e_num'];

    if ($profile) {
        // Update existing record
        $update = "UPDATE medical_profiles SET blood_type=?, allergies=?, medical_conditions=?, emergency_contact_name=?, emergency_contact_number=? WHERE user_id=?";
        $stmt = $conn->prepare($update);
        $stmt->bind_param("sssssi", $blood, $allergies, $conditions, $e_name, $e_num, $user_id);
    } else {
        // Insert new record
        $insert = "INSERT INTO medical_profiles (blood_type, allergies, medical_conditions, emergency_contact_name, emergency_contact_number, user_id) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert);
        $stmt->bind_param("sssssi", $blood, $allergies, $conditions, $e_name, $e_num, $user_id);
    }
    
    if ($stmt->execute()) {
        $success_msg = "Medical profile has been successfully updated.";
        // Refresh local variable to show updated data in the form
        $profile = [
            'blood_type' => $blood,
            'allergies' => $allergies,
            'medical_conditions' => $conditions,
            'emergency_contact_name' => $e_name,
            'emergency_contact_number' => $e_num
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Profile | Asian College Health</title>
    <link rel="stylesheet" href="user_dashboard.css">
    <style>
        body { background-color: #f8f9fc; }
        
        .form-container { 
            max-width: 850px; 
            margin: 40px auto; 
            padding: 0 20px; 
        }

        .clinic-card { 
            background: white; 
            padding: 45px; 
            border-radius: 30px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.05); 
            border-top: 10px solid #333dff; /* Clinic Blue Top Border */
        }

        .clinic-header {
            border-left: 6px solid #f43333; /* Emergency Red Accent */
            padding-left: 20px;
            margin-bottom: 35px;
            text-align: left;
        }

        .clinic-header h1 { 
            color: #1a1a1a; 
            margin: 0; 
            font-size: 26px; 
            font-weight: 700;
        }

        .clinic-header p { 
            color: #666; 
            margin: 5px 0 0 0; 
            font-size: 14px; 
        }

        .form-section {
            background: #f9faff;
            padding: 25px;
            border-radius: 20px;
            margin-bottom: 25px;
            border: 1px solid #edf2f7;
        }

        .section-title {
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-grid { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            gap: 20px; 
            text-align: left; 
        }

        .form-group.full { grid-column: span 2; }

        label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600; 
            color: #444; 
            font-size: 13px; 
        }

        input, select, textarea { 
            width: 100%; 
            padding: 14px; 
            border: 1px solid #dee2ff; 
            border-radius: 12px; 
            font-family: 'Poppins', sans-serif; 
            transition: 0.3s; 
            box-sizing: border-box;
            background: white;
        }

        input:focus, textarea:focus { 
            border-color: #333dff !important; 
            outline: none; 
            box-shadow: 0 0 0 4px rgba(51, 61, 255, 0.08);
        }

        /* Red Accents for Critical Fields */
        .critical-label { color: #f43333 !important; }
        .critical-input { border-left: 5px solid #f43333 !important; }

        .btn-save { 
            background: #333dff; 
            color: white; 
            border: none; 
            padding: 16px 45px; 
            border-radius: 15px; 
            cursor: pointer; 
            font-weight: 700; 
            font-size: 16px; 
            box-shadow: 0 10px 20px rgba(51, 61, 255, 0.2);
            transition: 0.3s;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 25px rgba(51, 61, 255, 0.3);
        }

        .alert { 
            background: #e6fffa; 
            color: #234e52; 
            padding: 15px 20px; 
            border-radius: 12px; 
            margin-bottom: 30px; 
            border-left: 5px solid #38b2ac;
            text-align: left;
            font-size: 14px;
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="brand">
        <a href="user_profile.php" style="text-decoration:none;">
            <h2><span style="color:#666">←</span> Medical Profile</h2>
        </a>
    </div>
</nav>

<div class="form-container">
    <div class="clinic-card">
        
        <div class="clinic-header">
            <h1>Patient Health Record</h1>
            <p>Please provide accurate medical details for emergency use.</p>
        </div>

        <?php if($success_msg): ?>
            <div class="alert"><strong>Success!</strong> <?php echo $success_msg; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-section">
                <div class="section-title" style="color: #333dff;">🩺 Vital Information</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Blood Type</label>
                        <select name="blood_type" class="critical-input">
                            <option value="">Unknown / Select</option>
                            <?php 
                            $types = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                            foreach($types as $t) {
                                $selected = ($profile['blood_type'] == $t) ? 'selected' : '';
                                echo "<option value='$t' $selected>$t</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Contact Number (Personal)</label>
                        <input type="text" value="Locked for Security" disabled style="background:#eee; color:#888;">
                    </div>
                </div>
            </div>

            <div class="form-section" style="border-color: #fed7d7;">
                <div class="section-title" style="color: #f43333;">⚠️ Medical Alerts</div>
                <div class="form-grid">
                    <div class="form-group full">
                        <label class="critical-label">Known Allergies</label>
                        <textarea name="allergies" rows="3" class="critical-input" placeholder="e.g. Penicillin, Peanuts, Latex..."><?php echo $profile['allergies'] ?? ''; ?></textarea>
                    </div>
                    <div class="form-group full">
                        <label class="critical-label">Existing Medical Conditions</label>
                        <textarea name="conditions" rows="3" class="critical-input" placeholder="e.g. Asthma, Diabetes, Hypertension..."><?php echo $profile['medical_conditions'] ?? ''; ?></textarea>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="section-title" style="color: #4a5568;">📞 Emergency Contact</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Contact Person Name</label>
                        <input type="text" name="e_name" value="<?php echo $profile['emergency_contact_name'] ?? ''; ?>" placeholder="Full Name">
                    </div>
                    <div class="form-group">
                        <label>Contact Person Number</label>
                        <input type="text" name="e_num" value="<?php echo $profile['emergency_contact_number'] ?? ''; ?>" placeholder="0912 345 6789">
                    </div>
                </div>
            </div>

            <div style="text-align: right; margin-top: 20px;">
                <button type="submit" class="btn-save">Update Health Record</button>
            </div>
        </form>
    </div>
    
    <p style="color: #a0aec0; font-size: 11px; margin-top: 20px;">
        * This information is strictly confidential under the Data Privacy Act and will only be accessed by authorized school clinic personnel during medical emergencies.
    </p>
</div>

</body>
</html>