<?php
require_once '../inc/connection.php';

// Add creator role if it doesn't exist
$stmt = $conn->prepare("INSERT IGNORE INTO roles (role_name) VALUES ('creator')");
$stmt->execute();
$stmt->close();

// Get the creator role ID
$stmt = $conn->prepare("SELECT id FROM roles WHERE role_name = 'creator'");
$stmt->execute();
$result = $stmt->get_result();
$creator_role = $result->fetch_assoc();
$stmt->close();

if ($creator_role) {
    $creator_role_id = $creator_role['id'];
    
    // Get some users to assign creator role to (excluding the first user which is usually the admin)
    $stmt = $conn->prepare("SELECT id FROM users WHERE id > 1 LIMIT 5");
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($user = $result->fetch_assoc()) {
        // Check if user already has creator role
        $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM user_roles WHERE user_id = ? AND role_id = ?");
        $check_stmt->bind_param("ii", $user['id'], $creator_role_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $count = $check_result->fetch_assoc()['count'];
        $check_stmt->close();
        
        if ($count == 0) {
            // Assign creator role to user
            $assign_stmt = $conn->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
            $assign_stmt->bind_param("ii", $user['id'], $creator_role_id);
            $assign_stmt->execute();
            $assign_stmt->close();
            
            echo "Assigned creator role to user ID: " . $user['id'] . "<br>";
        } else {
            echo "User ID " . $user['id'] . " already has creator role<br>";
        }
    }
    
    echo "<br>Creator role setup completed!";
} else {
    echo "Failed to create creator role";
}

$conn->close();
?> 