<?php
// includes/cartones_functions.php - Funciones para manejo de cartones
require_once 'db.php';

function obtenerCartonesDisponibles($sala_id) {
    global $pdo;
    
    try {
        // Obtener información de la sala
        $stmt = $pdo->prepare("SELECT cantidad_cartones FROM salas WHERE id = ?");
        $stmt->execute([$sala_id]);
        $sala = $stmt->fetch();
        
        if (!$sala) {
            return [];
        }
        
        $total_cartones = $sala['cantidad_cartones'];
        
        // Obtener cartones ya vendidos/reservados
        $stmt = $pdo->prepare("
            SELECT numero_carton 
            FROM cartones 
            WHERE sala_id = ? AND estado IN ('pagado', 'reservado', 'activo')
        ");
        $stmt->execute([$sala_id]);
        $cartones_ocupados = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Generar lista de cartones disponibles
        $cartones_disponibles = [];
        for ($i = 1; $i <= $total_cartones; $i++) {
            if (!in_array($i, $cartones_ocupados)) {
                $cartones_disponibles[] = [
                    'numero' => $i,
                    'id_carton' => $i,
                    'disponible' => true,
                    'precio' => 5000 // Precio por defecto
                ];
            }
        }
        
        return $cartones_disponibles;
        
    } catch (PDOException $e) {
        error_log("Error obteniendo cartones disponibles: " . $e->getMessage());
        return [];
    }
}

function reservarCarton($user_id, $sala_id, $numero_carton, $session_id = null) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // Verificar que el cartón esté disponible
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as existe 
            FROM cartones 
            WHERE sala_id = ? AND numero_carton = ? AND estado IN ('pagado', 'reservado', 'activo')
        ");
        $stmt->execute([$sala_id, $numero_carton]);
        $resultado = $stmt->fetch();
        
        if ($resultado['existe'] > 0) {
            $pdo->rollBack();
            return false; // Cartón ya ocupado
        }
        
        // Obtener precio del cartón de la sala
        $stmt = $pdo->prepare("SELECT precio_carton FROM salas WHERE id = ?");
        $stmt->execute([$sala_id]);
        $sala = $stmt->fetch();
        $precio = $sala['precio_carton'] ?? 5000;
        
        // Insertar reserva del cartón
        $stmt = $pdo->prepare("
            INSERT INTO cartones (numero_carton, sala_id, user_id, estado, precio, fecha_seleccion, session_id) 
            VALUES (?, ?, ?, 'reservado', ?, NOW(), ?)
        ");
        $stmt->execute([$numero_carton, $sala_id, $user_id, $precio, $session_id]);
        
        $pdo->commit();
        return $pdo->lastInsertId();
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Error reservando cartón: " . $e->getMessage());
        return false;
    }
}

function confirmarPagoCartones($user_id, $cartones_ids, $metodo_pago = 'online') {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        $total = 0;
        foreach ($cartones_ids as $carton_id) {
            // Actualizar estado del cartón a pagado
            $stmt = $pdo->prepare("
                UPDATE cartones 
                SET estado = 'pagado', metodo_pago = ?, fecha_pago = NOW() 
                WHERE id = ? AND user_id = ? AND estado = 'reservado'
            ");
            $stmt->execute([$metodo_pago, $carton_id, $user_id]);
            
            // Obtener precio para el total
            $stmt = $pdo->prepare("SELECT precio FROM cartones WHERE id = ?");
            $stmt->execute([$carton_id]);
            $carton = $stmt->fetch();
            $total += $carton['precio'];
        }
        
        // Registrar el pago
        $stmt = $pdo->prepare("
            INSERT INTO pagos (usuario_id, cantidad_cartones, total, metodo, fecha_pago, estado) 
            VALUES (?, ?, ?, ?, NOW(), 'completado')
        ");
        $stmt->execute([$user_id, count($cartones_ids), $total, $metodo_pago]);
        
        $pdo->commit();
        return true;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Error confirmando pago: " . $e->getMessage());
        return false;
    }
}
?>