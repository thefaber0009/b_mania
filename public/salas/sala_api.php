<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Habilitar reporte de errores para debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Configuración de la base de datos
$host = 'localhost';
$dbname = 'bingo'; // Cambia por el nombre de tu base de datos
$username = 'root'; // Cambia por tu usuario de DB
$password = ''; // Cambia por tu contraseña de DB

// Función para logging
function logDebug($message, $data = null) {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] DEBUG: $message";
    if ($data !== null) {
        $logMessage .= " - Data: " . json_encode($data);
    }
    error_log($logMessage);
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    logDebug("Conexión a base de datos exitosa");
} catch(PDOException $e) {
    logDebug("Error de conexión a BD", $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error de conexión a la base de datos: ' . $e->getMessage(),
        'error_code' => 'DB_CONNECTION_ERROR'
    ]);
    exit;
}

// Obtener el cuerpo de la petición
$rawInput = file_get_contents('php://input');
logDebug("Input recibido", $rawInput);

$input = json_decode($rawInput, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    logDebug("Error parsing JSON", json_last_error_msg());
    echo json_encode([
        'success' => false,
        'message' => 'Error parsing JSON: ' . json_last_error_msg(),
        'error_code' => 'JSON_PARSE_ERROR'
    ]);
    exit;
}

$accion = $input['accion'] ?? '';
logDebug("Acción solicitada", $accion);

switch($accion) {
    case 'test_connection':
        testConnection($pdo);
        break;
    case 'verificar_db':
        verificarBaseDatos($pdo);
        break;
    case 'obtener':
        obtenerSalas($pdo);
        break;
    case 'crear':
        crearSala($pdo, $input);
        break;
    case 'actualizar':
        actualizarSala($pdo, $input);
        break;
    case 'eliminar':
        eliminarSala($pdo, $input);
        break;
    case 'cambiar_estado':
        cambiarEstadoSala($pdo, $input);
        break;
    default:
        echo json_encode([
            'success' => false,
            'message' => 'Acción no válida: ' . $accion,
            'error_code' => 'INVALID_ACTION'
        ]);
}

function testConnection($pdo) {
    try {
        $stmt = $pdo->query("SELECT 1");
        echo json_encode([
            'success' => true,
            'message' => 'Conexión exitosa',
            'timestamp' => date('Y-m-d H:i:s'),
            'database_name' => $pdo->query("SELECT DATABASE()")->fetchColumn()
        ]);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error en test de conexión: ' . $e->getMessage(),
            'error_code' => 'CONNECTION_TEST_FAILED'
        ]);
    }
}

function verificarBaseDatos($pdo) {
    try {
        // Verificar qué columnas existen en la tabla salas
        $stmt = $pdo->query("DESCRIBE salas");
        $columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $columnas_existentes = array_column($columnas, 'Field');
        
        echo json_encode([
            'success' => true,
            'message' => 'Verificación de base de datos completada',
            'columnas_salas' => $columnas_existentes,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error verificando base de datos: ' . $e->getMessage(),
            'error_code' => 'DB_VERIFICATION_ERROR'
        ]);
    }
}

