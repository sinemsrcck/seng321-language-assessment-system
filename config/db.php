<?php

require_once __DIR__ . '/../includes/env.php';

$host = getenv('DB_HOST') ?: $_ENV['DB_HOST'] ?? "localhost"; 
$port = getenv('DB_PORT') ?: $_ENV['DB_PORT'] ?? "3307"; 
$dbname = getenv('DB_NAME') ?: $_ENV['DB_NAME'] ?? "language_platform";
$user = getenv('DB_USER') ?: $_ENV['DB_USER'] ?? "root";
$pass = getenv('DB_PASS') ?: $_ENV['DB_PASS'] ?? "";

$debugMode = isset($_GET['debug_db']) && $_GET['debug_db'] === '1';

$isApiContext = (
    strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false ||
    strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false
);

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    error_log("Connection attempt: host=$host, port=$port, dbname=$dbname, user=$user");
 
    $errorMessage = "Database connection failed. Please check your configuration in config/db.php or .env file.";

    if ($debugMode) {
        $errorMessage .= "\n\nDEBUG INFO:\n";
        $errorMessage .= "Error: " . $e->getMessage() . "\n";
        $errorMessage .= "Host: $host\n";
        $errorMessage .= "Port: $port\n";
        $errorMessage .= "Database: $dbname\n";
        $errorMessage .= "User: $user\n";
        $errorMessage .= "Password: " . (empty($pass) ? "(empty)" : "(set)") . "\n";
        $errorMessage .= "\nTo hide this debug info, remove ?debug_db=1 from URL.";
    }
    
    if ($isApiContext) {
   
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        $response = [
            'ok' => false,
            'error' => 'Database connection failed. Please check your configuration.'
        ];
        if ($debugMode) {
            $response['debug'] = [
                'message' => $e->getMessage(),
                'host' => $host,
                'port' => $port,
                'database' => $dbname,
                'user' => $user
            ];
        }
        echo json_encode($response);
        exit;
    } else {
       
        if ($debugMode) {
            die("<pre>" . htmlspecialchars($errorMessage) . "</pre>");
        } else {
            die($errorMessage);
        }
    }
}
