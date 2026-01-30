<?php
// panel_usuarios.php - ADAPTADO A TU BD

// Verificar si la sesión ya está iniciada antes de llamar session_start()
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// ============ INCLUIR CONEXIÓN A BASE DE DATOS PRIMERO ============
require_once "../includes/auth_check.php";
require_once "../includes/db.php";

// Verificar que el usuario esté autenticado
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['nombre'];

// Función para formatear moneda
function formatearMoneda($cantidad) {
    return '$' . number_format($cantidad, 0, ',', '.');
}

// ======================================
// PROCESAR COMPRA RECIENTE DE LA SALA
// ======================================
if (isset($_GET['compra_reciente']) && $_GET['compra_reciente'] == 'true') {
    echo "<script>
        if (sessionStorage.getItem('compraReciente')) {
            const compraData = JSON.parse(sessionStorage.getItem('compraReciente'));
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href.split('?')[0];
            
            for (const key in compraData) {
                if (compraData.hasOwnProperty(key)) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = typeof compraData[key] === 'object' ? 
                        JSON.stringify(compraData[key]) : compraData[key];
                    form.appendChild(input);
                }
            }
            
            document.body.appendChild(form);
            form.submit();
            sessionStorage.removeItem('compraReciente');
        }
    </script>";
}

// Procesar datos POST de compra
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    
    if (!isset($pdo)) {
        die("Error: No se pudo establecer conexión con la base de datos.");
    }
    
    if ($_POST['accion'] === 'procesar_compra_sala') {
        try {
            $pdo->beginTransaction();
            
            $id_sala = $_POST['sala_id'] ?? 1;
            $sala_nombre = $_POST['sala_nombre'] ?? 'Sala ' . $id_sala;
            $cartones = json_decode($_POST['cartones'] ?? '[]', true);
            $total = $_POST['total'] ?? 0;
            $precio_unitario = $_POST['precio_unitario'] ?? 5000;
            
            // Insertar cada cartón en la base de datos (adaptado a TU estructura)
            foreach ($cartones as $carton_id) {
                $stmt = $pdo->prepare("
                    INSERT INTO cartones (
                        user_id, 
                        sala_id, 
                        numero_carton, 
                        precio, 
                        estado, 
                        fecha_seleccion,
                        pagado,
                        pendiente_de_pago
                    ) 
                    VALUES (?, ?, ?, ?, 'reservado', NOW(), 0, 1)
                ");
                $stmt->execute([
                    $user_id,
                    $id_sala,
                    $carton_id,
                    $precio_unitario
                ]);
                
                $carton_insert_id = $pdo->lastInsertId();
                
                $_SESSION['cartones_temp'][] = [
                    'id' => $carton_insert_id,
                    'numero_carton' => $carton_id,
                    'sala_id' => $id_sala,
                    'precio' => $precio_unitario,
                    'sala_nombre' => $sala_nombre,
                    'estado' => 'reservado'
                ];
            }
            
            // Registrar en historial de compras
            if (!empty($cartones)) {
                $stmt = $pdo->prepare("
                    INSERT INTO historial_compras (
                        id_usuario, 
                        id_sala, 
                        cantidad_cartones, 
                        total, 
                        estado, 
                        tipo_compra, 
                        fecha
                    )
                    VALUES (?, ?, ?, ?, 'pendiente', 'carton', NOW())
                ");
                $stmt->execute([
                    $user_id,
                    $id_sala,
                    count($cartones),
                    $total
                ]);
            }
            
            $pdo->commit();
            
            header("Location: panel_usuarios.php?compra_exitosa=1");
            exit();
            
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Error al procesar la compra: " . $e->getMessage();
            error_log("Error en procesar_compra_sala: " . $e->getMessage());
        }
    }
}

// ======================================
// CONSULTAS ADAPTADAS A TU BD
// ======================================

// 1. Obtener información del usuario
try {
    $stmt = $pdo->prepare("
        SELECT 
            id,
            nombres,
            primer_apellido,
            correo,
            telefono
        FROM users 
        WHERE id = ?
    ");
    $stmt->execute([$user_id]);
    $usuario = $stmt->fetch();
} catch (PDOException $e) {
    $error = "Error al obtener datos del usuario.";
}

// 2. Obtener cartones del usuario (adaptado a tu estructura)
try {
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.numero_carton as numero,
            c.sala_id as id_sala,
            c.precio,
            c.estado,
            c.fecha_seleccion as fecha_compra,
            c.pagado,
            c.pendiente_de_pago,
            s.nombre as sala_nombre,
            s.valor_premio as premio,
            s.precio_carton,
            s.tipo
        FROM cartones c 
        LEFT JOIN salas s ON c.sala_id = s.id 
        WHERE c.user_id = ?
        ORDER BY c.fecha_seleccion DESC
    ");
    $stmt->execute([$user_id]);
    $cartones_usuario = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Procesar cartones temporales
    if (isset($_SESSION['cartones_temp'])) {
        foreach ($_SESSION['cartones_temp'] as $temp_carton) {
            $stmt = $pdo->prepare("
                INSERT INTO cartones (
                    user_id, 
                    sala_id, 
                    numero_carton, 
                    precio, 
                    estado, 
                    fecha_seleccion,
                    pagado,
                    pendiente_de_pago
                ) 
                VALUES (?, ?, ?, ?, 'reservado', NOW(), 0, 1)
            ");
            $stmt->execute([
                $user_id,
                $temp_carton['sala_id'],
                $temp_carton['numero_carton'],
                $temp_carton['precio']
            ]);
        }
        
        unset($_SESSION['cartones_temp']);
        $stmt->execute([$user_id]);
        $cartones_usuario = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Normalizar datos
    foreach ($cartones_usuario as &$carton) {
        if (!isset($carton['estado'])) {
            $carton['estado'] = $carton['pagado'] ? 'pagado' : 'reservado';
        }
        if (!isset($carton['sala_nombre'])) {
            $carton['sala_nombre'] = 'Sala ' . ($carton['id_sala'] ?? 1);
        }
        if (!isset($carton['precio'])) {
            $carton['precio'] = 5000;
        }
        if (!isset($carton['premio'])) {
            $carton['premio'] = 0;
        }
        if (!isset($carton['fecha_compra'])) {
            $carton['fecha_compra'] = date('Y-m-d H:i:s');
        }
    }
    
} catch (PDOException $e) {
    error_log("Error al obtener cartones: " . $e->getMessage());
    $cartones_usuario = [];
}

// 3. Obtener historial de compras
try {
    $stmt = $pdo->prepare("
        SELECT 
            h.id,
            h.fecha,
            s.nombre as sala,
            h.cantidad_cartones as cartones,
            h.total,
            h.estado,
            h.tipo_compra,
            h.combo
        FROM historial_compras h
        LEFT JOIN salas s ON h.id_sala = s.id
        WHERE h.id_usuario = ?
        ORDER BY h.fecha DESC
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $historial_compras = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener historial: " . $e->getMessage());
    $historial_compras = [];
}

// 4. Obtener salas disponibles (adaptado)
try {
    $stmt = $pdo->prepare("
        SELECT 
            s.id,
            s.nombre,
            s.tipo,
            s.estado,
            s.jugadores_actuales as jugadores,
            IF(s.capacidad_limitada = 1, s.limite_jugadores, 100) as max_jugadores,
            s.valor_premio as premio,
            s.precio_carton,
            s.fecha_inicio as inicio,
            COUNT(DISTINCT c.id) as cartones_vendidos,
            (s.cantidad_cartones - COUNT(DISTINCT c.id)) as cartones_disponibles
        FROM salas s
        LEFT JOIN cartones c ON s.id = c.sala_id
        WHERE s.estado IN ('activa', 'esperando', 'proxima')
        GROUP BY s.id
        ORDER BY s.fecha_inicio ASC
    ");
    $stmt->execute();
    $salas_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // No hay tabla de combos, así que asignamos array vacío
    foreach ($salas_disponibles as &$sala) {
        $sala['combos_array'] = [];
    }
    
} catch (PDOException $e) {
    error_log("Error al obtener salas: " . $e->getMessage());
    $salas_disponibles = [];
}

// 5. No hay tabla combos, así que vacío
$combos_disponibles = [];

// ======================================
// CALCULAR ESTADÍSTICAS
// ======================================

$cartones_totales = count($cartones_usuario);
$cartones_activos = 0;
$cartones_ganadores = 0;
$total_gastado = 0;
$premios_ganados = 0;

foreach ($cartones_usuario as $carton) {
    $total_gastado += $carton['precio'] ?? 0;
    if (($carton['estado'] ?? '') == 'activo') {
        $cartones_activos++;
    }
    if (($carton['estado'] ?? '') == 'ganador') {
        $cartones_ganadores++;
        $premios_ganados += $carton['premio'] ?? 0;
    }
}

// Cartones reservados (pendientes de pago)
$cartones_reservados = array_filter($cartones_usuario, function($carton) {
    return (isset($carton['pendiente_de_pago']) && $carton['pendiente_de_pago'] == 1) || 
           (isset($carton['estado']) && $carton['estado'] === 'reservado');
});

$total_reservados = 0;
foreach ($cartones_reservados as $carton) {
    $total_reservados += $carton['precio'] ?? 0;
}

// ======================================
// PROCESAR ACCIONES (PAGO)
// ======================================

$mensaje_exito = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['accion']) && $_POST['accion'] === 'procesar_pago') {
        try {
            $pdo->beginTransaction();
            
            foreach ($cartones_reservados as $carton) {
                $stmt = $pdo->prepare("
                    UPDATE cartones 
                    SET 
                        estado = 'pagado', 
                        pagado = 1,
                        pendiente_de_pago = 0,
                        fecha_pago = NOW() 
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([$carton['id'], $user_id]);
                
                // Actualizar historial
                $stmt = $pdo->prepare("
                    UPDATE historial_compras 
                    SET estado = 'completado' 
                    WHERE id_usuario = ? 
                    AND id_sala = ?
                    AND estado = 'pendiente'
                    LIMIT 1
                ");
                $stmt->execute([$user_id, $carton['id_sala'] ?? 1]);
            }
            
            $pdo->commit();
            $mensaje_exito = "¡Pago procesado exitosamente!";
            
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
            
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Error al procesar el pago: " . $e->getMessage();
        }
    }
}

// ======================================
// PREPARAR DATOS PARA JAVASCRIPT
// ======================================

$cartones_json = json_encode($cartones_usuario);
$cartones_reservados_json = json_encode($cartones_reservados);
$historial_json = json_encode($historial_compras);
$salas_json = json_encode($salas_disponibles);
$combos_json = json_encode($combos_disponibles);
$estadisticas_json = json_encode([
    'cartones_totales' => $cartones_totales,
    'cartones_activos' => $cartones_activos,
    'cartones_ganadores' => $cartones_ganadores,
    'total_gastado' => $total_gastado,
    'premios_ganados' => $premios_ganados,
    'total_reservados' => $total_reservados
]);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Usuario - Bingo en Línea</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/panel_usuarios.css">
    <style>
        .combo-card {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .combo-card:hover {
            border-color: #007bff;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .combo-card.recomendado {
            border-color: #ffc107;
            background: linear-gradient(45deg, #fff3cd, #ffffff);
        }
        .combo-card.vip {
            border-color: #6f42c1;
            background: linear-gradient(45deg, #e9d8fd, #ffffff);
        }
        .descuento-badge {
            position: absolute;
            top: -10px;
            right: -10px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .sala-combos {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
        }
        .sala-combo-item {
            border-left: 3px solid #007bff;
            padding: 8px 12px;
            margin-bottom: 8px;
            background: white;
            border-radius: 4px;
        }
        .carton-ganador {
            background: linear-gradient(45deg, #d4edda, #ffffff);
            border: 2px solid #28a745;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(40, 167, 69, 0); }
            100% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
        }
    </style>
</head>

<script>
// Verificar si hay una compra reciente al cargar el panel
document.addEventListener('DOMContentLoaded', function() {
    // Limpiar sessionStorage después de procesar
    if (sessionStorage.getItem('compraReciente')) {
        sessionStorage.removeItem('compraReciente');
    }
    
    // Mostrar mensaje si la compra fue exitosa
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('compra_exitosa')) {
        setTimeout(() => {
            if (cartonesReservados && cartonesReservados.length > 0) {
                mostrarDetallesCompraReciente();
            }
        }, 1000);
    }
    
    // Configurar botón para ver detalles
    const btnDetalles = document.getElementById('btnVerDetalles');
    if (btnDetalles) {
        btnDetalles.addEventListener('click', mostrarDetallesCompraReciente);
    }
});
</script>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-dice me-2"></i>Bingo Manía
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="nav-link text-white">
                            <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($user_name); ?>
                            <span class="badge bg-warning ms-2"><?php echo formatearMoneda($total_gastado); ?></span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../auth/logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container main-container">
        <!-- Mensaje de bienvenida -->
        <div class="welcome-card fade-in">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-2">¡Bienvenido, <?php echo htmlspecialchars($user_name); ?>!</h2>
                    <p class="mb-0 opacity-90">
                        <i class="fas fa-calendar me-2"></i>
                        <?php echo date('l, d \de F \de Y'); ?> | 
                        <i class="fas fa-clock ms-2 me-2"></i>
                        <span id="horaActual"><?php echo date('H:i:s'); ?></span>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="saldo-display">
                        <h4 class="mb-0 text-success"><?php echo formatearMoneda($total_gastado); ?></h4>
                        <small class="text-muted">Total Gastado</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mensajes -->
        <?php if (!empty($mensaje_exito)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($mensaje_exito); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Estadísticas del Juego -->
        <div class="row mb-4">
            <div class="col-md-2 col-sm-4 mb-3">
                <div class="stat-card fade-in">
                    <div class="stat-icon primary">
                        <i class="fas fa-ticket-alt"></i>
                    </div>
                    <h3 class="mb-1"><?php echo $cartones_totales; ?></h3>
                    <p class="text-muted mb-0">Cartones Totales</p>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 mb-3">
                <div class="stat-card fade-in">
                    <div class="stat-icon success">
                        <i class="fas fa-play-circle"></i>
                    </div>
                    <h3 class="mb-1"><?php echo $cartones_activos; ?></h3>
                    <p class="text-muted mb-0">En Juego</p>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 mb-3">
                <div class="stat-card fade-in">
                    <div class="stat-icon warning">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <h3 class="mb-1"><?php echo $cartones_ganadores; ?></h3>
                    <p class="text-muted mb-0">Cartones Ganadores</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card fade-in">
                    <div class="stat-icon danger">
                        <i class="fas fa-coins"></i>
                    </div>
                    <h3 class="mb-1"><?php echo formatearMoneda($total_gastado); ?></h3>
                    <p class="text-muted mb-0">Total Gastado</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card fade-in">
                    <div class="stat-icon info">
                        <i class="fas fa-gift"></i>
                    </div>
                    <h3 class="mb-1"><?php echo formatearMoneda($premios_ganados); ?></h3>
                    <p class="text-muted mb-0">Premios Ganados</p>
                </div>
            </div>
        </div>

        <!-- Alerta de Cartones Reservados -->
<!-- Alerta de Cartones Reservados -->
<?php 
// Agrupar cartones reservados por sala
$cartones_por_sala = [];
foreach ($cartones_reservados as $carton) {
    $sala_id = $carton['id_sala'] ?? 1;
    if (!isset($cartones_por_sala[$sala_id])) {
        $cartones_por_sala[$sala_id] = [
            'nombre' => $carton['sala_nombre'] ?? 'Sala ' . $sala_id,
            'cartones' => [],
            'total' => 0
        ];
    }
    $cartones_por_sala[$sala_id]['cartones'][] = $carton;
    $cartones_por_sala[$sala_id]['total'] += $carton['precio'];
}
?>

<?php if (!empty($cartones_reservados)): ?>
<div class="alert alert-warning mb-4" id="alertaReservados">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h5 class="mb-2">
                <i class="fas fa-shopping-cart me-2"></i>
                Compra Pendiente: <?php echo count($cartones_reservados); ?> cartones
            </h5>
            
            <?php foreach ($cartones_por_sala as $sala_id => $sala_info): ?>
            <div class="mb-2">
                <strong><?php echo htmlspecialchars($sala_info['nombre']); ?>:</strong>
                <?php echo count($sala_info['cartones']); ?> cartones - 
                <?php echo formatearMoneda($sala_info['total']); ?>
                <br>
                <small class="text-muted">
                    Números: 
                    <?php 
                    $numeros = array_map(function($c) { 
                        return $c['numero'] ?? $c['id']; 
                    }, $sala_info['cartones']);
                    echo implode(', ', $numeros);
                    ?>
                </small>
            </div>
            <?php endforeach; ?>
            
            <hr>
            <div class="fw-bold">
                Total a Pagar: <?php echo formatearMoneda($total_reservados); ?>
            </div>
        </div>
        <div class="col-md-4 text-end">
            <span class="badge bg-warning text-dark countdown me-2" id="tiempoExpiracion">10:00</span>
            <form method="POST" class="d-inline" id="formPagar">
                <input type="hidden" name="accion" value="procesar_pago">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-credit-card me-1"></i>Pagar Ahora
                </button>
            </form>
            <button class="btn btn-outline-danger ms-2" onclick="cancelarReserva()">
                <i class="fas fa-times me-1"></i>Cancelar
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

        <!-- Combos Disponibles -->
        <?php if (!empty($combos_disponibles)): ?>
        <div class="row mb-4">
            <div class="col-lg-12">
                <div class="content-card fade-in">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-box me-2"></i>Combos Disponibles
                        </h5>
                        <small class="text-muted">Ahorra comprando paquetes de cartones</small>
                    </div>
                    <div class="card-body">
                        <div class="row" id="combosContainer">
                            <?php foreach ($combos_disponibles as $combo): 
                                $precio_individual = $combo['precio'] / $combo['cantidad_cartones'];
                                $precio_combo = $combo['precio_final'] / $combo['cantidad_cartones'];
                                $ahorro = $precio_individual - $precio_combo;
                                $ahorro_total = $ahorro * $combo['cantidad_cartones'];
                                $es_recomendado = $combo['descuento'] >= 20;
                            ?>
                            <div class="col-md-4 mb-3">
                                <div class="combo-card <?php echo $es_recomendado ? 'recomendado' : ''; ?>">
                                    <?php if ($combo['descuento'] > 0): ?>
                                    <div class="descuento-badge">
                                        -<?php echo $combo['descuento']; ?>%
                                    </div>
                                    <?php endif; ?>
                                    
                                    <h5 class="text-center"><?php echo $combo['nombre']; ?></h5>
                                    <p class="text-center text-muted"><?php echo $combo['descripcion']; ?></p>
                                    
                                    <div class="text-center mb-3">
                                        <h4 class="text-primary"><?php echo formatearMoneda($combo['precio_final']); ?></h4>
                                        <small class="text-success">
                                            <i class="fas fa-ticket-alt me-1"></i>
                                            <?php echo $combo['cantidad_cartones']; ?> cartones
                                        </small>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo formatearMoneda($precio_combo); ?> c/u
                                        </small>
                                    </div>
                                    
                                    <?php if ($ahorro_total > 0): ?>
                                    <div class="alert alert-success py-1 mb-3 text-center">
                                        <small>
                                            <i class="fas fa-piggy-bank me-1"></i>
                                            Ahorras <?php echo formatearMoneda($ahorro_total); ?>
                                        </small>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-primary btn-combo" 
                                                data-combo-id="<?php echo $combo['id']; ?>"
                                                data-combo-nombre="<?php echo htmlspecialchars($combo['nombre']); ?>"
                                                data-combo-precio="<?php echo $combo['precio_final']; ?>"
                                                data-combo-cartones="<?php echo $combo['cantidad_cartones']; ?>">
                                            <i class="fas fa-shopping-cart me-2"></i>Comprar Combo
                                        </button>
                                        <button class="btn btn-outline-secondary btn-sm" 
                                                onclick="verDetallesCombo(<?php echo $combo['id']; ?>)">
                                            <i class="fas fa-info-circle me-1"></i>Ver Detalles
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="row">
            <!-- Mis Cartones -->
            <div class="col-lg-8 mb-4">
                <div class="content-card fade-in">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-ticket-alt me-2"></i>
                            Mis Cartones (<?php echo count($cartones_usuario); ?>)
                        </h5>
                        <div class="btn-group">
                            <button class="btn btn-outline-primary btn-sm" onclick="filtrarCartones('todos')">
                                <i class="fas fa-list me-1"></i>Todos
                            </button>
                            <button class="btn btn-outline-success btn-sm" onclick="filtrarCartones('activos')">
                                <i class="fas fa-play me-1"></i>Activos
                            </button>
                            <button class="btn btn-outline-warning btn-sm" onclick="filtrarCartones('reservados')">
                                <i class="fas fa-clock me-1"></i>Reservados
                            </button>
                            <button class="btn btn-outline-danger btn-sm" onclick="filtrarCartones('ganadores')">
                                <i class="fas fa-trophy me-1"></i>Ganadores
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($cartones_usuario)): ?>
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-ticket-alt fa-3x mb-3 opacity-50"></i>
                                <h5>No tienes cartones</h5>
                                <p>Aún no has comprado ningún cartón de bingo</p>
                                <a href="#salas" class="btn btn-primary">
                                    <i class="fas fa-shopping-cart me-2"></i>Comprar Cartones
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="row" id="cartonesContainer">
                                <!-- Los cartones se cargan dinámicamente con JavaScript -->
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Salas y Compras -->
            <div class="col-lg-4">
                <!-- Historial de Compras -->
                <div class="content-card fade-in">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-history me-2"></i>Historial de Compras
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Tipo</th>
                                        <th>Total</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody id="historialTable">
                                    <!-- El historial se carga dinámicamente -->
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <button class="btn btn-outline-primary btn-sm" onclick="verHistorialCompleto()">
                                <i class="fas fa-list me-1"></i>Ver Todo
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Resumen de Compra -->
                <div class="content-card fade-in mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-shopping-cart me-2"></i>Resumen de Compra
                        </h5>
                    </div>
                    <div class="card-body">
                        <div id="resumenCompra">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Cartones:</span>
                                <span id="cantidadCartones">0</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Combos:</span>
                                <span id="cantidadCombos">0</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <span id="subtotal">$0</span>
                            </div>
                            <?php if ($total_reservados > 0): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Descuento:</span>
                                <span class="text-success" id="descuento">$0</span>
                            </div>
                            <?php endif; ?>
                            <hr>
                            <div class="d-flex justify-content-between mb-3">
                                <strong>Total:</strong>
                                <strong id="totalCompra">$0</strong>
                            </div>
                            <?php if (!empty($cartones_reservados)): ?>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="accion" value="procesar_pago">
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="fas fa-credit-card me-2"></i>
                                    Pagar <?php echo formatearMoneda($total_reservados); ?>
                                </button>
                            </form>
                            <?php else: ?>
                            <button class="btn btn-outline-secondary w-100" onclick="irASalas()">
                                <i class="fas fa-shopping-cart me-2"></i>Ir a Comprar
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Salas Disponibles -->
        <div class="row mt-4" id="salas">
            <div class="col-lg-12">
                <div class="content-card fade-in">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-door-open me-2"></i>Salas Disponibles
                        </h5>
                        <small class="text-muted"><?php echo count($salas_disponibles); ?> salas activas</small>
                    </div>
                    <div class="card-body" id="salasContainer">
                        <!-- Las salas se cargan dinámicamente con JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Ver Cartón -->
    <div class="modal fade" id="modalCarton" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-ticket-alt me-2"></i>Cartón #<span id="cartonNumero"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <div class="carton-display mb-3">
                            <div class="bingo-card mx-auto" style="max-width: 300px;">
                                <div class="row text-center bg-primary text-white py-2 rounded-top">
                                    <div class="col">B</div>
                                    <div class="col">I</div>
                                    <div class="col">N</div>
                                    <div class="col">G</div>
                                    <div class="col">O</div>
                                </div>
                                <div class="border border-primary rounded-bottom" id="cartonGrid">
                                    <!-- Se genera dinámicamente -->
                                </div>
                            </div>
                        </div>
                        <div id="cartonInfo" class="mt-3">
                            <!-- Información del cartón -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary" onclick="descargarCartonPDF()">
                        <i class="fas fa-download me-2"></i>Descargar PDF
                    </button>
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">
                        <i class="fas fa-check me-2"></i>Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Comprar Combo -->
    <div class="modal fade" id="modalCombo" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-box me-2"></i>Comprar Combo
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="comboInfo"></div>
                    <div class="mt-3">
                        <label class="form-label">Seleccionar Sala:</label>
                        <select class="form-select" id="selectSalaCombo">
                            <option value="">Selecciona una sala</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="confirmarCompraCombo()">
                        <i class="fas fa-shopping-cart me-2"></i>Confirmar Compra
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h6><i class="fas fa-dice me-2"></i>Bingo Manía</h6>
                    <p class="mb-0">🎯¡La emoción no para, los premios tampoco!</p>
                </div>
                <div class="col-md-6 text-end">
                    <small class="text-muted">
                        © <?php echo date('Y'); ?> Bingo en Línea. Todos los derechos reservados.
                    </small>
                </div>
            </div>
        </div>
    </footer>



    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Pasar datos de PHP a JavaScript -->
    <script>
        window.cartonesUsuario = <?php echo $cartones_json ?: '[]'; ?>;
        window.cartonesReservados = <?php echo $cartones_reservados_json ?: '[]'; ?>;
        window.historialCompras = <?php echo $historial_json ?: '[]'; ?>;
        window.salasDisponibles = <?php echo $salas_json ?: '[]'; ?>;
        window.combosDisponibles = <?php echo $combos_json ?: '[]'; ?>;
        window.estadisticasJuego = <?php echo $estadisticas_json ?: '{}'; ?>;
        window.userId = <?php echo json_encode($user_id); ?>;
        window.userName = <?php echo json_encode($user_name); ?>;
    </script>
    
    <script src="../assets/js/panel_usuarios.js"></script>

    <script>
// Después del login, verificar si hay una compra pendiente en localStorage
document.addEventListener('DOMContentLoaded', function() {
    const compraPendiente = localStorage.getItem('compra_pendiente');
    if (compraPendiente) {
        const compra = JSON.parse(compraPendiente);
        // Enviar la compra al servidor para procesarla
        fetch('../api/procesar_compra_pendiente.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(compra)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Eliminar la compra pendiente de localStorage
                localStorage.removeItem('compra_pendiente');
                // Recargar la página para mostrar los cartones reservados
                location.reload();
            } else {
                console.error('Error al procesar compra pendiente:', data.error);
            }
        })
        .catch(error => {
            console.error('Error al procesar compra pendiente:', error);
        });
    }
});
</script>
</body>
</html>