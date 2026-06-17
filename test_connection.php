<?php
require_once __DIR__ . '/config/db.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    echo "<h2 style='color:red;font-family:sans-serif;'>❌ Connection FAILED</h2>";
    echo "<p style='font-family:sans-serif;color:#555;'>Error: " . $conn->connect_error . "</p>";
} else {
    echo "<h2 style='color:green;font-family:sans-serif;'>✅ Connection SUCCESSFUL</h2>";
    echo "<p style='font-family:sans-serif;color:#555;'>Connected to database: <strong>" . DB_NAME . "</strong></p>";
    echo "<p style='font-family:sans-serif;color:#555;'>Host: <strong>" . DB_HOST . "</strong></p>";
    echo "<p style='font-family:sans-serif;color:#555;'>User: <strong>" . DB_USER . "</strong></p>";
    $conn->close();
}
?>
