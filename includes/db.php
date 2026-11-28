<?php

$host = "localhost";
$username = "root";
$password = "";
$database = "customer_loyalty_rewards";
$port = 3310;

$conn = new mysqli($host, $username, $password, $database, $port);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

?>