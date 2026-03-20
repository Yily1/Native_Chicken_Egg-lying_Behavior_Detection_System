<?php
// config/config.php

$host = "localhost";
$dbname = "u442411629_putak";
$username = "u442411629_dev_putak";
$password = "ac3i%s8Q;m5*";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    date_default_timezone_set("Asia/Manila");

} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
