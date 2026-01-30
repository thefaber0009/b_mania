<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$file = "numeros_sorteados.json";
$modoFile = "modo_juego.json";

// 1. Obtener y guardar el modo si se envía por POST
if (isset($_POST['modo'])) {
    $modo = $_POST['modo'];
    $_SESSION['modo_seleccionado'] = $modo;
    file_put_contents($modoFile, json_encode(['modo' => $modo]));
} else {
    // 2. Si no se envía por POST, cargar desde sesión o archivo
    $modo = $_SESSION['modo_seleccionado']
        ?? (file_exists($modoFile) ? json_decode(file_get_contents($modoFile), true)['modo'] : 'marco');
    $_SESSION['modo_seleccionado'] = $modo; // asegurar consistencia
}

// 3. Cargar los números sorteados actuales
$numeros_actuales = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
if (!is_array($numeros_actuales)) {
    $numeros_actuales = [];
}

// Obtener todos los números posibles y los restantes
$todos = range(1, 75);
$restantes = array_diff($todos, $numeros_actuales);

// 4. Sortear nuevo número si quedan
if (count($restantes) > 0) {
    $nuevo = $restantes[array_rand($restantes)];
    $numeros_actuales[] = $nuevo;
    file_put_contents($file, json_encode($numeros_actuales));

    // Obtener el patrón según el modo para incluirlo en la respuesta
    $patron = getPatronPorModo($modo);

    if (
        isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    ) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'ok',
            'numeroSorteado' => $nuevo,
            'numeros_sorteados' => $numeros_actuales,
            'modo_actual' => $modo,
            'patron' => $patron
        ]);
        exit;
    }
} else {
    // 5. Si no hay más números, enviar mensaje de finalización
    if (
        isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    ) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'fin',
            'mensaje' => '¡Ya se sortearon todos los números!'
        ]);
        exit;
    }
}

// 6. Redirigir en caso de no ser llamada por AJAX
header("Location: jugar.php");
exit;

/**
 * Devuelve los índices que forman parte del patrón según el modo de juego
 */
function getPatronPorModo($modo) {
    $patrones = [
        'esquinas' => [0, 4, 20, 24],
        'lleno' => array_diff(range(0, 24), [12]),
        'marco' => [0, 1, 2, 3, 4, 5, 9, 10, 14, 15, 19, 20, 21, 22, 23, 24],
        'h' => [0, 4, 5, 9, 10, 11, 12, 13, 14, 15, 19, 20, 24],
        'l' => [0, 5, 10, 15, 20, 21, 22, 23, 24],
        't' => [0, 1, 2, 3, 4, 7, 12, 17, 22],
        'x' => [0, 4, 6, 8, 12, 16, 18, 20, 24],
        'linea1' => [0, 1, 2, 3, 4],
        'linea2' => [5, 6, 7, 8, 9],
        'numero7' => [0, 1, 2, 3, 4, 8, 12, 16, 20],
        'flecha' => [0, 5, 10, 11, 12, 13, 14, 18, 22]
    ];
    
    return isset($patrones[$modo]) ? $patrones[$modo] : [];
}