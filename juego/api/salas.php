<?php
/**
 * API para gestionar salas de juego
 * 
 * Maneja las operaciones CRUD para las salas: crear, listar, actualizar, eliminar, etc.
 */

// Habilitar errores para depuración pero sin mostrarlos en la salida
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Función para manejar errores y asegurar respuesta JSON
function manejarError($errno, $errstr, $errfile, $errline) {
    error_log("PHP Error: [$errno] $errstr in $errfile on line $errline");
    
    // Asegurarse de limpiar cualquier salida anterior
    if (ob_get_length()) ob_clean();
    
    // Enviar respuesta de error en formato JSON
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor',
        'debug' => "[$errno] $errstr in $errfile on line $errline"
    ]);
    exit;
}

// Registrar el manejador de errores
set_error_handler("manejarError");

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bingo');

// Configurar headers para permitir peticiones AJAX
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Si es una solicitud OPTIONS (preflight), terminar aquí
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Iniciar buffer de salida para controlar respuestas
ob_start();

// Registrar datos recibidos para debug
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    error_log("Datos recibidos: " . $input);
}

// Conectar a la base de datos
function conectarDB() {
    try {
        $conexion = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        return $conexion;
    } catch (PDOException $e) {
        error_log("Error de conexión: " . $e->getMessage());
        responder(false, 'Error de conexión: ' . $e->getMessage());
        exit;
    }
}

// Función para enviar respuesta JSON
function responder($exito, $mensaje = '', $datos = []) {
    // Limpiar cualquier salida anterior
    if (ob_get_length()) ob_clean();
    
    // Asegurar que los headers no se han enviado ya
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    
    echo json_encode([
        'success' => $exito,
        'message' => $mensaje,
        ...$datos
    ]);
    exit;
}

// Obtener acción solicitada
$accion = isset($_GET['action']) ? $_GET['action'] : '';
error_log("Acción solicitada: " . $accion);

// Router de acciones
switch ($accion) {
    case 'listar':
        listarSalas();
        break;
    case 'crear':
        crearSala();
        break;
    case 'obtener':
        obtenerSala();
        break;
    case 'cambiarEstado':
        cambiarEstadoSala();
        break;
    case 'eliminar':
        eliminarSala();
        break;
    default:
        responder(false, 'Acción no reconocida: ' . $accion);
}

/**
 * Lista todas las salas disponibles
 */
function listarSalas() {
    try {
        $db = conectarDB();
        
        // Verificar si la tabla existe y crearla si no
        crearTablasSiNoExisten($db);
        
        $stmt = $db->query('SELECT * FROM salas ORDER BY id DESC');
        $salas = [];
        
        while ($sala = $stmt->fetch(PDO::FETCH_ASSOC)) {
            // Decodificar el JSON de los modos de juego
            $sala['modos'] = json_decode($sala['modos'], true);
            $salas[] = $sala;
        }
        
        responder(true, 'Salas obtenidas con éxito', ['salas' => $salas]);
    } catch (PDOException $e) {
        error_log("Error al listar salas: " . $e->getMessage());
        responder(false, 'Error al obtener salas: ' . $e->getMessage());
    }
}

/**
 * Crea una nueva sala
 */
function crearSala() {
    // Verificar método de solicitud
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responder(false, 'Método no permitido: ' . $_SERVER['REQUEST_METHOD']);
        return;
    }
    
    try {
        // Obtener datos del cuerpo de la solicitud
        $input = file_get_contents('php://input');
        error_log("Input raw: " . $input);
        
        $datos = json_decode($input, true);
        
        if (!$datos) {
            error_log("Error decodificando JSON: " . json_last_error_msg());
            responder(false, 'Datos no válidos: ' . json_last_error_msg());
            return;
        }
        
        error_log("Datos decodificados: " . print_r($datos, true));
        
        // Validar datos requeridos
        if (!isset($datos['nombre']) || !isset($datos['tipo'])) {
            responder(false, 'Faltan datos requeridos');
            return;
        }
        
        // Establecer valores predeterminados si no están presentes
        $nombre = $datos['nombre'];
        $tipo = $datos['tipo'];
        $modos = isset($datos['modos']) ? $datos['modos'] : [];
        $premio = isset($datos['premio']) ? $datos['premio'] : '100000';
        $estado = isset($datos['estado']) ? $datos['estado'] : 'inactiva';
        $jugadores = isset($datos['jugadores']) ? $datos['jugadores'] : 0;
        
        // Convertir modos a JSON para almacenamiento
        $modosJSON = json_encode($modos);
        
        $db = conectarDB();
        
        // Verificar si la tabla existe y crearla si no
        crearTablasSiNoExisten($db);
        
        $sql = 'INSERT INTO salas (nombre, tipo, modos, premio, estado, jugadores, fecha_creacion) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())';
                
        error_log("SQL a ejecutar: " . $sql);
        error_log("Parámetros: nombre=$nombre, tipo=$tipo, modosJSON=$modosJSON, premio=$premio, estado=$estado, jugadores=$jugadores");
        
        $stmt = $db->prepare($sql);
        $result = $stmt->execute([$nombre, $tipo, $modosJSON, $premio, $estado, $jugadores]);
        
        if (!$result) {
            error_log("Error en la ejecución del SQL: " . print_r($stmt->errorInfo(), true));
            responder(false, 'Error al insertar: ' . implode(', ', $stmt->errorInfo()));
            return;
        }
        
        $id = $db->lastInsertId();
        error_log("Sala creada con ID: " . $id);
        
        responder(true, 'Sala creada con éxito', ['id' => $id]);
    } catch (PDOException $e) {
        error_log("Error PDO al crear sala: " . $e->getMessage());
        responder(false, 'Error al crear sala (DB): ' . $e->getMessage());
    } catch (Exception $e) {
        error_log("Error general al crear sala: " . $e->getMessage());
        responder(false, 'Error al crear sala: ' . $e->getMessage());
    }
}

