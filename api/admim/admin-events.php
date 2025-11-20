<?php
require 'config.php';
require_role(['admin']);

// Buscar eventos
$stmt = $pdo->query("SELECT id, title, start_at, location, capacity FROM events ORDER BY start_at DESC");
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Eventos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1>Gerenciar Eventos</h1>

<a href="admin-dashboard.php" class="btn">⬅ Voltar</a>
<a href="admin-create-event.php" class="btn">+ Criar Novo Evento</a>

<table border="1" width="100%" style="margin-top:20px;">
    <tr>
        <th>ID</th>
        <th>Título</th>
        <th>Data</th>
        <th>Local</th>
        <th>Vagas</th>
        <th>Ações</th>
    </tr>

    <?php foreach ($events as $e): ?>
        <tr>
            <td><?= $e['id'] ?></td>
            <td><?= htmlspecialchars($e['title']) ?></td>
            <td><?= date('d/m/Y H:i', strtotime($e['start_at'])) ?></td>
            <td><?= htmlspecialchars($e['location']) ?></td>
            <td><?= $e['capacity'] ?></td>
            <td>
                <a href="admin-edit-event.php?id=<?= $e['id'] ?>" class="btn-small">Editar</a>
                <a href="admin-delete-event.php?id=<?= $e['id'] ?>" class="btn-danger-small" onclick="return confirm('Excluir esse evento?');">Excluir</a>
                <a href="admin-registrations.php?event_id=<?= $e['id'] ?>" class="btn-small">Inscritos</a>
            </td>
        </tr>
    <?php endforeach; ?>

</table>

</body>
</html>
