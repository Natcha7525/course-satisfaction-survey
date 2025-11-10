<?php
// Database connection settings
$host = 'localhost';
$db   = 'question2';
$user = 'root';
$pass = '0000';

$conn = new mysqli($host, $user, $pass, $db);
if (!$conn) {
  die("Connection failed: " . mysqli_connect_error());
}
?>