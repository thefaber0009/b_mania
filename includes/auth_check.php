<?php
// includes/auth_check.php - Verificación de autenticación
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function verificarAutenticacion() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user'])) {
        return false;
    }
    return true;
}

function redirigirSiNoAutenticado($ruta_login = '../auth/login.php') {
    if (!verificarAutenticacion()) {
        // Guardar la URL actual para redirección después del login
        $_SESSION['redirect_after_auth'] = $_SERVER['REQUEST_URI'];
        header("Location: $ruta_login");
        exit();
    }
}

function obtenerUsuarioActual() {
    if (verificarAutenticacion()) {
        return $_SESSION['user'];
    }
    return null;
}

// Verificar si es una petición AJAX/API para verificar autenticación
if (isset($_GET['check']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
    echo json_encode(['autenticado' => verificarAutenticacion()]);
    exit();
}
?>