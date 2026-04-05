<?php
require_once '../inc/connection.php';

echo "<h2>Creating Missing Tables</h2>";

// Create comment_likes table
$sql = "
CREATE TABLE IF NOT EXISTS comment_likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    comment_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_comment_like (comment_id, user_id)
)";

if ($conn->query($sql) === TRUE) {
    echo "<p style='color: green;'>✅ Comment_likes table created successfully</p>";
} else {
    echo "<p style='color: red;'>❌ Error creating comment_likes table: " . $conn->error . "</p>";
}

// Create indexes
$indexes = [
    "CREATE INDEX IF NOT EXISTS idx_comment_likes_comment_id ON comment_likes(comment_id)",
    "CREATE INDEX IF NOT EXISTS idx_comment_likes_user_id ON comment_likes(user_id)"
];

foreach ($indexes as $index_sql) {
    if ($conn->query($index_sql) === TRUE) {
        echo "<p style='color: green;'>✅ Index created successfully</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Index creation warning: " . $conn->error . "</p>";
    }
}

// Verify table creation
$result = $conn->query("SHOW TABLES LIKE 'comment_likes'");
if ($result && $result->num_rows > 0) {
    echo "<p style='color: green;'>✅ Comment_likes table verified and exists</p>";
} else {
    echo "<p style='color: red;'>❌ Comment_likes table still does not exist</p>";
}

echo "<p><a href='test_db.php'>Back to Database Test</a></p>";
echo "<p><a href='test_comment.html'>Test Comment Interface</a></p>";
?> 