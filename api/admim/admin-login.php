<?php
header("Content-Type: application/json");
require_once "db.php"; // conexão PDO

$input = json_decode(file_get_contents("php://input"), true);
$email = trim($input["email"] ?? "");
$password = trim($input["password"] ?? "");

if (!$email || !$password) {
    http_response_code(400);
    echo json_encode(["error" => "Credenciais obrigatórias"]);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(401);
    echo json_encode(["error" => "Admin não encontrado"]);
    exit;
}

if (!password_verify($password, $user["password_hash"])) {
    http_response_code(401);
    echo json_encode(["error" => "Senha incorreta"]);
    exit;
}

// gera token simples
$token = bin2hex(random_bytes(24));

$stmt = $pdo->prepare("UPDATE users SET token = ? WHERE id = ?");
$stmt->execute([$token, $user["id"]]);

echo json_encode([
    "token" => $token,
    "name" => $user["name"]
]);
