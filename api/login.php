<?php
// auth.php
require_once __DIR__ . '/config.php';

// POST /api/auth.php?action=login
$action = $_GET['action'] ?? '';

if ($action === 'login') {
    $payload = json_decode(file_get_contents('php://input'), true);
    $email = $payload['email'] ?? '';
    $password = $payload['password'] ?? '';

    if (!$email || !$password) json(['error'=>'missing'],400);

    $stmt = $pdo->prepare("SELECT id,name,email,password_hash,role FROM users WHERE email = :e");
    $stmt->execute([':e'=>$email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        json(['error'=>'invalid_credentials'],401);
    }

    // salvar na sessão (simples). Em produção, use tokens HttpOnly cookie.
    unset($user['password_hash']);
    $_SESSION['user'] = $user;
    json(['ok'=>true, 'user'=>$user]);
}

if ($action === 'logout') {
    session_destroy();
    json(['ok'=>true]);
}

// register (students can register themselves)
if ($action === 'register') {
    $payload = json_decode(file_get_contents('php://input'), true);
    $name = trim($payload['name'] ?? '');
    $email = trim($payload['email'] ?? '');
    $password = $payload['password'] ?? '';

    if (!$name || !$email || !$password) json(['error'=>'missing'],400);

    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (:n,:e,:p,'student')");
        $stmt->execute([':n'=>$name, ':e'=>$email, ':p'=>$hash]);
        json(['ok'=>true, 'id'=>$pdo->lastInsertId()],201);
    } catch (PDOException $ex) {
        json(['error'=>'duplicate_or_db', 'msg'=>$ex->getMessage()],400);
    }
}

json(['error'=>'invalid_action'],400);
