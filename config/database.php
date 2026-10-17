
<?php
 
require_once __DIR__ . '/env.php';
 
$host     = $_ENV['DB_HOST'] ?? 'localhost';
$dbname   = $_ENV['DB_NAME'] ?? 'glowcare_db';
$username = $_ENV['DB_USER'] ?? 'root';
$password = $_ENV['DB_PASS'] ?? '';
 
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
 
    // Le détail va dans les logs, jamais à l'écran
    error_log('GlowCare DB error: ' . $e->getMessage());
 
    http_response_code(500);
    die('Le site est temporairement indisponible. Veuillez réessayer plus tard.');
}
 

