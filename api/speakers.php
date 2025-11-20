<?php
require_once __DIR__.'/../config.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM speakers ORDER BY name");
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($method === 'POST') {
    require_role(['admin','teacher']);
    $name = trim($_POST['name'] ?? '');
    $bio = $_POST['bio'] ?? null;
    $photo = null;
    if (!empty($_FILES['photo'])) {
        // reuse upload handler /uploads/events/ or create uploads/speakers/
        $up = __DIR__.'/../uploads/speakers/';
        if (!is_dir($up)) mkdir($up,0755,true);
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('sp_',true).'.'.$ext;
        $dest = $up.$filename;
        move_uploaded_file($_FILES['photo']['tmp_name'],$dest);
        $photo = '/uploads/speakers/'.$filename;
    }
    if (!$name) { http_response_code(400); echo json_encode(['error'=>'missing_name']); exit; }
    $stmt = $pdo->prepare("INSERT INTO speakers (name,bio,photo_path) VALUES (:n,:b,:p)");
    $stmt->execute([':n'=>$name, ':b'=>$bio, ':p'=>$photo]);
    echo json_encode(['ok'=>true,'id'=>$pdo->lastInsertId()]);
    exit;
}
if ($method === 'PUT') {
    require_role(['admin','teacher']);
    parse_str(file_get_contents("php://input"), $put);
    $id = intval($put['id'] ?? 0);
    $name = trim($put['name'] ?? '');
    $bio = $put['bio'] ?? null;
    if (!$id || !$name) { http_response_code(400); echo json_encode(['error'=>'missing']); exit; }
    $stmt = $pdo->prepare("UPDATE speakers SET name=:n,bio=:b WHERE id=:id");
    $stmt->execute([':n'=>$name,':b'=>$bio,':id'=>$id]);
    echo json_encode(['ok'=>true]);
    exit;
}
if ($method === 'DELETE') {
    require_role(['admin']);
    $id = intval($_GET['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error'=>'missing']); exit; }
    $stmt = $pdo->prepare("DELETE FROM speakers WHERE id=:id");
    $stmt->execute([':id'=>$id]);
    echo json_encode(['ok'=>true]);
    exit;
}
