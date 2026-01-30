<?php
// Incluir archivo de configuración de la base de datos
require_once '../includes/db.php';

// Guardar sala en la base de datos
function guardarSala($salaData) {
    global $pdo;
    
    try {
        // Iniciar transacción
        $pdo->beginTransaction();
        
        // Preparar la consulta para la tabla principal de salas
        $stmt = $pdo->prepare("INSERT INTO salas (nombre, tipo, cantidad_cartones, valor_premio, duracion_maxima, 
                             capacidad_limitada, limite_jugadores, fecha_inicio, estado) 
                             VALUES (:nombre, :tipo, :cantidad_cartones, :valor_premio, :duracion_maxima, 
                             :capacidad_limitada, :limite_jugadores, :fecha_inicio, :estado)");
        
        // Preparar valores para la consulta
        $capacidadLimitada = isset($salaData['capacidadJugadores']['limitada']) ? 
                              ($salaData['capacidadJugadores']['limitada'] ? 1 : 0) : 0;
        $limiteJugadores = isset($salaData['capacidadJugadores']['limite']) ? 
                           $salaData['capacidadJugadores']['limite'] : NULL;
        $duracionMaxima = isset($salaData['duracionMaxima']) ? $salaData['duracionMaxima'] : NULL;
        $fechaInicio = isset($salaData['fechaInicio']) ? $salaData['fechaInicio'] : NULL;
        $estado = 'inactiva'; // Estado inicial
        
        // Vincular parámetros
        $stmt->bindParam(':nombre', $salaData['nombre'], PDO::PARAM_STR);
        $stmt->bindParam(':tipo', $salaData['tipo'], PDO::PARAM_STR); 
        $stmt->bindParam(':cantidad_cartones', $salaData['cantidadCartones'], PDO::PARAM_INT);
        $stmt->bindParam(':valor_premio', $salaData['valorPremio'], PDO::PARAM_INT);
        $stmt->bindParam(':duracion_maxima', $duracionMaxima, PDO::PARAM_INT);
        $stmt->bindParam(':capacidad_limitada', $capacidadLimitada, PDO::PARAM_INT);
        $stmt->bindParam(':limite_jugadores', $limiteJugadores, PDO::PARAM_INT);
        $stmt->bindParam(':fecha_inicio', $fechaInicio, PDO::PARAM_STR);
        $stmt->bindParam(':estado', $estado, PDO::PARAM_STR);
        
        // Ejecutar la consulta
        $stmt->execute();
        
        // Obtener el ID de la sala insertada
        $salaId = $pdo->lastInsertId();
        
        // Guardar modos de juego
        if (isset($salaData['modos']) && is_array($salaData['modos'])) {
            $stmtModo = $pdo->prepare("INSERT INTO sala_modos (sala_id, nombre_modo, precio) VALUES (:sala_id, :nombre_modo, :precio)");
            
            foreach ($salaData['modos'] as $modo) {
                $stmtModo->bindParam(':sala_id', $salaId, PDO::PARAM_INT);
                $stmtModo->bindParam(':nombre_modo', $modo['nombre'], PDO::PARAM_STR);
                $stmtModo->bindParam(':precio', $modo['precio'], PDO::PARAM_INT);
                $stmtModo->execute();
            }
        }
        
        // Guardar combos
        if (isset($salaData['combos']) && is_array($salaData['combos'])) {
            $stmtCombo = $pdo->prepare("INSERT INTO sala_combos (sala_id, nombre_combo, cantidad, precio) VALUES (:sala_id, :nombre_combo, :cantidad, :precio)");
            
            foreach ($salaData['combos'] as $combo) {
                $stmtCombo->bindParam(':sala_id', $salaId, PDO::PARAM_INT);
                $stmtCombo->bindParam(':nombre_combo', $combo['nombre'], PDO::PARAM_STR);
                $stmtCombo->bindParam(':cantidad', $combo['cantidad'], PDO::PARAM_INT);
                $stmtCombo->bindParam(':precio', $combo['precio'], PDO::PARAM_INT);
                $stmtCombo->execute();
            }
        }
        
        // Guardar recurrencia
        if (isset($salaData['recurrencia']) && $salaData['recurrencia']['activa']) {
            // Primero guardamos la configuración de recurrencia
            $stmtRec = $pdo->prepare("INSERT INTO sala_recurrencia (sala_id, activa, hora) VALUES (:sala_id, 1, :hora)");
            $stmtRec->bindParam(':sala_id', $salaId, PDO::PARAM_INT);
            $stmtRec->bindParam(':hora', $salaData['recurrencia']['hora'], PDO::PARAM_STR);
            $stmtRec->execute();
            
            // Luego guardamos los días de recurrencia
            if (isset($salaData['recurrencia']['dias']) && is_array($salaData['recurrencia']['dias'])) {
                $stmtDia = $pdo->prepare("INSERT INTO sala_recurrencia_dias (sala_id, dia) VALUES (:sala_id, :dia)");
                
                foreach ($salaData['recurrencia']['dias'] as $dia) {
                    $stmtDia->bindParam(':sala_id', $salaId, PDO::PARAM_INT);
                    $stmtDia->bindParam(':dia', $dia, PDO::PARAM_STR);
                    $stmtDia->execute();
                }
            }
        }
        
        // Confirmar la transacción
        $pdo->commit();
        
        return $salaId;
        
    } catch (PDOException $e) {
        // Revertir los cambios si hay un error
        $pdo->rollBack();
        error_log("Error al guardar la sala: " . $e->getMessage());
        return false;
    }
}

