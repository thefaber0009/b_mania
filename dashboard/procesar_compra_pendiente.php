<?php
session_start();
include("../includes/db.php");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'No autenticado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$sala_id = $data['salaId'] ?? 0;
$cartones_seleccionados = $data['cartonesSeleccionados'] ?? [];
$combo = $data['comboSeleccionado'] ?? null;
$total = $data['total'] ?? 0;
$datos_sala = $data['datosSala'] ?? [];

$user_id = $_SESSION['user_id'];

// Validar
if (empty($cartones_seleccionados)) {
    echo json_encode(['success' => false, 'error' => 'No hay cartones seleccionados.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Obtener información de la sala
    $stmt = $pdo->prepare("SELECT * FROM salas WHERE id = ?");
    $stmt->execute([$sala_id]);
    $sala = $stmt->fetch();

    if (!$sala) {
        throw new Exception("Sala no encontrada.");
    }

    // Guardar cada cartón seleccionado
    foreach ($cartones_seleccionados as $carton_id) {
        // Verificar si el cartón ya está reservado o vendido
        $stmt = $pdo->prepare("SELECT * FROM cartones WHERE id_sala = ? AND numero = ?");
        $stmt->execute([$sala_id, $carton_id]);
        $carton_existente = $stmt->fetch();

        if ($carton_existente) {
            if ($carton_existente['estado'] != 'disponible') {
                throw new Exception("El cartón #$carton_id ya no está disponible.");
            }
        }

        // Insertar o actualizar
        $stmt = $pdo->prepare("
            INSERT INTO cartones (id_usuario, id_sala, numero, precio, estado, fecha_compra) 
            VALUES (?, ?, ?, ?, 'reservado', NOW())
            ON DUPLICATE KEY UPDATE 
            id_usuario = VALUES(id_usuario), 
            estado = VALUES(estado), 
            fecha_compra = NOW()
        ");
        $precio_carton = $combo ? ($combo['precio'] / $combo['cantidad']) : ($sala['precio_carton'] ?? 5000);
        $stmt->execute([$user_id, $sala_id, $carton_id, $precio_carton]);
    }

    // Registrar en el historial
    $stmt = $pdo->prepare("
        INSERT INTO historial_compras (id_usuario, id_sala, cantidad_cartones, total, estado, tipo_compra, combo, fecha)
        VALUES (?, ?, ?, ?, 'pendiente', 'sala', ?, NOW())
    ");
    $combo_nombre = $combo ? $combo['nombre'] : null;
    $stmt->execute([$user_id, $sala_id, count($cartones_seleccionados), $total, $combo_nombre]);

    $pdo->commit();

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}