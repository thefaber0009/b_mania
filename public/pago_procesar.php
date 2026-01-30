<?php
session_start();
include("../includes/db.php");
include("../includes/auth_check.php");

$usuario_id = $_SESSION['usuario_id'];
$ahora = date("Y-m-d H:i:s");

// Marcar los cartones como pagados
$stmt = $pdo->prepare("UPDATE cartones SET pagado = 1, metodo_pago = 'online', fecha_pago = ? WHERE usuario_id = ? AND pagado = 0");
$stmt->execute([$ahora, $usuario_id]);

// Guardar en tabla pagos
$cartones_pagados = $stmt->rowCount();
$total_pagado = $cartones_pagados * 2000;

$pdo->prepare("INSERT INTO pagos (usuario_id, cantidad_cartones, total, metodo, fecha) VALUES (?, ?, ?, 'online', ?)")
    ->execute([$usuario_id, $cartones_pagados, $total_pagado, $ahora]);

echo "<script>alert('Pago realizado exitosamente. Se asignaron tus cartones.'); window.location.href='panel.php';</script>";
