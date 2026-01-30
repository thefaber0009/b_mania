<?php
include("../includes/db.php");
include("../includes/admin_check.php");

// Validar pago si se pasó por GET
if (isset($_GET['aprobar']) && is_numeric($_GET['aprobar'])) {
    $usuario_id = $_GET['aprobar'];

    // Marcar como pagado los cartones pendientes de ese usuario por transferencia
    $stmt = $pdo->prepare("
        UPDATE cartones 
        SET pagado = 1, pendiente_de_pago = 0, fecha_pago = NOW()
        WHERE usuario_id = ? AND metodo_pago = 'transferencia' AND pagado = 0
    ");
    $stmt->execute([$usuario_id]);

    // Opcional: también podrías registrar en una tabla de pagos (ya lo estás haciendo)
    // Redirigir para evitar reenvío
    header("Location: pagos.php");
    exit;
}

// Mostrar todos los pagos registrados
$stmt = $pdo->query("
    SELECT p.*, u.nombre 
    FROM pagos p 
    JOIN usuarios u ON p.usuario_id = u.id 
    ORDER BY p.fecha DESC
");
$pagos = $stmt->fetchAll();
?>

<h3>💳 Pagos Realizados</h3>
<table class="table table-striped">
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Usuario</th>
            <th>Cartones</th>
            <th>Total</th>
            <th>Método</th>
            <th>Acción</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($pagos as $p): ?>
        <tr>
            <td><?= $p['fecha'] ?></td>
            <td><?= htmlspecialchars($p['nombre']) ?></td>
            <td><?= $p['cantidad_cartones'] ?></td>
            <td>$<?= number_format($p['total']) ?></td>
            <td><?= ucfirst($p['metodo']) ?></td>
            <td>
                <?php if ($p['metodo'] === 'transferencia'): ?>
                    <a href="?aprobar=<?= $p['usuario_id'] ?>" class="btn btn-success btn-sm">✅ Confirmar Pago</a>
                <?php else: ?>
                    <span class="text-muted">✔️ Automático</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
