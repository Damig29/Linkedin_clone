<?php
session_start();
require_once '../inc/connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../join/login.php');
    exit;
}
$user_id = $_SESSION['user_id'];

// Check if last_activity column exists in users table, if not add it
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'last_activity'");
if ($result->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN last_activity DATETIME NULL");
} else {
    // Only reset users who haven't been active for more than 10 minutes
    $conn->query("UPDATE users SET last_activity = NULL WHERE last_activity < DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
}

// Update user's last activity (mark as online) - do this BEFORE fetching connections
$conn->query("UPDATE users SET last_activity = NOW() WHERE id = $user_id");

// Debug: Check current user's activity
$debug_result = $conn->query("SELECT last_activity FROM users WHERE id = $user_id");
$debug_row = $debug_result->fetch_assoc();
error_log("DEBUG: Current user ($user_id) last_activity: " . ($debug_row['last_activity'] ?? 'NULL'));

// Debug: Check what the current time is
error_log("DEBUG: Current server time: " . date('Y-m-d H:i:s'));

// Debug: Check all users' activity to see what's happening
$all_users_result = $conn->query("SELECT id, firstname, lastname, last_activity FROM users WHERE id IN (3, 5)");
while ($user = $all_users_result->fetch_assoc()) {
    error_log("DEBUG: All users - User {$user['id']} ({$user['firstname']} {$user['lastname']}) last_activity: " . ($user['last_activity'] ?? 'NULL'));
}

// Create messages table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT NOT NULL,
    media VARCHAR(255) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_read TINYINT(1) DEFAULT 0,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
)");

// Check if created_at column exists, if not add it
$result = $conn->query("SHOW COLUMNS FROM messages LIKE 'created_at'");
if ($result->num_rows == 0) {
    $conn->query("ALTER TABLE messages ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP");
}

// Check if is_read column exists, if not add it
$result = $conn->query("SHOW COLUMNS FROM messages LIKE 'is_read'");
if ($result->num_rows == 0) {
    $conn->query("ALTER TABLE messages ADD COLUMN is_read TINYINT(1) DEFAULT 0");
}

// Debug: Show all columns in messages table
$debug_result = $conn->query("SHOW COLUMNS FROM messages");
$debug_columns = [];
while ($col = $debug_result->fetch_assoc()) {
    $debug_columns[] = $col['Field'];
}
error_log("DEBUG: Messages table columns: " . implode(', ', $debug_columns));

// Fetch all connected users (status='accepted' in follows, either direction) with online status
$connections = [];
$sql = "SELECT u.id, u.firstname, u.lastname, u.profile_pic, u.bio, 
        u.last_activity,
        CASE WHEN u.last_activity IS NOT NULL AND u.last_activity > DATE_SUB(NOW(), INTERVAL 5 MINUTE) THEN 1 ELSE 0 END as is_online,
        (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread_count,
        (SELECT MAX(created_at) FROM messages WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id)) as last_message_time
        FROM users u
        WHERE u.id != ? AND (
            EXISTS (SELECT 1 FROM follows f WHERE f.user_id = u.id AND f.follower_id = ? AND f.status = 'accepted')
            OR EXISTS (SELECT 1 FROM follows f WHERE f.user_id = ? AND f.follower_id = u.id AND f.status = 'accepted')
        )
        ORDER BY last_message_time DESC, u.firstname ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('iiiiii', $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $connections[] = $row;
    // Debug: Log each user's online status with timestamp
    error_log("DEBUG: User {$row['id']} ({$row['firstname']} {$row['lastname']}) last_activity: " . ($row['last_activity'] ?? 'NULL') . ", is_online: {$row['is_online']}");
}
$stmt->close();

// Handle AJAX message send (with media)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['receiver_id'], $_POST['message']) || isset($_POST['receiver_id'], $_FILES['media']))) {
    $receiver_id = intval($_POST['receiver_id']);
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    $media_path = null;
    // Check if connected
    $check = $conn->prepare("SELECT 1 FROM users u WHERE u.id = ? AND (
        EXISTS (SELECT 1 FROM follows f WHERE f.user_id = u.id AND f.follower_id = ? AND f.status = 'accepted')
        OR EXISTS (SELECT 1 FROM follows f WHERE f.user_id = ? AND f.follower_id = u.id AND f.status = 'accepted')
    )");
    $check->bind_param('iii', $receiver_id, $user_id, $user_id);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0 && ($message !== '' || !empty($_FILES['media']['name']))) {
        // Handle media upload
        if (!empty($_FILES['media']['name'])) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type = $_FILES['media']['type'];
            if (in_array($file_type, $allowed_types)) {
                $ext = pathinfo($_FILES['media']['name'], PATHINFO_EXTENSION);
                $media_path = 'uploads/msg_' . uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['media']['tmp_name'], '../' . $media_path);
            }
        }

        // Check what columns exist in the messages table
        $col_result = $conn->query("SHOW COLUMNS FROM messages");
        $columns = [];
        while ($col = $col_result->fetch_assoc()) {
            $columns[] = $col['Field'];
        }

        // Debug: log the actual columns
        error_log("Messages table columns: " . implode(', ', $columns));

        // Determine the correct column names
        $message_col = in_array('message', $columns) ? 'message' : (in_array('content', $columns) ? 'content' : 'text');
        $media_col = in_array('media', $columns) ? 'media' : (in_array('attachment', $columns) ? 'attachment' : null);

        // Build INSERT query based on available columns
        if ($media_col) {
            $insert = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, $message_col, $media_col) VALUES (?, ?, ?, ?)");
            $insert->bind_param('iiss', $user_id, $receiver_id, $message, $media_path);
        } else {
            $insert = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, $message_col) VALUES (?, ?, ?)");
            $insert->bind_param('iis', $user_id, $receiver_id, $message);
        }
        $insert->execute();
        $insert->close();
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Not connected, empty message, or invalid media']);
    }
    $check->close();
    exit;
}

