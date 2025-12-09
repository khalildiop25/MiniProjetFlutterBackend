<?php
// db.php
header("Content-Type: application/json; charset=UTF-8");

$DB_HOST = '127.0.0.1';
$DB_NAME = 'MiniProjetFlutter';
$DB_USER = 'root';
$DB_PASS = ''; // si tu as un mot de passe MySQL, mets-le ici

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'DB Connection failed: ' . $e->getMessage()]);
    exit;
}
