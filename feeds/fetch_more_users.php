<?php
session_start();
include '../inc/connection.php';

$user_id = $_SESSION['user_id'];
$type = isset($_POST['type']) ? $_POST['type'] : 'regular';
$shown_ids = isset($_POST['shown_ids']) ? $_POST['shown_ids'] : [];
if (!is_array($shown_ids)) {
    $shown_ids = [];
}
$placeholders = $shown_ids ? implode(',', array_fill(0, count($shown_ids), '?')) : '';
$params = [$user_id, $user_id];

if ($type === 'regular') {
    $sql = "SELECT u.id, u.firstname, u.lastname, u.profile_pic, u.bio, u.location
            FROM users u
            JOIN user_roles ur ON u.id = ur.user_id
            JOIN roles r ON ur.role_id = r.id
            WHERE r.role_name = 'regular'
            AND u.id != ?
            AND u.id NOT IN (SELECT user_id FROM follows WHERE follower_id = ?)";
} else {
    $sql = "SELECT u.id, u.firstname, u.lastname, u.profile_pic, u.bio, u.location,
            (SELECT COUNT(*) FROM follows WHERE user_id = u.id) as follower_count
            FROM users u
            JOIN user_roles ur ON u.id = ur.user_id
            JOIN roles r ON ur.role_id = r.id
            WHERE r.role_name = 'creator'
            AND u.id != ?
            AND u.id NOT IN (SELECT user_id FROM follows WHERE follower_id = ?)";
}
if ($placeholders) {
    $sql .= " AND u.id NOT IN ($placeholders)";
    $params = array_merge($params, $shown_ids);
}
$sql .= " LIMIT 1";

$stmt = $conn->prepare($sql);
$types = str_repeat('i', count($params));
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

echo json_encode(['user' => $user]); 