function obtenerSalas($pdo) {
    try {
        logDebug("Iniciando obtención de salas");
        
        // Primero verificar qué columnas existen
        $columnas_stmt = $pdo->query("DESCRIBE salas");
        $columnas_info = $columnas_stmt->fetchAll(PDO::FETCH_ASSOC);
        $columnas_existentes = array_column($columnas_info, 'Field');
        
        logDebug("Columnas disponibles en tabla salas", $columnas_existentes);
        
        // Construir la consulta SQL con TODOS los campos posibles
        $campos_select = [
            's.id',
            's.nombre',
            's.estado'
        ];
        
        // Lista completa de campos opcionales que deben extraerse
        $campos_opcionales = [
            'tipo',
            'cantidad_cartones',
            'valor_premio', 
            'fecha_inicio',
            'duracion_maxima',
            'capacidad_limitada',
            'limite_jugadores',
            'recurrencia_activa',
            'recurrencia_dias',
            'recurrencia_hora',
            'fecha_creacion',
            'fecha_actualizacion',
            'descripcion',
            'nombre_modo',
            'precio_base',
            'comision',
            'min_jugadores',
            'max_jugadores',
            'tiempo_espera',
            'auto_inicio',
            'valorPremio',
            'modos',
            'precio',
            'permitir_late_join',
            'configuracion_json'
        ];
        
        // Agregar todos los campos que existan en la tabla
        foreach ($campos_opcionales as $campo) {
            if (in_array($campo, $columnas_existentes)) {
                $campos_select[] = "s.$campo";
            }
        }
        
        $sql = "SELECT " . implode(', ', $campos_select) . " FROM salas s ORDER BY s.id DESC";
        
        logDebug("Ejecutando consulta SQL", $sql);
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $salas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        logDebug("Salas encontradas", count($salas));
        
        // Procesar cada sala para estructurar los datos correctamente según lo que espera el frontend
        foreach ($salas as &$sala) {
            // Mapear campos de base de datos a los nombres esperados por el frontend
            $sala['tipo'] = $sala['tipo'] ?? 'clasica';
            $sala['cantidadCartones'] = isset($sala['cantidad_cartones']) ? (int)$sala['cantidad_cartones'] : 0;
            $sala['valorPremio'] = isset($sala['valor_premio']) ? (float)$sala['valor_premio'] : (isset($sala['valorPremio']) ? (float)$sala['valorPremio'] : 0);
            $sala['fechaInicio'] = $sala['fecha_inicio'] ?? null;
            $sala['duracionMaxima'] = isset($sala['duracion_maxima']) ? (int)$sala['duracion_maxima'] : null;
            
            // Procesar capacidad de jugadores
            $sala['capacidadJugadores'] = [
                'limitada' => isset($sala['capacidad_limitada']) ? (bool)$sala['capacidad_limitada'] : false,
                'limite' => isset($sala['limite_jugadores']) ? (int)$sala['limite_jugadores'] : null,
                'minimo' => isset($sala['min_jugadores']) ? (int)$sala['min_jugadores'] : null,
                'maximo' => isset($sala['max_jugadores']) ? (int)$sala['max_jugadores'] : null
            ];
            
            // Procesar recurrencia con manejo robusto
            $recurrencia_activa = isset($sala['recurrencia_activa']) ? (bool)$sala['recurrencia_activa'] : false;
            $recurrencia_dias = [];
            
            if (isset($sala['recurrencia_dias']) && !empty($sala['recurrencia_dias'])) {
                if (is_string($sala['recurrencia_dias'])) {
                    $recurrencia_dias = array_filter(explode(',', $sala['recurrencia_dias']));
                    $recurrencia_dias = array_map('trim', $recurrencia_dias);
                } elseif (is_array($sala['recurrencia_dias'])) {
                    $recurrencia_dias = $sala['recurrencia_dias'];
                }
            }
            
            $sala['recurrencia'] = [
                'activa' => $recurrencia_activa,
                'dias' => $recurrencia_dias,
                'hora' => $sala['recurrencia_hora'] ?? null
            ];
            
            // Agregar campos adicionales si existen
            if (isset($sala['descripcion'])) {
                $sala['descripcion'] = $sala['descripcion'];
            }
            
            if (isset($sala['modalidad'])) {
                $sala['modalidad'] = $sala['modalidad'];
            }
            
            if (isset($sala['precio_base'])) {
                $sala['precioBase'] = (float)$sala['precio_base'];
            }
            
            if (isset($sala['comision'])) {
                $sala['comision'] = (float)$sala['comision'];
            }
            
            if (isset($sala['tiempo_espera'])) {
                $sala['tiempoEspera'] = (int)$sala['tiempo_espera'];
            }
            
            if (isset($sala['auto_inicio'])) {
                $sala['autoInicio'] = (bool)$sala['auto_inicio'];
            }
            
            if (isset($sala['permitir_late_join'])) {
                $sala['permitirLateJoin'] = (bool)$sala['permitir_late_join'];
            }
            
            // Procesar configuración JSON si existe
            if (isset($sala['configuracion_json']) && !empty($sala['configuracion_json'])) {
                $configuracion = json_decode($sala['configuracion_json'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($configuracion)) {
                    $sala['configuracion'] = $configuracion;
                }
            }
            
            // Obtener modos de juego con manejo robusto de errores
            try {
                $sala_modos_sql = "SELECT id, nombre, precio, descripcion, activo FROM modos_juego WHERE sala_id = ? ORDER BY nombre";
                $sala_modos_stmt = $pdo->prepare($sala_modos_sql);
                $sala_modos_stmt->execute([$sala['id']]);
                $sala_modos = $sala_modos_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Procesar cada modo
                $sala['modos'] = array_map(function($sala_modo) {
                    return [
                        'id' => (int)$sala_modo['id'],
                        'nombre' => $sala_modo['nombre'],
                        'precio' => (float)$sala_modo['precio'],
                        'descripcion' => $sala_modo['descripcion'] ?? '',
                        'activo' => isset($sala_modo['activo']) ? (bool)$sala_modo['activo'] : true
                    ];
                }, $modos);
                
                // Si no hay modos en la tabla relacionada, crear algunos por defecto basados en los datos de ejemplo
                if (empty($sala['modos'])) {
                    // Crear modos por defecto según el tipo de sala
                    switch(strtolower($sala['tipo'])) {
                        case 'vip':
                        case 'diamante':
                            $sala['modos'] = [
                                ['nombre' => 'Casa Llena', 'precio' => 5000],
                                ['nombre' => '1 Línea', 'precio' => 2000]
                            ];
                            break;
                        case 'express':
                            $sala['modos'] = [
                                ['nombre' => '4 Esquinas', 'precio' => 3000],
                                ['nombre' => 'Letra L', 'precio' => 2500]
                            ];
                            break;
                        case 'familiar':
                            $sala['modos'] = [
                                ['nombre' => 'Letra H', 'precio' => 2000],
                                ['nombre' => 'Letra T', 'precio' => 2000]
                            ];
                            break;
                        default:
                            $sala['modos'] = [
                                ['nombre' => 'Casa Llena', 'precio' => 3000],
                                ['nombre' => '1 Línea', 'precio' => 1500]
                            ];
                    }
                }
                
                logDebug("Modos obtenidos para sala " . $sala['id'], count($sala['modos']));
                
            } catch (PDOException $e) {
                logDebug("Error obteniendo modos para sala " . $sala['id'], $e->getMessage());
                // Modos por defecto en caso de error
                $sala['modos'] = [
                    ['nombre' => 'Casa Llena', 'precio' => 3000],
                    ['nombre' => '1 Línea', 'precio' => 1500]
                ];
            }
            
            // Obtener combos con manejo robusto de errores
            try {
                $combos_sql = "SELECT id, nombre, cantidad, precio, descripcion, activo FROM combos WHERE sala_id = ? ORDER BY precio";
                $combos_stmt = $pdo->prepare($combos_sql);
                $combos_stmt->execute([$sala['id']]);
                $combos = $combos_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Procesar cada combo
                $sala['combos'] = array_map(function($combo) {
                    return [
                        'id' => (int)$combo['id'],
                        'nombre' => $combo['nombre'],
                        'cantidad' => (int)$combo['cantidad'],
                        'precio' => (float)$combo['precio'],
                        'descripcion' => $combo['descripcion'] ?? '',
                        'activo' => isset($combo['activo']) ? (bool)$combo['activo'] : true
                    ];
                }, $combos);
                
                logDebug("Combos obtenidos para sala " . $sala['id'], count($combos));
                
            } catch (PDOException $e) {
                logDebug("Error obteniendo combos para sala " . $sala['id'], $e->getMessage());
                $sala['combos'] = [];
            }
            
            // Asegurar que fechaInicio tenga el formato correcto si existe
            if ($sala['fechaInicio']) {
                try {
                    $fecha = new DateTime($sala['fechaInicio']);
                    $sala['fechaInicio'] = $fecha->format('Y-m-d H:i:s');
                } catch (Exception $e) {
                    logDebug("Error formateando fecha de inicio para sala " . $sala['id'], $e->getMessage());
                }
            }
            
            // Limpiar campos temporales de la base de datos para no enviarlos duplicados
            $campos_limpiar = [
                'cantidad_cartones', 'valor_premio', 'fecha_inicio', 'duracion_maxima',
                'capacidad_limitada', 'limite_jugadores', 'min_jugadores', 'max_jugadores',
                'recurrencia_activa', 'recurrencia_dias', 'recurrencia_hora',
                'precio_base', 'tiempo_espera', 'auto_inicio', 'permitir_late_join',
                'configuracion_json', 'modalidad'
            ];
            
            foreach ($campos_limpiar as $campo) {
                unset($sala[$campo]);
            }
        }
        
        // Si no hay salas en la base de datos, devolver salas de ejemplo
        if (empty($salas)) {
            logDebug("No hay salas en BD, devolviendo ejemplos");
            $salas = getSalasEjemplo();
        }
        
        $response = [
            'success' => true,
            'salas' => $salas,
            'total' => count($salas),
            'timestamp' => date('Y-m-d H:i:s'),
            'debug_info' => [
                'columnas_disponibles' => $columnas_existentes,
                'campos_consultados' => $campos_select
            ]
        ];
        
        logDebug("Respuesta preparada con datos completos", ['total_salas' => count($salas)]);
        echo json_encode($response);
        
    } catch(Exception $e) {
        logDebug("Error en obtenerSalas", $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Error al obtener salas: ' . $e->getMessage(),
            'error_code' => 'GET_SALAS_ERROR',
            'stack_trace' => $e->getTraceAsString()
        ]);
    }
}

