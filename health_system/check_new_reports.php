<?php
include('db_connect.php');
// Just echo the total number of pending reports
$sql = "SELECT COUNT(*) as total FROM emergency_reports WHERE status = 'pending'";
$res = $conn->query($sql);
$row = $res->fetch_assoc();
echo $row['total'];
?>