<?php
// config.php
declare(strict_types=1);
session_start();

const DB_HOST = '127.0.0.1';
const DB_NAME = 'unincor';
const DB_USER = 'root';
const DB_PASS = '';

try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error'=>'DB connection failed']);
    exit;
}

// helper - send json
function json($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

// helper - require auth
function require_auth() {
    if (empty($_SESSION['user'])) {
        json(['error'=>'unauthenticated'],401);
    }
}

// helper - require role
function require_role(array $roles) {
    require_auth();
    $role = $_SESSION['user']['role'] ?? null;
    if (!in_array($role, $roles, true)) {
        json(['error'=>'forbidden'],403);
    }
}