// Función para obtener salas de ejemplo cuando no hay datos en BD
function getSalasEjemplo() {
    return [
        [
            'id' => 1,
            'nombre' => 'Sala Diamante VIP',
            'tipo' => 'vip',
            'estado' => 'activa',
            'cantidadCartones' => 200,
            'valorPremio' => 1000000,
            'fechaInicio' => date('Y-m-d H:i:s', strtotime('+1 hour')),
            'duracionMaxima' => 60,
            'capacidadJugadores' => [
                'limitada' => true,
                'limite' => 50,
                'minimo' => 10,
                'maximo' => 50
            ],
            'recurrencia' => [
                'activa' => true,
                'dias' => ['Lunes', 'Miércoles', 'Viernes'],
                'hora' => '20:00'
            ],
            'modos' => [
                ['nombre' => 'Casa Llena', 'precio' => 5000],
                ['nombre' => '1 Línea', 'precio' => 2000]
            ],
            'combos' => [
                ['nombre' => 'Combo Básico', 'cantidad' => 3, 'precio' => 12000],
                ['nombre' => 'Combo Premium', 'cantidad' => 5, 'precio' => 18000]
            ]
        ],
        [
            'id' => 2,
            'nombre' => 'Sala Express',
            'tipo' => 'express',
            'estado' => 'proceso',
            'cantidadCartones' => 100,
            'valorPremio' => 500000,
            'fechaInicio' => date('Y-m-d H:i:s', strtotime('+30 minutes')),
            'duracionMaxima' => 30,
            'capacidadJugadores' => [
                'limitada' => false,
                'limite' => null,
                'minimo' => 5,
                'maximo' => null
            ],
            'recurrencia' => [
                'activa' => false,
                'dias' => [],
                'hora' => null
            ],
            'modos' => [
                ['nombre' => '4 Esquinas', 'precio' => 3000],
                ['nombre' => 'Letra L', 'precio' => 2500]
            ],
            'combos' => [
                ['nombre' => 'Combo Rápido', 'cantidad' => 2, 'precio' => 5000]
            ]
        ],
        [
            'id' => 3,
            'nombre' => 'Sala Familiar',
            'tipo' => 'familiar',
            'estado' => 'inactiva',
            'cantidadCartones' => 150,
            'valorPremio' => 300000,
            'fechaInicio' => null,
            'duracionMaxima' => 45,
            'capacidadJugadores' => [
                'limitada' => true,
                'limite' => 30,
                'minimo' => 8,
                'maximo' => 30
            ],
            'recurrencia' => [
                'activa' => true,
                'dias' => ['Sábado', 'Domingo'],
                'hora' => '15:00'
            ],
            'modos' => [
                ['nombre' => 'Letra H', 'precio' => 2000],
                ['nombre' => 'Letra T', 'precio' => 2000]
            ],
            'combos' => []
        ]
    ];
}

