<?php
include("../includes/db.php");
include("../includes/admin_check.php");

$total_usuarios = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$total_cartones = $pdo->query("SELECT COUNT(*) FROM cartones")->fetchColumn();
$total_transferencias = $pdo->query("SELECT COUNT(*) FROM cartones WHERE metodo_pago = 'transferencia'")->fetchColumn();
$total_online = $pdo->query("SELECT COUNT(*) FROM cartones WHERE metodo_pago = 'online'")->fetchColumn();
?>

<h3>📊 Reportes del Sistema</h3>
<ul class="list-group">
    <li class="list-group-item">Usuarios registrados: <?= $total_usuarios ?></li>
    <li class="list-group-item">Cartones emitidos: <?= $total_cartones ?></li>
    <li class="list-group-item">Pagos por transferencia: <?= $total_transferencias ?></li>
    <li class="list-group-item">Pagos online: <?= $total_online ?></li>
</ul>
