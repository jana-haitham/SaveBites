<?php
/**
 * SaveBites database connection (PDO + MySQL/MariaDB).
 * Keep this file outside the public web root.
 */

$host = '127.0.0.1';
$dbname = 'savebites_db';
$username = 'root';
$password = '';
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $exception) {
    error_log('SaveBites database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Database connection failed. Check config/database.php and make sure MySQL is running.');
}
