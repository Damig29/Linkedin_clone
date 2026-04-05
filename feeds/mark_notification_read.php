<?php
session_start();
require_once '../inc/connection.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_POST['notif_id'])) {
    echo json_encode(['success' => false]);
    exit;
}

$user_id = $_SESSION['user_id'];
$notif_id = (int)$_POST['notif_id'];

$stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $notif_id, $user_id);
if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
$stmt->close(); 