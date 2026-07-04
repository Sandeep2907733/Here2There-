<?php
// Database connection settings
$host = "localhost";
$username = "root";
$password = "";
$database = "here2thererentals";

// Create connection
$conn = mysqli_connect($host, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>