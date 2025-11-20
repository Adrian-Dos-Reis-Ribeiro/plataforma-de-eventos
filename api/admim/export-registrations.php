<?php
require_once __DIR__.'/config.php';
require_role(['admin','teacher']);

$event_id = intval($_GET['event_id'] ?? 0);
$sql = "SELECT u.name, u.email, u.id as user_id, r.status, r.created_at, r.validation_code FROM registrations r JOIN users u ON u.id=r.user_id";
$params = [];
if ($event_id) { $sql .= " WHERE r.event_id = :eid"; $params[':eid'] = $event_id; }
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=inscritos_evento_' . ($event_id?:'all') . '.csv');

$out = fopen('php://output','w');
fputcsv($out, ['Nome','Email','UserID','Status','InscritoEm','ValidationCode']);
foreach($rows as $r) {
  fputcsv($out, [$r['name'],$r['email'],$r['user_id'],$r['status'],$r['created_at'],$r['validation_code']]);
}
fclose($out);
exit;
