<?php
// Archivo: registrar_ganador.php
// Crear este archivo o modificar el existente para manejar múltiples ganadores

session_start();
include("../includes/db.php");
include("../includes/auth_check.php");

// Verificar si estamos recibiendo datos en formato JSON
$contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';

if ($contentType === "application/json") {
    // Recibir datos JSON
    $content = trim(file_get_contents("php://input"));
    $decoded = json_decode($content, true);
    
    // Si se recibió un array de cartones
    if (isset($decoded['cartones']) && is_array($decoded['cartones'])) {
        $cartones = $decoded['cartones'];
        $modo = $decoded['modo'] ?? '';
    } else {
        // Compatibilidad con versión anterior
        $cartones = [$decoded['carton'] ?? $_POST['carton'] ?? 0];
        $modo = $decoded['modo'] ?? $_POST['modo'] ?? '';
    }
} else {
    // Compatibilidad con versión anterior para peticiones form-data
    $cartones = [$_POST['carton'] ?? 0];
    $modo = $_POST['modo'] ?? '';
}

$user_id = $_SESSION['user_id'];
$fecha = date('Y-m-d H:i:s');
$response = ['status' => 'error', 'mensaje' => 'No se pudo registrar el ganador'];

try {
    // Comenzar una transacción
    $pdo->beginTransaction();
    
    foreach ($cartones as $carton_id) {
        // Validar que el cartón exista y sea válido
        if (!is_numeric($carton_id) || $carton_id <= 0 || $carton_id > 100) {
            continue;
        }
        
        // Registrar cada ganador en la base de datos
        $stmt = $pdo->prepare("INSERT INTO ganadores (carton_id, usuario_id, fecha, modo) VALUES (?, ?, ?, ?)");
        $stmt->execute([$carton_id, $user_id, $fecha, $modo]);
    }
    
    // Guardar el identificador del cartón ganador en sesión
    if (count($cartones) === 1) {
        $_SESSION['carton_ganador'] = $cartones[0];
    } else {
        $_SESSION['cartones_ganadores'] = $cartones;
    }
    
    // Confirmar la transacción
    $pdo->commit();
    
    $response = [
        'status' => 'ok', 
        'mensaje' => 'Ganador(es) registrado(s) correctamente',
        'cartones' => $cartones
    ];
} catch (Exception $e) {
    // Revertir los cambios si algo falla
    $pdo->rollBack();
    $response = ['status' => 'error', 'mensaje' => 'Error al registrar ganador: ' . $e->getMessage()];
}

header('Content-Type: application/json');
echo json_encode($response);

// ======================================================================

// Archivo: seleccionar_ganador.php
// Crear este archivo o modificar el existente para manejar múltiples ganadores

session_start();
include("../includes/db.php");
include("../includes/auth_check.php");

// Verificar si estamos recibiendo datos en formato JSON
$contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';

if ($contentType === "application/json") {
    // Recibir datos JSON
    $content = trim(file_get_contents("php://input"));
    $decoded = json_decode($content, true);
    
    // Si se recibió un array de cartones
    if (isset($decoded['cartones']) && is_array($decoded['cartones'])) {
        $cartones = $decoded['cartones'];
    } else {
        // Compatibilidad con versión anterior
        $cartones = [$decoded['carton_id'] ?? 0];
    }
} else {
    // Compatibilidad con versión anterior
    $cartones = [$_POST['carton_id'] ?? 0];
}

// Validar que al menos hay un cartón válido
$cartonesValidos = array_filter($cartones, function($id) {
    return is_numeric($id) && $id > 0 && $id <= 100;
});

if (empty($cartonesValidos)) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'mensaje' => 'ID de cartón inválido']);
    exit;
}

// Guardar el cartón ganador en sesión
if (count($cartonesValidos) === 1) {
    $_SESSION['carton_ganador'] = $cartonesValidos[0];
} else {
    $_SESSION['cartones_ganadores'] = $cartonesValidos;
}

// También guardar en sessionStorage para persistencia entre recargas
header('Content-Type: application/json');
echo json_encode([
    'status' => 'ok', 
    'mensaje' => 'Ganador(es) seleccionado(s) correctamente',
    'cartones' => $cartonesValidos
]);

// ======================================================================

// Archivo: continuar_juego.php
// Actualizar para limpiar datos de múltiples ganadores

session_start();

// Limpiar datos de ganadores
if (isset($_SESSION['carton_ganador'])) {
    unset($_SESSION['carton_ganador']);
}

if (isset($_SESSION['cartones_ganadores'])) {
    unset($_SESSION['cartones_ganadores']);
}

header('Content-Type: application/json');
echo json_encode(['status' => 'ok']);