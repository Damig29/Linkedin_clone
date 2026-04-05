<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../join/login.php');
    exit;
}

include('../inc/connection.php');

// Configuration
$upload_dir = 'uploads/';
$allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'mp4', 'webm', 'ogg'];
$max_size = 50 * 1024 * 1024; // 50MB for videos

// Create upload directory if it doesn't exist
if (!file_exists($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        $_SESSION['error'] = "Failed to create upload directory";
        header('Location: index.php');
        exit;
    }
}

// Check if directory is writable
if (!is_writable($upload_dir)) {
    $_SESSION['error'] = "Upload directory is not writable";
    header('Location: index.php');
    exit;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_post'])) {
    // Debug information
    error_log("Post submission received");
    error_log("POST data: " . print_r($_POST, true));
    error_log("FILES data: " . print_r($_FILES, true));
    
    // Validate content
    $content = trim($_POST['content'] ?? '');
    $image_path = '';
    $has_image = false;
    $errors = [];

    // Check if an image was uploaded
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $has_image = true;
        error_log("Image file detected");
    }

    // Validate at least content or image exists
    if (empty($content) && !$has_image) {
        $errors[] = "Please enter content or select an image to create a post.";
    }

    // Handle file upload if image or video is present
    if ($has_image) {
        error_log("Processing media upload");
        // Check for upload errors
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $upload_errors = [
                UPLOAD_ERR_INI_SIZE => "The uploaded file exceeds the upload_max_filesize directive in php.ini",
                UPLOAD_ERR_FORM_SIZE => "The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form",
                UPLOAD_ERR_PARTIAL => "The uploaded file was only partially uploaded",
                UPLOAD_ERR_NO_FILE => "No file was uploaded",
                UPLOAD_ERR_NO_TMP_DIR => "Missing a temporary folder",
                UPLOAD_ERR_CANT_WRITE => "Failed to write file to disk",
                UPLOAD_ERR_EXTENSION => "A PHP extension stopped the file upload"
            ];
            $error_message = $upload_errors[$_FILES['image']['error']] ?? "Unknown upload error";
            $errors[] = "File upload error: " . $error_message;
            error_log($error_message);
        }
        // Validate file size
        if (empty($errors) && $_FILES['image']['size'] > $max_size) {
            $errors[] = "File too large. Maximum file size is " . ($max_size / 1024 / 1024) . "MB.";
        }
        // Validate file type
        if (empty($errors)) {
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($file_ext, $allowed_types)) {
                $errors[] = "Invalid file type. Only " . implode(', ', $allowed_types) . " files are allowed.";
            }
        }
        // Move uploaded file if no errors
        if (empty($errors)) {
            $filename = uniqid('media_') . '.' . $file_ext;
            $target_path = $upload_dir . $filename;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                $errors[] = "Failed to save uploaded file. Please try again.";
            } else {
                $image_path = $target_path;
                error_log("Media uploaded successfully to: " . $image_path);
            }
        }
    }

    // If there are errors, redirect back with error message
    if (!empty($errors)) {
        $_SESSION['error'] = implode(" ", $errors);
        header('Location: index.php');
        exit;
    }

    // Insert into database
    try {
        $conn->begin_transaction();
        
        $stmt = $conn->prepare("INSERT INTO posts (user_id, content, image, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iss", $_SESSION['user_id'], $content, $image_path);
        
        if (!$stmt->execute()) {
            throw new Exception("Database error: " . $stmt->error);
        }
        
        $conn->commit();
        $_SESSION['message'] = "Post created successfully!";
        error_log("Post created successfully with ID: " . $conn->insert_id);

        // Notify followers if the user is a creator
        // 1. Check if user is a creator
        $role_stmt = $conn->prepare("SELECT r.role_name, u.firstname, u.lastname FROM user_roles ur JOIN roles r ON ur.role_id = r.id JOIN users u ON ur.user_id = u.id WHERE ur.user_id = ?");
        $role_stmt->bind_param("i", $_SESSION['user_id']);
        $role_stmt->execute();
        $role_result = $role_stmt->get_result();
        $is_creator = false;
        $user_name = '';
        while ($row = $role_result->fetch_assoc()) {
            if ($row['role_name'] === 'creator') {
                $is_creator = true;
            }
            $user_name = $row['firstname'] . ' ' . $row['lastname'];
        }
        $role_stmt->close();
        if ($is_creator) {
            // 2. Get all followers
            $followers_stmt = $conn->prepare("SELECT follower_id FROM follows WHERE user_id = ? AND status = 'following'");
            $followers_stmt->bind_param("i", $_SESSION['user_id']);
            $followers_stmt->execute();
            $followers_result = $followers_stmt->get_result();
            // 3. Insert notification for each follower
            $notif_sql = "INSERT INTO notifications (user_id, type, message) VALUES (?, 'creator_post', ?)";
            $notif_stmt = $conn->prepare($notif_sql);
            $notif_msg = $user_name . ' has posted a new update';
            while ($follower = $followers_result->fetch_assoc()) {
                $notif_stmt->bind_param("is", $follower['follower_id'], $notif_msg);
                $notif_stmt->execute();
            }
            $notif_stmt->close();
            $followers_stmt->close();
        }
    } catch (Exception $e) {
        $conn->rollback();
        
        // Delete uploaded file if database insert failed
        if (!empty($image_path) && file_exists($image_path)) {
            unlink($image_path);
        }
        
        error_log("Post creation error: " . $e->getMessage());
        $_SESSION['error'] = "Error creating post: " . $e->getMessage();
    }
    
    header('Location: index.php');
    exit;
}

// Redirect if accessed directly
header('Location: index.php');
exit;