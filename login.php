<?php
require 'db.php';
require 'auth.php';
require "vendor/autoload.php";
use Firebase\JWT\JWT;

// ---------------- CORS ----------------
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

header("Content-Type: application/json; charset=UTF-8");

$input = json_decode(file_get_contents('php://input'), true);
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'msg' => 'Email and password required']);
    exit;
}

// Vérifier utilisateur
$stmt = $pdo->prepare("SELECT id, email, name, password FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'msg' => 'Invalid credentials']);
    exit;
}

// Créer token JWT
$token = create_jwt(['id'=>$user['id'], 'email'=>$user['email']]);

echo json_encode([
    'success' => true,
    'token' => $token,
    'user' => ['id'=>$user['id'], 'email'=>$user['email'], 'name'=>$user['name']]
]);
