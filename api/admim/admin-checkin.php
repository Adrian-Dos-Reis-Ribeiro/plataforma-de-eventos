<?php
require_once __DIR__.'/config.php';
require_role(['admin','teacher']);
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Check-in por QR</title></head>
<body>
<h1>Check-in (ler/colar código)</h1>
<form id="f" method="GET" action="admin-checkin.php">
  <label>Validation code <input name="code" required></label>
  <button>Validar</button>
</form>
<?php
if (!empty($_GET['code'])) {
  $code = $_GET['code'];
  $stmt = $pdo->prepare("SELECT r.id, r.checked_in_at, u.name, e.title FROM registrations r JOIN users u ON u.id=r.user_id JOIN events e ON e.id=r.event_id WHERE r.validation_code = :c");
  $stmt->execute([':c'=>$code]);
  $row = $stmt->fetch();
  if (!$row) { echo "<p>Código inválido</p>"; exit; }
  if ($row['checked_in_at']) {
    echo "<p>Já check-in em: {$row['checked_in_at']} — participante: ".htmlspecialchars($row['name'])."</p>";
  } else {
    $stmt = $pdo->prepare("UPDATE registrations SET checked_in_at = NOW() WHERE id = :id");
    $stmt->execute([':id'=>$row['id']]);
    echo "<p>Check-in confirmado para ".htmlspecialchars($row['name'])." — evento: ".htmlspecialchars($row['title'])."</p>";
  }
}
?>
</body>
</html>
