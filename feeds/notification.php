<?php
session_start();
require_once '../inc/connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../join/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Add this to detect the current page for header highlighting
$current_page = basename($_SERVER['PHP_SELF']);

// Handle mark as read
if (isset($_POST['mark_read']) && isset($_POST['notif_id'])) {
    $notif_id = (int)$_POST['notif_id'];
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notif_id, $user_id);
    $stmt->execute();
    $stmt->close();
    header('Location: notification.php');
    exit;
}
// Handle mark as unread
if (isset($_POST['mark_unread']) && isset($_POST['notif_id'])) {
    $notif_id = (int)$_POST['notif_id'];
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 0 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notif_id, $user_id);
    $stmt->execute();
    $stmt->close();
    header('Location: notification.php');
    exit;
}
// Handle delete
if (isset($_POST['delete']) && isset($_POST['notif_id'])) {
    $notif_id = (int)$_POST['notif_id'];
    $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notif_id, $user_id);
    $stmt->execute();
    $stmt->close();
    header('Location: notification.php');
    exit;
}

// Fetch notifications for the user
$notifications = [];
$stmt = $conn->prepare("SELECT id, type, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}
$stmt->close();

// Fetch user info for aside if not set in session
if (!isset($_SESSION['user_name']) || !isset($_SESSION['user_title']) || !isset($_SESSION['user_avatar']) || !isset($_SESSION['user_location'])) {
    $stmt = $conn->prepare("SELECT firstname, lastname, profile_pic, location, bio FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $_SESSION['user_name'] = $user['firstname'] . ' ' . $user['lastname'];
    $_SESSION['user_title'] = !empty($user['bio']) ? $user['bio'] : '--';
    $_SESSION['user_avatar'] = !empty($user['profile_pic']) ? $user['profile_pic'] : 'images/profile.jpg';
    $_SESSION['user_location'] = !empty($user['location']) ? $user['location'] : '--';
    $stmt->close();
}

// Helper function to get 'time ago' string
function timeAgo($datetime)
{
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    if ($diff < 60) {
        return $diff . ' seconds ago';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $timestamp);
    }
}
?>





<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | LinkedIn</title>
    <link rel="stylesheet" href="../fontawesome-free-6.5.2-web/css/all.min.css">
    <link rel="icon" href="https://static.licdn.com/aero-v1/sc/h/al2o9zrvru7skd8hech3p_ybat">
    <link rel="stylesheet" href="style.css">
    <style>
        /* General Styles & Variables */
        :root {
            --bg-color: #f3f2ef;
            --card-bg: #ffffff;
            --primary-text: rgba(0, 0, 0, 0.9);
            --secondary-text: rgba(0, 0, 0, 0.6);
            --linkedin-blue: #0a66c2;
            --border-color: #e0e0e0;
            --unread-bg: #edf3f8;
            --unread-dot: #378fe9;
            --promo-bg: #fdf5e8;
            --filter-active-bg: #004182;
            --filter-active-text: #ffffff;
            --green-badge: #388e3c;
        }

        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: var(--bg-color);
            color: var(--primary-text);
        }

        .card {
            background-color: var(--card-bg);
            border-radius: 8px;
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        /* Header */
        .header {
            background-color: var(--card-bg);
            padding: 0 24px;
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            max-width: 1128px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 52px;
        }

        .header-left {
            display: flex;
            align-items: center;
        }

        .linkedin-logo i {
            color: var(--linkedin-blue);
            font-size: 34px;
            margin-right: 8px;
        }

        .search-bar {
            position: relative;
        }

        .search-bar i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--secondary-text);
            font-size: 14px;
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
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            /* color: var(--secondary-text); */
            text-decoration: none;
            padding: 0 12px;
            font-size: 12px;
            height: 100%;
            min-width: 80px;
            box-sizing: border-box;
            border-bottom: 2px solid transparent;
            color: var(--primary-text);
        }

        .nav-item img {
            margin-bottom: 3px;
        }

        .nav-item:hover {
            opacity: 1;
        }

        .nav-item.active {
            opacity: 1;
            color: var(--primary-text);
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
            background-color: var(--border-color);
            margin: 0 4px;
        }

        .nav-premium {
            white-space: nowrap;
            /* max-width: 100px; */
            font-size: 12px;
            /* color: #915907; */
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
            display: none;
            /* Hidden by default */
            position: absolute;
            top: calc(100% + 10px);
            right: 30px;
            width: 580px;
            max-height: calc(100vh - 70px);
            background-color: var(--card-bg);
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            border: 1px solid var(--border-color);
            z-index: 101;
            overflow-y: auto;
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
            border-bottom: 10px solid var(--card-bg);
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
            color: var(--secondary-text);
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
            color: var(--secondary-text);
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


        /* Main Layout */
        .main-container {
            max-width: 1128px;
            margin: 24px auto;
            display: grid;
            grid-template-columns: 225px 555px 300px;
            gap: 24px;
        }

        /* Left Sidebar */

        .profile-bg {
            height: 56px;
            background-color: #cde0e5;
            background-image: url('images/cover-profile.svg');
            /* From crop */
            background-size: cover;
        }

        .profile-header-info {
            padding: 14px;
            position: relative;
            padding-top: 48px;
        }

        .profile-pic-wrapper {
            position: absolute;
            top: -36px;
            padding: 2px;
            /* left: 50%; */
            /* transform: translateX(-50%); */
            width: 72px;
            height: 72px;
            background-color: #ffffff;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .profile-pic {
            width: 72px;
            border-radius: 50%;
            height: 72px;
        }

        .profile-info .name {
            margin: 0;
            font-weight: 600;
            font-size: 18px;
        }

        .profile-info p {
            margin: 4px 0 0;
            font-size: 12px;
            color: var(--primary-text);
        }

        .profile-info .school {
            font-size: 12px;
            margin-top: 8px;
            font-weight: 600;
        }

        .manage-notifications {
            padding: 12px;
            margin-top: 8px;
        }

        .manage-notifications p {
            margin: 0 0 4px;
            font-size: 16px;
            font-weight: 600;
        }

        .manage-notifications a {
            color: var(--linkedin-blue);
            font-weight: 600;
            text-decoration: none;
            font-size: 14px;
        }

        .manage-notifications a:hover {
            text-decoration: underline;
        }

        /* Center Content */

        .notifications-feed {
            /* padding: 8px; */
            margin-bottom: 5px;
            overflow: visible;
        }

        .notification-filters {
            padding: 12px 16px;
            display: flex;
            gap: 8px;
        }

        .filter-btn {
            border-radius: 16px;
            padding: 6px 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            background-color: var(--card-bg);
            color: var(--secondary-text);
            border: 1px solid var(--secondary-text);
        }

        .filter-btn.active {
            background-color: #01754f;
            color: var(--filter-active-text);
            border: none;
        }

        .notification-list {
            list-style-type: none;
            padding: 0;
            margin: 0;
        }

        .notification-item {
            display: flex;
            /* align-items: center; */

            gap: 12px;
            padding: 16px 24px;
            position: relative;
            overflow: visible;
        }

        .notification-item.unread {
            background-color: var(--unread-bg);
        }

        .notification-item .avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .notification-item .brain-icon {
            border-radius: 0;
        }

        .notification-details {
            flex-grow: 1;
        }

        .notification-details p {
            margin: 0;
            font-size: 14px;
            line-height: 1.4;
        }

        .reactions {
            color: var(--secondary-text);
            font-size: 12px;
            margin-top: 4px;
        }

        .notification-meta {
            text-align: right;
            flex-shrink: 0;
        }

        .notification-meta .time {
            font-size: 12px;
            color: var(--secondary-text);
        }

        .more-options {
            background: none;
            border: none;
            color: var(--secondary-text);
            cursor: pointer;
            font-size: 16px;
            padding: 4px 8px;
            border-radius: 50%;
            margin-top: 4px;
            display: block;
        }

        .more-options:hover {
            background-color: #00000014;
        }

        .more-options-container {
            position: absolute;
            top: 50%;
            right: 0;
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 9999;
            min-width: 200px;
            display: none;
            margin-top: 2px;
        }

        .more-options-container.show {
            display: block;
        }

        .more-options-list ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .more-options-list li {
            border-bottom: none;
        }

        .more-options-list a {
            display: block;
            padding: 12px 16px;
            color: var(--primary-text);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            text-align: left;
            transition: background-color 0.2s;
        }

        .more-options-list a:hover {
            background-color: var(--bg-color);
        }

        /* Position the dropdown relative to the notification item */
        .notification-item {
            position: relative;
            overflow: visible;
        }

        /* Right Sidebar */
        .right-sidebar .promo-image {
            border-radius: 8px;
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .right-sidebar .promo-image img {
            height: 252px;
            width: 100%;
            object-fit: cover;
            display: block;
        }

        .page-footer {
            padding: 16px;
            text-align: center;
        }

        .page-footer a {
            color: var(--secondary-text);
            font-size: 12px;
            text-decoration: none;
            margin: 0 8px 8px;
            display: inline-block;
        }

        .page-footer a:hover {
            color: var(--linkedin-blue);
            text-decoration: underline;
        }

        .page-footer .copyright {
            font-size: 12px;
            color: var(--secondary-text);
            margin-top: 16px;
        }

        .linkedin-text-logo {
            font-weight: 600;
            color: var(--primary-text);
        }

        .linkedin-text-logo i {
            color: var(--card-bg);
            background-color: #000;
            font-size: 11px;
            padding: 1px;
            border-radius: 2px;
            vertical-align: middle;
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

        <!-- Main Content -->
        <main class="main-container">
            <!-- Left Sidebar -->
            <aside class="left-sidebar">
                <div class="card profile-card">
                    <div class="profile-bg"></div>
                    <div class="profile-header-info">
                        <div class="profile-pic-wrapper">
                            <img src="<?= htmlspecialchars($_SESSION['user_avatar']) ?>" alt="<?= htmlspecialchars($_SESSION['user_name']) ?>" class="profile-pic">
                        </div>
                        <p class="profile-name"><?= htmlspecialchars($_SESSION['user_name']) ?></p>
                        <p><?= htmlspecialchars($_SESSION['user_location']) ?></p>
                        <p class="school"><i class="fa-solid fa-building-columns"></i> <?= htmlspecialchars($_SESSION['user_title']) ?></p>
                    </div>
                </div>
                <div class="card manage-notifications">
                    <p>Manage your notifications</p>
                    <a href="#">View settings</a>
                </div>
            </aside>

            <!-- Center Content -->
            <section class="main-content">

                <div class="card notifications-feed">
                    <div class="notification-filters">
                        <button class="filter-btn active">All</button>
                        <button class="filter-btn">Jobs</button>
                        <button class="filter-btn">My posts</button>
                        <button class="filter-btn">Mentions</button>
                    </div>
                </div>
                <div class="card notifications-feed">
                    <ul class="notification-list">
                        <?php if (empty($notifications)): ?>
                            <li style="padding: 24px; text-align: center; color: #888;">No notifications yet.</li>
                        <?php else: ?>
                            <?php foreach ($notifications as $notif): ?>
                                <li class="notification-item<?= !$notif['is_read'] ? ' unread' : '' ?>" data-id="<?= $notif['id'] ?>" style="padding: 16px 0; border-bottom: 1px solid #eee; background: <?= $notif['is_read'] ? '#fff' : '#edf3f8' ?>; display: flex; align-items: center; cursor: pointer;">
                                    <span style="display: inline-block; width: 10px; height: 10px; background: <?= !$notif['is_read'] ? '#378fe9' : 'transparent' ?>; border-radius: 50%; margin-right: 16px;"></span>
                                    <div style="flex: 1;">
                                        <div style="font-size: 15px; color: #222; margin-bottom: 4px;">
                                            <?= htmlspecialchars($notif['message']) ?>
                                        </div>
                                        <div style="font-size: 12px; color: #888;">
                                            <?= timeAgo($notif['created_at']) ?>
                                        </div>
                                    </div>
                                    <div class="notification-meta">
                                        <button class="more-options"><i class="fa-solid fa-ellipsis"></i></button>
                                        <div class="more-options-container">
                                            <div class="more-options-list">
                                                <ul>
                                                    <li>
                                                        <form method="post" style="display:inline;">
                                                            <input type="hidden" name="notif_id" value="<?= $notif['id'] ?>">
                                                            <button type="submit" name="delete">Delete Notification</button>
                                                        </form>
                                                    </li>
                                                    <?php if ($notif['is_read']): ?>
                                                        <li>
                                                            <form method="post" style="display:inline;">
                                                                <input type="hidden" name="notif_id" value="<?= $notif['id'] ?>">
                                                                <button type="submit" name="mark_unread">Mark as unread</button>
                                                            </form>
                                                        </li>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>

            </section>

            <!-- Right Sidebar -->
            <aside class="right-sidebar">
                <div class="promo-image">
                    <img src="images/linkexads.png" alt="">
                </div>
                <footer class="page-footer">
                    <a href="#">About</a>
                    <a href="#">Accessibility</a>
                    <a href="#">Help Center</a>
                    <a href="#">Privacy & Terms <i class="fa-solid fa-caret-down"></i></a>
                    <a href="#">Ad Choices</a>
                    <a href="#">Advertising</a>
                    <a href="#">Business Services <i class="fa-solid fa-caret-down"></i></a>
                    <a href="#">Get the LinkedIn app</a>
                    <a href="#">More</a>
                    <p class="copyright">
                        <span class="linkedin-text-logo"><img src="images/linkedin.svg" width="46" alt=""></i></span>
                        LinkedIn Corporation © 2025
                    </p>
                </footer>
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
        document.addEventListener('DOMContentLoaded', () => {


            // Logic to handle filter button active state
            const filterButtons = document.querySelectorAll('.filter-btn');

            filterButtons.forEach(button => {
                button.addEventListener('click', () => {
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    button.classList.add('active');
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

            // --- Logic for more-options dropdown ---
            const moreOptionsButtons = document.querySelectorAll('.more-options');

            moreOptionsButtons.forEach(button => {
                button.addEventListener('click', (event) => {
                    event.stopPropagation();
                    // Close all other dropdowns first
                    document.querySelectorAll('.more-options-container').forEach(container => {
                        container.classList.remove('show');
                    });
                    // Toggle the current dropdown
                    const dropdown = button.nextElementSibling;
                    if (dropdown && dropdown.classList.contains('more-options-container')) {
                        dropdown.classList.toggle('show');
                    }
                });
            });

            // Close dropdowns when clicking outside
            document.addEventListener('click', (event) => {
                if (!event.target.closest('.more-options')) {
                    document.querySelectorAll('.more-options-container').forEach(container => {
                        container.classList.remove('show');
                    });
                }
            });

            // --- Mark notification as read on click ---
            document.querySelectorAll('.notification-item').forEach(item => {
                item.addEventListener('click', function(e) {
                    // Prevent click if clicking on more-options or dropdown
                    if (e.target.closest('.more-options') || e.target.closest('.more-options-container')) return;
                    const notifId = this.getAttribute('data-id');
                    if (this.classList.contains('unread')) {
                        fetch('mark_notification_read.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded'
                                },
                                body: 'notif_id=' + encodeURIComponent(notifId)
                            })
                            .then(res => res.json())
                            .then(data => {
                                if (data.success) {
                                    this.classList.remove('unread');
                                    this.style.background = '#fff';
                                    this.querySelector('span').style.background = 'transparent';
                                }
                            });
                    }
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
        });
    </script>

</body>

</html>