<?php
require_once __DIR__ . '/../config.php';
require_auth();
require_role(['admin','teacher']);

header("Content-Type: application/json; charset=utf-8");

if (!isset($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['error'=>"no_file"]);
    exit;
}

$file = $_FILES['file'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error'=>"upload_error"]);
    exit;
}

// validação de imagem
$allowed = ['image/jpeg','image/png','image/webp'];
if (!in_array($file['type'], $allowed)) {
    http_response_code(400);
    echo json_encode(['error'=>"invalid_format"]);
    exit;
}

// limitar tamanho: 5MB
if ($file['size'] > 5 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['error'=>"file_too_large"]);
    exit;
}

// cria diretório se não existir
$uploadDir = __DIR__ . '/../uploads/events/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// gerar nome único
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid('event_', true) . '.' . $ext;

$dest = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $dest)) {
    http_response_code(500);
    echo json_encode(['error'=>"move_failed"]);
    exit;
}

// caminho público
$publicPath = "/uploads/events/" . $filename;

echo json_encode(['ok'=>true, 'path'=>$publicPath]);
