<?php
require_once 'db_connect.php';

$username = 'admin';
$password = 'admin123';
$role = 'admin';

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO Users (username, password, role) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $username, $hashed_password, $role);

if ($stmt->execute()) {
    echo "Admin user created successfully! Delete this file for security.";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
