<?php

$host = "localhost";
$dbname = "sola_db";
$username = "root";
$password = "Vidmal@123@";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch (PDOException $e) {
    error_log("Sola database connection failed: " . $e->getMessage());
    die("Unable to connect to the Sola database.");
}