/**
 * Obtiene una sala específica por ID
 */
function obtenerSala() {
    if (!isset($_GET['id'])) {
        responder(false, 'ID de sala no especificado');
        return;
    }
    
    $id = $_GET['id'];
    
    try {
        $db = conectarDB();
        
        // Verificar si la tabla existe y crearla si no
        crearTablasSiNoExisten($db);
        
        $stmt = $db->prepare('SELECT * FROM salas WHERE id = ?');
        $stmt->execute([$id]);
        
        $sala = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$sala) {
            responder(false, 'Sala no encontrada');
            return;
        }
        
        // Decodificar el JSON de los modos de juego
        $sala['modos'] = json_decode($sala['modos'], true);
        
        responder(true, 'Sala obtenida con éxito', ['sala' => $sala]);
    } catch (PDOException $e) {
        error_log("Error al obtener sala: " . $e->getMessage());
        responder(false, 'Error al obtener sala: ' . $e->getMessage());
    }
}

/**
 * Cambia el estado de una sala
 */
function cambiarEstadoSala() {
    // Verificar método de solicitud
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responder(false, 'Método no permitido');
        return;
    }
    
    try {
        // Obtener datos del cuerpo de la solicitud
        $datos = json_decode(file_get_contents('php://input'), true);
        
        if (!$datos || !isset($datos['id']) || !isset($datos['estado'])) {
            responder(false, 'Datos no válidos o incompletos');
            return;
        }
        
        $id = $datos['id'];
        $estado = $datos['estado'];
        
        // Validar estado
        $estadosValidos = ['activa', 'inactiva', 'proceso'];
        if (!in_array($estado, $estadosValidos)) {
            responder(false, 'Estado no válido');
            return;
        }
        
        $db = conectarDB();
        
        // Verificar si la tabla existe y crearla si no
        crearTablasSiNoExisten($db);
        
        $stmt = $db->prepare('UPDATE salas SET estado = ? WHERE id = ?');
        $stmt->execute([$estado, $id]);
        
        responder(true, 'Estado de sala actualizado con éxito');
    } catch (PDOException $e) {
        error_log("Error al cambiar estado: " . $e->getMessage());
        responder(false, 'Error al actualizar estado: ' . $e->getMessage());
    }
}

/**
 * Elimina una sala específica
 */
function eliminarSala() {
    // Verificar método de solicitud
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responder(false, 'Método no permitido');
        return;
    }
    
    try {
        // Obtener datos del cuerpo de la solicitud
        $datos = json_decode(file_get_contents('php://input'), true);
        
        if (!$datos || !isset($datos['id'])) {
            responder(false, 'ID de sala no especificado');
            return;
        }
        
        $id = $datos['id'];
        
        $db = conectarDB();
        
        // Verificar si la tabla existe y crearla si no
        crearTablasSiNoExisten($db);
        
        $stmt = $db->prepare('DELETE FROM salas WHERE id = ?');
        $stmt->execute([$id]);
        
        responder(true, 'Sala eliminada con éxito');
    } catch (PDOException $e) {
        error_log("Error al eliminar sala: " . $e->getMessage());
        responder(false, 'Error al eliminar sala: ' . $e->getMessage());
    }
}

/**
 * Crea las tablas necesarias si no existen
 */
function crearTablasSiNoExisten($db) {
    try {
        $result = $db->query("SHOW TABLES LIKE 'salas'");
        if ($result->rowCount() == 0) {
            // La tabla no existe, crearla
            error_log("La tabla salas no existe, creándola");
            $createTable = "CREATE TABLE IF NOT EXISTS `salas` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `nombre` varchar(100) NOT NULL,
                `tipo` varchar(50) NOT NULL,
                `modos` text NOT NULL,
                `premio` decimal(15,2) NOT NULL DEFAULT 0.00,
                `estado` varchar(20) NOT NULL DEFAULT 'inactiva',
                `jugadores` int(11) NOT NULL DEFAULT 0,
                `fecha_creacion` datetime NOT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            
            $db->exec($createTable);
            error_log("Tabla salas creada con éxito");
        }
    } catch (PDOException $e) {
        error_log("Error al verificar/crear tablas: " . $e->getMessage());
        // No terminar la ejecución, dejar que el error ocurra en la función que llamó
    }
}

// Manejar cualquier excepción no capturada
try {
    // La lógica principal ya está implementada en las funciones anteriores
} catch (Exception $e) {
    error_log("Excepción no capturada: " . $e->getMessage());
    responder(false, 'Error inesperado: ' . $e->getMessage());
}
?>