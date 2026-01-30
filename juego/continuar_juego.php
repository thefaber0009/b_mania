<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Eliminar la información del cartón ganador si existe
if (isset($_SESSION['carton_ganador'])) {
    unset($_SESSION['carton_ganador']);
}

// Otras limpiezas necesarias para continuar el juego
// No reiniciamos los números sorteados, solo permitimos continuar

// Devolver respuesta
header('Content-Type: application/json');
echo json_encode([
    'status' => 'ok',
    'message' => 'Juego continuado exitosamente'
]);
?>