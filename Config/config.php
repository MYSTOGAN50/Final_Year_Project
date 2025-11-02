<?php
// config.php

// Database credentials
$db_host = 'localhost';  // Usually 'localhost' for WAMP
$db_user = 'root';       // Default MySQL user is 'root'
$db_pass = '2003';           // By default, WAMP doesn't have a password for root
$db_name = 'banking_management'; // Replace with your database name

// Establishing the connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Checking the connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
