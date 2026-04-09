<?php
include('db_connect.php');
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['report_id'];
    $status = $_POST['new_status'];
    
    $stmt = $conn->prepare("UPDATE emergency_reports SET status = ? WHERE report_id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    
    // Redirect back to the dashboard
    header("Location: health_personnel.php");
}
?>