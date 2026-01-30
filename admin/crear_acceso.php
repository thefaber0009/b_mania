<?php
include("../includes/db.php");
include("../includes/admin_check.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $correo = $_POST['correo'];
    $clave = password_hash("123456", PASSWORD_DEFAULT);
    $rol = "jugador";

    $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, correo, clave, rol) VALUES (?, ?, ?, ?)");
    $stmt->execute([$nombre, $correo, $clave, $rol]);
    echo "<p class='alert alert-success'>Acceso creado con clave: 123456</p>";
}
?>

<form method="POST" class="mt-4">
    <input name="nombre" class="form-control mb-2" placeholder="Nombre completo" required>
    <input name="correo" type="email" class="form-control mb-2" placeholder="Correo (o ficticio)" required>
    <button class="btn btn-primary">Crear acceso</button>
</form>
