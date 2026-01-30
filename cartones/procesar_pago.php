<?php
session_start();
include("../includes/db_connection.php"); // Asegúrate de tener tu conexión aquí

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Validar que haya cartones seleccionados
if (isset($_POST['cartones']) && is_array($_POST['cartones'])) {
    $usuario_id = $_SESSION['usuario_id'];
    $metodo = $_POST['metodo'];

    $stmt = $conn->prepare("INSERT INTO cartones (usuario_id, numero_carton, numeros, metodo_pago) VALUES (?, ?, ?, ?)");

    foreach ($_POST['cartones'] as $numero_carton) {
        $numero_carton = (int) $numero_carton;

        if (isset($_SESSION['cartones'][$numero_carton])) {
            $numeros = $_SESSION['cartones'][$numero_carton];
            $numeros_json = json_encode($numeros);
        } else {
            $numeros_json = json_encode([]);
        }

        $stmt->bind_param("iiss", $usuario_id, $numero_carton, $numeros_json, $metodo);
        $stmt->execute();
    }

    $stmt->close();
    $conn->close();

    header("Location: ../usuario/panel_usuario.php");
    exit;
} else {
    echo "No seleccionaste ningún cartón.";
}