// Handle AJAX fetch messages
if (isset($_GET['fetch_messages']) && isset($_GET['with'])) {
    $with = intval($_GET['with']);
    // Only fetch if connected
    $check = $conn->prepare("SELECT 1 FROM users u WHERE u.id = ? AND (
        EXISTS (SELECT 1 FROM follows f WHERE f.user_id = u.id AND f.follower_id = ? AND f.status = 'accepted')
        OR EXISTS (SELECT 1 FROM follows f WHERE f.user_id = ? AND f.follower_id = u.id AND f.status = 'accepted')
    )");
    $check->bind_param('iii', $with, $user_id, $user_id);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $msgs = [];
        // Check what columns exist in the messages table
        $col_result = $conn->query("SHOW COLUMNS FROM messages");
        $columns = [];
        while ($col = $col_result->fetch_assoc()) {
            $columns[] = $col['Field'];
        }

        // Debug: log the actual columns
        error_log("Messages table columns: " . implode(', ', $columns));

        // Determine the correct column names
        $message_col = in_array('message', $columns) ? 'message' : (in_array('content', $columns) ? 'content' : 'text');
        $media_col = in_array('media', $columns) ? 'media' : (in_array('attachment', $columns) ? 'attachment' : null);

        // Check if created_at column exists
        $col_check = $conn->query("SHOW COLUMNS FROM messages LIKE 'created_at'");
        $order_by = $col_check->num_rows > 0 ? "ORDER BY created_at ASC" : "ORDER BY id ASC";

        // Build SELECT query based on available columns
        $select_fields = "id, sender_id, receiver_id, $message_col as message";
        if ($media_col) {
            $select_fields .= ", $media_col as media";
        }
        if (in_array('created_at', $columns)) {
            $select_fields .= ", created_at";
        }

        $msg_stmt = $conn->prepare("SELECT $select_fields FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) " . $order_by);
        $msg_stmt->bind_param('iiii', $user_id, $with, $with, $user_id);
        $msg_stmt->execute();
        $res = $msg_stmt->get_result();
        while ($m = $res->fetch_assoc()) $msgs[] = $m;
        $msg_stmt->close();
        echo json_encode(['success' => true, 'messages' => $msgs]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Not connected']);
    }
    $check->close();
    exit;
}

// Handle AJAX update activity
if (isset($_GET['update_activity'])) {
    $conn->query("UPDATE users SET last_activity = NOW() WHERE id = $user_id");
    echo json_encode(['success' => true]);
    exit;
}

// Handle AJAX refresh connections
if (isset($_GET['refresh_connections'])) {
    $connections = [];
    $sql = "SELECT u.id, u.firstname, u.lastname, u.profile_pic, u.bio, 
            CASE WHEN u.last_activity IS NOT NULL AND u.last_activity > DATE_SUB(NOW(), INTERVAL 5 MINUTE) THEN 1 ELSE 0 END as is_online,
            (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread_count,
            (SELECT MAX(created_at) FROM messages WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id)) as last_message_time
            FROM users u
            WHERE u.id != ? AND (
                EXISTS (SELECT 1 FROM follows f WHERE f.user_id = u.id AND f.follower_id = ? AND f.status = 'accepted')
                OR EXISTS (SELECT 1 FROM follows f WHERE f.user_id = ? AND f.follower_id = u.id AND f.status = 'accepted')
            )
            ORDER BY last_message_time DESC, u.firstname ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iiiiii', $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $connections[] = $row;
    }
    $stmt->close();
    echo json_encode(['success' => true, 'connections' => $connections]);
    exit;
}

// Handle AJAX mark messages as read
if (isset($_GET['mark_read']) && isset($_GET['with'])) {
    $with = intval($_GET['with']);
    $conn->query("UPDATE messages SET is_read = 1 WHERE sender_id = $with AND receiver_id = $user_id AND is_read = 0");
    echo json_encode(['success' => true]);
    exit;
}

// Handle AJAX check for new messages
if (isset($_GET['check_new_messages'])) {
    $connections = [];
    $new_messages = [];

    $sql = "SELECT u.id, u.firstname, u.lastname, u.profile_pic, u.bio, 
            CASE WHEN u.last_activity IS NOT NULL AND u.last_activity > DATE_SUB(NOW(), INTERVAL 5 MINUTE) THEN 1 ELSE 0 END as is_online,
            (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread_count,
            (SELECT MAX(created_at) FROM messages WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id)) as last_message_time
            FROM users u
            WHERE u.id != ? AND (
                EXISTS (SELECT 1 FROM follows f WHERE f.user_id = u.id AND f.follower_id = ? AND f.status = 'accepted')
                OR EXISTS (SELECT 1 FROM follows f WHERE f.user_id = ? AND f.follower_id = u.id AND f.status = 'accepted')
            )
            ORDER BY last_message_time DESC, u.firstname ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iiiiii', $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $connections[] = $row;
        if ($row['unread_count'] > 0) {
            $new_messages[$row['id']] = $row['unread_count'];
        }
    }
    $stmt->close();

    echo json_encode(['success' => true, 'connections' => $connections, 'new_messages' => $new_messages]);
    exit;
}

