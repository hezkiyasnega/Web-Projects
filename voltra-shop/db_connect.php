<?php
// Define database connection parameters
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "voltra_db"; 

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // Stop execution and show error if connection fails
    die("Connection failed: " . $conn->connect_error);
}
// Set character set to UTF-8
$conn->set_charset("utf8");
?>