<?php
session_start();
include("../includes/db.php");
include("../includes/auth_check.php"); // asegura que el usuario haya iniciado sesión

$usuario_id = $_SESSION['usuario_id'];
$precio_por_carton = 2000;

// Obtener la cantidad de cartones pendientes por pagar
$stmt = $pdo->prepare("SELECT COUNT(*) FROM cartones WHERE usuario_id = ? AND pagado = 0");
$stmt->execute([$usuario_id]);
$cantidad = $stmt->fetchColumn();
$total = $cantidad * $precio_por_carton;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pagar Cartones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-5">
    <h2>💰 Confirmar Pago</h2>

    <?php if ($cantidad == 0): ?>
        <div class="alert alert-warning">No tienes cartones pendientes de pago.</div>
    <?php else: ?>
        <p><strong>Cantidad de cartones:</strong> <?= $cantidad ?></p>
        <p><strong>Total a pagar:</strong> $<?= number_format($total) ?></p>
        
        <!-- Aquí iría el botón de pago real, por ahora simulamos -->
        <a href="pago_procesar.php" class="btn btn-success">Pagar Ahora (Simulado)</a>
    <?php endif; ?>
</body>
</html>
