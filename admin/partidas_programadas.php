<?php
include("../includes/db.php");
include("../includes/admin_check.php");

$partidas = $pdo->query("SELECT * FROM partidas ORDER BY fecha_hora DESC")->fetchAll();
?>

<h3>📋 Partidas Programadas</h3>
<table class="table">
    <thead><tr><th>Fecha</th><th>Mensaje</th><th>Notificada</th></tr></thead>
    <tbody>
        <?php foreach ($partidas as $p): ?>
            <tr>
                <td><?= $p['fecha_hora'] ?></td>
                <td><?= $p['mensaje'] ?></td>
                <td><?= $p['enviada'] ? '✅ Sí' : '❌ No' ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
