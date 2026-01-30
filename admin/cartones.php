<?php
include("../includes/db.php");
include("../includes/admin_check.php");

$stmt = $pdo->query("SELECT c.id, u.nombre, c.numeros, c.metodo_pago
    FROM cartones c JOIN usuarios u ON c.usuario_id = u.id");
$cartones = $stmt->fetchAll();
?>

<h3>Cartones asignados</h3>
<table class="table table-striped">
    <thead><tr><th>ID</th><th>Usuario</th><th>Método</th><th>Números</th></tr></thead>
    <tbody>
        <?php foreach ($cartones as $c): ?>
        <tr>
            <td><?= $c['id'] ?></td>
            <td><?= $c['nombre'] ?></td>
            <td><?= $c['metodo_pago'] ?></td>
            <td><?= implode(", ", json_decode($c['numeros'])) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
