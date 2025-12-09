<?php
// products.php
require 'db.php';
require 'auth.php';


header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$input = json_decode(file_get_contents('php://input'), true);

// GET
if ($method === 'GET') {
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if ($product) echo json_encode($product);
        else { http_response_code(404); echo json_encode(['error' => 'Not found']); }
    } else {
        $stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
        $products = $stmt->fetchAll();
        echo json_encode($products);
    }
    exit;
}

// POST (create)
if ($method === 'POST') {
     $user = require_auth_user(); 
    $title = trim($input['title'] ?? '');
    if ($title === '') { http_response_code(400); echo json_encode(['error' => 'title is required']); exit; }
    $description = $input['description'] ?? null;
    $price = isset($input['price']) ? floatval($input['price']) : 0.0;
    $image_url = $input['image_url'] ?? null;

    $stmt = $pdo->prepare("INSERT INTO products (title, description, price, image_url) VALUES (?, ?, ?, ?)");
    $stmt->execute([$title, $description, $price, $image_url]);
    $newId = $pdo->lastInsertId();
    http_response_code(201);
    echo json_encode(['id' => $newId]);
    exit;
}

// PUT (update)
if ($method === 'PUT' && $id) {
     $user = require_auth_user(); 
    $title = trim($input['title'] ?? '');
    $description = $input['description'] ?? null;
    $price = isset($input['price']) ? floatval($input['price']) : null;
    $image_url = $input['image_url'] ?? null;

    $fields = [];
    $params = [];
    if ($title !== '') { $fields[] = 'title = ?'; $params[] = $title; }
    if ($description !== null) { $fields[] = 'description = ?'; $params[] = $description; }
    if ($price !== null) { $fields[] = 'price = ?'; $params[] = $price; }
    if ($image_url !== null) { $fields[] = 'image_url = ?'; $params[] = $image_url; }

    if (empty($fields)) { http_response_code(400); echo json_encode(['error' => 'No fields to update']); exit; }

    $params[] = $id;
    $sql = "UPDATE products SET " . implode(', ', $fields) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['updated' => true]);
    exit;
}

// DELETE
if ($method === 'DELETE' && $id) {
     $user = require_auth_user(); 
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['deleted' => true]);
    exit;
}

// products.php - upload image
if ($method === 'POST' && isset($_FILES['image'])) {
     $user = require_auth_user(); 
    $uploadDir = 'uploads/';
    $fileName = basename($_FILES['image']['name']);
    $targetFile = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
        echo json_encode(['url' => $targetFile]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Upload failed']);
    }
    exit;
}


http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
