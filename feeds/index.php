<?php
session_start();
require_once '../inc/connection.php';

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

// Fetch recommended users with creator role
$recommended_users = [];
$stmt_recommended = $conn->prepare("
    SELECT DISTINCT u.id, u.firstname, u.lastname, u.profile_pic, u.bio, u.location,
           CASE WHEN f.follow_id IS NOT NULL THEN 1 ELSE 0 END as is_following
    FROM users u
    JOIN user_roles ur ON u.id = ur.user_id
    JOIN roles r ON ur.role_id = r.id
    LEFT JOIN follows f ON f.follower_id = ? AND f.user_id = u.id
    WHERE r.role_name = 'creator' 
    AND u.id != ?
    AND f.follow_id IS NULL
    ORDER BY RAND()
    LIMIT 3
");
$stmt_recommended->bind_param("ii", $user_id, $user_id);
$stmt_recommended->execute();
$result_recommended = $stmt_recommended->get_result();
while ($recommended_user = $result_recommended->fetch_assoc()) {
    $recommended_users[] = $recommended_user;
}
$stmt_recommended->close();

function timeAgo($datetime)
{
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    if ($diff < 60) {
        return 'now';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . 'm';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . 'h';
    } else {
        return floor($diff / 86400) . 'd';
    }
}

// Add this to detect the current page for header highlighting
$current_page = basename($_SERVER['PHP_SELF']);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Feed | LinkedIn</title>
    <link rel="stylesheet" href="style.css" />
    <link rel="icon" href="https://static.licdn.com/sc/h/al2o9zrvru7aqj8e1x2rzsrca" />
    <link rel="stylesheet" href="../fontawesome-free-6.5.2-web/css/all.min.css" />
    <style>
        .alert {
            padding: 15px;
            margin: 10px 0;
            border-radius: 4px;
            text-align: center;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .no-posts {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin: 20px 0;
        }

        .no-posts p {
            color: #666;
            font-size: 16px;
            margin: 0;
        }

        .nav-item-wrapper {
          position: relative;
          display: flex;
          height: 100%;
        }
        .business-dropdown {
          display: none; /* Hidden by default */
          position: absolute;
          top: calc(100% + 10px);
          right: 50px;
          width: 580px;
          max-height: calc(100vh - 70px);
          background-color: #ffffff;
          border-radius: 8px;
          box-shadow: 0 4px 12px rgba(0,0,0,0.15);
          border: 1px solid #e0e0e0;
          z-index: 101;
          overflow-y: auto;
        }
        .business-dropdown.show {
          display: block; /* Shown with JS */
        }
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
          filter: drop-shadow(0 -1px 0px rgba(0,0,0,0.08));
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
          color: #666;
          margin: 16px 0 8px;
        }
        .app-item, .explore-item {
          display: flex;
          align-items: center;
          text-decoration: none;
          color: #222;
          padding: 8px;
          border-radius: 4px;
        }
        .app-item:hover, .explore-item:hover {
          background-color: #f3f2ef;
        }
        .app-item {
          font-size: 14px;
          gap: 12px;
        }
        .app-item i {
          font-size: 20px;
          color: #0a66c2;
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
          color: #222;
        }
        .explore-item p {
          font-size: 12px;
          margin: 2px 0 0;
          color: #666;
        }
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
        .loader { display: flex; }
        #wrapper { display: none; opacity: 0; transition: opacity 0.5s ease; }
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
        <main class="container">

            <!-- Left Sidebar -->
            <aside class="left-sidebar">
                <!-- Profile Card -->
                <div class="profile-card">
                    <div class="profile-background" <?php if (!empty($_SESSION['user_cover_pic'])): ?>style="background-image: url('<?= htmlspecialchars($_SESSION['user_cover_pic']) ?>'); background-size: cover; background-position: center;" <?php endif; ?>></div>
                    <div class="profile-info">
                        <div class="profile-photo-container">
                            <img src="<?= $_SESSION['user_avatar'] ?>" alt="Profile Photo" class="profile-photo current-user-profile-img" />
                            <?php if ($_SESSION['user_avatar'] === 'images/profile.jpg'): ?>
                            <button class="add-photo-btn" id="add-photo-btn" >
                                <svg aria-hidden="true" data-prefix="far" data-icon="plus" width="12px" role="img"
                                    xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"
                                    class="svg-inline--fa fa-plus fa-w-12 fa-7x">
                                    <path fill="white"
                                        d="M368 224H224V80c0-8.84-7.16-16-16-16h-32c-8.84 0-16 7.16-16 16v144H16c-8.84 0-16 7.16-16 16v32c0 8.84 7.16 16 16 16h144v144c0 8.84 7.16 16 16 16h32c8.84 0 16-7.16 16-16V288h144c8.84 0 16-7.16 16-16v-32c0-8.84-7.16-16-16-16z"
                                        class=""></path>
                                </svg>
                            </button>
                            <?php endif; ?>
                        </div>
                        <h1 class="profile-name"><?= $_SESSION['user_name'] ?></h1>
                        <p class="profile-location"><?= $_SESSION['user_location'] ?></p>
                    </div>
                    <div class="profile-actions">
                        <button class="experience-btn">
                            <div class="dotted-border">
                                <svg aria-hidden="true" data-prefix="far" data-icon="plus" width="12px" role="img"
                                    xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"
                                    class="svg-inline--fa fa-plus fa-w-12 fa-7x">
                                    <path fill="#56687a"
                                        d="M368 224H224V80c0-8.84-7.16-16-16-16h-32c-8.84 0-16 7.16-16 16v144H16c-8.84 0-16 7.16-16 16v32c0 8.84 7.16 16 16 16h144v144c0 8.84 7.16 16 16 16h32c8.84 0 16-7.16 16-16V288h144c8.84 0 16-7.16 16-16v-32c0-8.84-7.16-16-16-16z"
                                        class=""></path>
                                </svg>
                                Experience
                            </div>
                        </button>
                    </div>
                </div>

                <!-- Connections Card -->
                <div class="connections-card">
                    <a href="">
                        <div class="connections-header">
                            <span>Connections</span>
                            <span class="connections-count">3</span>
                        </div>
                        <p class="connections-text">Grow your network</p>
                    </a>
                </div>

                <!-- Premium Card -->
                <div class="premium-card">
                    <p>Uncover high quality leads</p>
                    <a href="" class="premium-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22px" viewBox="0 0 24 24"
                            id="premium-chip-v2-medium" aria-hidden="true" role="none" data-supported-dps="24x24">
                            <path
                                d="M20.01 20.01c.63-.63.99-1.48.99-2.38V6.38C21 4.51 19.49 3 17.62 3H6.38c-.9 0-1.75.36-2.38.99l16.02 16.02z"
                                fill="#e7a33e"></path>
                            <path
                                d="M3.99 3.99C3.36 4.62 3 5.48 3 6.38v11.25c0 1.87 1.51 3.38 3.38 3.38h11.25c.9 0 1.75-.36 2.38-.99L3.99 3.99z"
                                fill="#c37d16"></path>
                        </svg>
                        <span>Try Sales Nav for NGN0</span>
                    </a>
                </div>

                <!-- Items Card -->
                <div class="items-card">
                    <div class="item">
                        <i class="fas fa-bookmark"></i>
                        <span>Saved items</span>
                    </div>
                    <div class="item">
                        <i class="fas fa-users"></i>
                        <span>Groups</span>
                    </div>
                    <div class="item">
                        <i class="fas fa-newspaper"></i>
                        <span>Newsletters</span>
                    </div>
                    <div class="item">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Events</span>
                    </div>
                </div>
            </aside>

            <!-- Add profil photo Modal -->
            <div id="photo-modal-overlay" class="add-photo-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-title">
                <div class="modal-content">
                    <!-- Modal Header -->
                    <div class="modal-header">
                        <h2 id="modal-title">Add photo</h2>
                        <button class="close-btn" aria-label="Close modal">×</button>
                    </div>

                    <!-- Modal Body -->
                    <div class="modal-body">
                        <h3>
                            <strong>No professional headshot needed!</strong>
                            <br>
                            Just something that represents you.
                        </h3>

                        <div class="example-photos">
                            <!-- Using royalty-free images from Unsplash via picsum.photos for demonstration -->
                            <img src="images/grouppicture.png" alt="Example photo of a man">
                        </div>

                        <p>On LinkedIn, we require members to use their real identities, so take or upload a photo of yourself. Then crop, filter, and adjust it to perfection.</p>
                    </div>

                    <!-- Modal Footer -->
                    <div class="modal-footer">
                        <div class="footer-buttons">
                            <button class="btn btn-secondary">Use camera</button>
                            <button class="btn btn-primary">Upload photo</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Feed -->
            <section class="main-feed">
                <!-- Create Post -->
                <div class="create-post">
                    <div class="post-input">
                        <img src="<?= $_SESSION['user_avatar'] ?>" alt="Profile" class="post-profile-img" />
                        <button class="post-start-btn" id="postButton">Start a post</button>
                    </div>
                    <div class="post-actions">
                        <button class="post-action-btn">
                            <!-- <i class="fa-regular fa-image fa-flip-horizontal" style="color: #0A66C2;"></i> -->
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" id="image-medium"
                                aria-hidden="true" role="none" data-supported-dps="24x24" fill="#0A66C2" width="24px"
                                height="24px">
                                <path
                                    d="M19 4H5a3 3 0 00-3 3v10a3 3 0 003 3h14a3 3 0 003-3V7a3 3 0 00-3-3zm1 13a1 1 0 01-.29.71L16 14l-2 2-6-6-4 4V7a1 1 0 011-1h14a1 1 0 011 1zm-2-7a2 2 0 11-2-2 2 2 0 012 2z">
                                </path>
                            </svg>
                            Media
                        </button>
                        <button class="post-action-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" id="calendar-medium"
                                aria-hidden="true" role="none" data-supported-dps="24x24" fill="#c37d16" width="24px">
                                <path
                                    d="M3 3v15c0 1.66 1.34 3 3 3h12c1.66 0 3-1.34 3-3V3H3zm13 1.75a1.25 1.25 0 110 2.5 1.25 1.25 0 010-2.5zm-8 0a1.25 1.25 0 110 2.5 1.25 1.25 0 010-2.5zM19 18c0 .55-.45 1-1 1H6c-.55 0-1-.45-1-1V9h14v9zM7 11h2v2H7v-2zm0 4h2v2H7v-2zm4-4h2v2h-2v-2zm0 4h2v2h-2v-2zm4-4h2v2h-2v-2zm0 4h2v2h-2v-2z">
                                </path>
                            </svg>
                            Event
                        </button>
                        <button class="post-action-btn">
                            <!-- <i class="fas fa-newspaper"></i> -->
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" id="content-align-left-medium"
                                aria-hidden="true" role="none" data-supported-dps="24x24" fill="#e06847" width="24px">
                                <path
                                    d="M21 3v2H3V3zm-6 6h6V7h-6zm0 4h6v-2h-6zm0 4h6v-2h-6zM3 21h18v-2H3zM13 7H3v10h10z">
                                </path>
                            </svg>
                            Write article
                        </button>
                    </div>
                </div>

                <!-- Post Modal section -->
                <div class="modal-overlay" id="modalOverlay">
                    <div class="modal">
                        <div class="modal-body">
                            <div class="user-info modal-header">
                                <div class="user-info">
                                    <div class="avatar">
                                        <img src="<?= $_SESSION['user_avatar'] ?>" alt="User Avatar">
                                    </div>
                                    <div class="user-details">
                                        <h3><?= $_SESSION['user_name'] ?></h3>
                                        <div class="visibility-selector">
                                            Post to Anyone
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-header">
                                    <button class="close-button" id="closeButton"><i class="fa-solid fa-x"></i></button>
                                </div>
                            </div>

                            <form action="post.php" method="POST" enctype="multipart/form-data">
                                <textarea class="post-textarea" name="content" id="postTextarea" placeholder="What do you want to talk about?" maxlength="3000"></textarea>

                                <input type="file" id="imageInput" name="image" class="hidden-file-input" accept="image/*,video/*" />

                                <div class="image-preview-container" id="imagePreviewContainer">
                                    <div class="image-preview" id="imagePreview">
                                        <!-- Image preview will be dynamically added here -->
                                    </div>
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="photo-button" id="photoButton">
                                        <i class="fas fa-image"></i> Photo
                                    </button>
                                    <button type="submit" class="post-button" name="submit_post">Post</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Sort Options -->
                <div class="sort-options">
                    <hr />
                    <div class="sort-container">
                        <span>Sort by:</span>
                        <button class="sort-btn">
                            Top <i class="fas fa-caret-down"></i>
                        </button>
                    </div>
                </div>

                <!-- Feed Posts -->
                <div class="feed-posts">
                    <?php
                    // Fetch posts from database with user information
                    $stmt = $conn->prepare("
                        SELECT p.*, u.firstname, u.lastname, u.profile_pic, u.bio 
                        FROM posts p 
                        JOIN users u ON p.user_id = u.id 
                        ORDER BY p.created_at DESC
                    ");
                    $stmt->execute();
                    $result = $stmt->get_result();

                    while ($post = $result->fetch_assoc()):
                        // Calculate time difference
                        $post_time = new DateTime($post['created_at']);
                        $now = new DateTime();
                        $interval = $post_time->diff($now);

                        if ($interval->days > 0) {
                            $time_ago = $interval->days . 'd';
                        } elseif ($interval->h > 0) {
                            $time_ago = $interval->h . 'h';
                        } elseif ($interval->i > 0) {
                            $time_ago = $interval->i . 'm';
                        } else {
                            $time_ago = 'now';
                        }

                        // Check if current user is following the post author
                        $is_following = false;
                        if ($post['user_id'] != $_SESSION['user_id']) {
                            $stmt_follow = $conn->prepare("SELECT follow_id FROM follows WHERE user_id = ? AND follower_id = ?");
                            $stmt_follow->bind_param("ii", $post['user_id'], $_SESSION['user_id']);
                            $stmt_follow->execute();
                            $stmt_follow->store_result();
                            $is_following = $stmt_follow->num_rows > 0;
                            $stmt_follow->close();
                        }
                        // Fetch user's reaction for this post
                        $user_reaction_type = null;
                        $stmt_react = $conn->prepare("SELECT reaction_type FROM post_reactions WHERE user_id = ? AND post_id = ?");
                        $stmt_react->bind_param("ii", $user_id, $post['id']);
                        $stmt_react->execute();
                        $stmt_react->bind_result($user_reaction_type);
                        $stmt_react->fetch();
                        $stmt_react->close();
                        // Set icon/text/color for action button
                        $reaction_icons = [
                            'like' => 'reaction/like.svg',
                            'love' => 'reaction/love.svg',
                            'celebrate' => 'reaction/celebrate.svg',
                            'support' => 'reaction/support.svg',
                            'insightful' => 'reaction/insightful.svg',
                            'funny' => 'reaction/funny.svg',
                            'thumbsup' => 'reaction/thumbsup.svg'
                        ];
                        $reaction_texts = [
                            'like' => 'Like',
                            'love' => 'Love',
                            'celebrate' => 'Celebrate',
                            'support' => 'Support',
                            'insightful' => 'Insightful',
                            'funny' => 'Funny',
                            'thumbsup' => 'Like'
                        ];
                        $reaction_colors = [
                            'like' => '#0a66c2',
                            'love' => '#b24020',
                            'celebrate' => '#44712e',
                            'support' => '#715e86',
                            'insightful' => '#a07a00',
                            'funny' => '#1a707e',
                            'thumbsup' => ''
                        ];
                        $main_reaction = $user_reaction_type ?? 'thumbsup';
                        $main_icon = $reaction_icons[$main_reaction];
                        $main_text = $reaction_texts[$main_reaction];
                        $main_color = $reaction_colors[$main_reaction];
                        // Fetch total reaction count for this post
                        $reaction_count = 0;
                        $stmt_count = $conn->prepare("SELECT COUNT(*) FROM post_reactions WHERE post_id = ?");
                        $stmt_count->bind_param("i", $post['id']);
                        $stmt_count->execute();
                        $stmt_count->bind_result($reaction_count);
                        $stmt_count->fetch();
                        $stmt_count->close();

                        // Fetch comment count for this post
                        $comment_count = 0;
                        $stmt_comment_count = $conn->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
                        $stmt_comment_count->bind_param("i", $post['id']);
                        $stmt_comment_count->execute();
                        $stmt_comment_count->bind_result($comment_count);
                        $stmt_comment_count->fetch();
                        $stmt_comment_count->close();

                        // Fetch comments for this post
                        $comments = [];
                        $stmt_comments = $conn->prepare("
                            SELECT c.*, u.firstname, u.lastname, u.bio
                            FROM comments c
                            JOIN users u ON c.user_id = u.id
                            WHERE c.post_id = ?
                            ORDER BY c.created_at DESC
                            LIMIT 4
                        ");
                        $stmt_comments->bind_param("i", $post['id']);
                        $stmt_comments->execute();
                        $result_comments = $stmt_comments->get_result();
                        while ($comment = $result_comments->fetch_assoc()) {
                            $comments[] = $comment;
                        }
                        $stmt_comments->close();
                    ?>
                        <div class="post-container" data-post-id="<?= $post['id'] ?>" data-post-user-id="<?= $post['user_id'] ?>">
                            <!-- Post header -->
                            <div class="post-header">
                                <img src="<?= !empty($post['profile_pic']) ? $post['profile_pic'] : 'images/profile.jpg' ?>" alt="Profile picture" class="profile-pic" />

                                <div class="profile-info">
                                    <div class="name-container">
                                        <span class="profile-name"><?= htmlspecialchars($post['firstname'] . ' ' . $post['lastname']) ?></span>
                                        <span class="connection">• 1st</span>
                                        <?php if ($post['user_id'] != $_SESSION['user_id'] && $is_following): ?>
                                            <span class="following-text" style="color: #666; font-weight: 400; font-size: 12px; margin-left: 8px;">Following</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="profile-title">
                                        <?= !empty($post['bio']) ? htmlspecialchars($post['bio']) : 'Member' ?>
                                    </div>
                                    <div class="post-meta">
                                        <span><?= $time_ago ?> • </span>
                                        <span class="globe-icon">
                                            <!-- <span class="dot"></span> -->
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" data-supported-dps="16x16" fill="currentColor" class="mercado-match" width="16" height="16" focusable="false">
                                                <path d="M8 1a7 7 0 107 7 7 7 0 00-7-7zM3 8a5 5 0 011-3l.55.55A1.5 1.5 0 015 6.62v1.07a.75.75 0 00.22.53l.56.56a.75.75 0 00.53.22H7v.69a.75.75 0 00.22.53l.56.56a.75.75 0 01.22.53V13a5 5 0 01-5-5zm6.24 4.83l2-2.46a.75.75 0 00.09-.8l-.58-1.16A.76.76 0 0010 8H7v-.19a.51.51 0 01.28-.45l.38-.19a.74.74 0 01.68 0L9 7.5l.38-.7a1 1 0 00.12-.48v-.85a.78.78 0 01.21-.53l1.07-1.09a5 5 0 01-1.54 9z"></path>
                                            </svg>
                                        </span>
                                    </div>
                                </div>

                                <?php if ($post['user_id'] != $_SESSION['user_id'] && !$is_following): ?>
                                    <button class="follow-btn">
                                        <span class="plus-icon">+</span>
                                        <span class="check-icon">✓</span>
                                        <span>Follow</span>
                                    </button>
                                <?php endif; ?>
                            </div>

                            <!-- Post content -->
                            <?php if (!empty($post['content'])): ?>
                                <div class="post-content">
                                    <p class="post-text">
                                        <?= nl2br(htmlspecialchars($post['content'])) ?>
                                    </p>
                                </div>
                            <?php endif; ?>

                            <!-- Post image -->
                            <?php if (!empty($post['image'])): ?>
                                <?php $ext = strtolower(pathinfo($post['image'], PATHINFO_EXTENSION)); ?>
                                <?php if (in_array($ext, ['mp4', 'webm', 'ogg'])): ?>
                                    <video controls class="post-video" style="width:100%;max-width:100%;max-height:400px;display:block;">
                                        <source src="<?= htmlspecialchars($post['image']) ?>" type="video/<?= $ext ?>">
                                        Your browser does not support the video tag.
                                    </video>
                                <?php else: ?>
                                    <img src="<?= htmlspecialchars($post['image']) ?>" alt="Post image" class="post-image" />
                                <?php endif; ?>
                            <?php endif; ?>

                            <!-- Post stats -->
                            <div class="post-stats">
                                <div class="reactions">
                                    <div class="reaction-icons">
                                        <div class="reaction-icon">
                                            <img src="reaction/like.svg" alt="">
                                        </div>
                                        <div class="reaction-icon">
                                            <img src="reaction/insightful.svg" alt="">
                                        </div>
                                        <div class="reaction-icon">
                                            <img src="reaction/love.svg" alt="">
                                        </div>
                                    </div>
                                    <span><?= $reaction_count ?></span>
                                </div>
                                <div class="engagement">
                                    <span class="comment-count"><?= $comment_count ?> comments</span>
                                    <span>0 reposts</span>
                                </div>
                            </div>

                            <!-- Post actions -->
                            <div class="post-actions">
                                <div class="like-button-wrapper">
                                    <!-- This is the reaction picker that appears on hover -->
                                    <div class="reactions-container">
                                        <div class="reaction" data-reaction="like" data-text="Like" data-color="#0a66c2" data-icon="assets/icon-like.svg">
                                            <img src="reaction/like.svg" alt="Like">
                                            <span class="tooltip">Like</span>
                                        </div>
                                        <div class="reaction" data-reaction="celebrate" data-text="Celebrate" data-color="#44712e" data-icon="reaction/celebrate.svg">
                                            <img src="reaction/celebrate.svg" alt="Celebrate">
                                            <span class="tooltip">Celebrate</span>
                                        </div>
                                        <div class="reaction" data-reaction="support" data-text="Support" data-color="#715e86" data-icon="reaction/support.svg">
                                            <img src="reaction/support.svg" alt="Support">
                                            <span class="tooltip">Support</span>
                                        </div>
                                        <div class="reaction" data-reaction="love" data-text="Love" data-color="#b24020" data-icon="reaction/love.svg">
                                            <img src="reaction/love.svg" alt="Love">
                                            <span class="tooltip">Love</span>
                                        </div>
                                        <div class="reaction" data-reaction="insightful" data-text="Insightful" data-color="#a07a00" data-icon="reaction/insightful.svg">
                                            <img src="reaction/insightful.svg" alt="Insightful">
                                            <span class="tooltip">Insightful</span>
                                        </div>
                                        <div class="reaction" data-reaction="funny" data-text="Funny" data-color="#1a707e" data-icon="reaction/funny.svg">
                                            <img src="reaction/funny.svg" alt="Funny">
                                            <span class="tooltip">Funny</span>
                                        </div>
                                    </div>

                                    <!-- This is the main button that changes -->
                                    <button class="action-button">
                                        <img src="<?= $main_icon ?>" alt="<?= $main_text ?>">
                                        <span class="action-text" style="color: <?= $main_color ?>;"><?= $main_text ?></span>
                                    </button>
                                </div>

                                <button class="action-btn comment-btn">
                                    <svg class="action-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" id="comment-small" aria-hidden="true" role="none" data-supported-dps="16x16" width="10" fill="currentColor">
                                        <path d="M5 8h5v1H5zm11-.5v.08a6 6 0 01-2.75 5L8 16v-3H5.5A5.51 5.51 0 010 7.5 5.62 5.62 0 015.74 2h4.76A5.5 5.5 0 0116 7.5zm-2 0A3.5 3.5 0 0010.5 4H5.74A3.62 3.62 0 002 7.5 3.53 3.53 0 005.5 11H10v1.33l2.17-1.39A4 4 0 0014 7.58zM5 7h6V6H5z"></path>
                                    </svg>
                                    <span>Comment</span>
                                </button>

                                <button class="action-btn">
                                    <svg class="action-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" id="repost-small" aria-hidden="true" role="none" data-supported-dps="16x16" width="10" fill="currentColor">
                                        <path d="M4 10H2V5c0-1.66 1.34-3 3-3h3.85L7.42 0h2.44L12 3 9.86 6H7.42l1.43-2H5c-.55 0-1 .45-1 1v5zm8-4v5c0 .55-.45 1-1 1H7.15l1.43-2H6.14L4 13l2.14 3h2.44l-1.43-2H11c1.66 0 3-1.34 3-3V6h-2z"></path>
                                    </svg>
                                    <span class="action-text">repost</span>
                                </button>

                                <button class="action-btn">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" class="rtl-flip" id="send-privately-small" aria-hidden="true" role="none" data-supported-dps="16x16" width="16" fill="currentColor">
                                        <path d="M14 2L0 6.67l5 2.64 5.67-3.98L6.7 11l2.63 5L14 2z"></path>
                                    </svg>
                                    <span class="action-text">send</span>
                                </button>
                            </div>

                            <!-- Comments Section -->
                            <div class="comments-section">
                                <div class="add-comment">
                                    <img src="<?= $_SESSION['user_avatar'] ?>" alt="Your profile" class="comment-avatar">
                                    <div class="comment-input-container">
                                        <input type="text" placeholder="Add a comment..." class="comment-input">
                                        <button class="post-comment-btn">Post</button>
                                    </div>
                                </div>

                                <div class="comments-list">
                                    <?php foreach ($comments as $comment): ?>
                                        <div class="comment">
                                            <img src="<?= $_SESSION['user_avatar'] ?>" alt="Profile" class="comment-avatar">
                                            <div class="comment-content">
                                                <div class="comment-header">
                                                    <span class="commenter-name">
                                                        <?= $comment['user_id'] == $_SESSION['user_id'] ? 'You' : htmlspecialchars($comment['firstname'] . ' ' . $comment['lastname']) ?>
                                                    </span>
                                                    <span class="comment-title"><?= !empty($comment['bio']) ? htmlspecialchars($comment['bio']) : 'Member' ?></span>
                                                    <span class="comment-time"><?= timeAgo($comment['created_at']) ?></span>
                                                </div>
                                                <p class="comment-text"><?= htmlspecialchars($comment['content']) ?></p>
                                                <div class="comment-actions">
                                                    <button class="comment-action-btn comment-like-btn">Like</button>
                                                    <button class="comment-action-btn">Reply</button>
                                                    <span class="comment-likes">0 likes</span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>

                    <?php if ($result->num_rows === 0): ?>
                        <div class="no-posts">
                            <p>No posts yet. Be the first to share something!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Right Sidebar -->
            <aside class="right-sidebar">
                <!-- Puzzle Card -->
                <div class="puzzle-card">
                    <h3 class="sidebar-title">Today's puzzle</h3>
                    <div class="puzzle-content">
                        <img src="images/puzzle.gif" alt="Puzzle" class="puzzle-img" />
                        <div class="puzzle-info">
                            <h4 class="puzzle-name">Zip - a quick brain teaser</h4>
                            <p class="puzzle-description">Solve in 30s or less!</p>
                            <p class="puzzle-privacy">
                                <i class="fas fa-eye-slash"></i> Score is private to you
                            </p>
                        </div>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                </div>

                <!-- Feed Suggestions -->
                <div class="feed-suggestions">
                    <div class="suggestions-header">
                        <h3 class="sidebar-title">Add to your feed</h3>
                        <button class="info-btn">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </div>

                    <!-- Suggestion Items -->
                    <?php if (!empty($recommended_users)): ?>
                        <?php foreach ($recommended_users as $recommended_user): ?>
                            <div class="suggestion-item">
                                <img src="<?= !empty($recommended_user['profile_pic']) ? $recommended_user['profile_pic'] : 'images/profile.jpg' ?>" alt="Suggestion" class="suggestion-img" />
                                <div class="suggestion-info">
                                    <h4 class="suggestion-name"><?= htmlspecialchars($recommended_user['firstname'] . ' ' . $recommended_user['lastname']) ?></h4>
                                    <p class="suggestion-description">
                                        <?= !empty($recommended_user['bio']) ? htmlspecialchars($recommended_user['bio']) : 'Creator' ?>
                                    </p>
                                    <button class="follow-suggestion-btn <?= $recommended_user['is_following'] ? 'following' : '' ?>" 
                                            data-user-id="<?= $recommended_user['id'] ?>"
                                            <?= $recommended_user['is_following'] ? 'style="background-color: #0a66c2; color: white;"' : '' ?>>
                                        <?php if ($recommended_user['is_following']): ?>
                                            <i class="fas fa-check"></i> Following
                                        <?php else: ?>
                                            <i class="fas fa-plus"></i> Follow
                                        <?php endif; ?>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Fallback suggestions if no creators found -->
                        <div class="suggestion-item">
                            <img src="images/profile.jpg" alt="Suggestion" class="suggestion-img" />
                            <div class="suggestion-info">
                                <h4 class="suggestion-name">No creators found</h4>
                                <p class="suggestion-description">
                                    Check back later for content creators
                                </p>
                                <button class="follow-suggestion-btn" disabled>
                                    <i class="fas fa-plus"></i> Follow
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                    <a href="#" class="view-all">View all recommendations <i class="fas fa-arrow-right"></i></a>
                </div>

                <!-- Ads -->
                <section class="ads sidebar-card">
                    <div class="ads-section-header">
                        <a href="">
                            Ad
                            <svg viewBox="0 0 16 16" width="16" height="16" xmlns="http://www.w3.org/2000/svg">
                                <g>
                                    <g>
                                        <path
                                            d="M3,9.5A1.5,1.5,0,1,1,4.5,8,1.5,1.5,0,0,1,3,9.5ZM11.5,8A1.5,1.5,0,1,0,13,6.5,1.5,1.5,0,0,0,11.5,8Zm-5,0A1.5,1.5,0,1,0,8,6.5,1.5,1.5,0,0,0,6.5,8Z">
                                        </path>
                                    </g>
                                </g>
                            </svg>
                        </a>
                    </div>
                    <div class="ads-section-content">
                        <p>Ajagbe, here's a 1-month free trial of LinkedIn Premium</p>
                        <div class="premium-account">
                            <a href=""> <img src="images/premium.png" alt="" /> Premium </a>
                        </div>
                        <span>Job search smarter with Premium</span>
                        <button type="sumbit">Try for free</button>
                    </div>
                </section>

                <!-- Side-links -->
                <div class="side-links last-card">
                    <ul>
                        <li><a href="#">About</a></li>
                        <li><a href="#">Accessibility</a></li>
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Privacy & Terms</a></li>
                        <li><a href="#">Ads Choices</a></li>
                        <li><a href="#">Advertising</a></li>
                        <li><a href="#">Business Services</a></li>
                        <li><a href="#">Get the LinkedIn App</a></li>
                        <li><a href="#">More</a></li>
                    </ul>
                    <p class="copyright">
                        <img src="images/linkedin.svg" width="50" alt="" /> LinkedIn
                        Corporation © 2025
                    </p>
                </div>

                <!-- Messaging Widget -->
                <div class="messaging-widget">
                    <div class="messaging-header">
                        <div class="messaging-title">
                            <img src="images/profile.jpg" alt="" />
                            <span>Messaging</span>
                        </div>
                        <div class="messaging-actions">
                            <button><i class="fas fa-ellipsis-h"></i></button>
                            <button><i class="fas fa-edit"></i></button>
                            <button class="toggle-btn">
                                <i class="fas fa-chevron-up"></i>
                            </button>
                        </div>
                    </div>
                    <div class="messaging-content">
                        <div class="search-messages">
                            <input type="text" placeholder="Search messages" />
                        </div>
                        <div class="message-list">
                            <div class="message-item unread">
                                <img src="images/profile.jpg" alt="Contact" class="contact-photo" />
                                <div class="message-info">
                                    <div class="message-header">
                                        <h3>Sarah Johnson</h3>
                                        <span class="message-time">2h</span>
                                    </div>
                                    <p class="message-preview">
                                        Hey John, I wanted to discuss the project...
                                    </p>
                                </div>
                            </div>
                            <div class="message-item">
                                <img src="images/profile.jpg" alt="Contact" class="contact-photo" />
                                <div class="message-info">
                                    <div class="message-header">
                                        <h3>Michael Brown</h3>
                                        <span class="message-time">1d</span>
                                    </div>
                                    <p class="message-preview">
                                        Thanks for your help with the code review!
                                    </p>
                                </div>
                            </div>
                            <div class="message-item">
                                <img src="images/profile.jpg" alt="Contact" class="contact-photo" />
                                <div class="message-info">
                                    <div class="message-header">
                                        <h3>Emily Davis</h3>
                                        <span class="message-time">3d</span>
                                    </div>
                                    <p class="message-preview">Let's catch up next week!</p>
                                </div>
                            </div>
                        </div>
                    </div>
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

        // Post modal functionality
        const postButton = document.getElementById("postButton");
        const modalOverlay = document.getElementById("modalOverlay");
        const closeButton = document.getElementById("closeButton");
        const postTextarea = document.getElementById("postTextarea");
        const submitPost = document.querySelector('button[name="submit_post"]');
        const imageInput = document.getElementById("imageInput");
        const photoButton = document.getElementById("photoButton");
        const imagePreviewContainer = document.getElementById("imagePreviewContainer");
        const imagePreview = document.getElementById("imagePreview");

        let uploadedImage = null;
        const maxFileSize = 10 * 1024 * 1024; // 10MB

        // Open modal
        postButton.addEventListener("click", () => {
            modalOverlay.classList.add("active");
            document.body.style.overflow = "hidden";
            setTimeout(() => {
                postTextarea.focus();
            }, 100);
        });

        // Close modal function
        function closeModal() {
            modalOverlay.classList.remove("active");
            document.body.style.overflow = "auto";
            postTextarea.value = "";
            clearImage();
        }

        // Close modal events
        closeButton.addEventListener("click", closeModal);
        modalOverlay.addEventListener("click", (e) => {
            if (e.target === modalOverlay) {
                closeModal();
            }
        });
        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape" && modalOverlay.classList.contains("active")) {
                closeModal();
            }
        });

        // Textarea event listeners
        postTextarea.addEventListener("input", function() {
            // Only handle textarea height adjustment
            this.style.height = "auto";
            this.style.height = Math.min(this.scrollHeight, 400) + "px";
        });

        // Comment functionality
        function loadComments(postId) {
            fetch('comment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'get',
                        post_id: postId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const commentsList = document.querySelector(`[data-post-id="${postId}"] .comments-list`);
                        if (commentsList) {
                            commentsList.innerHTML = '';
                            data.comments.forEach(comment => {
                                const commentElement = createCommentElement(comment);
                                commentsList.appendChild(commentElement);
                            });
                        }
                    }
                })
                .catch(error => {
                    console.error('Error loading comments:', error);
                });
        }

        function submitComment(postId, content) {
            fetch('comment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'add',
                        post_id: postId,
                        content: content
                    })
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Comment response:', data);
                    if (data.success) {
                        // Reload all comments to avoid duplicates
                        loadComments(postId);

                        // Update comment count
                        const commentCountSpan = document.querySelector(`[data-post-id="${postId}"] .comment-count`);
                        if (commentCountSpan) {
                            commentCountSpan.textContent = `${data.total_comments} comments`;
                        }

                        // Clear the input
                        const commentInput = document.querySelector(`[data-post-id="${postId}"] .comment-input`);
                        if (commentInput) {
                            commentInput.value = '';
                        }
                    } else if (data.error) {
                        alert('Error: ' + data.error);
                    } else {
                        alert('An unknown error occurred.');
                    }
                })
                .catch(error => {
                    console.error('Error submitting comment:', error);
                    alert('Network error. Please try again.');
                });
        }

        // JavaScript timeAgo function for comment timestamps
