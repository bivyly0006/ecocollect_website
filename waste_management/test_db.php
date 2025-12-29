<?php
// FILE: test_db.php
// WHAT THIS CODE DOES: Verifies DB connection and lists table row counts.

require 'config/database.php'; // Adjust path if needed

echo "<h1>System Health Check</h1>";

// Check Connection
if ($conn) {
    echo "<p style='color:green'>✅ Database Connected Successfully</p>";
} else {
    die("<p style='color:red'>❌ Database Connection Failed</p>");
}

// Check Tables
$tables = ['users', 'collection_requests', 'assignments', 'payments'];

echo "<ul>";
foreach ($tables as $table) {
    $result = mysqli_query($conn, "SELECT count(*) as count FROM $table");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<li><strong>$table:</strong> " . $row['count'] . " rows</li>";
    } else {
        echo "<li style='color:red'>❌ Table '$table' not found</li>";
    }
}
echo "</ul>";
?>