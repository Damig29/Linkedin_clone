<?php
session_start();
include '../inc/connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page if not logged in
    header('Location: ../join/login.php');
    exit;
}

// Fetch user information from database
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT firstname, lastname, profile_pic, cover_photo, location, bio FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Set session variables for user information
$_SESSION['user_name'] = $user['firstname'] . ' ' . $user['lastname'];
$_SESSION['user_title'] = !empty($user['bio']) ? $user['bio'] : '--';
// Set default profile image if none exists in database
$_SESSION['user_avatar'] = !empty($user['profile_pic']) ? $user['profile_pic'] : 'images/profile.jpg';
// Set user cover image
$_SESSION['user_cover_pic'] = !empty($user['cover_photo']) ? $user['cover_photo'] : null;
// Set user location
$_SESSION['user_location'] = !empty($user['location']) ? $user['location'] : '--';

// Fetch following count
$following_count = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM follows WHERE follower_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($following_count);
$stmt->fetch();
$stmt->close();

// Fetch invites sent count (pending connection requests sent by current user)
$invites_sent_count = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM follows WHERE follower_id = ? AND status = 'pending'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($invites_sent_count);
$stmt->fetch();
$stmt->close();

// Fetch connections count (accepted connection requests)
$connections_count = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM follows WHERE (follower_id = ? OR user_id = ?) AND status = 'accepted'");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$stmt->bind_result($connections_count);
$stmt->fetch();
$stmt->close();

// Fetch users with the 'regular' role (excluding the current user and already connected users)
$regular_users = [];
$sql = "SELECT u.id, u.firstname, u.lastname, u.profile_pic, u.bio, u.location
        FROM users u
        JOIN user_roles ur ON u.id = ur.user_id
        JOIN roles r ON ur.role_id = r.id
        WHERE r.role_name = 'regular' 
        AND u.id != ?
        AND u.id NOT IN (SELECT user_id FROM follows WHERE follower_id = ?)
        LIMIT 8";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $regular_users[] = $row;
}
$stmt->close();

// Mark all pending requests as seen for this user
$stmt = $conn->prepare("UPDATE follows SET seen = 1 WHERE user_id = ? AND status = 'pending' AND seen = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

// Mark all recently accepted connections as seen for this user
$stmt = $conn->prepare("UPDATE follows SET seen = 1 WHERE user_id = ? AND status = 'accepted' AND updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND seen = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

// Fetch pending connection requests (users who sent requests to current user)
$pending_requests = [];
$sql = "SELECT u.id, u.firstname, u.lastname, u.profile_pic, u.bio, u.location
        FROM users u
        JOIN follows f ON u.id = f.follower_id
        WHERE f.user_id = ? AND f.status = 'pending' AND f.seen = 0
        ORDER BY f.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pending_requests[] = $row;
}
$stmt->close();

// Fetch recently accepted connections
$accepted_connections = [];
$sql = "SELECT u.id, u.firstname, u.lastname, u.profile_pic, u.bio, u.location, f.updated_at
        FROM users u
        JOIN follows f ON u.id = f.follower_id
        WHERE f.user_id = ? AND f.status = 'accepted' AND f.updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND f.seen = 0
        ORDER BY f.updated_at DESC
        LIMIT 3";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $accepted_connections[] = $row;
}
$stmt->close();

// Check which users the current user has sent connection requests to
$sent_requests = [];
$sql = "SELECT user_id FROM follows WHERE follower_id = ? AND status = 'pending'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $sent_requests[] = $row['user_id'];
}
$stmt->close();

// Fetch users with the 'creator' role (excluding the current user and already followed users)
$creator_users = [];
$sql = "SELECT u.id, u.firstname, u.lastname, u.profile_pic, u.bio, u.location,
        (SELECT COUNT(*) FROM follows WHERE user_id = u.id) as follower_count
        FROM users u
        JOIN user_roles ur ON u.id = ur.user_id
        JOIN roles r ON ur.role_id = r.id
        WHERE r.role_name = 'creator' 
        AND u.id != ?
        AND u.id NOT IN (SELECT user_id FROM follows WHERE follower_id = ?)
        LIMIT 8";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $creator_users[] = $row;
}
$stmt->close();

