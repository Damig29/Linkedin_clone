<?php
require_once '../inc/connection.php';

echo "<h2>Migrating Existing Role Data</h2>";

// Check if role column exists in users table
$role_check = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
if ($role_check->num_rows == 0) {
    echo "<p style='color: red;'>❌ Role column not found in users table. No data to migrate.</p>";
    $conn->close();
    exit;
}

echo "<p style='color: green;'>✅ Role column found in users table</p>";

// Get unique roles from users table
echo "<h3>Step 1: Extracting existing roles from users table...</h3>";
$unique_roles = $conn->query("SELECT DISTINCT role FROM users WHERE role IS NOT NULL AND role != ''");
$roles_array = [];
while ($role = $unique_roles->fetch_assoc()) {
    $roles_array[] = $role['role'];
}

if (empty($roles_array)) {
    echo "<p style='color: orange;'>⚠️ No role data found in users table</p>";
} else {
    echo "<p>Found " . count($roles_array) . " unique roles: " . implode(', ', $roles_array) . "</p>";
}

// Insert roles into roles table
echo "<h3>Step 2: Adding roles to roles table...</h3>";
$inserted_roles = [];
foreach ($roles_array as $role_name) {
    $stmt = $conn->prepare("INSERT IGNORE INTO roles (role_name) VALUES (?)");
    $stmt->bind_param("s", $role_name);
    if ($stmt->execute()) {
        $inserted_roles[] = $role_name;
        echo "<p>✅ Added role: " . htmlspecialchars($role_name) . "</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Role already exists: " . htmlspecialchars($role_name) . "</p>";
    }
    $stmt->close();
}

// Migrate user-role relationships
echo "<h3>Step 3: Migrating user-role relationships...</h3>";
$users_with_roles = $conn->query("SELECT id, role FROM users WHERE role IS NOT NULL AND role != ''");
$migrated_count = 0;

while ($user = $users_with_roles->fetch_assoc()) {
    // Get role_id for this role
    $stmt = $conn->prepare("SELECT id FROM roles WHERE role_name = ?");
    $stmt->bind_param("s", $user['role']);
    $stmt->execute();
    $result = $stmt->get_result();
    $role_data = $result->fetch_assoc();
    $stmt->close();
    
    if ($role_data) {
        // Check if relationship already exists
        $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM user_roles WHERE user_id = ? AND role_id = ?");
        $check_stmt->bind_param("ii", $user['id'], $role_data['id']);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $exists = $check_result->fetch_assoc()['count'];
        $check_stmt->close();
        
        if ($exists == 0) {
            // Insert the relationship
            $insert_stmt = $conn->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
            $insert_stmt->bind_param("ii", $user['id'], $role_data['id']);
            if ($insert_stmt->execute()) {
                $migrated_count++;
                echo "<p>✅ Migrated user ID " . $user['id'] . " with role: " . htmlspecialchars($user['role']) . "</p>";
            } else {
                echo "<p style='color: red;'>❌ Error migrating user ID " . $user['id'] . ": " . $insert_stmt->error . "</p>";
            }
            $insert_stmt->close();
        } else {
            echo "<p style='color: orange;'>⚠️ Relationship already exists for user ID " . $user['id'] . "</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Role not found in roles table: " . htmlspecialchars($user['role']) . "</p>";
    }
}

echo "<p style='color: green;'>✅ Successfully migrated " . $migrated_count . " user-role relationships</p>";

// Verify migration
echo "<h3>Step 4: Verifying migration...</h3>";
$verify_count = $conn->query("SELECT COUNT(*) as total FROM user_roles");
$total_relationships = $verify_count->fetch_assoc()['total'];

$verify_roles = $conn->query("SELECT COUNT(*) as total FROM roles");
$total_roles = $verify_roles->fetch_assoc()['total'];

echo "<p>Total roles in roles table: " . $total_roles . "</p>";
echo "<p>Total user-role relationships in user_roles table: " . $total_relationships . "</p>";

// Show sample migrated data
echo "<h3>Step 5: Sample migrated data...</h3>";
$sample_data = $conn->query("
    SELECT u.id, u.firstname, u.lastname, r.role_name 
    FROM users u 
    JOIN user_roles ur ON u.id = ur.user_id 
    JOIN roles r ON ur.role_id = r.id 
    LIMIT 10
");

if ($sample_data->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>User ID</th><th>Name</th><th>Role</th></tr>";
    while ($row = $sample_data->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) . "</td>";
        echo "<td>" . htmlspecialchars($row['role_name']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>⚠️ No migrated data found</p>";
}

echo "<h3>Migration completed! 🎉</h3>";
echo "<p>Your existing role data has been successfully migrated to the new table structure.</p>";
echo "<p>You can now:</p>";
echo "<ol>";
echo "<li><a href='create_creator_role.php'>Set up additional creator roles</a></li>";
echo "<li>Use the application with the new role system</li>";
echo "</ol>";

$conn->close();
?> 