// Obtener todas las salas
function obtenerSalas() {
    global $pdo;
    $resultado = array();
    
    try {
        // Añadimos debug para ver qué está pasando
        error_log("Iniciando obtenerSalas()");
        
        // Verificar que la conexión PDO está activa
        if (!$pdo) {
            error_log("¡Error crítico! Objeto PDO no está disponible");
            return array();
        }
        
        // Verificar que la tabla existe
        try {
            $checkTable = $pdo->query("SHOW TABLES LIKE 'salas'");
            if ($checkTable->rowCount() == 0) {
                error_log("La tabla 'salas' no existe en la base de datos");
                return array();
            }
        } catch (PDOException $e) {
            error_log("Error al verificar la tabla: " . $e->getMessage());
            return array();
        }
        
        // Consulta SQL con manejo de errores mejorado
        $sql = "SELECT * FROM salas ORDER BY id DESC";
        
        try {
            $stmt = $pdo->query($sql);
        } catch (PDOException $e) {
            error_log("Error en la consulta SQL: " . $e->getMessage());
            error_log("SQL: " . $sql);
            return array();
        }
        
        // Debug para ver cuántas salas se encontraron
        error_log("Número de salas encontradas: " . $stmt->rowCount());
        
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $salaId = $row['id'];
            
            // Debug para ver los IDs de las salas
            error_log("Procesando sala ID: " . $salaId);
            
            $sala = array(
                'id' => $salaId,
                'nombre' => $row['nombre'],
                'tipo' => $row['tipo'],
                'cantidadCartones' => (int)$row['cantidad_cartones'],
                'valorPremio' => (int)$row['valor_premio'],
                'duracionMaxima' => (int)$row['duracion_maxima'],
                'capacidadJugadores' => array(
                    'limitada' => $row['capacidad_limitada'] == 1,
                    'limite' => (int)$row['limite_jugadores']
                ),
                'fechaInicio' => $row['fecha_inicio'],
                'estado' => $row['estado'],
                'modos' => array(),
                'combos' => array()
            );
            
            // Obtener modos de juego
            $sqlModos = "SELECT * FROM sala_modos WHERE sala_id = :sala_id";
            $stmtModos = $pdo->prepare($sqlModos);
            $stmtModos->bindValue(':sala_id', $salaId, PDO::PARAM_INT);
            $stmtModos->execute();
            
            while($modoRow = $stmtModos->fetch(PDO::FETCH_ASSOC)) {
                $sala['modos'][] = array(
                    'nombre' => $modoRow['nombre_modo'],
                    'precio' => (int)$modoRow['precio']
                );
            }
            
            // Obtener combos
            $sqlCombos = "SELECT * FROM sala_combos WHERE sala_id = :sala_id";
            $stmtCombos = $pdo->prepare($sqlCombos);
            $stmtCombos->bindValue(':sala_id', $salaId, PDO::PARAM_INT);
            $stmtCombos->execute();
            
            while($comboRow = $stmtCombos->fetch(PDO::FETCH_ASSOC)) {
                $sala['combos'][] = array(
                    'nombre' => $comboRow['nombre_combo'],
                    'cantidad' => (int)$comboRow['cantidad'],
                    'precio' => (int)$comboRow['precio']
                );
            }
            
            // Obtener recurrencia
            $sqlRec = "SELECT * FROM sala_recurrencia WHERE sala_id = :sala_id";
            $stmtRec = $pdo->prepare($sqlRec);
            $stmtRec->bindValue(':sala_id', $salaId, PDO::PARAM_INT);
            $stmtRec->execute();
            
            if ($stmtRec->rowCount() > 0) {
                $recRow = $stmtRec->fetch(PDO::FETCH_ASSOC);
                $sala['recurrencia'] = array(
                    'activa' => $recRow['activa'] == 1,
                    'hora' => $recRow['hora'],
                    'dias' => array()
                );
                
                // Obtener días de recurrencia
                $sqlDias = "SELECT * FROM sala_recurrencia_dias WHERE sala_id = :sala_id";
                $stmtDias = $pdo->prepare($sqlDias);
                $stmtDias->bindValue(':sala_id', $salaId, PDO::PARAM_INT);
                $stmtDias->execute();
                
                while($diaRow = $stmtDias->fetch(PDO::FETCH_ASSOC)) {
                    $sala['recurrencia']['dias'][] = $diaRow['dia'];
                }
            } else {
                $sala['recurrencia'] = array(
                    'activa' => false
                );
            }
            
            $resultado[] = $sala;
        }
        
        // Debug del resultado final
        error_log("Total de salas procesadas y devueltas: " . count($resultado));
        
        return $resultado;
        
    } catch (PDOException $e) {
        error_log("Error al obtener las salas: " . $e->getMessage());
        return array();
    }
}