function timeAgo(dateString) {
    const now = new Date();
    const then = new Date(dateString);
    const diff = Math.floor((now - then) / 1000); // in seconds
    if (diff < 60) {
        return 'now';
    } else if (diff < 3600) {
        return Math.floor(diff / 60) + 'm';
    } else if (diff < 86400) {
        return Math.floor(diff / 3600) + 'h';
    } else {
        return Math.floor(diff / 86400) + 'd';
    }
}

        function createCommentElement(commentData) {
            const comment = document.createElement("div");
            comment.className = "comment";
            comment.innerHTML = `
        <img src="<?= $_SESSION['user_avatar'] ?>" alt="Profile" class="comment-avatar">
        <div class="comment-content">
            <div class="comment-header">
                <span class="commenter-name">${commentData.user_id == CURRENT_USER_ID ? 'You' : commentData.user_name}</span>
                <span class="comment-title">${commentData.user_title}</span>
                <span class="comment-time">${timeAgo(commentData.created_at)}</span>
            </div>
            <p class="comment-text">${commentData.content}</p>
            <div class="comment-actions">
                <button class="comment-action-btn comment-like-btn">Like</button>
                <button class="comment-action-btn">Reply</button>
                <span class="comment-likes">${commentData.likes_count} likes</span>
            </div>
        </div>
    `;

            // Add like button functionality
            const likeBtn = comment.querySelector(".comment-like-btn");
            likeBtn.addEventListener("click", function(e) {
                const btn = e.target;
                const comment = btn.closest(".comment");
                const likesSpan = comment.querySelector(".comment-likes");

                if (btn.classList.contains("liked")) {
                    btn.classList.remove("liked");
                    btn.style.color = "#00000099";
                    const currentLikes = parseInt(likesSpan.textContent);
                    likesSpan.textContent = `${currentLikes - 1} likes`;
                } else {
                    btn.classList.add("liked");
                    btn.style.color = "#0a66c2";
                    const currentLikes = parseInt(likesSpan.textContent);
                    likesSpan.textContent = `${currentLikes + 1} likes`;
                }
            });

            return comment;
        }

        // Initialize comment functionality for all posts
        function initializeCommentFunctionality() {
            console.log('Initializing comment functionality...');

            // Add event listeners for comment buttons
            const commentButtons = document.querySelectorAll('.comment-btn');
            console.log('Found comment buttons:', commentButtons.length);

            commentButtons.forEach((btn, index) => {
                console.log(`Adding event listener to comment button ${index + 1}`);
                btn.addEventListener('click', function(e) {
                    console.log('Comment button clicked!');
                    e.preventDefault();
                    e.stopPropagation();

                    const postContainer = this.closest('[data-post-id]');
                    if (!postContainer) {
                        console.log('No post container found');
                        return;
                    }

                    const postId = postContainer.getAttribute('data-post-id');
                    console.log('Post ID:', postId);
                    const commentsSection = postContainer.querySelector('.comments-section');

                    if (commentsSection) {
                        console.log('Comments section found, toggling...');
                        commentsSection.classList.toggle('active');

                        // Load comments if not already loaded
                        if (commentsSection.classList.contains('active')) {
                            console.log('Loading comments for post:', postId);
                            loadComments(postId);
                        }
                    } else {
                        console.log('Comments section not found');
                    }
                });
            });

            // Add event listeners for comment submission
            const postCommentButtons = document.querySelectorAll('.post-comment-btn');
            console.log('Found post comment buttons:', postCommentButtons.length);

            postCommentButtons.forEach((btn, index) => {
                console.log(`Adding event listener to post comment button ${index + 1}`);
                btn.addEventListener('click', function(e) {
                    console.log('Post comment button clicked!');
                    e.preventDefault();
                    e.stopPropagation();

                    const postContainer = this.closest('[data-post-id]');
                    if (!postContainer) {
                        console.log('No post container found for post comment');
                        return;
                    }

                    const postId = postContainer.getAttribute('data-post-id');
                    const commentInput = postContainer.querySelector('.comment-input');

                    if (commentInput && commentInput.value.trim()) {
                        console.log('Submitting comment for post:', postId);
                        submitComment(postId, commentInput.value.trim());
                    } else {
                        console.log('No comment input or empty comment');
                    }
                });
            });

            // Add enter key support for comment inputs
            const commentInputs = document.querySelectorAll('.comment-input');
            console.log('Found comment inputs:', commentInputs.length);

            commentInputs.forEach((input, index) => {
                console.log(`Adding event listener to comment input ${index + 1}`);
                input.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter' && this.value.trim()) {
                        console.log('Enter key pressed in comment input');
                        e.preventDefault();
                        const postContainer = this.closest('[data-post-id]');
                        if (!postContainer) return;

                        const postId = postContainer.getAttribute('data-post-id');
                        submitComment(postId, this.value.trim());
                    }
                });

                // Enable/disable post button based on input
                input.addEventListener('input', function() {
                    const postContainer = this.closest('[data-post-id]');
                    if (!postContainer) return;

                    const postBtn = postContainer.querySelector('.post-comment-btn');
                    if (postBtn) {
                        if (this.value.trim()) {
                            postBtn.classList.add('active');
                        } else {
                            postBtn.classList.remove('active');
                        }
                    }
                });
            });
        }

        // Initialize when DOM is ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initializeCommentFunctionality);
        } else {
            initializeCommentFunctionality();
        }

        // Also initialize after any dynamic content is loaded
        setTimeout(initializeCommentFunctionality, 1000);

        // Image upload functionality
        function showImagePreview() {
            imagePreviewContainer.classList.add("active");
        }

        function hideImagePreview() {
            imagePreviewContainer.classList.remove("active");
        }

        function clearImage() {
            uploadedImage = null;
            imagePreview.innerHTML = "";
            hideImagePreview();
        }

        function handleFile(file) {
            const imageTypes = ["image/jpeg", "image/png", "image/gif", "image/jpg", "image/webp"];
            const videoTypes = ["video/mp4", "video/webm", "video/ogg"];
            if (!imageTypes.includes(file.type) && !videoTypes.includes(file.type)) {
                alert("Please select an image or video file (jpg, png, gif, mp4, webm, ogg).");
                return;
            }
            if (file.size > maxFileSize) {
                alert("File size must be less than 10MB.");
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                uploadedImage = {
                    file: file,
                    dataUrl: e.target.result,
                    name: file.name,
                    size: file.size
                };
                if (imageTypes.includes(file.type)) {
                    imagePreview.innerHTML = `<img src="${e.target.result}" alt="Preview" class="preview-image">`;
                } else if (videoTypes.includes(file.type)) {
                    imagePreview.innerHTML = `<video controls class="preview-video" style="width:100%;max-width:100%;max-height:300px;display:block;"><source src="${e.target.result}" type="${file.type}">Your browser does not support the video tag.</video>`;
                }
                showImagePreview();
            };
            reader.readAsDataURL(file);
        }

        // File input change event
        imageInput.addEventListener("change", (e) => {
            if (e.target.files.length > 0) {
                handleFile(e.target.files[0]);
            }
        });

        // Photo button click
        photoButton.addEventListener("click", () => {
            imageInput.click();
        });

        // Follow suggestion functionality
        document.addEventListener('DOMContentLoaded', () => {
            const followButtons = document.querySelectorAll('.follow-suggestion-btn');
            
            followButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const userId = this.getAttribute('data-user-id');
                    if (!userId) return; // Skip if no user ID (disabled button)
                    
                    const isFollowing = this.classList.contains('following');
                    const action = isFollowing ? 'unfollow' : 'follow';
                    
                    // Show loading state
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + (isFollowing ? 'Unfollowing...' : 'Following...');
                    this.disabled = true;
                    
                    // Make AJAX call to follow/unfollow user
                    const formData = new FormData();
                    formData.append('action', action);
                    formData.append('user_id', userId);
                    
                    fetch('follow_user.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            if (action === 'follow') {
                                // Update button to show following state
                                this.innerHTML = '<i class="fas fa-check"></i> Following';
                                this.style.backgroundColor = '#0a66c2';
                                this.style.color = 'white';
                                this.classList.add('following');
                            } else {
                                // Update button to show follow state
                                this.innerHTML = '<i class="fas fa-plus"></i> Follow';
                                this.style.backgroundColor = '';
                                this.style.color = '';
                                this.classList.remove('following');
                            }
                            
                            // Show success message
                            const notification = document.createElement('div');
                            notification.className = 'alert alert-success';
                            notification.style.cssText = `
                                position: fixed;
                                top: 20px;
                                right: 20px;
                                z-index: 10000;
                                padding: 15px 20px;
                                border-radius: 4px;
                                background-color: #d4edda;
                                color: #155724;
                                border: 1px solid #c3e6cb;
                                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                            `;
                            notification.textContent = data.message;
                            document.body.appendChild(notification);
                            
                            setTimeout(() => {
                                if (notification.parentNode) {
                                    notification.parentNode.removeChild(notification);
                                }
                            }, 3000);
                        } else {
                            // Show error message
                            const notification = document.createElement('div');
                            notification.className = 'alert alert-error';
                            notification.style.cssText = `
                                position: fixed;
                                top: 20px;
                                right: 20px;
                                z-index: 10000;
                                padding: 15px 20px;
                                border-radius: 4px;
                                background-color: #f8d7da;
                                color: #721c24;
                                border: 1px solid #f5c6cb;
                                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                            `;
                            notification.textContent = data.message;
                            document.body.appendChild(notification);
                            
                            setTimeout(() => {
                                if (notification.parentNode) {
                                    notification.parentNode.removeChild(notification);
                                }
                            }, 5000);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        // Show error message
                        const notification = document.createElement('div');
                        notification.className = 'alert alert-error';
                        notification.style.cssText = `
                            position: fixed;
                            top: 20px;
                            right: 20px;
                            z-index: 10000;
                            padding: 15px 20px;
                            border-radius: 4px;
                            background-color: #f8d7da;
                            color: #721c24;
                            border: 1px solid #f5c6cb;
                            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                        `;
                        notification.textContent = 'An error occurred. Please try again.';
                        document.body.appendChild(notification);
                        
                        setTimeout(() => {
                            if (notification.parentNode) {
                                notification.parentNode.removeChild(notification);
                            }
                        }, 5000);
                    })
                    .finally(() => {
                        // Re-enable button
                        this.disabled = false;
                    });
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

        // Add event listeners for follow buttons inside posts
        document.querySelectorAll('.follow-btn').forEach(button => {
            button.addEventListener('click', function() {
                const postContainer = this.closest('[data-post-id]');
                if (!postContainer) return;
                const postUserId = postContainer.getAttribute('data-post-user-id');
                if (!postUserId) return;

                const isFollowing = this.classList.contains('following');
                const action = isFollowing ? 'unfollow' : 'follow';

                // Show loading state
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + (isFollowing ? 'Unfollowing...' : 'Following...');
                this.disabled = true;

                // Make AJAX call to follow/unfollow user
                const formData = new FormData();
                formData.append('action', action);
                formData.append('user_id', postUserId);

                fetch('follow_user.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (action === 'follow') {
                            // Update button to show following state
                            this.innerHTML = '<span class="plus-icon">+</span><span class="check-icon">✓</span><span>Following</span>';
                            this.classList.add('following');
                            this.style.backgroundColor = '#0a66c2';
                            this.style.color = 'white';
                        } else {
                            // Update button to show follow state
                            this.innerHTML = '<span class="plus-icon">+</span><span class="check-icon">✓</span><span>Follow</span>';
                            this.classList.remove('following');
                            this.style.backgroundColor = '';
                            this.style.color = '';
                        }
                        // Show success message
                        const notification = document.createElement('div');
                        notification.className = 'alert alert-success';
                        notification.style.cssText = `
                            position: fixed;
                            top: 20px;
                            right: 20px;
                            z-index: 10000;
                            padding: 15px 20px;
                            border-radius: 4px;
                            background-color: #d4edda;
                            color: #155724;
                            border: 1px solid #c3e6cb;
                            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                        `;
                        notification.textContent = data.message;
                        document.body.appendChild(notification);
                        setTimeout(() => {
                            if (notification.parentNode) {
                                notification.parentNode.removeChild(notification);
                            }
                        }, 3000);
                    } else {
                        // Show error message
                        const notification = document.createElement('div');
                        notification.className = 'alert alert-error';
                        notification.style.cssText = `
                            position: fixed;
                            top: 20px;
                            right: 20px;
                            z-index: 10000;
                            padding: 15px 20px;
                            border-radius: 4px;
                            background-color: #f8d7da;
                            color: #721c24;
                            border: 1px solid #f5c6cb;
                            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                        `;
                        notification.textContent = data.message;
                        document.body.appendChild(notification);
                        setTimeout(() => {
                            if (notification.parentNode) {
                                notification.parentNode.removeChild(notification);
                            }
                        }, 5000);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    // Show error message
                    const notification = document.createElement('div');
                    notification.className = 'alert alert-error';
                    notification.style.cssText = `
                        position: fixed;
                        top: 20px;
                        right: 20px;
                        z-index: 10000;
                        padding: 15px 20px;
                        border-radius: 4px;
                        background-color: #f8d7da;
                        color: #721c24;
                        border: 1px solid #f5c6cb;
                        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                    `;
                    notification.textContent = 'An error occurred. Please try again.';
                    document.body.appendChild(notification);
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.parentNode.removeChild(notification);
                        }
                    }, 5000);
                })
                .finally(() => {
                    // Re-enable button
                    this.disabled = false;
                });
            });
        });

        // Auto-play/pause videos in feed when scrolled into view
        function setupAutoPlayVideos() {
            const videos = document.querySelectorAll('.post-video');
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.play();
                        } else {
                            entry.target.pause();
                        }
                    });
                }, { threshold: 0.5 }); // Play when 50% visible
                videos.forEach(video => {
                    observer.observe(video);
                });
            }
        }

        document.addEventListener('DOMContentLoaded', setupAutoPlayVideos);
        // If posts are loaded dynamically, call setupAutoPlayVideos() again after render
    </script>
    <!-- Script for profile pic upload -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Get all necessary elements from the DOM
            const addPhotoButton = document.getElementById('add-photo-btn');
            const modalOverlay = document.getElementById('photo-modal-overlay');
            const closeButton = modalOverlay.querySelector('.close-btn');

            // Create a hidden file input for image upload
            const fileInput = document.createElement('input');
            fileInput.type = 'file';
            fileInput.accept = 'image/*';
            fileInput.name = 'profile_pic';
            fileInput.style.display = 'none';
            document.body.appendChild(fileInput);

            // Function to open the modal
            const openModal = () => {
                modalOverlay.classList.add('active');
            };

            // Function to close the modal
            const closeModal = () => {
                modalOverlay.classList.remove('active');
            };

            // Function to show loading state
            const showLoading = () => {
                const uploadBtn = modalOverlay.querySelector('.btn-primary');
                if (uploadBtn) {
                    uploadBtn.textContent = 'Uploading...';
                    uploadBtn.disabled = true;
                }
            };

            // Function to hide loading state
            const hideLoading = () => {
                const uploadBtn = modalOverlay.querySelector('.btn-primary');
                if (uploadBtn) {
                    uploadBtn.textContent = 'Upload photo';
                    uploadBtn.disabled = false;
                }
            };

            // Function to show success message
            const showSuccess = (message) => {
                // Create success notification
                const notification = document.createElement('div');
                notification.className = 'alert alert-success';
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    z-index: 10000;
                    padding: 15px 20px;
                    border-radius: 4px;
                    background-color: #d4edda;
                    color: #155724;
                    border: 1px solid #c3e6cb;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                `;
                notification.textContent = message;
                document.body.appendChild(notification);

                // Remove notification after 3 seconds
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 3000);
            };

            // Function to show error message
            const showError = (message) => {
                // Create error notification
                const notification = document.createElement('div');
                notification.className = 'alert alert-error';
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    z-index: 10000;
                    padding: 15px 20px;
                    border-radius: 4px;
                    background-color: #f8d7da;
                    color: #721c24;
                    border: 1px solid #f5c6cb;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                `;
                notification.textContent = message;
                document.body.appendChild(notification);

                // Remove notification after 5 seconds
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 5000);
            };

            // Function to update profile picture in UI
            const updateProfilePicture = (newImagePath) => {
                // Only update the current user's profile images
                const currentUserImages = document.querySelectorAll('.current-user-profile-img');
                currentUserImages.forEach(img => {
                    img.src = newImagePath + '?t=' + new Date().getTime();
                });

                // Update profile picture in header
                const headerProfilePic = document.querySelector('.profile-icon');
                if (headerProfilePic) {
                    headerProfilePic.src = newImagePath + '?t=' + new Date().getTime();
                }

                // Update profile picture in dropdown
                const dropdownProfilePics = document.querySelectorAll('.profile-dropdown .pic');
                dropdownProfilePics.forEach(pic => {
                    pic.src = newImagePath + '?t=' + new Date().getTime();
                });

                // Hide the plus button after successful upload
                const addPhotoBtn = document.getElementById('add-photo-btn');
                if (addPhotoBtn) {
                    addPhotoBtn.style.display = 'none';
                }
            };

            // Function to upload profile picture
            const uploadProfilePicture = (file) => {
                const formData = new FormData();
                formData.append('profile_pic', file);

                showLoading();

                fetch('upload_profile_pic.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    
                    if (data.success) {
                        showSuccess(data.message);
                        updateProfilePicture(data.profile_pic);
                        closeModal();
                    } else {
                        showError(data.error || 'Upload failed');
                    }
                })
                .catch(error => {
                    hideLoading();
                    console.error('Upload error:', error);
                    showError('Network error. Please try again.');
                });
            };

            // Event listener for the trigger button to open the modal
            addPhotoButton.addEventListener('click', openModal);

            // Event listener for the close ('X') button
            closeButton.addEventListener('click', closeModal);

            // Event listener to close the modal when clicking on the dark overlay background
            modalOverlay.addEventListener('click', (event) => {
                // Check if the clicked element is the overlay itself, not its children
                if (event.target === modalOverlay) {
                    closeModal();
                }
            });

            // Event listener to close the modal when the 'Escape' key is pressed
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && modalOverlay.classList.contains('active')) {
                    closeModal();
                }
            });

            // Handle file input change event
            fileInput.addEventListener('change', (event) => {
                const file = event.target.files[0];
                if (file) {
                    console.log('Selected file:', file.name);
                    
                    // Validate file type
                    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    if (!allowedTypes.includes(file.type)) {
                        showError('Please select a valid image file (JPG, PNG, or GIF)');
                        fileInput.value = '';
                        return;
                    }

                    // Validate file size (5MB)
                    const maxSize = 5 * 1024 * 1024;
                    if (file.size > maxSize) {
                        showError('File size must be less than 5MB');
                        fileInput.value = '';
                        return;
                    }

                    // Upload the file
                    uploadProfilePicture(file);
                    
                    // Reset the file input
                    fileInput.value = '';
                }
            });

            // Handle footer buttons
            const footerButtons = modalOverlay.querySelectorAll('.btn');
            footerButtons.forEach(button => {
                button.addEventListener('click', () => {
                    if (button.textContent.trim() === 'Upload photo') {
                        // Trigger file dialog for upload button
                        fileInput.click();
                    } else if (button.textContent.trim() === 'Use camera') {
                        console.log('Camera functionality would be implemented here.');
                        showError('Camera functionality is not yet implemented');
                        closeModal();
                    } else {
                        console.log(`'${button.textContent}' was clicked.`);
                        closeModal();
                    }
                });
            });
        });
    </script>
    <script src="likereact.js"></script>
</body>

</html>