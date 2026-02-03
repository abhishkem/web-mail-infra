<?php
$host = "localhost";
$user = "webuser";
$pass = "Web@12345";
$db   = "project_db";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>
