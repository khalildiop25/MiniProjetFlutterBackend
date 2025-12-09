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

// ---------------- INSCRIPTION ----------------
$input = json_decode(file_get_contents('php://input'), true);
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';
$name = trim($input['name'] ?? '');

if ($email === '' || $password === '' || $name === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'msg' => 'Name, email and password required']);
    exit;
}

// Vérifier si l'email existe déjà
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['success' => false, 'msg' => 'Email already exists']);
    exit;
}

// Hash du mot de passe
$hash = password_hash($password, PASSWORD_DEFAULT);

// Insérer utilisateur
$stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$stmt->execute([$name, $email, $hash]);
$userId = $pdo->lastInsertId();

// Créer token JWT
$user = ['id'=>$userId, 'email'=>$email];
$token = create_jwt($user);

// Réponse
echo json_encode([
    'success' => true,
    'token' => $token,
    'user' => ['id'=>$userId, 'email'=>$email, 'name'=>$name]
]);
