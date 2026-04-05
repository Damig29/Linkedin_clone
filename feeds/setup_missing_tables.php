<?php
require_once '../inc/connection.php';

echo "<h2>Setting up Missing Tables</h2>";

// Create roles table
echo "<h3>Creating roles table...</h3>";
$create_roles = "
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE
)";

if ($conn->query($create_roles)) {
    echo "<p style='color: green;'>✅ Roles table created successfully</p>";
} else {
    echo "<p style='color: red;'>❌ Error creating roles table: " . $conn->error . "</p>";
}

// Create user_roles table
echo "<h3>Creating user_roles table...</h3>";
$create_user_roles = "
CREATE TABLE IF NOT EXISTS user_roles (
    user_id INT,
    role_id INT,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
)";

if ($conn->query($create_user_roles)) {
    echo "<p style='color: green;'>✅ User_roles table created successfully</p>";
} else {
    echo "<p style='color: red;'>❌ Error creating user_roles table: " . $conn->error . "</p>";
}

// Insert default roles
echo "<h3>Adding default roles...</h3>";
$default_roles = ['admin', 'user', 'creator', 'moderator'];

foreach ($default_roles as $role) {
    $stmt = $conn->prepare("INSERT IGNORE INTO roles (role_name) VALUES (?)");
    $stmt->bind_param("s", $role);
    if ($stmt->execute()) {
        echo "<p>✅ Added role: $role</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Role '$role' already exists or error occurred</p>";
    }
    $stmt->close();
}

// Show current tables
echo "<h3>Current tables in database:</h3>";
$show_tables = $conn->query("SHOW TABLES");
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>Table Name</th><th>Records</th></tr>";
while ($table = $show_tables->fetch_array()) {
    $table_name = $table[0];
    $count_query = $conn->query("SELECT COUNT(*) as count FROM $table_name");
    $count = $count_query->fetch_assoc()['count'];
    echo "<tr>";
    echo "<td>$table_name</td>";
    echo "<td>$count</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h3>Setup completed! 🎉</h3>";
echo "<p>Your missing tables have been created successfully.</p>";
echo "<p>You can now:</p>";
echo "<ol>";
echo "<li><a href='create_creator_role.php'>Set up creator roles</a></li>";
echo "<li>Use the application normally</li>";
echo "</ol>";

$conn->close();
?> 