// Add this to detect the current page for header highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>(4) Messaging | LinkedIn</title>
    <link rel="icon" href="https://static.licdn.com/aero-v1/sc/h/al2o9zrvru7skd8pxpa0V6i92">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="../fontawesome-free-6.5.2-web/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* CSS Variables for consistent theming */
        :root {
            --color-linkedin-blue: #0A66C2;
            --color-black: #000000;
            --color-text: rgba(0, 0, 0, 0.9);
            --color-text-secondary: rgba(0, 0, 0, 0.6);
            --color-border: #e0e0e0;
            --color-background-white: #FFFFFF;
            --color-background-hover: #f3f2f0;
            --color-background-active: #eef3f8;
            --color-green-active: #057642;
            --font-family-sans-serif: -apple-system, system-ui, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", "Fira Sans", Ubuntu, Oxygen, "Oxygen Sans", Cantarell, "Droid Sans", "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Lucida Grande", Helvetica, Arial, sans-serif;
        }

        /* General Body and Reset Styles */
        body {
            margin: 0;
            font-family: var(--font-family-sans-serif);
            background-color: #f3f2f0;
            color: var(--color-text);
            /* overflow-y: hidden; */
            /* Prevents double scrollbar */
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        /* Header */

        /* For Business Dropdown Styles */
        .nav-item-wrapper {
            position: relative;
            display: flex;
            height: 100%;
        }

        .business-dropdown {
            display: none;
            position: absolute;
            top: calc(100% + 10px);
            right: -50px;
            width: 580px;
            max-height: calc(100vh - 70px);
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            border: 1px solid var(--border-color);
            z-index: 101;
            overflow-y: auto;
        }

        .business-dropdown.show {
            display: block;
        }

        /* Arrow on top of dropdown */
        .business-dropdown::before {
            content: '';
            position: absolute;
            top: -10px;
            right: 90px;
            width: 0;
            height: 0;
            border-left: 10px solid transparent;
            border-right: 10px solid transparent;
            border-bottom: 10px solid #ffffff;
            filter: drop-shadow(0 -1px 0px rgba(0, 0, 0, 0.08));
        }

        .business-dropdown-content {
            display: flex;
        }

        .dropdown-column {
            padding: 8px 16px;
        }

        .apps-column {
            flex: 1;
            border-right: 1px solid var(--border-color);
        }

        .explore-column {
            flex: 2;
        }

        .dropdown-column h3 {
            font-size: 16px;
            padding: 8px 0;
            margin: 0;
        }

        .apps-column h4 {
            font-size: 12px;
            color: rgba(0, 0, 0, 0.6);
            margin: 16px 0 8px;
        }

        .app-item,
        .explore-item {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: var(--primary-text);
            padding: 8px;
            border-radius: 4px;
        }

        .app-item:hover,
        .explore-item:hover {
            background-color: var(--bg-color);
        }

        .app-item {
            font-size: 14px;
            gap: 12px;
        }

        .app-item i {
            font-size: 20px;
            color: var(--linkedin-blue);
            width: 24px;
            text-align: center;
        }

        .explore-item {
            flex-direction: column;
            align-items: flex-start;
        }

        .explore-item h4 {
            font-size: 14px;
            font-weight: 600;
            margin: 0;
            color: var(--primary-text);
        }

        .explore-item p {
            font-size: 12px;
            margin: 2px 0 0;
            color: rgba(0, 0, 0, 0.6);
        }

        /* Custom Scrollbar for Dropdown */
        .business-dropdown::-webkit-scrollbar {
            width: 8px;
        }

        .business-dropdown::-webkit-scrollbar-track {
            background: transparent;
        }

        .business-dropdown::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        .business-dropdown::-webkit-scrollbar-thumb:hover {
            background: #555;
        }


        /* --- Main Two-Column Layout --- */
        .messaging-container {
            max-width: 1128px;
            margin: 24px auto;
            display: flex;
            gap: 24px;
            /* height: calc(100vh - 53px - 48px); */
            /* Full height minus header and margins */
        }

        /* --- Left/Main Column: Messaging Area (Wrapper) --- */
        .main-content-area {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            /* Prevents flex items from overflowing */
            border: 1px solid var(--color-border);
            border-radius: 8px;
            background-color: var(--color-background-white);
        }

        .message-area {
            flex-grow: 1;
            display: flex;
            min-width: 0;
            /* Prevents flex items from overflowing */
            border: 1px solid var(--color-border);
            border-radius: 8px;
            background-color: var(--color-background-white);
        }

        /* --- Conversation List (inside main area) --- */
        .conversation-list {
            min-width: 320px;
            width: 35%;
            /* Relative width */
            max-width: 380px;
            /* Max width to not get too large */
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            border-right: 1px solid var(--color-border);
        }

        .list-header {
            padding: 12px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--color-border);
            flex-shrink: 0;
        }

        .list-header-left {
            display: flex;
        }

        .list-header h2 {
            font-size: 16px;
            font-weight: 600;
            margin: 0;
        }

        .list-header-icons {
            color: var(--color-text-secondary);
        }

        .list-header-icons i {
            margin-left: 16px;
        }

        .filter-area {
            padding: 8px 16px;
            border-bottom: 1px solid var(--color-border);
            display: flex;
            gap: 8px;
            background: var(--color-background-white);
        }

        .filter-button {
            background: #f3f2f0;
            border: 1px solid rgb(58, 58, 58);
            border-radius: 16px;
            padding: 6px 14px;
            font-size: 16px;
            font-weight: 600;
            color: var(--color-text-secondary);
            cursor: pointer;
            box-sizing: border-box;
            transition: background 0.2s, color 0.2s;
        }

        .filter-button.active {
            background: var(--color-green-active);
            color: #fff;
        }

        .filter-button:hover:not(.active) {
            outline: 1px solid rgb(58, 58, 58);
        }

        .search-bar-header {
            position: relative;
            display: flex;
            align-items: center;
            margin-left: 16px;
        }

        .search-bar-header .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--color-text-secondary);
            pointer-events: none;
        }

        .search-bar-header input {
            padding: 6px 12px 6px 36px;
            border-radius: 4px;
            border: 1px solid var(--color-border);
            background-color: var(--color-background-active);
            font-size: 14px;
            width: 180px;
        }

        .search-bar-header input:focus {
            outline: 2px solid var(--color-linkedin-blue);
        }

        .conversations-scroll-area {
            overflow-y: auto;
            /* overflow-x: hidden; */
            flex-grow: 1;
        }

        .conversation-item {
            display: flex;
            padding: 12px 16px;
            cursor: pointer;
            border-left: 3px solid transparent;
        }

        .conversation-item:hover {
            background-color: var(--color-background-hover);
        }

        .conversation-item.active {
            background-color: var(--color-background-active);
            border-left: 3px solid var(--color-green-active);
        }

        .avatar {
            position: relative;
        }

        .avatar img {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 12px;
        }

        .online-indicator {
            position: absolute;
            bottom: 2px;
            right: 12px;
            width: 12px;
            height: 12px;
            background-color: var(--color-green-active);
            border: 2px solid var(--color-background-white);
            border-radius: 50%;
        }

        .unread-indicator {
            position: absolute;
            top: -2px;
            right: 8px;
            background-color: #d11124;
            color: white;
            border-radius: 50%;
            min-width: 18px;
            height: 18px;
            font-size: 11px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--color-background-white);
        }

        .conversation-item.unread {
            background-color: #f0f8ff;
            border-left: 3px solid #d11124;
        }

        .conversation-item.unread:hover {
            background-color: #e6f3ff;
        }

        .convo-name.unread {
            font-weight: 700;
            color: #000;
        }

        .unread-count {
            background-color: #d11124;
            color: white;
            border-radius: 12px;
            padding: 2px 6px;
            font-size: 11px;
            font-weight: 600;
            min-width: 16px;
            text-align: center;
        }

        /* Animation for new message notifications */
        @keyframes slideInBounce {
            0% {
                transform: translateX(-10px);
                opacity: 0;
            }

            50% {
                transform: translateX(2px);
                opacity: 0.8;
            }

            100% {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .conversation-item.new-message {
            animation: slideInBounce 0.6s ease-out;
        }

        .conversation-details {
            flex-grow: 1;
            overflow: hidden;
        }

        .convo-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
        }

        .convo-name {
            font-size: 14px;
            font-weight: 600;
            white-space: nowrap;
        }

        .convo-time {
            font-size: 12px;
            color: var(--color-text-secondary);
            flex-shrink: 0;
        }

        .convo-preview {
            font-size: 14px;
            color: var(--color-text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 4px;
        }

        /* --- Chat Window (inside main area) --- */
        .chat-window {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            overflow: auto;
            background-color: var(--color-background-white);
        }

        .chat-header {
            padding: 12px 16px;
            border-bottom: 1px solid var(--color-border);
            flex-shrink: 0;
        }

        .chat-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }

        .chat-header p {
            margin: 0;
            font-size: 12px;
            color: var(--color-text-secondary);
        }

        .chat-body {
            flex-grow: 1;
            padding: 16px;
            overflow-y: auto;
            height: 200px;
        }

        .contact-info-banner {
            text-align: center;
            margin-bottom: 24px;
        }

        .contact-info-banner img {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            object-fit: cover;
        }

        .contact-info-banner h4 {
            margin: 8px 0 4px;
            font-size: 16px;
            font-weight: 600;
        }

        .contact-info-banner p {
            margin: 0;
            font-size: 14px;
            color: var(--color-text-secondary);
        }

        .date-divider {
            text-align: center;
            margin: 20px 0;
            position: relative;
        }

        .date-divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background-color: var(--color-border);
            z-index: 1;
        }

        .date-divider-text {
            background-color: var(--color-background-white);
            padding: 8px 16px;
            border-radius: 16px;
            font-size: 12px;
            font-weight: 600;
            color: var(--color-text-secondary);
            border: 1px solid var(--color-border);
            position: relative;
            z-index: 2;
        }

        .message-status {
            margin-left: 4px;
            font-size: 12px;
        }

        .message-status.sent {
            color: var(--color-text-secondary);
        }

        .message-status.read {
            color: #34b7f1;
        }

        .message-status i {
            font-size: 10px;
        }

        .message {
            display: flex;
            margin-bottom: 16px;
        }

        .message .avatar img {
            width: 40px;
            height: 40px;
        }

        .message-content {
            max-width: 75%;
        }

        .message-header {
            display: flex;
            align-items: baseline;
            margin-bottom: 4px;
        }

        .message-sender {
            font-weight: 600;
            font-size: 14px;
            margin-right: 8px;
        }

        .message-time {
            font-size: 12px;
            color: var(--color-text-secondary);
        }

        .message-bubble {
            background-color: #f2f2f2;
            padding: 8px 12px;
            border-radius: 0 8px 8px 8px;
            font-size: 14px;
            line-height: 1.4;
            position: relative;
        }

        .message-read-receipt {
            position: absolute;
            bottom: -18px;
            right: 0;
            font-size: 12px;
            color: var(--color-text-secondary);
        }

        .chat-footer {
            padding: 16px;
            border-top: 1px solid var(--color-border);
            flex-shrink: 0;
        }

        .message-input-area {
            border: 1px solid var(--color-border);
            border-radius: 8px;
            padding: 8px;
            background: #f2f2f2;
        }

        .message-input-area textarea {
            width: 100%;
            border: none;
            resize: none;
            background: #f2f2f2;
            font-family: inherit;
            font-size: 14px;
            min-height: 60px;
        }

        .message-input-area textarea:focus {
            outline: none;
        }

        .message-input-toolbar {
            margin-top: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .toolbar-left i {
            color: var(--color-text-secondary);
            font-size: 20px;
            margin-right: 16px;
            cursor: pointer;
        }

        .toolbar-right {
            display: flex;
            align-items: center;
        }

        .send-button {
            background-color: #004182;
            color: white;
            border: none;
            border-radius: 16px;
            padding: 6px 16px;
            font-weight: 600;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.2s ease;
        }

        .send-button:hover {
            background-color: #003366;
        }

        .send-button:active {
            background-color: #002244;
        }

        .toolbar-right i {
            color: var(--color-text-secondary);
            font-size: 20px;
            margin-left: 16px;
            cursor: pointer;
        }

        /* --- Right Column: Sidebar --- */
        .right-sidebar {
            min-width: 300px;
            width: 300px;
            /* Fixed width */
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .premium-card {
            background-color: var(--color-background-white);
            border: 1px solid var(--color-border);
            border-radius: 8px;
            padding: 12px;
        }

        .ad-card {
            border: 1px solid var(--color-border);
            border-radius: 8px;
        }

        .ad-card img {
            width: 100%;
            display: block;
            border-radius: 8px;
        }

        .premium-card h4 {
            font-size: 16px;
            font-weight: 600;
            margin: 0 0 12px 0;
        }

        .premium-card ul {
            padding-left: 20px;
        }

        .premium-card li {
            font-size: 14px;
            margin-bottom: 8px;
            color: var(--color-text-secondary);
        }

        .premium-card li::marker {
            color: var(--color-green-active);
        }

        .premium-button {
            width: 100%;
            padding: 8px;
            background-color: #fef8e8;
            border: 1px solid #EBEB27;
            color: #915907;
            font-weight: 600;
            border-radius: 16px;
            cursor: pointer;
            text-align: center;
            display: block;
            box-sizing: border-box;
            margin-top: 12px;
        }

        .premium-button:hover {
            background-color: #f7eecf;
        }

        .sidebar-footer {
            text-align: center;
            font-size: 12px;
            color: var(--color-text-secondary);
        }

        .sidebar-footer-links a {
            margin: 0 8px;
        }

        .sidebar-footer-links a:hover {
            color: var(--color-linkedin-blue);
            text-decoration: underline;
        }

        .sidebar-footer .copyright {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 16px;
        }

        .sidebar-footer .copyright span {
            font-weight: 600;
            font-size: 14px;
            margin-right: 4px;
        }

        .profile-dropdown {
            display: none;
            position: absolute;
            right: -20px;
            top: 100%;
            box-shadow: 0 3px 5px rgba(0, 0, 0, 0.219);
            border-radius: 8px 0 8px 8px;
            background: #fff;
            border: 1px solid #ccc;
            margin: 15px;
            width: 280px;
            z-index: 100;
        }

        .profile-container {
            position: relative;
        }

        .profile-contain {
            padding-bottom: 5px;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .profile-info p {
            font-size: 16px;
            font-weight: 600;
        }

        .profile-info span {
            font-size: 14px;
        }

        .profile-contain img {
            border-radius: 50%;
            width: 60px;
            height: 60px;
            object-fit: cover;
        }

        .profile-buttons {
            display: flex;
            gap: 5px;
        }

        .profile-buttons button {
            border: none;
            padding: 3px 10px;
            font-weight: 600;
            width: 50%;
            border-radius: 20px;
            cursor: pointer;
        }

        button.view {
            color: #0a66c2;
            border: 1px solid #0a66c2;
            transition: all ease-in-out;
        }

        button.view:hover {
            color: #033b74;
            outline: 1px solid #033b74;
        }

        button.verify {
            color: #fff;
            background: #0a66c2;
        }

        button.verify:hover {
            background: #033b74;
        }

        .account {
            padding: 12px 12px 6px;
            border-bottom: 1px solid #ccc;
        }

        .account h4 {
            margin-bottom: 5px;
        }

        .account p {
            margin-bottom: 5px;
            font-weight: 600;
            color: #ccc;
        }

        .account p a {
            color: #666666;
        }

        .account p a:hover {
            color: #0a66c2;
        }

        .account img {
            margin-right: 5px;
        }

        .profile-link {
            color: #666666;
            font-size: 15px;
        }

        .profile-link:hover {
            text-decoration: underline;
        }

        .manage {
            padding: 6px 12px;
            border-bottom: 1px solid #ccc;
        }

        .logout {
            padding: 6px 12px;
        }

        .profile-dropdown.show {
            display: block !important;
        }
    </style>
</head>

<body>
    <!-- Loader Overlay -->

    <div class="loader">
        <div class="container">
            <img src="images/linkedin.svg" alt="" />
            <div class="loader-bar">
                <div class="loader-fill"></div>
            </div>
        </div>
    </div>

    <div id="wrapper">
        <!-- Header Navigation -->
        <?php
        include('inc/header.php');
        ?>

        <!-- Main Content Area (2 Columns) -->
        <main class="messaging-container">

            <!-- Column 1: Main Messaging Area (contains list and chat) -->
            <div class="main-content-area">
                <div class="message-header-area">
                    <div class="list-header">
                        <div class="list-header-left">
                            <h2>Messaging</h2>
                            <div class="search-bar-header">
                                <i class="fas fa-search search-icon"></i>
                                <input type="text" id="searchInput" placeholder="Search messages">
                            </div>
                        </div>
                        <div class="list-header-icons">
                            <i class="fas fa-ellipsis-h"></i>
                            <i class="fas fa-edit"></i>
                        </div>
                    </div>
                    <div class="filter-area">
                        <button class="filter-button active">Focused</button>
                        <button class="filter-button">Jobs</button>
                        <button class="filter-button">Unread</button>
                        <button class="filter-button">My Connections</button>
                        <button class="filter-button">InMail</button>
                        <button class="filter-button">Starred</button>
                    </div>
                </div>
                <div class="message-area">
                    <aside class="conversation-list">
                        <div class="conversations-scroll-area">
                            <ul id="conversationList">
                                <?php foreach ($connections as $c): ?>
                                    <li class="conversation-item <?= $c['unread_count'] > 0 ? 'unread' : '' ?>" data-user-id="<?= $c['id'] ?>">
                                        <div class="avatar">
                                            <img src="<?= !empty($c['profile_pic']) ? $c['profile_pic'] : 'images/profile.jpg' ?>" alt="<?= htmlspecialchars($c['firstname'] . ' ' . $c['lastname']) ?>">
                                            <?php if ($c['is_online']): ?>
                                                <div class="online-indicator"></div>
                                            <?php endif; ?>
                                            <?php if ($c['unread_count'] > 0): ?>
                                                <div class="unread-indicator"><?= $c['unread_count'] > 9 ? '9+' : $c['unread_count'] ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="conversation-details">
                                            <div class="convo-header">
                                                <span class="convo-name <?= $c['unread_count'] > 0 ? 'unread' : '' ?>"><?= htmlspecialchars($c['firstname'] . ' ' . $c['lastname']) ?></span>
                                                <?php if ($c['unread_count'] > 0): ?>
                                                    <span class="unread-count"><?= $c['unread_count'] ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="convo-preview">&nbsp;</p>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </aside>
                    <section class="chat-window">
                        <div class="chat-header" id="chatHeader">
                            <h3>Select a conversation</h3>
                            <p>&nbsp;</p>
                        </div>
                        <div class="chat-body" id="chatBody">
                            <div class="contact-info-banner" id="contactInfoBanner">
                                <p>Select a user to start messaging.</p>
                            </div>
                        </div>
                        <form class="chat-footer" id="messageForm" style="display:none;" enctype="multipart/form-data">
                            <div class="message-input-area">
                                <textarea id="messageInput" placeholder="Write a message..." required></textarea>
                                <input type="file" id="mediaInput" name="media" accept="image/*,image/gif" style="display:none;" />
                                <div id="mediaPreview" style="margin-top:8px;"></div>
                            </div>
                            <div class="message-input-toolbar">
                                <div class="toolbar-left">
                                    <i class="fas fa-image" id="mediaBtn" style="cursor:pointer;"></i>
                                    <i class="fas fa-paperclip"></i><i class="fas fa-smile"></i>
                                </div>
                                <div class="toolbar-right"><button type="submit" class="send-button">Send</button>
                                    <i class="fas fa-ellipsis-h"></i>
                                </div>
                            </div>
                        </form>
                    </section>
                </div>
            </div>

            <!-- Column 2: Right Sidebar -->
            <aside class="right-sidebar">
                <div class="ad-card">
                    <img src="images/linkexads.png" alt="See who's hiring on LinkedIn">
                </div>
                <div class="premium-card">
                    <h4>Invest in Your Network</h4>
                    <ul>
                        <li>Message anyone with InMail</li>
                        <li>Get up to 11x more profile views</li>
                        <li>Stay ahead with exclusive insights</li>
                        <li>Plus! Get Super Duolingo and more for free. Terms apply.</li>
                    </ul>
                    <a href="#" class="premium-button">Try Premium for NGN0</a>
                </div>
                <div class="sidebar-footer">
                    <div class="sidebar-footer-links"><a href="#">About</a><a href="#">Accessibility</a><a href="#">Help
                            Center</a></div>
                    <div class="sidebar-footer-links"><a href="#">Privacy & Terms</a><a href="#">Ad Choices</a></div>
                    <div class="sidebar-footer-links"><a href="#">Advertising</a><a href="#">Business Services</a></div>
                    <div class="sidebar-footer-links"><a href="#">Get the LinkedIn app</a><a href="#">More</a></div>
                    <p class="copyright"><i class="fab fa-linkedin"></i> <span>LinkedIn</span> Corporation © 2025</p>
                </div>
            </aside>
        </main>
    </div>

    <script>
        const CURRENT_USER_ID = <?= json_encode($_SESSION['user_id']) ?>;

        // Loader functionality
        function hideLoaderAndShowWrapper() {
            const loader = document.querySelector('.loader');
            const wrapper = document.querySelector('#wrapper');
            if (loader) {
                loader.style.opacity = '0';
                setTimeout(() => {
                    loader.style.display = 'none';
                    if (wrapper) {
                        wrapper.style.display = 'block';
                        setTimeout(() => {
                            wrapper.style.opacity = '1';
                        }, 50);
                    }
                }, 500);
            } else if (wrapper) {
                wrapper.style.display = 'block';
                wrapper.style.opacity = '1';
            }
        }
        window.addEventListener('load', function() {
            setTimeout(hideLoaderAndShowWrapper, 1000);
        });
        // Fallback: always show wrapper after 3s in case of errors
        setTimeout(hideLoaderAndShowWrapper, 2000);

        // Profile dropdown functionality
        function toggleDropdown() {
            const dropdown = document.querySelector(".profile-dropdown");
            dropdown.classList.toggle("show");
        }

        window.onclick = function(event) {
            if (!event.target.matches(".dropbtn")) {
                const dropdowns = document.getElementsByClassName("profile-dropdown");
                for (let i = 0; i < dropdowns.length; i++) {
                    const openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains("show")) {
                        openDropdown.classList.remove("show");
                    }
                }
            }
        };
        document.addEventListener('DOMContentLoaded', function() {
            let currentUserId = <?= json_encode($user_id) ?>;
            let currentChatUserId = null;

            console.log('Message page loaded, currentUserId:', currentUserId);

            // Function to calculate relative time
            function getRelativeTime(dateString) {
                const now = new Date();
                const messageDate = new Date(dateString);
                const diffInSeconds = Math.floor((now - messageDate) / 1000);

                if (diffInSeconds < 60) {
                    return 'Just now';
                } else if (diffInSeconds < 3600) {
                    const minutes = Math.floor(diffInSeconds / 60);
                    return `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
                } else if (diffInSeconds < 86400) {
                    const hours = Math.floor(diffInSeconds / 3600);
                    return `${hours} hour${hours > 1 ? 's' : ''} ago`;
                } else if (diffInSeconds < 2592000) {
                    const days = Math.floor(diffInSeconds / 86400);
                    return `${days} day${days > 1 ? 's' : ''} ago`;
                } else if (diffInSeconds < 31536000) {
                    const months = Math.floor(diffInSeconds / 2592000);
                    return `${months} month${months > 1 ? 's' : ''} ago`;
                } else {
                    const years = Math.floor(diffInSeconds / 31536000);
                    return `${years} year${years > 1 ? 's' : ''} ago`;
                }
            }

            // Function to get date divider text
            function getDateDivider(dateString) {
                const now = new Date();
                const messageDate = new Date(dateString);
                const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                const yesterday = new Date(today);
                yesterday.setDate(yesterday.getDate() - 1);
                const messageDay = new Date(messageDate.getFullYear(), messageDate.getMonth(), messageDate.getDate());

                if (messageDay.getTime() === today.getTime()) {
                    return 'Today';
                } else if (messageDay.getTime() === yesterday.getTime()) {
                    return 'Yesterday';
                } else {
                    const daysDiff = Math.floor((today - messageDay) / (1000 * 60 * 60 * 24));
                    if (daysDiff < 7) {
                        const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                        return dayNames[messageDay.getDay()];
                    } else {
                        return messageDate.toLocaleDateString('en-US', {
                            month: 'short',
                            day: 'numeric',
                            year: messageDate.getFullYear() !== now.getFullYear() ? 'numeric' : undefined
                        });
                    }
                }
            }

            // Handle conversation click
            document.querySelectorAll('.conversation-item').forEach(item => {
                item.addEventListener('click', function() {
                    console.log('Conversation item clicked');
                    document.querySelectorAll('.conversation-item').forEach(i => i.classList.remove('active'));
                    this.classList.add('active');
                    const userId = this.getAttribute('data-user-id');
                    console.log('Selected userId:', userId);
                    currentChatUserId = userId;
                    loadConversation(userId);
                });
            });

            // Load conversation via AJAX
            function loadConversation(userId) {
                console.log('Loading conversation for userId:', userId);

                // Mark messages as read when opening conversation
                fetch('message.php?mark_read=1&with=' + userId)
                    .then(res => res.json())
                    .then(data => {
                        // Remove unread indicators from the conversation item
                        const conversationItem = document.querySelector('.conversation-item[data-user-id="' + userId + '"]');
                        if (conversationItem) {
                            conversationItem.classList.remove('unread');
                            const unreadIndicator = conversationItem.querySelector('.unread-indicator');
                            if (unreadIndicator) unreadIndicator.remove();
                            const unreadCount = conversationItem.querySelector('.unread-count');
                            if (unreadCount) unreadCount.remove();
                            const convoName = conversationItem.querySelector('.convo-name');
                            if (convoName) convoName.classList.remove('unread');
                        }
                    });

                fetch('message.php?fetch_messages=1&with=' + userId)
                    .then(res => {
                        console.log('Response status:', res.status);
                        return res.text(); // Get the raw response text first
                    })
                    .then(text => {
                        console.log('Raw response:', text);
                        try {
                            const data = JSON.parse(text);
                            console.log('Conversation data received:', data);
                            const chatHeader = document.getElementById('chatHeader');
                            const chatBody = document.getElementById('chatBody');
                            const messageForm = document.getElementById('messageForm');

                            console.log('Found elements:', {
                                chatHeader: !!chatHeader,
                                chatBody: !!chatBody,
                                messageForm: !!messageForm
                            });

                            const contact = document.querySelector('.conversation-item[data-user-id="' + userId + '"] .convo-name');
                            const contactName = contact ? contact.textContent : '';
                            chatHeader.innerHTML = `<h3>${contactName}</h3><p>Connected</p>`;
                            let html = '';
                            if (data.success && data.messages.length > 0) {
                                let currentDate = null;
                                data.messages.forEach(msg => {
                                    const isSender = msg.sender_id == currentUserId;
                                    const messageTime = msg.created_at ? getRelativeTime(msg.created_at) : 'Just now';

                                    // Add date divider if it's a new day
                                    const messageDate = msg.created_at ? new Date(msg.created_at).toDateString() : new Date().toDateString();
                                    if (currentDate !== messageDate) {
                                        currentDate = messageDate;
                                        const dateDividerText = msg.created_at ? getDateDivider(msg.created_at) : 'Today';
                                        html += `<div class="date-divider">
                                        <span class="date-divider-text">${dateDividerText}</span>
                                    </div>`;
                                    }

                                    // Message status indicators (WhatsApp style)
                                    let statusIndicator = '';
                                    if (isSender) {
                                        if (msg.is_read) {
                                            statusIndicator = '<span class="message-status read"><i class="fa-solid fa-check-double"></i></span>';
                                        } else {
                                            statusIndicator = '<span class="message-status sent"><i class="fas fa-check"></i></span>';
                                        }
                                    }

                                    html += `<div class="message ${isSender ? 'sender' : 'reciever'}">
                                    <div class="avatar"><img src="images/profile.jpg" alt=""></div>
                                    <div class="message-content">
                                        <div class="message-header">
                                            <span class="message-sender">${isSender ? 'You' : contactName}</span>
                                            <span class="message-time">${messageTime} ${statusIndicator}</span>
                                        </div>
                                        <div class="message-bubble">${msg.message ? msg.message : ''}
                                            ${msg.media ? `<br><img src="../${msg.media}" style="max-width:200px;max-height:200px;border-radius:8px;margin-top:6px;" />` : ''}
                                        </div>
                                    </div>
                                </div>`;
                                });
                            } else {
                                html = '<div class="contact-info-banner"><p>No messages yet. Say hello!</p></div>';
                            }
                            chatBody.innerHTML = html;

                            console.log('About to show message form');
                            messageForm.style.display = 'block';
                            console.log('Message form display style set to:', messageForm.style.display);

                            setTimeout(() => {
                                chatBody.scrollTop = chatBody.scrollHeight;
                            }, 100);
                        } catch (error) {
                            console.error('JSON parse error:', error);
                            console.error('Response text was:', text);
                        }
                    })
                    .catch(error => {
                        console.error('Error loading conversation:', error);
                    });
            }

            // Media upload preview logic
            const mediaBtn = document.getElementById('mediaBtn');
            const mediaInput = document.getElementById('mediaInput');
            const mediaPreview = document.getElementById('mediaPreview');

            if (mediaBtn) {
                mediaBtn.addEventListener('click', () => mediaInput.click());
            }

            if (mediaInput) {
                mediaInput.addEventListener('change', function() {
                    mediaPreview.innerHTML = '';
                    if (this.files && this.files[0]) {
                        const file = this.files[0];
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            mediaPreview.innerHTML = `<img src="${e.target.result}" style="max-width:120px;max-height:120px;border-radius:8px;" />`;
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }

            // Handle send message
            const messageForm = document.getElementById('messageForm');
            if (messageForm) {
                console.log('Message form found, adding submit listener');
                messageForm.addEventListener('submit', function(e) {
                    console.log('Form submit event triggered');
                    e.preventDefault();
                    const input = document.getElementById('messageInput');
                    const msg = input.value.trim();
                    console.log('Message text:', msg);
                    console.log('Media files:', mediaInput.files.length);
                    console.log('Current chat user ID:', currentChatUserId);

                    if (!msg && !mediaInput.files.length) {
                        console.log('No message or media to send');
                        return;
                    }
                    if (!currentChatUserId) {
                        console.log('No current chat user selected');
                        return;
                    }

                    const formData = new FormData();
                    formData.append('receiver_id', currentChatUserId);
                    formData.append('message', msg);
                    if (mediaInput.files.length) {
                        formData.append('media', mediaInput.files[0]);
                    }

                    console.log('Sending form data...');
                    fetch('message.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(res => res.text())
                        .then(text => {
                            console.log('Send response:', text);
                            try {
                                const data = JSON.parse(text);
                                if (data.success) {
                                    console.log('Message sent successfully');
                                    input.value = '';
                                    mediaInput.value = '';
                                    mediaPreview.innerHTML = '';
                                    loadConversation(currentChatUserId);
                                } else {
                                    console.error('Send failed:', data.error);
                                    alert(data.error || 'Failed to send message');
                                }
                            } catch (error) {
                                console.error('JSON parse error on send:', error);
                                console.error('Response text:', text);
                                alert('Error sending message');
                            }
                        })
                        .catch(error => {
                            console.error('Fetch error on send:', error);
                            alert('Error sending message');
                        });
                });

                // Also add click listener to send button
                const sendButton = messageForm.querySelector('.send-button');
                if (sendButton) {
                    console.log('Send button found, adding click listener');
                    sendButton.addEventListener('click', function(e) {
                        console.log('Send button clicked');
                        // Don't prevent default here, let the form submit handle it
                    });
                } else {
                    console.error('Send button not found!');
                }
            } else {
                console.error('Message form not found!');
            }

            console.log('Script loaded, conversation items found:', document.querySelectorAll('.conversation-item').length);

            // Update online status every 30 seconds
            setInterval(function() {
                fetch('message.php?update_activity=1')
                    .then(res => res.text())
                    .then(text => {
                        // Silently update activity
                    })
                    .catch(error => {
                        console.error('Error updating activity:', error);
                    });
            }, 30000);

            // Real-time message checking every 3 seconds
            setInterval(function() {
                checkForNewMessages();
            }, 3000);

            // Function to check for new messages in real-time
            function checkForNewMessages() {
                fetch('message.php?check_new_messages=1')
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            // Update conversation list with new unread counts
                            updateConversationListRealTime(data.connections);

                            // If there's a new message in the current conversation, reload it
                            if (currentChatUserId && data.new_messages && data.new_messages[currentChatUserId]) {
                                loadConversation(currentChatUserId);
                            }

                            // Update message status for sent messages
                            if (data.message_status) {
                                updateMessageStatus(data.message_status);
                            }

                            // Show notification for new messages from other conversations
                            if (data.new_messages) {
                                Object.keys(data.new_messages).forEach(userId => {
                                    if (userId != currentChatUserId && data.new_messages[userId] > 0) {
                                        showNewMessageNotification(userId, data.new_messages[userId]);
                                    }
                                });
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error checking for new messages:', error);
                    });
            }

            // Function to show notification for new messages
            function showNewMessageNotification(userId, count) {
                const conversationItem = document.querySelector('.conversation-item[data-user-id="' + userId + '"]');
                if (conversationItem) {
                    // Add a subtle animation to draw attention
                    conversationItem.classList.add('new-message');
                    setTimeout(() => {
                        conversationItem.classList.remove('new-message');
                    }, 600);
                }
            }

            // Function to update conversation list in real-time
            function updateConversationListRealTime(connections) {
                connections.forEach(c => {
                    const conversationItem = document.querySelector('.conversation-item[data-user-id="' + c.id + '"]');
                    if (conversationItem) {
                        // Update unread count
                        let unreadCount = conversationItem.querySelector('.unread-count');
                        let unreadIndicator = conversationItem.querySelector('.unread-indicator');

                        if (c.unread_count > 0) {
                            // Add or update unread indicators
                            conversationItem.classList.add('unread');
                            conversationItem.querySelector('.convo-name').classList.add('unread');

                            if (!unreadCount) {
                                const convoHeader = conversationItem.querySelector('.convo-header');
                                convoHeader.innerHTML += `<span class="unread-count">${c.unread_count > 9 ? '9+' : c.unread_count}</span>`;
                            } else {
                                unreadCount.textContent = c.unread_count > 9 ? '9+' : c.unread_count;
                            }

                            if (!unreadIndicator) {
                                const avatar = conversationItem.querySelector('.avatar');
                                avatar.innerHTML += `<div class="unread-indicator">${c.unread_count > 9 ? '9+' : c.unread_count}</div>`;
                            } else {
                                unreadIndicator.textContent = c.unread_count > 9 ? '9+' : c.unread_count;
                            }
                        } else {
                            // Remove unread indicators
                            conversationItem.classList.remove('unread');
                            conversationItem.querySelector('.convo-name').classList.remove('unread');
                            if (unreadCount) unreadCount.remove();
                            if (unreadIndicator) unreadIndicator.remove();
                        }
                    }
                });
            }

            // Function to update message status indicators
            function updateMessageStatus(messageStatus) {
                Object.keys(messageStatus).forEach(messageId => {
                    const status = messageStatus[messageId];
                    const messageElement = document.querySelector(`[data-message-id="${messageId}"]`);
                    if (messageElement) {
                        const statusElement = messageElement.querySelector('.message-status');
                        if (statusElement) {
                            if (status === 'read') {
                                statusElement.className = 'message-status read';
                                statusElement.innerHTML = '<i class="fa-solid fa-check-double"></i>';
                            } else if (status === 'delivered') {
                                statusElement.className = 'message-status sent';
                                statusElement.innerHTML = '<i class="fas fa-check"></i>';
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>

</html>