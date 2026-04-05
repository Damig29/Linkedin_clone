<?php
session_start();
include '../inc/connection.php';

$user_id = $_SESSION['user_id'];
$invites = [];
$sql = "SELECT u.id, u.firstname, u.lastname, u.profile_pic FROM users u JOIN follows f ON u.id = f.user_id WHERE f.follower_id = ? AND f.status = 'pending'";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $invites[] = $row;
}
$stmt->close();
echo json_encode(['invites' => $invites]); 