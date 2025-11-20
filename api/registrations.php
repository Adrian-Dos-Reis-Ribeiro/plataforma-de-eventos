<?php
// registrations.php
require_once __DIR__.'/config.php';

// POST -> aluno se inscreve em evento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_auth();
    $payload = json_decode(file_get_contents('php://input'), true);
    $event_id = intval($payload['event_id'] ?? 0);
    if (!$event_id) json(['error'=>'missing_event'],400);

    // checar duplicata
    $stmt = $pdo->prepare("SELECT id FROM registrations WHERE user_id = :u AND event_id = :e");
    $stmt->execute([':u'=>$_SESSION['user']['id'], ':e'=>$event_id]);
    if ($stmt->fetch()) json(['error'=>'already_registered'],400);

    // checar capacidade
    $stmt = $pdo->prepare("SELECT capacity FROM events WHERE id = :e");
    $stmt->execute([':e'=>$event_id]);
    $ev = $stmt->fetch();

    $status = 'confirmed';
    if ($ev && $ev['capacity'] > 0) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as c FROM registrations WHERE event_id = :e AND status='confirmed'");
        $stmt->execute([':e'=>$event_id]);
        $count = $stmt->fetchColumn();
        if ($count >= $ev['capacity']) $status = 'waitlist';
    }

    // gerar código de validação para QR code
    $validation_code = bin2hex(random_bytes(16)); // 32 chars

    $stmt = $pdo->prepare("
        INSERT INTO registrations (user_id, event_id, status, validation_code)
        VALUES (:u, :e, :s, :code)
    ");
    $stmt->execute([
        ':u'=>$_SESSION['user']['id'],
        ':e'=>$event_id,
        ':s'=>$status,
        ':code'=>$validation_code
    ]);

    json([
        'ok'=>true,
        'status'=>$status,
        'validation_code'=>$validation_code
    ],201);
}


// GET -> listar inscrições (admin / student)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    require_auth();

    // estudante -> só as próprias
    if ($_SESSION['user']['role'] === 'student') {
        $stmt = $pdo->prepare("
            SELECT r.id, e.title, e.start_at, r.status, r.validation_code
            FROM registrations r
            JOIN events e ON e.id=r.event_id
            WHERE r.user_id = :u
            ORDER BY e.start_at
        ");
        $stmt->execute([':u'=>$_SESSION['user']['id']]);
        json($stmt->fetchAll());
    }

    // admin/teacher -> tudo
    require_role(['admin','teacher']);
    $stmt = $pdo->query("
        SELECT r.id, u.name as user_name, u.email, e.title,
               r.status, r.created_at, r.validation_code, r.checked_in_at
        FROM registrations r
        JOIN users u ON u.id=r.user_id
        JOIN events e ON e.id=r.event_id
        ORDER BY r.created_at DESC
    ");
    json($stmt->fetchAll());
}
