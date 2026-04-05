<?php
require_once '../inc/connection.php';
// This migration ensures the 'seen' column is present for both pending and accepted connections in the 'follows' table.
// The same column will be used for both types of notifications.

// Check if 'seen' column exists
$result = $conn->query("SHOW COLUMNS FROM follows LIKE 'seen'");
if ($result->num_rows == 0) {
    // Add the column
    $alter = $conn->query("ALTER TABLE follows ADD COLUMN seen TINYINT(1) DEFAULT 0");
    if ($alter) {
        echo "Column 'seen' added successfully.";
    } else {
        echo "Error adding column: " . $conn->error;
    }
} else {
    echo "Column 'seen' already exists and will be used for both pending and accepted notifications.";
} 