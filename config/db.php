<?php
// Shared database connection for Dolphin CRM.
// Everyone should require this file instead of opening their own connection.
// Change the credentials below to match your local XAMPP/WAMP MySQL setup.
$host     = 'localhost';
$dbname   = 'dolphin_crm';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed.');
}
