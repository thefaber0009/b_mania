<?php
include("../includes/db.php");
include("../includes/admin_check.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $mensaje = $_POST['mensaje'];

    $fecha_hora = "$fecha $hora";
    $stmt = $pdo->prepare("INSERT INTO partidas (fecha_hora, mensaje) VALUES (?, ?)");
    $stmt->execute([$fecha_hora, $mensaje]);

    echo "<div class='alert alert-success'>Partida programada para $fecha_hora</div>";
}
?>

<h3>📅 Programar Nueva Partida</h3>
<form method="POST">
    <label>Fecha:</label>
    <input type="date" name="fecha" class="form-control" required>
    <label>Hora:</label>
    <input type="time" name="hora" class="form-control" required>
    <label>Mensaje:</label>
    <textarea name="mensaje" class="form-control" rows="3" required>¡Nueva partida disponible!</textarea>
    <button class="btn btn-success mt-2">Programar</button>
</form>
