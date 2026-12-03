<?php

$host    = '127.0.0.1';
$db      = 'csc433_sms';
$user    = 'root';      // Default XAMPP/WAMP user; change for production
$pass    = '';          // Default XAMPP password is empty
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on DB errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Return associative arrays by default
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Use real MySQL prepared statements
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // DESIGN DECISION: Log the technical error internally, but show a safe message to the user
    // so database credentials or server paths are never leaked in the browser.
    error_log("Database Connection Error: " . $e->getMessage());
    die("System Error: Unable to connect to the student database. Please check server configuration.");
}