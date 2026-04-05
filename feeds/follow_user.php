<?php
session_start();
require_once '../inc/connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get the action and user ID from POST data
$action = $_POST['action'] ?? '';
$target_user_id = (int)($_POST['user_id'] ?? 0);
$current_user_id = (int)$_SESSION['user_id'];
$type = $_POST['type'] ?? 'follow'; // 'follow' or 'connection'

// Validate input
if (!in_array($action, ['follow', 'unfollow', 'accept', 'ignore']) || $target_user_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

// Prevent users from following themselves
if ($current_user_id === $target_user_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Cannot follow yourself']);
    exit;
}

try {
    // Fetch current user's name for notification messages
    $user_name = '';
    $user_stmt = $conn->prepare("SELECT firstname, lastname FROM users WHERE id = ?");
    $user_stmt->bind_param("i", $current_user_id);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();
    if ($row = $user_result->fetch_assoc()) {
        $user_name = $row['firstname'] . ' ' . $row['lastname'];
    }
    $user_stmt->close();

    if ($action === 'follow') {
        // Check if already following or already sent connection request
        $check_sql = "SELECT follow_id, status FROM follows WHERE follower_id = ? AND user_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ii", $current_user_id, $target_user_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $existing = $result->fetch_assoc();
        if ($existing) {
            if ($type === 'connection' && $existing['status'] === 'pending') {
                echo json_encode(['success' => false, 'message' => 'Connection request already sent']);
                exit;
            } elseif ($type === 'connection' && $existing['status'] === 'accepted') {
                echo json_encode(['success' => false, 'message' => 'Already connected with this user']);
                exit;
            } elseif ($type === 'follow' && $existing['status'] === 'following') {
                echo json_encode(['success' => false, 'message' => 'Already following this user']);
                exit;
            } else {
                echo json_encode(['success' => false, 'message' => 'Already have a relationship with this user']);
                exit;
            }
        }

        if ($type === 'connection') {
            // Insert connection request (pending)
            $status = 'pending';
            $insert_sql = "INSERT INTO follows (user_id, follower_id, status) VALUES (?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("iis", $target_user_id, $current_user_id, $status);
            $insert_stmt->execute();
            // Insert notification for recipient
            $notif_sql = "INSERT INTO notifications (user_id, type, message) VALUES (?, 'connection_request', ?)";
            $notif_stmt = $conn->prepare($notif_sql);
            $notif_msg = $user_name . ' sent you a connection request';
            $notif_stmt->bind_param("is", $target_user_id, $notif_msg);
            $notif_stmt->execute();
            $notif_stmt->close();
            echo json_encode([
                'success' => true,
                'message' => 'Connection request sent',
                'action' => 'connection_requested'
            ]);
        } else {
            // Insert follow relationship (following)
            $status = 'following';
            $insert_sql = "INSERT INTO follows (user_id, follower_id, status) VALUES (?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("iis", $target_user_id, $current_user_id, $status);
            $insert_stmt->execute();
            // Insert notification for creator
            $notif_sql = "INSERT INTO notifications (user_id, type, message) VALUES (?, 'follow', ?)";
            $notif_stmt = $conn->prepare($notif_sql);
            $notif_msg = $user_name . ' started following you';
            $notif_stmt->bind_param("is", $target_user_id, $notif_msg);
            $notif_stmt->execute();
            $notif_stmt->close();
            echo json_encode([
                'success' => true,
                'message' => 'Successfully followed user',
                'action' => 'followed'
            ]);
        }

    } elseif ($action === 'unfollow') {
        // Delete follow relationship (for follows only)
        $delete_sql = "DELETE FROM follows WHERE follower_id = ? AND user_id = ? AND status = 'following'";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("ii", $current_user_id, $target_user_id);
        $delete_stmt->execute();
        if ($delete_stmt->affected_rows > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Successfully unfollowed user',
                'action' => 'unfollowed'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Not following this user']);
        }

    } elseif ($action === 'accept') {
        // Accept connection request (update status from pending to accepted)
        $update_sql = "UPDATE follows SET status = 'accepted', updated_at = NOW() WHERE user_id = ? AND follower_id = ? AND status = 'pending'";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ii", $current_user_id, $target_user_id);
        $update_stmt->execute();
        if ($update_stmt->affected_rows > 0) {
            // Insert notification for sender (the one who sent the request)
            $notif_sql = "INSERT INTO notifications (user_id, type, message) VALUES (?, 'connection_accepted', ?)";
            $notif_stmt = $conn->prepare($notif_sql);
            $notif_msg = $user_name . ' accepted your connection request';
            $notif_stmt->bind_param("is", $target_user_id, $notif_msg);
            $notif_stmt->execute();
            $notif_stmt->close();
            echo json_encode([
                'success' => true,
                'message' => 'Connection request accepted',
                'action' => 'accepted'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No pending connection request found']);
        }

    } elseif ($action === 'ignore') {
        // Ignore connection request (delete the pending request)
        $delete_sql = "DELETE FROM follows WHERE user_id = ? AND follower_id = ? AND status = 'pending'";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("ii", $current_user_id, $target_user_id);
        $delete_stmt->execute();
        if ($delete_stmt->affected_rows > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Connection request ignored',
                'action' => 'ignored'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No pending connection request found']);
        }
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?> 