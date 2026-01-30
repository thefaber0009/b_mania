<?php
/**
 * API para verificar autenticación mediante AJAX
 * Retorna JSON con el estado de la sesión
 */

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configurar headers para JSON
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Verificar si el usuario está autenticado
$autenticado = isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;

// Preparar respuesta
$response = [
    'autenticado' => $autenticado,
    'usuario_id' => $autenticado ? $_SESSION['user_id'] : null,
    'usuario_nombre' => $autenticado ? ($_SESSION['nombre'] ?? 'Usuario') : null,
    'rol' => $autenticado ? ($_SESSION['rol'] ?? 'usuario') : null
];

// Enviar respuesta
echo json_encode($response);
exit;