// Add this to detect the current page for header highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../fontawesome-free-6.5.2-web/css/all.min.css">
    <link rel="icon" href="https://static.licdn.com/aero-v1/sc/h/al2o9zrvru7skd8hech3p_yTm">
    <title>My Network | LinkedIn</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* General Setup and Fonts */
        :root {
            --linkedin-blue: #0A66C2;
            --linkedin-bg-color: #f3f2ef;
            --card-bg-color: #ffffff;
            --text-color: rgba(0, 0, 0, 0.9);
            --text-color-secondary: rgba(0, 0, 0, 0.6);
            --border-color: #e0e0e0;
        }

        body {
            font-family: -apple-system, system-ui, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", "Fira Sans", Ubuntu, Oxygen, "Oxygen Sans", Cantarell, "Droid Sans", "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Lucida Grande", Helvetica, Arial, sans-serif;
            background-color: var(--linkedin-bg-color);
            margin: 0;
            /* padding-top: 52px; */
            color: var(--text-color);
        }

        a {
            text-decoration: none;
            color: var(--text-color-secondary);
        }

        /* Header */
        .header {
            background-color: #ffffff;
            padding: 0 24px;
            border-bottom: 1px solid #e0e0e0;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            justify-content: space-between;
            align-items: center;
            max-width: 1128px;
            margin: 0 auto;
            display: flex;
            height: 52px;
        }

        .header-left {
            display: flex;
            align-items: center;
        }

        .linkedin-logo i {
            font-size: 34px;
            margin-right: 8px;
            color: var(--linkedin-blue);
        }

        .search-bar {
            position: relative;
        }

        .search-bar i {
            position: absolute;
            left: 12px;
            top: 50%;
            font-size: 14px;
            transform: translateY(-50%);
            color: var(--text-color-secondary);
        }

        .search-bar input {
            background-color: #eef3f8;
            border: none;
            border-radius: 4px;
            padding: 0 12px 0 40px;
            height: 34px;
            width: 280px;
            font-size: 14px;
        }

        .header-right {
            display: flex;
            align-items: center;
            height: 100%;
        }

        .nav-item {
            justify-content: center;
            flex-direction: column;
            text-decoration: none;
            align-items: center;
            padding: 0 12px;
            font-size: 12px;
            display: flex;
            height: 100%;
            opacity: 0.7;
            min-width: 80px;
            box-sizing: border-box;
            color: var(--text-color);
            border-bottom: 2px solid transparent;
        }

        .nav-item img {
            margin-bottom: 3px;
        }

        .nav-item:hover {
            opacity: 1;
        }

        .nav-item.active {
            opacity: 1;
            color: var(--text-color);
            border-bottom: 2px solid black;
        }

        .nav-profile-pic {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            margin-bottom: 3px;
        }

        .dropdown span i {
            font-size: 12px;
            margin-left: 2px;
        }

        .nav-divider {
            height: 52px;
            width: 1px;
            background-color: #e0e0e0;
            margin: 0 4px;
        }

        .nav-premium {
            max-width: 100px;
            font-size: 12px;
            color: #915907;
            text-align: center;
            text-decoration: underline;
            cursor: pointer;
            padding: 0 12px;
        }

        .nav-premium:hover {
            text-decoration: none;
        }

        /* For Business Dropdown Styles */
        .nav-item-wrapper {
            position: relative;
            display: flex;
            height: 100%;
        }

        .business-dropdown {
            top: calc(100% + 10px);
            position: absolute;
            display: none;
            right: 80px;
            width: 580px;
            z-index: 101;
            overflow-y: auto;
            border-radius: 8px;
            background-color: #ffffff;
            border: 1px solid #e0e0e0;
            max-height: calc(100vh - 70px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .business-dropdown.show {
            display: block;
            /* Shown with JS */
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
            border-right: 1px solid #e0e0e0;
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
            color: var(--text-color-secondary);
            margin: 16px 0 8px;
        }

        .app-item,
        .explore-item {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: var(--text-color);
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
            color: var(--text-color);
        }

        .explore-item p {
            font-size: 12px;
            margin: 2px 0 0;
            color: var(--text-color-secondary);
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

        /* Main Content Layout */
        .main-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 24px;
            max-width: 1128px;
            margin: 24px auto;
            padding: 0 24px;
            align-items: start;
        }

        /* Generic Card Style */
        .card {
            background-color: var(--card-bg-color);
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 8px;
            overflow: hidden;
        }

        .card-body {
            padding: 12px;
        }

        /* Left Sidebar */
        .left-sidebar {
            position: sticky;
            top: 76px;
            /* Header height + margin */
        }

        .network-title {
            font-size: 16px;
            font-weight: 600;
            margin: 0 0 8px 0;
        }

        .network-stats {
            display: flex;
            justify-content: space-between;
        }

        .network-stats a {
            display: flex;
            flex-direction: column;
            padding: 4px 0;
            color: var(--text-color);
            font-size: 13px;
        }

        .network-stats span {
            color: var(--linkedin-blue);
            font-size: 24px;
            font-weight: 600;
        }

        .show-more {
            display: block;
            margin-top: 8px;
            text-align: center;
            font-size: 14px;
            color: var(--text-color);
            padding: 8px;
            border-top: 1px solid #e0e0e0;
            margin: 8px -12px -12px -12px;
            font-weight: 600;
        }

        .show-more:hover {
            background-color: #f3f2ef;
        }

        .ad-card img {
            width: 100%;
            display: block;
        }

        .ad-card .ad-header {
            text-align: right;
            padding: 4px 8px;
            font-size: 12px;
            color: var(--text-color-secondary);
        }

        .ad-card .ad-header i {
            cursor: pointer;
            margin-left: 4px;
        }

        .ad-card .ad-content {
            text-align: center;
            font-size: 14px;
        }

        .premium-promo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin: 16px 0;
        }

        .premium-promo img {
            width: 70px;
            height: 70px;
        }

        .promo-text {
            font-weight: 600;
        }

        .btn:not(.btn-connect) {
            border-radius: 24px;
            padding: 10px 20px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid;
            background-color: transparent;
        }

        .btn-outline {
            color: var(--linkedin-blue);
            border-color: var(--linkedin-blue);
        }

        .btn-outline:hover {
            background-color: rgba(10, 102, 194, 0.1);
            border-width: 2px;
        }

        .sidebar-footer {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            padding: 16px;
            font-size: 12px;
        }

        .sidebar-footer a {
            color: var(--text-color-secondary);
        }

        .sidebar-footer a:hover {
            text-decoration: underline;
            color: var(--linkedin-blue);
        }

        .copyright {
            display: flex;
            align-items: center;
            font-size: 12px;
            margin-top: 8px;
            color: var(--text-color);
            font-weight: 600;
        }

        .copyright img {
            height: 14px;
            margin-right: 4px;
        }

        /* Right Content */
        .invitation-notification {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            font-size: 16px;
        }

        .invitation-notification a {
            font-weight: 600;
        }

        .requesting-connection {
            gap: 10px;
            margin-top: 16px;
            justify-content: space-between;
        }

        .invite-completion {
            padding: 16px;
            margin: 0;
            background-color: #0a66c207;
            border-top: 1px solid #e0e0e0;
        }

        .invite-completion div {
            display: flex;
            align-items: center;
        }

        .accepted-connection img {
            width: 28px;
            height: 28px;
            object-fit: cover;
            border-radius: 50%;
        }

        .accepted-connection {
            font-size: 14px;
            gap: 10px;
        }

        .requesting-connection img {
            width: 40px;
            height: 40px;
            margin-right: 10px;
            object-fit: cover;
            border-radius: 50%;
        }

        .requesting-connection p {
            font-size: 16px;
            margin: 0;
            font-weight: 600;
        }

        .requesting-connection span {
            font-size: 12px;
        }

        .requesting-connection .btn {
            font-size: 14px;
            padding: 8px 16px;
        }

        .btn-grey {
            border-radius: 20px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid transparent;
            color: #4e4e4e;
            background-color: transparent;
        }

        .btn-grey:hover {
            background-color: #ececec;
        }

        .suggestions-card {
            padding: 16px;
        }

        .suggestions-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .suggestions-header h4 {
            margin: 0;
            font-size: 16px;
            font-weight: 400;
            color: var(--text-color-secondary);
        }

        .suggestions-header a {
            font-weight: 600;
        }

        .suggestions-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }

        /* User Card */
        .user-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
            text-align: center;
            position: relative;
            transition: box-shadow 0.2s;
        }

        .user-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .user-card-background {
            height: 56px;
            background-size: cover;
            background-position: center;
        }

        .close-btn {
            position: absolute;
            top: 8px;
            right: 8px;
            background: rgba(0, 0, 0, 0.6);
            color: white;
            border: none;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-btn:hover {
            background: rgba(0, 0, 0, 0.8);
            color: white;
        }

        .user-profile-pic {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            border: 2px solid white;
            margin-top: -48px;
            object-fit: cover;
            position: relative;
            background-color: white;
        }

        .user-card-info {
            padding: 12px;
            padding-top: 8px;
        }

        .user-card-info h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }

        .user-card-info h3:hover {
            text-decoration: underline;
            color: var(--linkedin-blue);
        }

        .verified-icon {
            color: #8f5849;
            font-size: 14px;
            vertical-align: middle;
        }

        .user-card-info p {
            font-size: 14px;
            color: var(--text-color-secondary);
            margin: 4px 0 12px 0;
            height: 3em;
            /* Limit to 2 lines */
            overflow: hidden;
        }

        .mutual-connection {
            font-size: 12px;
            color: var(--text-color-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            margin-bottom: 12px;
        }

        .mutual-connection img {
            width: 16px;
            height: 16px;
            border-radius: 50%;
        }

        .btn-connect {
            border-radius: 24px;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid;
            background-color: transparent;
        }

        .btn-connect {
            width: 100%;
            color: var(--linkedin-blue);
            border-color: var(--linkedin-blue);
        }

        .btn-connect i {
            margin-right: 4px;
        }

        .btn-connect:hover {
            color: #004182;
            background-color: #EAF5FF;
            border-color: #004182;
            outline: 1px solid #004182;
            /* box-shadow: inset 0 0 0 1px var(--linkedin-blue); */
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
        <!-- Header -->
        <?php
        include('inc/header.php');
        ?>

        <!-- Main Content -->
        <main class="main-container">
            <!-- Left Sidebar -->
            <aside class="left-sidebar">
                <div class="card">
                    <div class="card-body">
                        <h2 class="network-title">Network overview</h2>
                        <div class="network-stats">
                            <a href="#" class="invites-sent" id="invites-sent-link"><span id="invites-sent-count"><?php echo $invites_sent_count; ?></span> Invites sent</a>
                            <a href="#" class="connections"><span id="connections-count"><?php echo $connections_count; ?></span> Connections</a>
                            <a href="#" class="following"><span><?php echo $following_count; ?></span> Following</a>
                        </div>
                        <a href="#" class="show-more">Show more <i class="fas fa-chevron-down"></i></a>
                    </div>
                </div>
                <div id="sent-invites-list" style="display:none;"></div>
                <div class="card ad-card">
                    <img src="images/linkexads.png" alt="">
                </div>
                <footer class="sidebar-footer">
                    <a href="#">About</a>
                    <a href="#">Accessibility</a>
                    <a href="#">Help Center</a>
                    <a href="#">Privacy & Terms <i class="fas fa-chevron-down"></i></a>
                    <a href="#">Ad Choices</a>
                    <a href="#">Advertising</a>
                    <a href="#">Business Services <i class="fas fa-chevron-down"></i></a>
                    <a href="#">Get the LinkedIn app</a>
                    <a href="#">More</a>
                    <div class="copyright">
                        <img src="images/linkedin.svg" alt="LinkedIn Logo">
                        <span>LinkedIn Corporation © 2024</span>
                    </div>
                </footer>
            </aside>

            <!-- Right Content Area -->
            <section class="right-content">
                <div class="card invitations-card">
                    <div class="invitation-notification">
                        <span><?php echo count($pending_requests) > 0 ? count($pending_requests) . ' pending invitation' . (count($pending_requests) > 1 ? 's' : '') : 'No pending invitations'; ?></span>
                        <a href="#">Manage</a>
                    </div>
                    <?php if (!empty($accepted_connections)): ?>
                        <div class="invite-completion">
                            <?php foreach ($accepted_connections as $connection): ?>
                                <div class="accepted-connection">
                                    <img src="<?php echo !empty($connection['profile_pic']) ? $connection['profile_pic'] : 'images/profile.jpg'; ?>" alt="">
                                    <span><?php echo htmlspecialchars($connection['firstname'] . ' ' . $connection['lastname']); ?> accepted your invitation</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($pending_requests)): ?>
                        <div class="invite-completion">
                            <?php foreach ($pending_requests as $request): ?>
                                <div class="requesting-connection">
                                    <div class="profile-requesting-connection">
                                        <img src="<?php echo !empty($request['profile_pic']) ? $request['profile_pic'] : 'images/profile.jpg'; ?>" alt="">
                                        <div style="display: block;">
                                            <p><?php echo htmlspecialchars($request['firstname'] . ' ' . $request['lastname']); ?></p>
                                            <span><?php echo !empty($request['bio']) ? htmlspecialchars($request['bio']) : '--'; ?></span>
                                        </div>
                                    </div>
                                    <div class="request-action-button">
                                        <button class="btn btn-grey ignore-btn" data-user-id="<?php echo $request['id']; ?>">Ignore</button>
                                        <button class="btn btn-outline accept-btn" data-user-id="<?php echo $request['id']; ?>">Accept</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card suggestions-card">
                    <div class="suggestions-header">
                        <h4>People you may know</h4>
                        <a href="#">Show all</a>
                    </div>
                    <div class="suggestions-grid">
                        <?php foreach ($regular_users as $user): ?>
                            <div class="user-card">
                                <div class="user-card-background" style="background-image: url('images/cover-profile.svg');"></div>
                                <button class="close-btn"><i class="fas fa-times"></i></button>
                                <img src="<?php echo !empty($user['profile_pic']) ? $user['profile_pic'] : 'images/profile.jpg'; ?>" alt="<?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?>" class="user-profile-pic">
                                <div class="user-card-info">
                                    <h3><?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?></h3>
                                    <p class="user-title"><?php echo !empty($user['bio']) ? htmlspecialchars($user['bio']) : '--'; ?></p>
                                    <div class="mutual-connection">
                                        <img src="images/profile.jpg" alt="Mutual Connection">
                                        <span class="mutual-connection-text">Mutual connection</span>
                                    </div>
                                    <button class="btn btn-connect connect-btn" data-user-id="<?php echo $user['id']; ?>"><i class="fas fa-user-plus"></i> Connect</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="card suggestions-card">
                    <div class="suggestions-header">
                        <h4>Creators to follow</h4>
                        <a href="#">Show all</a>
                    </div>
                    <div class="suggestions-grid">
                        <?php foreach ($creator_users as $creator): ?>
                            <div class="user-card">
                                <div class="user-card-background" style="background-image: url('images/cover-profile.svg');"></div>
                                <button class="close-btn"><i class="fas fa-times"></i></button>
                                <img src="<?php echo !empty($creator['profile_pic']) ? $creator['profile_pic'] : 'images/profile.jpg'; ?>" alt="<?php echo htmlspecialchars($creator['firstname'] . ' ' . $creator['lastname']); ?>" class="user-profile-pic">
                                <div class="user-card-info">
                                    <h3><?php echo htmlspecialchars($creator['firstname'] . ' ' . $creator['lastname']); ?></h3>
                                    <p class="user-title"><?php echo !empty($creator['bio']) ? htmlspecialchars($creator['bio']) : '--'; ?></p>
                                    <div class="follower-count">
                                        <span><?php echo $creator['follower_count']; ?> followers</span>
                                    </div>
                                    <button class="btn btn-connect follow-btn" data-user-id="<?php echo $creator['id']; ?>"><i class="fas fa-user-plus"></i> Follow</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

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
        document.addEventListener('DOMContentLoaded', () => {
            // Select all close buttons on the user suggestion cards
            const closeButtons = document.querySelectorAll('.user-card .close-btn');

            // Add a click event listener to each button
            closeButtons.forEach(button => {
                button.addEventListener('click', (event) => {
                    // Find the parent .user-card element and hide it
                    const card = event.target.closest('.user-card');
                    if (card) {
                        card.style.display = 'none';
                    }
                });
            });

            // Follow button functionality (for creators)
            const followButtons = document.querySelectorAll('.follow-btn');
            followButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const userId = this.getAttribute('data-user-id');
                    const button = this;

                    // Send follow request (type=follow)
                    fetch('follow_user.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: 'action=follow&user_id=' + userId + '&type=follow'
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Change button text and disable it
                                button.innerHTML = '<i class="fas fa-check"></i> Following';
                                button.style.backgroundColor = '#057642';
                                button.style.color = 'white';
                                button.style.borderColor = '#057642';
                                button.disabled = true;

                                // Update the 'Following' count (not Connections)
                                const followingCount = document.querySelector('.following span');
                                if (followingCount) {
                                    const currentCount = parseInt(followingCount.textContent);
                                    followingCount.textContent = currentCount + 1;
                                }

                                // Hide the card after a short delay
                                setTimeout(() => {
                                    const card = button.closest('.user-card');
                                    if (card) {
                                        card.style.display = 'none';
                                    }
                                }, 1000);
                            } else {
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('An error occurred while following the user.');
                        });
                });
            });

            // --- NEW: Logic for the "For Business" dropdown ---
            const businessLink = document.getElementById('business-link');
            const businessDropdown = document.getElementById('business-dropdown');

            if (businessLink && businessDropdown) {
                businessLink.addEventListener('click', (event) => {
                    event.preventDefault();
                    businessDropdown.classList.toggle('show');
                });

                // Close the dropdown if clicking outside of it
                window.addEventListener('click', (event) => {
                    if (!businessLink.contains(event.target) && !businessDropdown.contains(event.target)) {
                        businessDropdown.classList.remove('show');
                    }
                });
            }

            // Connect button functionality (for regular users)
            const connectButtons = document.querySelectorAll('.connect-btn');
            connectButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const userId = this.getAttribute('data-user-id');
                    const button = this;

                    // Send connection request (type=connection)
                    fetch('follow_user.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: 'action=follow&user_id=' + userId + '&type=connection'
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Change button to pending state
                                button.innerHTML = '<i class="fas fa-clock"></i> Pending';
                                button.style.backgroundColor = 'transparent';
                                button.style.color = '#666666';
                                button.style.borderColor = '#666666';
                                button.disabled = true;
                                button.classList.remove('btn-connect');
                                button.classList.add('btn-grey');

                                // Update invites sent count
                                const invitesCount = document.getElementById('invites-sent-count');
                                if (invitesCount) {
                                    const currentCount = parseInt(invitesCount.textContent);
                                    invitesCount.textContent = currentCount + 1;
                                }
                            } else {
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('An error occurred while sending connection request.');
                        });
                });
            });

            // Accept connection request functionality
            const acceptButtons = document.querySelectorAll('.accept-btn');
            acceptButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const userId = this.getAttribute('data-user-id');
                    const button = this;
                    const requestingDiv = button.closest('.requesting-connection');

                    fetch('follow_user.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: 'action=accept&user_id=' + userId
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Remove the requesting connection div
                                requestingDiv.remove();

                                // Update pending invitations count
                                const pendingCount = document.querySelectorAll('.requesting-connection').length;
                                const notificationSpan = document.querySelector('.invitation-notification span');
                                if (pendingCount === 0) {
                                    notificationSpan.textContent = 'No pending invitations';
                                } else {
                                    notificationSpan.textContent = pendingCount + ' pending invitation' + (pendingCount > 1 ? 's' : '');
                                }

                                // Update connections count
                                const connectionsCount = document.getElementById('connections-count');
                                const currentConnections = parseInt(connectionsCount.textContent);
                                connectionsCount.textContent = currentConnections + 1;
                            } else {
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('An error occurred while accepting the connection.');
                        });
                });
            });

            // Ignore connection request functionality
            const ignoreButtons = document.querySelectorAll('.ignore-btn');
            ignoreButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const userId = this.getAttribute('data-user-id');
                    const button = this;
                    const requestingDiv = button.closest('.requesting-connection');

                    fetch('follow_user.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: 'action=ignore&user_id=' + userId
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Remove the requesting connection div
                                requestingDiv.remove();

                                // Update pending invitations count
                                const pendingCount = document.querySelectorAll('.requesting-connection').length;
                                const notificationSpan = document.querySelector('.invitation-notification span');
                                if (pendingCount === 0) {
                                    notificationSpan.textContent = 'No pending invitations';
                                } else {
                                    notificationSpan.textContent = pendingCount + ' pending invitation' + (pendingCount > 1 ? 's' : '');
                                }
                            } else {
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('An error occurred while ignoring the connection.');
                        });
                });
            });
        });

        // Profile dropdown functionality
        function toggleDropdown() {
            const dropdown = document.querySelector(".profile-dropdown");
            dropdown.classList.toggle("show");
        }

        document.getElementById('profile-link').addEventListener('click', function(e) {
            e.preventDefault();
            toggleDropdown();
        });

        window.onclick = function(event) {
            if (!event.target.matches('.profile-icon') && !event.target.matches('.profile-link') && !event.target.matches('.dropbtn')) {
                const dropdowns = document.getElementsByClassName("profile-dropdown");
                for (let i = 0; i < dropdowns.length; i++) {
                    const openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains("show")) {
                        openDropdown.classList.remove("show");
                    }
                }
            }
        };

        // --- Dynamic User Card Loading ---
        // Helper to get all user IDs currently shown in a grid
        function getShownUserIds(gridSelector) {
            return Array.from(document.querySelectorAll(gridSelector + ' .user-card .connect-btn, ' + gridSelector + ' .user-card .follow-btn'))
                .map(btn => btn.getAttribute('data-user-id'));
        }

        // Function to create a user card element for regular users
        function createRegularUserCard(user) {
            const card = document.createElement('div');
            card.className = 'user-card';
            card.innerHTML = `
                <div class="user-card-background" style="background-image: url('images/cover-profile.svg');"></div>
                <button class="close-btn"><i class="fas fa-times"></i></button>
                <img src="${user.profile_pic ? user.profile_pic : 'images/profile.jpg'}" alt="${user.firstname} ${user.lastname}" class="user-profile-pic">
                <div class="user-card-info">
                    <h3>${user.firstname} ${user.lastname}</h3>
                    <p class="user-title">${user.bio ? user.bio : '--'}</p>
                    <div class="mutual-connection">
                        <img src="images/profile.jpg" alt="Mutual Connection">
                        <span class="mutual-connection-text">Mutual connection</span>
                    </div>
                    <button class="btn btn-connect connect-btn" data-user-id="${user.id}"><i class="fas fa-user-plus"></i> Connect</button>
                </div>
            `;
            // Add close button event
            card.querySelector('.close-btn').addEventListener('click', function(event) {
                card.remove();
                fetchNextUser('regular', card.parentElement);
            });
            // Add connect button event (reuse your existing logic)
            card.querySelector('.connect-btn').addEventListener('click', function() {
                const userId = this.getAttribute('data-user-id');
                const button = this;
                fetch('follow_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=follow&user_id=' + userId + '&type=connection'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        button.innerHTML = '<i class="fas fa-clock"></i> Pending';
                        button.style.backgroundColor = 'transparent';
                        button.style.color = '#666666';
                        button.style.borderColor = '#666666';
                        button.disabled = true;
                        button.classList.remove('btn-connect');
                        button.classList.add('btn-grey');
                        const invitesCount = document.getElementById('invites-sent-count');
                        if (invitesCount) {
                            const currentCount = parseInt(invitesCount.textContent);
                            invitesCount.textContent = currentCount + 1;
                        }
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while sending connection request.');
                });
            });
            return card;
        }

        // Function to create a user card element for creators
        function createCreatorUserCard(user) {
            const card = document.createElement('div');
            card.className = 'user-card';
            card.innerHTML = `
                <div class="user-card-background" style="background-image: url('images/cover-profile.svg');"></div>
                <button class="close-btn"><i class="fas fa-times"></i></button>
                <img src="${user.profile_pic ? user.profile_pic : 'images/profile.jpg'}" alt="${user.firstname} ${user.lastname}" class="user-profile-pic">
                <div class="user-card-info">
                    <h3>${user.firstname} ${user.lastname}</h3>
                    <p class="user-title">${user.bio ? user.bio : '--'}</p>
                    <div class="follower-count">
                        <span>${user.follower_count} followers</span>
                    </div>
                    <button class="btn btn-connect follow-btn" data-user-id="${user.id}"><i class="fas fa-user-plus"></i> Follow</button>
                </div>
            `;
            // Add close button event
            card.querySelector('.close-btn').addEventListener('click', function(event) {
                card.remove();
                fetchNextUser('creator', card.parentElement);
            });
            // Add follow button event (reuse your existing logic)
            card.querySelector('.follow-btn').addEventListener('click', function() {
                const userId = this.getAttribute('data-user-id');
                const button = this;
                fetch('follow_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=follow&user_id=' + userId + '&type=follow'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        button.innerHTML = '<i class="fas fa-check"></i> Following';
                        button.style.backgroundColor = '#057642';
                        button.style.color = 'white';
                        button.style.borderColor = '#057642';
                        button.disabled = true;
                        const followingCount = document.querySelector('.following span');
                        if (followingCount) {
                            const currentCount = parseInt(followingCount.textContent);
                            followingCount.textContent = currentCount + 1;
                        }
                        setTimeout(() => {
                            const card = button.closest('.user-card');
                            if (card) {
                                card.style.display = 'none';
                                fetchNextUser('creator', card.parentElement);
                            }
                        }, 1000);
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while following the user.');
                });
            });
            return card;
        }

        // Fetch next user and append to grid
        function fetchNextUser(type, grid) {
            const gridSelector = type === 'regular' ? '.suggestions-card:nth-of-type(1) .suggestions-grid' : '.suggestions-card:nth-of-type(2) .suggestions-grid';
            const shownIds = getShownUserIds(gridSelector);
            const formData = new URLSearchParams();
            formData.append('type', type);
            shownIds.forEach(id => formData.append('shown_ids[]', id));
            fetch('fetch_more_users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData.toString()
            })
            .then(response => response.json())
            .then(data => {
                if (data.user) {
                    let newCard;
                    if (type === 'regular') {
                        newCard = createRegularUserCard(data.user);
                    } else {
                        newCard = createCreatorUserCard(data.user);
                    }
                    grid.appendChild(newCard);
                }
            });
        }

        // Update close button logic for user cards (both grids)
        document.addEventListener('DOMContentLoaded', () => {
            // Regular users grid
            document.querySelectorAll('.suggestions-card:nth-of-type(1) .user-card .close-btn').forEach(button => {
                button.addEventListener('click', function(event) {
                    const card = event.target.closest('.user-card');
                    if (card) {
                        card.remove();
                        fetchNextUser('regular', card.parentElement);
                    }
                });
            });
            // Creators grid
            document.querySelectorAll('.suggestions-card:nth-of-type(2) .user-card .close-btn').forEach(button => {
                button.addEventListener('click', function(event) {
                    const card = event.target.closest('.user-card');
                    if (card) {
                        card.remove();
                        fetchNextUser('creator', card.parentElement);
                    }
                });
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            const invitesSentLink = document.getElementById('invites-sent-link');
            const sentInvitesList = document.getElementById('sent-invites-list');
            invitesSentLink.addEventListener('click', function(e) {
                e.preventDefault();
                if (sentInvitesList.style.display === 'block') {
                    sentInvitesList.style.display = 'none';
                    sentInvitesList.innerHTML = '';
                    return;
                }
                fetch('fetch_sent_invites.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data && data.invites && data.invites.length > 0) {
                            sentInvitesList.innerHTML = data.invites.map(user => `
                                <div class="sent-invite-item" style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #eee;">
                                    <img src="${user.profile_pic ? user.profile_pic : 'images/profile.jpg'}" alt="${user.firstname} ${user.lastname}" style="width:40px;height:40px;border-radius:50%;object-fit:cover;">
                                    <div style="flex:1;">
                                        <span style="font-weight:600;">${user.firstname} ${user.lastname}</span>
                                    </div>
                                    <button class="btn btn-grey" style="margin-left:auto;cursor:default;">Pending</button>
                                </div>
                            `).join('');
                            sentInvitesList.style.display = 'block';
                        } else {
                            sentInvitesList.innerHTML = '<div style="padding:10px 0;color:#888;">No invites sent.</div>';
                            sentInvitesList.style.display = 'block';
                        }
                    });
            });
        });
    </script>
</body>

</html>