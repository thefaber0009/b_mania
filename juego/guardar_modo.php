<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar que se recibió el modo
if (isset($_POST['modo'])) {
    $modo = $_POST['modo'];
    
    // Guardar en la sesión
    $_SESSION['modo_seleccionado'] = $modo;
    
    // Guardar en el archivo para persistencia
    file_put_contents("modo_juego.json", json_encode(['modo' => $modo]));
    
    // Responder con éxito
    echo json_encode([
        'status' => 'ok',
        'mensaje' => 'Modo guardado correctamente'
    ]);
} else {
    // Si no se recibió el modo, enviar error
    echo json_encode([
        'status' => 'error',
        'mensaje' => 'No se recibió el modo'
    ]);
}