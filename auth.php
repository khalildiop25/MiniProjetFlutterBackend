<?php
require 'vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
require 'db.php';

const JWT_SECRET = 'CHANGE_THIS_TO_A_RANDOM_SECRET_!';

function create_jwt($user) {
    $issuedAt = time();
    $expire = $issuedAt + 86400; // 24h
    $payload = [
        'iat' => $issuedAt,
        'exp' => $expire,
        'sub' => $user['id'],
        'email' => $user['email']
    ];
    return JWT::encode($payload, JWT_SECRET, 'HS256');
}

function get_bearer_token() {
    $headers = null;
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $headers = trim($_SERVER["HTTP_AUTHORIZATION"]);
    } elseif (function_exists('apache_request_headers')) {
        $requestHeaders = apache_request_headers();
        if (isset($requestHeaders['Authorization'])) {
            $headers = trim($requestHeaders['Authorization']);
        } elseif (isset($requestHeaders['authorization'])) {
            $headers = trim($requestHeaders['authorization']);
        }
    }
    if (!empty($headers) && preg_match('/Bearer\s(\S+)/', $headers, $matches)) {
        return $matches[1];
    }
    return null;
}

function verify_jwt() {
    $token = get_bearer_token();
    if (!$token) return null;
    try {
        $decoded = JWT::decode($token, new Key(JWT_SECRET, 'HS256'));
        return json_decode(json_encode($decoded), true);
    } catch (Exception $e) {
        return null;
    }
}

function require_auth_user() {
    global $pdo;
    $payload = verify_jwt();
    if (!$payload || !isset($payload['sub'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    $userId = (int)$payload['sub'];
    $stmt = $pdo->prepare("SELECT id, email, name FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    return $user;
}
