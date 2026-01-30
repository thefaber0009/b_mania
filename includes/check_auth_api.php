<?php
/**
 * API para verificar autenticación mediante AJAX
 * Retorna JSON con el estado de la sesión
 * 
 * Este archivo es ADICIONAL a auth_check.php
 * auth_check.php = para verificaciones PHP normales
 * check_auth_api.php = para peticiones AJAX/JavaScript
 */

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configurar headers para JSON
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Verificar si el usuario está autenticado
// Usando la misma lógica que auth_check.php
$autenticado = isset($_SESSION['user_id']) && isset($_SESSION['user']) && $_SESSION['user_id'] > 0;

// Preparar respuesta en formato JSON
$response = [
    'autenticado' => $autenticado,
    'usuario_id' => $autenticado ? $_SESSION['user_id'] : null,
    'usuario_nombre' => $autenticado ? ($_SESSION['nombre'] ?? $_SESSION['user']['nombre'] ?? 'Usuario') : null,
    'rol' => $autenticado ? ($_SESSION['rol'] ?? $_SESSION['user']['role'] ?? 'usuario') : null
];

// Enviar respuesta JSON
echo json_encode($response);
exit;