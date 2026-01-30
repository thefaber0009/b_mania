<?php
include("../includes/db.php");
include("../includes/enviar_correo.php");
include("../includes/admin_check.php");

$id = $_GET['id'];
$partida = $pdo->prepare("SELECT * FROM partidas WHERE id = ?");
$partida->execute([$id]);
$p = $partida->fetch();

$usuarios = $pdo->query("SELECT * FROM usuarios")->fetchAll();

foreach ($usuarios as $u) {
    if ($u['notificacion_email']) {
        enviarCorreo($u['correo'], "🎲 ¡Nueva Partida de Bingo!", $p['mensaje']);
    }

    if ($u['notificacion_whatsapp'] && !empty($u['telefono'])) {
        // Esto es simbólico, puedes integrarlo con la API de Twilio o Chat-API luego
        file_put_contents("whatsapp_simulado.txt", "{$u['telefono']}: {$p['mensaje']}\n", FILE_APPEND);
    }
}

$pdo->prepare("UPDATE partidas SET enviada = 1 WHERE id = ?")->execute([$id]);

echo "<div class='alert alert-success'>Notificación enviada</div>";
