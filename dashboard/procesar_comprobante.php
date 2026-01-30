<?php
session_start();
include("../includes/db.php");

// Verificar que el usuario esté logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $userId = $_SESSION['user_id'];
        $codigoTransaccion = $_POST['codigo_transaccion'];
        
        // Verificar que se haya subido un archivo
        if (!isset($_FILES['comprobante']) || $_FILES['comprobante']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['mensaje_error'] = "Error al subir el comprobante. Por favor, intenta de nuevo.";
            header("Location: panel_usuarios.php");
            exit();
        }
        
        $archivo = $_FILES['comprobante'];
        $nombreArchivo = $archivo['name'];
        $tipoArchivo = $archivo['type'];
        $tamanoArchivo = $archivo['size'];
        $rutaTemporal = $archivo['tmp_name'];
        
        // Validar tipo de archivo
        $tiposPermitidos = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        if (!in_array($tipoArchivo, $tiposPermitidos)) {
            $_SESSION['mensaje_error'] = "Tipo de archivo no permitido. Solo se aceptan JPG, PNG o PDF.";
            header("Location: panel_usuarios.php");
            exit();
        }
        
        // Validar tamaño (máximo 5MB)
        if ($tamanoArchivo > 5 * 1024 * 1024) {
            $_SESSION['mensaje_error'] = "El archivo es demasiado grande. Máximo 5MB.";
            header("Location: panel_usuarios.php");
            exit();
        }
        
        // Crear directorio para almacenar comprobantes si no existe
        $directorioComprobantes = "../uploads/comprobantes/" . date('Y/m');
        if (!file_exists($directorioComprobantes)) {
            mkdir($directorioComprobantes, 0777, true);
        }
        
        // Generar nombre único para el archivo
        $extension = pathinfo($nombreArchivo, PATHINFO_EXTENSION);
        $nombreUnico = $codigoTransaccion . '_' . time() . '.' . $extension;
        $rutaDestino = $directorioComprobantes . '/' . $nombreUnico;
        
        // Mover el archivo al directorio de destino
        if (!move_uploaded_file($rutaTemporal, $rutaDestino)) {
            $_SESSION['mensaje_error'] = "Error al guardar el comprobante.";
            header("Location: panel_usuarios.php");
            exit();
        }
        
        // Iniciar transacción
        $pdo->beginTransaction();
        
        // Buscar si ya existe un pago con este código
        $stmt = $pdo->prepare("SELECT id FROM pagos WHERE codigo_transaccion = ?");
        $stmt->execute([$codigoTransaccion]);
        $pagoExistente = $stmt->fetch();
        
        if ($pagoExistente) {
            // Actualizar el pago existente
            $stmt = $pdo->prepare("UPDATE pagos SET comprobante_pago = ?, fecha_subida = NOW(), estado = 'verificacion' WHERE id = ?");
            $stmt->execute([$rutaDestino, $pagoExistente['id']]);
            $pagoId = $pagoExistente['id'];
        } else {
            // Calcular el monto total de los cartones pendientes
            $stmt = $pdo->prepare("SELECT SUM(precio) as total FROM cartones WHERE user_id = ? AND estado = 'pendiente'");
            $stmt->execute([$userId]);
            $resultado = $stmt->fetch();
            $montoTotal = $resultado['total'] ?? 0;
            
            // Crear nuevo registro de pago
            $stmt = $pdo->prepare("INSERT INTO pagos (user_id, codigo_transaccion, monto, comprobante_pago, fecha_subida, estado) VALUES (?, ?, ?, ?, NOW(), 'verificacion')");
            $stmt->execute([$userId, $codigoTransaccion, $montoTotal, $rutaDestino]);
            $pagoId = $pdo->lastInsertId();
        }
        
        // Actualizar todos los cartones pendientes del usuario
        $stmt = $pdo->prepare("UPDATE cartones SET estado = 'verificacion', pago_id = ? WHERE user_id = ? AND estado = 'pendiente'");
        $stmt->execute([$pagoId, $userId]);
        
        $pdo->commit();
        
        // Limpiar el código de transacción de la sesión
        unset($_SESSION['codigo_transaccion']);
        
        $_SESSION['mensaje_exito'] = "Comprobante enviado exitosamente. Tu pago será verificado en las próximas 24 horas.";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error al procesar comprobante: " . $e->getMessage());
        $_SESSION['mensaje_error'] = "Ocurrió un error al procesar el comprobante. Por favor, intenta de nuevo.";
    }
    
    header("Location: panel_usuarios.php");
    exit();
}

// Si no es POST, redirigir al panel
header("Location: panel_usuarios.php");
exit();
?>