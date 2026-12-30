<?php
// Opens the PostgreSQL connection. index.php includes this file and uses $pdo.
// Each setting can be overridden with an environment variable.

$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '5433';   // change to 5432 if PostgreSQL uses the default port
$name = getenv('DB_NAME') ?: 'classwall';
$user = getenv('DB_USER') ?: 'classwall_app';
$pass = getenv('DB_PASS') ?: 'classwall_local';

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$name", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // report SQL errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows as ['author' => ...]
        PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
    ]);
} catch (PDOException $e) {
    // Log the details, but do not show them to visitors.
    error_log($e->getMessage());
    http_response_code(500);
    exit('Could not connect to the database.');
}
