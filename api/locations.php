<?php
require_once __DIR__.'/../config.php';
header('Content-Type: application/json; charset=utf-8');
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
  $stmt = $pdo->query("SELECT * FROM locations ORDER BY name");
  echo json_encode($stmt->fetchAll()); exit;
}
if ($method === 'POST') {
  require_role(['admin','teacher']);
  $data = $_POST;
  $name = trim($data['name'] ?? '');
  $cap = intval($data['capacity'] ?? 0);
  $desc = $data['description'] ?? null;
  if (!$name) { http_response_code(400); echo json_encode(['error'=>'missing']); exit; }
  $stmt = $pdo->prepare("INSERT INTO locations (name,capacity,description) VALUES (:n,:c,:d)");
  $stmt->execute([':n'=>$name,':c'=>$cap,':d'=>$desc]);
  echo json_encode(['ok'=>true,'id'=>$pdo->lastInsertId()]); exit;
}
if ($method === 'PUT') {
  require_role(['admin','teacher']);
  parse_str(file_get_contents("php://input"), $put);
  $id = intval($put['id'] ?? 0);
  $name = trim($put['name'] ?? '');
  $cap = intval($put['capacity'] ?? 0);
  $desc = $put['description'] ?? null;
  if (!$id || !$name) { http_response_code(400); echo json_encode(['error'=>'missing']); exit; }
  $stmt = $pdo->prepare("UPDATE locations SET name=:n,capacity=:c,description=:d WHERE id=:id");
  $stmt->execute([':n'=>$name,':c'=>$cap,':d'=>$desc,':id'=>$id]);
  echo json_encode(['ok'=>true]); exit;
}
if ($method === 'DELETE') {
  require_role(['admin']);
  $id = intval($_GET['id'] ?? 0);
  if (!$id) { http_response_code(400); echo json_encode(['error'=>'missing']); exit; }
  $pdo->prepare("DELETE FROM locations WHERE id=:id")->execute([':id'=>$id]);
  echo json_encode(['ok'=>true]); exit;
}
