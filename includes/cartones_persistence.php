<?php
// archivo: includes/cartones_persistence.php

class CartonesPersistence {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Guardar cartones temporales para usuario no logueado
     */
    public function guardarCartonesTemporales($session_id, $datos_cartones) {
        try {
            $this->pdo->beginTransaction();
            
            // Limpiar cartones temporales anteriores de esta sesión
            $stmt = $this->pdo->prepare("DELETE FROM cartones_temporales WHERE session_id = ?");
            $stmt->execute([$session_id]);
            
            // Insertar nuevos cartones temporales
            $stmt = $this->pdo->prepare("
                INSERT INTO cartones_temporales 
                (session_id, sala_id, numero_carton, precio, numeros_carton, expira_en, combo_id) 
                VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE), ?)
            ");
            
            foreach ($datos_cartones as $carton) {
                $numeros_json = json_encode($carton['numeros'] ?? []);
                $stmt->execute([
                    $session_id,
                    $carton['id_sala'],
                    $carton['numero'],
                    $carton['precio'],
                    $numeros_json,
                    $carton['combo_id'] ?? null
                ]);
            }
            
            $this->pdo->commit();
            return true;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Error guardando cartones temporales: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Transferir cartones temporales de sesión a usuario logueado
     */
    public function transferirCartonesAUsuario($user_id, $session_id) {
        try {
            $this->pdo->beginTransaction();
            
            // Obtener cartones temporales de la sesión
            $stmt = $this->pdo->prepare("
                SELECT * FROM cartones_temporales 
                WHERE session_id = ? AND expira_en > NOW()
            ");
            $stmt->execute([$session_id]);
            $cartones_temporales = $stmt->fetchAll();
            
            if (!empty($cartones_temporales)) {
                // Limpiar cartones temporales anteriores del usuario
                $stmt = $this->pdo->prepare("DELETE FROM cartones_temporales WHERE user_id = ?");
                $stmt->execute([$user_id]);
                
                // Transferir cartones de sesión al usuario
                $stmt = $this->pdo->prepare("
                    UPDATE cartones_temporales 
                    SET user_id = ?, session_id = NULL, expira_en = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                    WHERE session_id = ?
                ");
                $stmt->execute([$user_id, $session_id]);
            }
            
            $this->pdo->commit();
            return $cartones_temporales;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Error transfiriendo cartones a usuario: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener cartones temporales del usuario
     */
    public function obtenerCartonesTemporales($user_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT ct.*, s.nombre as sala_nombre, sc.nombre as combo_nombre
                FROM cartones_temporales ct
                LEFT JOIN salas s ON ct.sala_id = s.id
                LEFT JOIN sala_combos sc ON ct.combo_id = sc.id
                WHERE ct.user_id = ? AND ct.expira_en > NOW()
                ORDER BY ct.sala_id, ct.numero_carton
            ");
            $stmt->execute([$user_id]);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            error_log("Error obteniendo cartones temporales: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Confirmar compra de cartones temporales
     */
    public function confirmarCompra($user_id, $datos_pago = []) {
        try {
            $this->pdo->beginTransaction();
            
            // Obtener cartones temporales del usuario
            $cartones = $this->obtenerCartonesTemporales($user_id);
            
            if (empty($cartones)) {
                throw new Exception("No hay cartones temporales para confirmar");
            }
            
            // Agrupar por sala para crear compras separadas
            $compras_por_sala = [];
            foreach ($cartones as $carton) {
                $sala_id = $carton['sala_id'];
                if (!isset($compras_por_sala[$sala_id])) {
                    $compras_por_sala[$sala_id] = [
                        'cartones' => [],
                        'total' => 0,
                        'combo_id' => $carton['combo_id']
                    ];
                }
                $compras_por_sala[$sala_id]['cartones'][] = $carton;
                $compras_por_sala[$sala_id]['total'] += $carton['precio'];
            }
            
            $compras_creadas = [];
            
            foreach ($compras_por_sala as $sala_id => $datos) {
                // Crear registro de compra
                $stmt = $this->pdo->prepare("
                    INSERT INTO compras (user_id, sala_id, total, combo_id, estado, metodo_pago, transaccion_id, fecha_pago)
                    VALUES (?, ?, ?, ?, 'pagada', ?, ?, NOW())
                ");
                $stmt->execute([
                    $user_id,
                    $sala_id,
                    $datos['total'],
                    $datos['combo_id'],
                    $datos_pago['metodo'] ?? 'tarjeta',
                    $datos_pago['transaccion_id'] ?? null
                ]);
                
                $compra_id = $this->pdo->lastInsertId();
                $compras_creadas[] = $compra_id;
                
                // Insertar cartones comprados
                $stmt = $this->pdo->prepare("
                    INSERT INTO cartones_comprados 
                    (compra_id, user_id, sala_id, numero_carton, precio, numeros_carton)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                foreach ($datos['cartones'] as $carton) {
                    $stmt->execute([
                        $compra_id,
                        $user_id,
                        $sala_id,
                        $carton['numero_carton'],
                        $carton['precio'],
                        $carton['numeros_carton']
                    ]);
                }
                
                // Crear registro en historial de juegos
                $stmt = $this->pdo->prepare("
                    INSERT INTO historial_juegos (user_id, sala_id, compra_id, cartones_jugados, total_invertido)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $user_id,
                    $sala_id,
                    $compra_id,
                    count($datos['cartones']),
                    $datos['total']
                ]);
            }
            
            // Limpiar cartones temporales del usuario
            $stmt = $this->pdo->prepare("DELETE FROM cartones_temporales WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            $this->pdo->commit();
            return $compras_creadas;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Error confirmando compra: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Obtener historial de juegos del usuario
     */
    public function obtenerHistorialUsuario($user_id, $limite = 10) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    hj.*,
                    s.nombre as sala_nombre,
                    s.tipo as sala_tipo,
                    c.total as total_compra,
                    c.fecha_compra,
                    c.metodo_pago,
                    COUNT(cc.id) as cartones_count
                FROM historial_juegos hj
                LEFT JOIN salas s ON hj.sala_id = s.id
                LEFT JOIN compras c ON hj.compra_id = c.id
                LEFT JOIN cartones_comprados cc ON hj.compra_id = cc.compra_id
                WHERE hj.user_id = ?
                GROUP BY hj.id
                ORDER BY hj.fecha_juego DESC
                LIMIT ?
            ");
            $stmt->execute([$user_id, $limite]);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            error_log("Error obteniendo historial: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener cartones activos del usuario (en salas activas)
     */
    public function obtenerCartonesActivos($user_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    cc.*,
                    s.nombre as sala_nombre,
                    s.estado as sala_estado,
                    s.valor_premio,
                    c.fecha_compra
                FROM cartones_comprados cc
                LEFT JOIN salas s ON cc.sala_id = s.id
                LEFT JOIN compras c ON cc.compra_id = c.id
                WHERE cc.user_id = ? AND s.estado IN ('activa', 'en_proceso')
                ORDER BY c.fecha_compra DESC, cc.numero_carton ASC
            ");
            $stmt->execute([$user_id]);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            error_log("Error obteniendo cartones activos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Limpiar cartones temporales expirados
     */
    public function limpiarCartonesExpirados() {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM cartones_temporales WHERE expira_en < NOW()");
            $stmt->execute();
            return $stmt->rowCount();
            
        } catch (Exception $e) {
            error_log("Error limpiando cartones expirados: " . $e->getMessage());
            return 0;
        }
    }
}

// Funciones helper para usar en otros archivos
function obtenerInstanciaPersistencia() {
    global $pdo;
    return new CartonesPersistence($pdo);
}

function guardarCartonesEnSesion($cartones_data) {
    $session_id = session_id();
    $persistence = obtenerInstanciaPersistencia();
    return $persistence->guardarCartonesTemporales($session_id, $cartones_data);
}

function transferirCartonesAlLogin($user_id) {
    $session_id = session_id();
    $persistence = obtenerInstanciaPersistencia();
    return $persistence->transferirCartonesAUsuario($user_id, $session_id);
}
?>