// Eliminar sala
function eliminarSala($salaId) {
    global $pdo;
    
    try {
        // Iniciar transacción
        $pdo->beginTransaction();
        
        // Eliminar registros relacionados
        $pdo->prepare("DELETE FROM sala_modos WHERE sala_id = :sala_id")->execute(['sala_id' => $salaId]);
        $pdo->prepare("DELETE FROM sala_combos WHERE sala_id = :sala_id")->execute(['sala_id' => $salaId]);
        $pdo->prepare("DELETE FROM sala_recurrencia_dias WHERE sala_id = :sala_id")->execute(['sala_id' => $salaId]);
        $pdo->prepare("DELETE FROM sala_recurrencia WHERE sala_id = :sala_id")->execute(['sala_id' => $salaId]);
        
        // Eliminar la sala
        $stmt = $pdo->prepare("DELETE FROM salas WHERE id = :sala_id");
        $stmt->bindParam(':sala_id', $salaId, PDO::PARAM_INT);
        $stmt->execute();
        
        // Confirmar la transacción
        $pdo->commit();
        
        return true;
        
    } catch (PDOException $e) {
        // Revertir los cambios si hay un error
        $pdo->rollBack();
        error_log("Error al eliminar la sala: " . $e->getMessage());
        return false;
    }
}

// Actualizar estado de sala
function actualizarEstadoSala($salaId, $nuevoEstado) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("UPDATE salas SET estado = :estado WHERE id = :sala_id");
        $stmt->bindParam(':estado', $nuevoEstado, PDO::PARAM_STR);
        $stmt->bindParam(':sala_id', $salaId, PDO::PARAM_INT);
        $stmt->execute();
        
        return true;
        
    } catch (PDOException $e) {
        error_log("Error al actualizar el estado de la sala: " . $e->getMessage());
        return false;
    }
}



