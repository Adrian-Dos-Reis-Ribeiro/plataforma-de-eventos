<?php
require 'config.php';
require_role(['admin']);

$events = $pdo->query("SELECT COUNT(*) AS total FROM events")->fetch()['total'];
$registrations = $pdo->query("SELECT COUNT(*) AS total FROM registrations")->fetch()['total'];
$certs = $pdo->query("SELECT COUNT(*) AS total FROM certificates")->fetch()['total'];

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Painel Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1>Painel Administrativo</h1>
<p>Bem-vindo, <?= htmlspecialchars($_SESSION['user']['name']) ?>!</p>

<div class="stats">
    <div class="card">Eventos: <?= $events ?></div>
    <div class="card">Inscrições: <?= $registrations ?></div>
    <div class="card">Certificados: <?= $certs ?></div>
</div>

<a href="admin-events.php" class="btn">Gerenciar Eventos</a>
<a href="admin-create-event.php" class="btn">Criar Novo Evento</a>
<a href="logout.php" class="btn-danger">Sair</a>

</body>
</html>
