<?php
require_once '../inc/connection.php';

try {
    // Drop existing table if it exists to recreate with new structure
    $conn->query("DROP TABLE IF EXISTS follows");
    
    // Create follows table with status and updated_at columns
    $sql = "CREATE TABLE follows (
        follow_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL COMMENT 'User being followed',
        follower_id INT NOT NULL COMMENT 'User doing the following',
        status ENUM('pending', 'accepted') DEFAULT 'accepted',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_follow (follower_id, user_id),
        FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX (follower_id),
        INDEX (user_id)
    )";
    
    $conn->query($sql);
    echo "Follows table created successfully!\n";
    
    // Insert some sample follow relationships for testing
    $sample_follows = [
        [2, 1, 'accepted'], // User 1 follows User 2
        [3, 1, 'accepted'], // User 1 follows User 3
        [1, 2, 'pending'], // User 2 sends connection request to User 1
    ];
    
    $insert_sql = "INSERT IGNORE INTO follows (user_id, follower_id, status) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($insert_sql);
    
    foreach ($sample_follows as $follow) {
        $stmt->bind_param("iis", $follow[0], $follow[1], $follow[2]);
        $stmt->execute();
    }
    
    echo "Sample follow relationships inserted!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?> 