function obtenerSalaPorId($salaId) {
    global $pdo;
    
    try {
        // Obtener datos básicos de la sala
        $stmt = $pdo->prepare("SELECT * FROM salas WHERE id = ?");
        $stmt->execute([$salaId]);
        $salaData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$salaData) {
            return null;
        }
        
        // Construir objeto sala con estructura correcta
        $sala = array(
            'id' => (int)$salaData['id'],
            'nombre' => $salaData['nombre'],
            'tipo' => $salaData['tipo'],
            'cantidadCartones' => (int)$salaData['cantidad_cartones'],
            'valorPremio' => (int)$salaData['valor_premio'],
            'duracionMaxima' => $salaData['duracion_maxima'] ? (int)$salaData['duracion_maxima'] : null,
            'fechaInicio' => $salaData['fecha_inicio'],
            'estado' => $salaData['estado'],
            'capacidadJugadores' => array(
                'limitada' => $salaData['capacidad_limitada'] == 1,
                'limite' => $salaData['limite_jugadores'] ? (int)$salaData['limite_jugadores'] : null
            ),
            'jugadoresActivos' => 0, // Por ahora 0, después se puede calcular de otra tabla
            'modos' => array(),
            'combos' => array(),
            'recurrencia' => array('activa' => false)
        );
        
        // Obtener modos de juego
        $stmtModos = $pdo->prepare("SELECT nombre_modo, precio FROM sala_modos WHERE sala_id = ?");
        $stmtModos->execute([$salaId]);
        
        while ($modo = $stmtModos->fetch(PDO::FETCH_ASSOC)) {
            $sala['modos'][] = array(
                'nombre' => $modo['nombre_modo'],
                'precio' => (int)$modo['precio']
            );
        }
        
        // Obtener combos
        $stmtCombos = $pdo->prepare("SELECT nombre_combo, cantidad, precio FROM sala_combos WHERE sala_id = ?");
        $stmtCombos->execute([$salaId]);
        
        while ($combo = $stmtCombos->fetch(PDO::FETCH_ASSOC)) {
            $sala['combos'][] = array(
                'nombre' => $combo['nombre_combo'],
                'cantidad' => (int)$combo['cantidad'],
                'precio' => (int)$combo['precio']
            );
        }
        
        // Obtener recurrencia
        $stmtRec = $pdo->prepare("SELECT activa, hora FROM sala_recurrencia WHERE sala_id = ?");
        $stmtRec->execute([$salaId]);
        $recurrencia = $stmtRec->fetch(PDO::FETCH_ASSOC);
        
        if ($recurrencia && $recurrencia['activa'] == 1) {
            $sala['recurrencia'] = array(
                'activa' => true,
                'hora' => $recurrencia['hora'],
                'dias' => array()
            );
            
            // Obtener días de recurrencia
            $stmtDias = $pdo->prepare("SELECT dia FROM sala_recurrencia_dias WHERE sala_id = ?");
            $stmtDias->execute([$salaId]);
            
            while ($dia = $stmtDias->fetch(PDO::FETCH_ASSOC)) {
                $sala['recurrencia']['dias'][] = $dia['dia'];
            }
        }
        
        // Calcular jugadores activos (puedes implementar esto según tu lógica)
        // Por ejemplo, si tienes una tabla de jugadores en sala:
        // $stmtJugadores = $pdo->prepare("SELECT COUNT(*) as total FROM sala_jugadores WHERE sala_id = ? AND activo = 1");
        // $stmtJugadores->execute([$salaId]);
        // $jugadores = $stmtJugadores->fetch(PDO::FETCH_ASSOC);
        // $sala['jugadoresActivos'] = (int)$jugadores['total'];
        
        return $sala;
        
    } catch (PDOException $e) {
        error_log("Error obteniendo sala por ID: " . $e->getMessage());
        return null;
    }
}
?>