function crearSala($pdo, $data) {
    try {
        logDebug("Iniciando creación de sala", $data);
        
        // Verificar qué columnas existen
        $columnas_stmt = $pdo->query("DESCRIBE salas");
        $columnas_info = $columnas_stmt->fetchAll(PDO::FETCH_ASSOC);
        $columnas_existentes = array_column($columnas_info, 'Field');
        
        $pdo->beginTransaction();
        
        // Construir la consulta INSERT dinámicamente
        $campos = ['nombre'];
        $valores = [$data['nombre']];
        $placeholders = ['?'];
        
        // Campos opcionales con mapeo de nombres
        $campos_datos = [
            'tipo' => $data['tipo'] ?? 'clasica',
            'estado' => $data['estado'] ?? 'inactiva',
            'cantidad_cartones' => $data['cantidadCartones'] ?? 0,
            'valor_premio' => $data['valorPremio'] ?? 0,
            'fecha_inicio' => $data['fechaInicio'] ?? null,
            'duracion_maxima' => $data['duracionMaxima'] ?? null,
            'capacidad_limitada' => isset($data['capacidadJugadores']['limitada']) ? $data['capacidadJugadores']['limitada'] : false,
            'limite_jugadores' => isset($data['capacidadJugadores']['limite']) ? $data['capacidadJugadores']['limite'] : null,
            'recurrencia_activa' => isset($data['recurrencia']['activa']) ? $data['recurrencia']['activa'] : false,
            'recurrencia_dias' => isset($data['recurrencia']['dias']) && is_array($data['recurrencia']['dias']) ? implode(',', $data['recurrencia']['dias']) : null,
            'recurrencia_hora' => isset($data['recurrencia']['hora']) ? $data['recurrencia']['hora'] : null,
            'descripcion' => $data['descripcion'] ?? null,
            'modalidad' => $data['modalidad'] ?? null,
            'precio_base' => $data['precioBase'] ?? null,
            'comision' => $data['comision'] ?? null,
            'min_jugadores' => isset($data['capacidadJugadores']['minimo']) ? $data['capacidadJugadores']['minimo'] : null,
            'max_jugadores' => isset($data['capacidadJugadores']['maximo']) ? $data['capacidadJugadores']['maximo'] : null,
            'tiempo_espera' => $data['tiempoEspera'] ?? null,
            'auto_inicio' => $data['autoInicio'] ?? false,
            'permitir_late_join' => $data['permitirLateJoin'] ?? true
        ];
        
        foreach ($campos_datos as $campo => $valor) {
            if (in_array($campo, $columnas_existentes)) {
                $campos[] = $campo;
                $valores[] = $valor;
                $placeholders[] = '?';
            }
        }
        
        $sql = "INSERT INTO salas (" . implode(', ', $campos) . ") VALUES (" . implode(', ', $placeholders) . ")";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($valores);
        
        $sala_id = $pdo->lastInsertId();
        logDebug("Sala creada con ID", $sala_id);
        
        // Crear modos de juego si se proporcionaron
        if (isset($data['modos']) && is_array($data['modos'])) {
            foreach ($data['modos'] as $modo) {
                $modo_sql = "INSERT INTO modos_juego (sala_id, nombre, precio, descripcion, activo) VALUES (?, ?, ?, ?, ?)";
                $modo_stmt = $pdo->prepare($modo_sql);
                $modo_stmt->execute([
                    $sala_id,
                    $modo['nombre'],
                    $modo['precio'] ?? 0,
                    $modo['descripcion'] ?? '',
                    $modo['activo'] ?? true
                ]);
            }
        }
        
        // Crear combos si se proporcionaron
        if (isset($data['combos']) && is_array($data['combos'])) {
            foreach ($data['combos'] as $combo) {
                $combo_sql = "INSERT INTO combos (sala_id, nombre, cantidad, precio, descripcion, activo) VALUES (?, ?, ?, ?, ?, ?)";
                $combo_stmt = $pdo->prepare($combo_sql);
                $combo_stmt->execute([
                    $sala_id,
                    $combo['nombre'],
                    $combo['cantidad'] ?? 1,
                    $combo['precio'] ?? 0,
                    $combo['descripcion'] ?? '',
                    $combo['activo'] ?? true
                ]);
            }
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Sala creada exitosamente',
            'sala_id' => $sala_id,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
    } catch(Exception $e) {
        $pdo->rollBack();
        logDebug("Error creando sala", $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Error al crear sala: ' . $e->getMessage(),
            'error_code' => 'CREATE_SALA_ERROR'
        ]);
    }
}

