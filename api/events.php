<?php
require_once __DIR__ . '/../config.php';

/*
    ENDPOINTS SUPORTADOS:

    GET /api/events.php
        -> lista todos os eventos

    POST /api/events.php
        -> cria um novo evento (admin)

    PUT /api/events.php
        -> atualiza evento (admin)

    DELETE /api/events.php?id=XX
        -> apaga evento (admin)
*/

header("Content-Type: application/json; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->query("SELECT * FROM events ORDER BY start_at ASC");
    echo json_encode($stmt->fetchAll());
    exit;
}

require_auth();
require_role(['admin','teacher']);

// =========================================
// POST - Criar evento
// =========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    $title = trim($data['title'] ?? '');
    $description = trim($data['description'] ?? '');
    $location = trim($data['location'] ?? '');
    $start_at = trim($data['start_at'] ?? '');
    $end_at = trim($data['end_at'] ?? '');
    $capacity = intval($data['capacity'] ?? 0);
    $image_path = trim($data['image_path'] ?? '');

    if (!$title || !$start_at) {
        http_response_code(400);
        echo json_encode(['error' => 'missing_fields']);
        exit;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO events (title,description,location,start_at,end_at,capacity,image_path,created_by)
         VALUES (:t,:d,:l,:s,:e,:c,:i,:u)"
    );

    $stmt->execute([
        ':t'=>$title,
        ':d'=>$description,
        ':l'=>$location,
        ':s'=>$start_at,
        ':e'=>$end_at ?: null,
        ':c'=>$capacity,
        ':i'=>$image_path ?: null,
        ':u'=>$_SESSION['user']['id']
    ]);

    echo json_encode(['ok'=>true, 'id'=>$pdo->lastInsertId()]);
    exit;
}

// =========================================
// PUT - Editar evento
// =========================================
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);

    $id = intval($data['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'missing_id']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = :id");
    $stmt->execute([':id'=>$id]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'not_found']);
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE events SET
            title=:t, description=:d, location=:l,
            start_at=:s, end_at=:e, capacity=:c, image_path=:i
        WHERE id=:id
    ");

    $stmt->execute([
        ':id'=>$id,
        ':t'=>$data['title'],
        ':d'=>$data['description'],
        ':l'=>$data['location'],
        ':s'=>$data['start_at'],
        ':e'=>$data['end_at'] ?: null,
        ':c'=>intval($data['capacity']),
        ':i'=>$data['image_path'] ?: null
    ]);

    echo json_encode(['ok'=>true]);
    exit;
}

// =========================================
// DELETE - Apagar evento
// =========================================
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error'=>'missing_id']);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM events WHERE id = :id");
    $stmt->execute([':id'=>$id]);

    echo json_encode(['ok'=>true]);
    exit;
}

http_response_code(405);
echo json_encode(['error'=>'method_not_allowed']);
