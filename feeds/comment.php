<?php
session_start();
require_once '../inc/connection.php';

// Set proper headers for JSON response
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'User not authenticated']);
    exit;
}

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$action = $_POST['action'] ?? '';
$post_id = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
$user_id = $_SESSION['user_id'];
$limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 0;

if ($action === 'add') {
    $content = trim($_POST['content'] ?? '');
    
    if (empty($content)) {
        http_response_code(400);
        echo json_encode(['error' => 'Comment content cannot be empty']);
        exit;
    }
    
    if ($post_id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid post ID']);
        exit;
    }
    
    try {
        // Insert new comment
        $insert_stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)");
        $insert_stmt->bind_param("iis", $post_id, $user_id, $content);
        $insert_stmt->execute();
        
        $comment_id = $conn->insert_id;
        
        // Get user info for the comment
        $user_stmt = $conn->prepare("SELECT firstname, lastname, bio FROM users WHERE id = ?");
        $user_stmt->bind_param("i", $user_id);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();
        $user_data = $user_result->fetch_assoc();
        
        // Get updated comment count for the post
        $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM comments WHERE post_id = ?");
        $count_stmt->bind_param("i", $post_id);
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
        $count_data = $count_result->fetch_assoc();
        
        echo json_encode([
            'success' => true,
            'comment' => [
                'id' => $comment_id,
                'content' => $content,
                'user_id' => $user_id,
                'user_name' => $user_data['firstname'] . ' ' . $user_data['lastname'],
                'user_title' => $user_data['bio'] ?: 'Member',
                'created_at' => date('Y-m-d H:i:s'),
                'likes_count' => 0
            ],
            'total_comments' => $count_data['count']
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
    
} elseif ($action === 'get') {
    // Get comments for a specific post
    if ($post_id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid post ID']);
        exit;
    }
    
    try {
        $query = "
            SELECT c.id, c.content, c.created_at, 
                   c.user_id, u.firstname, u.lastname, u.bio,
                   COUNT(cl.id) as likes_count
            FROM comments c
            JOIN users u ON c.user_id = u.id
            LEFT JOIN comment_likes cl ON c.id = cl.comment_id
            WHERE c.post_id = ?
            GROUP BY c.id
        ";
        if ($limit > 0) {
            $query .= " ORDER BY c.created_at DESC LIMIT ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ii", $post_id, $limit);
        } else {
            $query .= " ORDER BY c.created_at ASC";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $post_id);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        $comments = [];
        while ($row = $result->fetch_assoc()) {
            $comments[] = [
                'id' => $row['id'],
                'content' => $row['content'],
                'user_id' => $row['user_id'],
                'user_name' => $row['firstname'] . ' ' . $row['lastname'],
                'user_title' => $row['bio'] ?: 'Member',
                'created_at' => $row['created_at'],
                'likes_count' => (int)$row['likes_count']
            ];
        }
        
        echo json_encode([
            'success' => true,
            'comments' => $comments
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
    
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid action']);
}
?> 