function actualizarSala($pdo, $data) {
    try {
        if (!isset($data['id'])) {
            throw new Exception('ID de sala requerido para actualizar');
        }
        
        logDebug("Iniciando actualización de sala", $data);
        
        // Verificar qué columnas existen
        $columnas_stmt = $pdo->query("DESCRIBE salas");
        $columnas_info = $columnas_stmt->fetchAll(PDO::FETCH_ASSOC);
        $columnas_existentes = array_column($columnas_info, 'Field');
        
        $pdo->beginTransaction();
        
        // Construir la consulta UPDATE dinámicamente
        $campos_update = [];
        $valores = [];
        
        // Campos opcionales con mapeo de nombres
        $campos_datos = [
            'nombre' => $data['nombre'] ?? null,
            'tipo' => $data['tipo'] ?? null,
            'estado' => $data['estado'] ?? null,
            'cantidad_cartones' => $data['cantidadCartones'] ?? null,
            'valor_premio' => $data['valorPremio'] ?? null,
            'fecha_inicio' => $data['fechaInicio'] ?? null,
            'duracion_maxima' => $data['duracionMaxima'] ?? null,
            'capacidad_limitada' => isset($data['capacidadJugadores']['limitada']) ? $data['capacidadJugadores']['limitada'] : null,
            'limite_jugadores' => isset($data['capacidadJugadores']['limite']) ? $data['capacidadJugadores']['limite'] : null,
            'recurrencia_activa' => isset($data['recurrencia']['activa']) ? $data['recurrencia']['activa'] : null,
            'recurrencia_dias' => isset($data['recurrencia']['dias']) && is_array($data['recurrencia']['dias']) ? implode(',', $data['recurrencia']['dias']) : null,
            'recurrencia_hora' => isset($data['recurrencia']['hora']) ? $data['recurrencia']['hora'] : null,
            'descripcion' => $data['descripcion'] ?? null,
            'modalidad' => $data['modalidad'] ?? null,
            'precio_base' => $data['precioBase'] ?? null,
            'comision' => $data['comision'] ?? null,
            'min_jugadores' => isset($data['capacidadJugadores']['minimo']) ? $data['capacidadJugadores']['minimo'] : null,
            'max_jugadores' => isset($data['capacidadJugadores']['maximo']) ? $data['capacidadJugadores']['maximo'] : null,
            'tiempo_espera' => $data['tiempoEspera'] ?? null,
            'auto_inicio' => $data['autoInicio'] ?? null,
            'permitir_late_join' => $data['permitirLateJoin'] ?? null
        ];
        
        foreach ($campos_datos as $campo => $valor) {
            if ($valor !== null && in_array($campo, $columnas_existentes)) {
                $campos_update[] = "$campo = ?";
                $valores[] = $valor;
            }
        }
        
         foreach ($campos_datos as $campo => $valor) {
            if ($valor !== null && in_array($campo, $columnas_existentes)) {
                $campos_actualizar[] = "$campo = ?";
                $valores[] = $valor;
            }
        }
        
        if (empty($campos_actualizar)) {
            throw new Exception('No hay campos válidos para actualizar');
        }
        
        $valores[] = $data['id']; // ID para la cláusula WHERE
        
        $sql = "UPDATE salas SET " . implode(', ', $campos_actualizar) . " WHERE id = ?";
        
        logDebug("SQL de actualización", ['sql' => $sql, 'valores' => $valores]);
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($valores);
        
        // Actualizar modos de juego si se proporcionaron
        if (isset($data['modos']) && is_array($data['modos'])) {
            // Eliminar modos existentes
            $delete_modos_sql = "DELETE FROM modos_juego WHERE sala_id = ?";
            $delete_modos_stmt = $pdo->prepare($delete_modos_sql);
            $delete_modos_stmt->execute([$data['id']]);
            
            // Insertar nuevos modos
            foreach ($data['modos'] as $modo) {
                $modo_sql = "INSERT INTO modos_juego (sala_id, nombre, precio, descripcion, activo) VALUES (?, ?, ?, ?, ?)";
                $modo_stmt = $pdo->prepare($modo_sql);
                $modo_stmt->execute([
                    $data['id'],
                    $modo['nombre'],
                    $modo['precio'] ?? 0,
                    $modo['descripcion'] ?? '',
                    $modo['activo'] ?? true
                ]);
            }
        }
        
        // Actualizar combos si se proporcionaron
        if (isset($data['combos']) && is_array($data['combos'])) {
            // Eliminar combos existentes
            $delete_combos_sql = "DELETE FROM combos WHERE sala_id = ?";
            $delete_combos_stmt = $pdo->prepare($delete_combos_sql);
            $delete_combos_stmt->execute([$data['id']]);
            
            // Insertar nuevos combos
            foreach ($data['combos'] as $combo) {
                $combo_sql = "INSERT INTO combos (sala_id, nombre, cantidad, precio, descripcion, activo) VALUES (?, ?, ?, ?, ?, ?)";
                $combo_stmt = $pdo->prepare($combo_sql);
                $combo_stmt->execute([
                    $data['id'],
                    $combo['nombre'],
                    $combo['cantidad'] ?? 1,
                    $combo['precio'] ?? 0,
                    $combo['descripcion'] ?? '',
                    $combo['activo'] ?? true
                ]);
            }
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Sala actualizada exitosamente',
            'sala_id' => $data['id'],
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
    } catch(Exception $e) {
        $pdo->rollBack();
        logDebug("Error actualizando sala", $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Error al actualizar sala: ' . $e->getMessage(),
            'error_code' => 'UPDATE_SALA_ERROR'
        ]);
    }
}

