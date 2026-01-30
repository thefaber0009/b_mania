<?php
// sala_api.php - VERSIÓN CORREGIDA
error_reporting(E_ALL);
ini_set('display_errors', 0); // No mostrar errores en output para no romper JSON

// Buffer de salida para capturar cualquier output no deseado
ob_start();

try {
    // Incluir archivo de funciones de sala
    if (!file_exists('sala_db.php')) {
        throw new Exception('Archivo sala_db.php no encontrado');
    }
    
    require_once 'sala_db.php';
    
    // Limpiar cualquier output que haya generado el include
    ob_clean();
    
    // Configurar headers para JSON
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    
    // Manejar solicitudes OPTIONS para CORS
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        exit(0);
    }
    
    // Variable para la respuesta
    $response = null;
    
    // Manejar solicitudes GET
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        
        // Verificar si es una petición de test
        if (isset($_GET['test'])) {
            $response = [
                'success' => true,
                'message' => 'API funcionando correctamente',
                'timestamp' => date('Y-m-d H:i:s')
            ];
        }
        // Obtener sala por ID
        elseif (isset($_GET['id']) && is_numeric($_GET['id'])) {
            $salaId = intval($_GET['id']);
            
            if ($salaId > 0) {
                try {
                    $sala = obtenerSalaPorId($salaId);
                    
                    if ($sala) {
                        // Procesar campos JSON
                        $sala = procesarCamposJsonSala($sala);
                        
                        $response = [
                            'success' => true,
                            'data' => $sala
                        ];
                    } else {
                        http_response_code(404);
                        $response = [
                            'success' => false,
                            'message' => 'Sala no encontrada con ID: ' . $salaId
                        ];
                    }
                } catch (Exception $e) {
                    http_response_code(500);
                    $response = [
                        'success' => false,
                        'message' => 'Error obteniendo sala: ' . $e->getMessage()
                    ];
                }
            } else {
                http_response_code(400);
                $response = [
                    'success' => false,
                    'message' => 'ID de sala no válido'
                ];
            }
        }
        // Obtener todas las salas
        else {
            try {
                $salas = obtenerSalas();
                
                if (!is_array($salas)) {
                    $salas = [];
                }
                
                // Procesar campos JSON para cada sala
                $salas = array_map('procesarCamposJsonSala', $salas);
                
                $response = [
                    'success' => true,
                    'salas' => $salas,
                    'total' => count($salas)
                ];
            } catch (Exception $e) {
                http_response_code(500);
                $response = [
                    'success' => false,
                    'message' => 'Error obteniendo salas: ' . $e->getMessage()
                ];
            }
        }
    }
    // Manejar solicitudes POST
    elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        
        $input = file_get_contents('php://input');
        $requestData = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            http_response_code(400);
            $response = [
                'success' => false,
                'message' => 'JSON inválido en la solicitud: ' . json_last_error_msg()
            ];
        } else {
            $accion = isset($requestData['accion']) ? $requestData['accion'] : '';
            
            switch ($accion) {
                case 'obtener':
                    try {
                        $salas = obtenerSalas();
                        if (!is_array($salas)) {
                            $salas = [];
                        }
                        $salas = array_map('procesarCamposJsonSala', $salas);
                        
                        $response = [
                            'success' => true,
                            'salas' => $salas
                        ];
                    } catch (Exception $e) {
                        $response = [
                            'success' => false,
                            'message' => 'Error: ' . $e->getMessage()
                        ];
                    }
                    break;
                    
                case 'guardar':
                    try {
                        unset($requestData['accion']);
                        $salaId = guardarSala($requestData);
                        
                        $response = [
                            'success' => $salaId ? true : false,
                            'message' => $salaId ? 'Sala guardada con éxito' : 'Error al guardar la sala',
                            'salaId' => $salaId
                        ];
                    } catch (Exception $e) {
                        $response = [
                            'success' => false,
                            'message' => 'Error: ' . $e->getMessage()
                        ];
                    }
                    break;
                    
                default:
                    http_response_code(400);
                    $response = [
                        'success' => false,
                        'message' => 'Acción no válida: ' . $accion
                    ];
                    break;
            }
        }
    }
    // Método no permitido
    else {
        http_response_code(405);
        $response = [
            'success' => false,
            'message' => 'Método no permitido: ' . $_SERVER['REQUEST_METHOD']
        ];
    }
    
    // Enviar respuesta JSON
    if ($response !== null) {
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error interno: respuesta vacía'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
    
} catch (Exception $e) {
    // Limpiar cualquier output anterior
    ob_clean();
    
    // Asegurar que los headers JSON estén configurados
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
    }
    
    echo json_encode([
        'success' => false,
        'message' => 'Error fatal: ' . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

// Finalizar buffer de salida
ob_end_flush();

/**
 * Función auxiliar para procesar campos JSON de la sala
 */
function procesarCamposJsonSala($sala) {
    if (!is_array($sala)) {
        return $sala;
    }
    
    // Procesar modos
    if (isset($sala['modos'])) {
        if (is_string($sala['modos'])) {
            $decoded = json_decode($sala['modos'], true);
            $sala['modos'] = is_array($decoded) ? $decoded : [];
        } elseif (!is_array($sala['modos'])) {
            $sala['modos'] = [];
        }
    } else {
        $sala['modos'] = [];
    }
    
    // Procesar combos
    if (isset($sala['combos'])) {
        if (is_string($sala['combos'])) {
            $decoded = json_decode($sala['combos'], true);
            $sala['combos'] = is_array($decoded) ? $decoded : [];
        } elseif (!is_array($sala['combos'])) {
            $sala['combos'] = [];
        }
    } else {
        $sala['combos'] = [];
    }
    
    // Procesar capacidadJugadores
    if (isset($sala['capacidadJugadores'])) {
        if (is_string($sala['capacidadJugadores'])) {
            $decoded = json_decode($sala['capacidadJugadores'], true);
            $sala['capacidadJugadores'] = is_array($decoded) ? $decoded : ['limitada' => false];
        } elseif (!is_array($sala['capacidadJugadores'])) {
            $sala['capacidadJugadores'] = ['limitada' => false];
        }
    } else {
        $sala['capacidadJugadores'] = ['limitada' => false];
    }
    
    // Procesar recurrencia
    if (isset($sala['recurrencia'])) {
        if (is_string($sala['recurrencia'])) {
            $decoded = json_decode($sala['recurrencia'], true);
            $sala['recurrencia'] = is_array($decoded) ? $decoded : ['activa' => false];
        } elseif (!is_array($sala['recurrencia'])) {
            $sala['recurrencia'] = ['activa' => false];
        }
    } else {
        $sala['recurrencia'] = ['activa' => false];
    }
    
    // Asegurar tipos correctos para campos numéricos
    if (isset($sala['cantidadCartones'])) {
        $sala['cantidadCartones'] = intval($sala['cantidadCartones']);
    }
    if (isset($sala['valorPremio'])) {
        $sala['valorPremio'] = floatval($sala['valorPremio']);
    }
    if (isset($sala['jugadoresActivos'])) {
        $sala['jugadoresActivos'] = intval($sala['jugadoresActivos']);
    }
    if (isset($sala['duracionMaxima']) && $sala['duracionMaxima'] !== null) {
        $sala['duracionMaxima'] = intval($sala['duracionMaxima']);
    }
    
    return $sala;
}
?>