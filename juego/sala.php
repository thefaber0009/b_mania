<?php
// ======================================
// PROTECCIÓN DE AUTENTICACIÓN
// ======================================
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// ======================================
// INICIALIZAR VARIABLES DE SESIÓN
// ======================================
if (!isset($_SESSION['cartones_temp'])) {
    $_SESSION['cartones_temp'] = [];
}
if (!isset($_SESSION['cartones'])) {
    $_SESSION['cartones'] = [];
}

// Verificar si el usuario está autenticado
$usuario_autenticado = isset($_SESSION['user_id']);

// Si no está autenticado, redirigir al login
if (!$usuario_autenticado) {
    header("Location: ../auth/login.php");
    exit();
}

// Obtener datos del usuario
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['nombre'] ?? 'Usuario';

// Usuario autenticado - continuar
include("../includes/generate_cartones.php");

// Obtener ID de sala desde GET
$sala_id = isset($_GET['id']) ? intval($_GET['id']) : 1;

// Conectar a BD para obtener información de la sala
include("../includes/db.php");

try {
    $stmt = $pdo->prepare("
        SELECT 
            id,
            nombre,
            tipo,
            estado,
            valor_premio as premio,
            precio_carton,
            cantidad_cartones,
            jugadores_actuales,
            limite_jugadores,
            fecha_inicio
        FROM salas 
        WHERE id = ?
    ");
    $stmt->execute([$sala_id]);
    $sala = $stmt->fetch();
    
    if (!$sala) {
        die("Sala no encontrada");
    }
} catch (PDOException $e) {
    die("Error al obtener información de la sala: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Sala - Bingo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<script>
    // Pasar el estado de autenticación desde PHP a JavaScript
    window.usuarioAutenticado = <?php echo $usuario_autenticado ? 'true' : 'false'; ?>;
    
    // Si hay usuario logueado, pasar también su información
    <?php if (isset($_SESSION['user'])): ?>
    window.userInfo = <?php echo json_encode($_SESSION['user']); ?>;
    <?php endif; ?>
</script>
<body>
    <div class="container-fluid main-container">
        <!-- Header de la Sala -->
        <div class="sala-header fade-in">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-gem me-3 text-primary" style="font-size: 2rem;"></i>
                        <div>
                            <h1 class="mb-1" id="nombreSala">Cargando sala...</h1>
                            <div class="d-flex align-items-center">
                                <span class="sala-estado estado-activa me-3" id="estadoSala">
                                    <i class="fas fa-play-circle me-1"></i> Activa
                                </span>
                                <span class="text-muted">ID: <span id="salaId">#000</span></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-outline-secondary me-2" onclick="window.history.back()">
                        <i class="fas fa-arrow-left me-2"></i>Volver
                    </button>
                    <button class="btn btn-primary" onclick="actualizarSala()">
                        <i class="fas fa-sync-alt me-2"></i>Actualizar
                    </button>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Información de la Sala -->
            <div class="col-lg-8">
                <!-- Información básica -->
                <div class="sala-info-card fade-in">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <i class="fas fa-ticket-alt text-primary mb-2" style="font-size: 2rem;"></i>
                                <h4 class="mb-0" id="totalCartones">0</h4>
                                <small class="text-muted">Cartones totales</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <i class="fas fa-trophy text-warning mb-2" style="font-size: 2rem;"></i>
                                <h4 class="mb-0" id="valorPremio">$0</h4>
                                <small class="text-muted">Premio</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <i class="fas fa-users text-info mb-2" style="font-size: 2rem;"></i>
                                <h4 class="mb-0" id="jugadoresActuales">0</h4>
                                <small class="text-muted">Jugadores</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <i class="fas fa-clock text-secondary mb-2" style="font-size: 2rem;"></i>
                                <h4 class="mb-0" id="tiempoRestante">--:--</h4>
                                <small class="text-muted">Tiempo</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modos de Juego -->
                <div class="modos-juego fade-in">
                    <h4 class="mb-3">
                        <i class="fas fa-gamepad me-2"></i>Modos de Juego
                    </h4>
                    <div id="modosContainer">
                        <!-- Los modos se cargarán dinámicamente -->
                    </div>
                </div>

                <!-- Combos Disponibles -->
                <div class="combos-section fade-in" id="combosSection" style="display: none;">
                    <h4 class="mb-3">
                        <i class="fas fa-tags me-2"></i>Combos Disponibles
                    </h4>
                    <div id="combosContainer">
                        <!-- Los combos se cargarán dinámicamente -->
                    </div>
                </div>

                <!-- Filtros de Cartones -->
                <div class="filtros-cartones fade-in">
                    <h5 class="mb-3">
                        <i class="fas fa-filter me-2"></i>Filtrar Cartones
                    </h5>
                    <div class="d-flex flex-wrap">
                        <button class="btn btn-filtro active" data-filtro="todos">Todos</button>
                        <button class="btn btn-filtro" data-filtro="disponibles">Disponibles</button>
                        <button class="btn btn-filtro" data-filtro="seleccionados">Seleccionados</button>
                        <button class="btn btn-filtro" data-filtro="ocupados">Ocupados</button>
                    </div>
                </div>

                <!-- Grid de Cartones -->
                <div class="sala-info-card fade-in">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="mb-0">
                            <i class="fas fa-th me-2"></i>Seleccionar Cartones
                        </h4>
                        <div>
                            <button class="btn btn-sm btn-outline-primary me-2" onclick="seleccionarAleatorio()">
                                <i class="fas fa-random me-1"></i>Aleatorio
                            </button>
                            <button class="btn btn-sm btn-outline-warning" onclick="limpiarSeleccion()">
                                <i class="fas fa-eraser me-1"></i>Limpiar
                            </button>
                        </div>
                    </div>
                    <div class="cartones-grid" id="cartonesGrid">
                         <?php for ($i = 1; $i <= 100; $i++): ?>
            <?php
            if (!isset($_SESSION['cartones'][$i])) {
                $_SESSION['cartones'][$i] = generar_carton();
            }
            $numeros = $_SESSION['cartones'][$i];
            
            // Verificamos si este cartón ya está en la selección temporal
            $seleccionado = false;
            foreach ($_SESSION['cartones_temp'] as $temp_carton) {
                if ($temp_carton['id_carton'] == $i) {
                    $seleccionado = true;
                    break;
                }
            }
            ?>
            <div class="col-carton">
                <div class="carton <?= $seleccionado ? 'selected' : '' ?>" id="cartonLabel<?= $i ?>" data-carton-id="<?= $i ?>">
                    <input type="checkbox" name="cartones[]" value="<?= $i ?>" id="carton<?= $i ?>" class="d-none" form="cartonesForm" <?= $seleccionado ? 'checked' : '' ?>>
                    <div class="bingo-card">
                        <div class="bingo-header">BINGO MANÍA</div>
                        <div class="carton-number">Cartón No. <?= $i ?></div>
                        <div class="bingo-subheader">
                            <span>B</span>
                            <span>I</span>
                            <span>N</span>
                            <span>G</span>
                            <span>O</span>
                        </div>
                        <div class="bingo-grid">
                            <?php 
                            $index = 0;
                            for ($col = 0; $col < 5; $col++): ?>
                                <?php for ($row = 0; $row < 5; $row++): ?>
                                    <?php 
                                    $cellIndex = $row * 5 + $col;
                                    $isFreeSpace = ($col == 2 && $row == 2);
                                    ?>
                                    <?php if ($isFreeSpace): ?>
                                        <div class="bingo-cell empty"></div>
                                    <?php else: ?>
                                        <div class="bingo-cell"><?= $numeros[$index++] ?? '' ?></div>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endfor; ?>
                    </div>

                    
                </div>
            </div>

            <!-- Resumen de Compra -->
            <div class="col-lg-4">
                <div class="resumen-compra fade-in">
                    <h4 class="mb-3">
                        <i class="fas fa-shopping-cart me-2"></i>Resumen de Compra
                    </h4>
                    
                    <div class="contador-cartones">
                        <h3 class="mb-0" id="cartonesSeleccionados">0</h3>
                        <small>Cartones seleccionados</small>
                    </div>

                    <div class="mb-3">
                        <button class="btn btn-limpiar w-100" onclick="limpiarSeleccion()">
                            <i class="fas fa-eraser me-2"></i>Limpiar Selección
                        </button>
                    </div>

                    <div class="mb-3" id="comboSeleccionado" style="display: none;">
                        <h6>Combo Seleccionado:</h6>
                        <div class="alert alert-info mb-2" id="infoCombo">
                            <!-- Info del combo -->
                        </div>
                    </div>

                    <div class="mb-3">
                        <h6>Detalle de Precios:</h6>
                        <div id="detallePrecio">
                            <div class="d-flex justify-content-between">
                                <span>Cartones individuales:</span>
                                <span id="precioIndividuales">$0</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Descuento combo:</span>
                                <span id="descuentoCombo" class="text-success">$0</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between fw-bold">
                                <span>Total a pagar:</span>
                                <span id="totalPagar">$0</span>
                            </div>
                        </div>
                    </div>

                    <button class="btn btn-comprar" id="btnComprar" onclick="procesarCompra()" disabled>
                      <i class="fas fa-credit-card me-2"></i>Comprar <span id="contadorCompra">0</span> Cartones
                    </button>

                    <div class="mt-3 text-center">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Los cartones se reservan por 5 minutos
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
  
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/sala.js"></script>
</body>
</html>