function eliminarSala($pdo, $data) {
    try {
        if (!isset($data['id'])) {
            throw new Exception('ID de sala requerido');
        }
        
        logDebug("Iniciando eliminación de sala", $data['id']);
        
        $pdo->beginTransaction();
        
        // Eliminar modos de juego relacionados
        $delete_modos_sql = "DELETE FROM modos_juego WHERE sala_id = ?";
        $delete_modos_stmt = $pdo->prepare($delete_modos_sql);
        $delete_modos_stmt->execute([$data['id']]);
        
        // Eliminar combos relacionados
        $delete_combos_sql = "DELETE FROM combos WHERE sala_id = ?";
        $delete_combos_stmt = $pdo->prepare($delete_combos_sql);
        $delete_combos_stmt->execute([$data['id']]);
        
        // Eliminar la sala
        $delete_sala_sql = "DELETE FROM salas WHERE id = ?";
        $delete_sala_stmt = $pdo->prepare($delete_sala_sql);
        $result = $delete_sala_stmt->execute([$data['id']]);
        
        if ($delete_sala_stmt->rowCount() === 0) {
            throw new Exception('Sala no encontrada');
        }
        
        $pdo->commit();
        
        logDebug("Sala eliminada exitosamente", $data['id']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Sala eliminada exitosamente',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
    } catch(Exception $e) {
        $pdo->rollBack();
        logDebug("Error eliminando sala", $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Error al eliminar sala: ' . $e->getMessage(),
            'error_code' => 'DELETE_SALA_ERROR'
        ]);
    }
}

