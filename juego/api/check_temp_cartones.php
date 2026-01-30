<?php
// archivo: api/check_temp_cartones.php
session_start();
include("../includes/db.php");

header('Content-Type: application/json');

try {
    $session_id = session_id();
    
    // Verificar cartones temporales de la sesión actual
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            MIN(TIMESTAMPDIFF(SECOND, NOW(), expira_en)) as tiempo_restante_seg
        FROM cartones_temporales 
        WHERE session_id = ? AND expira_en > NOW()
    ");
    $stmt->execute([$session_id]);
    $resultado = $stmt->fetch();
    
    $response = [
        'success' => true,
        'total_cartones' => $resultado['total'] ?? 0,
        'tiempo_restante' => max(0, $resultado['tiempo_restante_seg'] ?? 0),
        'session_id' => $session_id
    ];
    
    // Si hay cartones temporales de usuario logueado
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total,
                MIN(TIMESTAMPDIFF(SECOND, NOW(), expira_en)) as tiempo_restante_seg
            FROM cartones_temporales 
            WHERE user_id = ? AND expira_en > NOW()
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $resultado_usuario = $stmt->fetch();
        
        $response['cartones_usuario'] = $resultado_usuario['total'] ?? 0;
        if ($resultado_usuario['total'] > 0) {
            $response['tiempo_restante'] = max($response['tiempo_restante'], $resultado_usuario['tiempo_restante_seg'] ?? 0);
        }
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Error verificando cartones temporales',
        'debug' => $e->getMessage()
    ]);
}