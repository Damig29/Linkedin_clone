<?php
session_start();
require_once '../inc/connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'User not logged in']);
    exit;
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Configuration
$upload_dir = 'profile_uploads/';
$allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
$max_size = 5 * 1024 * 1024; // 5MB

// Create upload directory if it doesn't exist
if (!file_exists($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to create upload directory']);
        exit;
    }
}

// Check if directory is writable
if (!is_writable($upload_dir)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Upload directory is not writable']);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['profile_pic']) || $_FILES['profile_pic']['error'] === UPLOAD_ERR_NO_FILE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No file uploaded']);
    exit;
}

// Check for upload errors
if ($_FILES['profile_pic']['error'] !== UPLOAD_ERR_OK) {
    $error_messages = [
        UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
        UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
    ];
    
    $error_message = $error_messages[$_FILES['profile_pic']['error']] ?? 'Unknown upload error';
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $error_message]);
    exit;
}

// Validate file size
if ($_FILES['profile_pic']['size'] > $max_size) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'File too large (max 5MB allowed)']);
    exit;
}

// Validate file type
$file_ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
if (!in_array($file_ext, $allowed_types)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Only JPG, JPEG, PNG & GIF files are allowed']);
    exit;
}

// Validate MIME type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($finfo, $_FILES['profile_pic']['tmp_name']);
finfo_close($finfo);

$allowed_mimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
if (!in_array($mime_type, $allowed_mimes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid file type detected']);
    exit;
}

try {
    // Generate unique filename
    $filename = 'profile_' . $_SESSION['user_id'] . '_' . uniqid() . '.' . $file_ext;
    $target_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target_path)) {
        throw new Exception('Failed to save uploaded file');
    }
    
    // Get current profile pic to delete old one
    $stmt = $conn->prepare("SELECT profile_pic FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $old_profile_pic = $user['profile_pic'];
    
    // Update database with new profile picture path
    $stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
    $stmt->bind_param("si", $target_path, $_SESSION['user_id']);
    
    if (!$stmt->execute()) {
        // Delete the uploaded file if database update fails
        if (file_exists($target_path)) {
            unlink($target_path);
        }
        throw new Exception('Failed to update profile picture in database');
    }
    
    // Delete old profile picture if it exists and is not the default
    if (!empty($old_profile_pic) && $old_profile_pic !== 'images/profile.jpg' && file_exists($old_profile_pic)) {
        unlink($old_profile_pic);
    }
    
    // Update session with new profile picture
    $_SESSION['user_avatar'] = $target_path;
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Profile picture updated successfully',
        'profile_pic' => $target_path
    ]);
    
} catch (Exception $e) {
    // Clean up uploaded file if it exists
    if (isset($target_path) && file_exists($target_path)) {
        unlink($target_path);
    }
    
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?> 