<?php
session_start();
include('../inc/connection.php');

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
$reaction_type = isset($_POST['reaction_type']) ? $_POST['reaction_type'] : '';
$action = isset($_POST['action']) ? $_POST['action'] : 'add';
$allowed_reactions = ['like', 'love', 'celebrate', 'funny', 'insightful', 'support'];

if (!$post_id || ($action === 'add' && !in_array($reaction_type, $allowed_reactions))) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

if ($action === 'remove') {
    // Remove the user's reaction
    $stmt = $conn->prepare("DELETE FROM post_reactions WHERE user_id = ? AND post_id = ?");
    $stmt->bind_param("ii", $user_id, $post_id);
    $stmt->execute();
    $stmt->close();
} else {
    // Check if user already reacted
    $stmt = $conn->prepare("SELECT id FROM post_reactions WHERE user_id = ? AND post_id = ?");
    $stmt->bind_param("ii", $user_id, $post_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        // Update reaction
        $stmt2 = $conn->prepare("UPDATE post_reactions SET reaction_type = ?, created_at = NOW() WHERE user_id = ? AND post_id = ?");
        $stmt2->bind_param("sii", $reaction_type, $user_id, $post_id);
        $stmt2->execute();
        $stmt2->close();
    } else {
        // Insert new reaction
        $stmt2 = $conn->prepare("INSERT INTO post_reactions (post_id, user_id, reaction_type, created_at) VALUES (?, ?, ?, NOW())");
        $stmt2->bind_param("iis", $post_id, $user_id, $reaction_type);
        $stmt2->execute();
        $stmt2->close();
    }
    $stmt->close();
}

// Get updated reaction counts
$stmt = $conn->prepare("SELECT reaction_type, COUNT(*) as count FROM post_reactions WHERE post_id = ? GROUP BY reaction_type");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$result = $stmt->get_result();
$counts = [
    'like' => 0,
    'love' => 0,
    'celebrate' => 0,
    'funny' => 0,
    'insightful' => 0
];
while ($row = $result->fetch_assoc()) {
    $counts[$row['reaction_type']] = (int)$row['count'];
}
$stmt->close();

// Get user's current reaction
$stmt = $conn->prepare("SELECT reaction_type FROM post_reactions WHERE user_id = ? AND post_id = ?");
$stmt->bind_param("ii", $user_id, $post_id);
$stmt->execute();
$stmt->bind_result($user_reaction);
$stmt->fetch();
$stmt->close();

if ($action === 'remove') {
    $user_reaction = null;
}

echo json_encode([
    'success' => true,
    'counts' => $counts,
    'user_reaction' => $user_reaction
]); 