function cambiarEstadoSala($pdo, $data) {
    try {
        if (!isset($data['id']) || !isset($data['estado'])) {
            throw new Exception('ID de sala y estado requeridos');
        }
        
        $estados_validos = ['activa', 'inactiva', 'proceso'];
        if (!in_array($data['estado'], $estados_validos)) {
            throw new Exception('Estado no válido. Debe ser: ' . implode(', ', $estados_validos));
        }
        
        logDebug("Cambiando estado de sala", ['id' => $data['id'], 'estado' => $data['estado']]);
        
        // Verificar qué columnas existen
        $columnas_stmt = $pdo->query("DESCRIBE salas");
        $columnas_info = $columnas_stmt->fetchAll(PDO::FETCH_ASSOC);
        $columnas_existentes = array_column($columnas_info, 'Field');
        
        $campos_actualizar = ['estado = ?'];
        $valores = [$data['estado']];
        
        // Agregar fecha de actualización si la columna existe
        if (in_array('fecha_actualizacion', $columnas_existentes)) {
            $campos_actualizar[] = 'fecha_actualizacion = ?';
            $valores[] = date('Y-m-d H:i:s');
        } elseif (in_array('fechaActualizacion', $columnas_existentes)) {
            $campos_actualizar[] = 'fechaActualizacion = ?';
            $valores[] = date('Y-m-d H:i:s');
        }
        
        $valores[] = $data['id']; // ID para la cláusula WHERE
        
        $sql = "UPDATE salas SET " . implode(', ', $campos_actualizar) . " WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($valores);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Sala no encontrada');
        }
        
        logDebug("Estado de sala cambiado exitosamente", ['id' => $data['id'], 'nuevo_estado' => $data['estado']]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Estado de sala actualizado exitosamente',
            'sala_id' => $data['id'],
            'nuevo_estado' => $data['estado'],
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
    } catch(Exception $e) {
        logDebug("Error cambiando estado de sala", $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Error al cambiar estado de sala: ' . $e->getMessage(),
            'error_code' => 'CHANGE_STATE_ERROR'
        ]);
    }
}

?>