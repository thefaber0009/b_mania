<?php
include("../includes/db.php");
include("../includes/auth_check.php");
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Función para determinar la letra del bingo basada en el número
function obtenerLetraBingo($numero) {
    if ($numero >= 1 && $numero <= 15) return 'B';
    if ($numero >= 16 && $numero <= 30) return 'I';
    if ($numero >= 31 && $numero <= 45) return 'N';
    if ($numero >= 46 && $numero <= 60) return 'G';
    if ($numero >= 61 && $numero <= 75) return 'O';
    return '';
}

$user_id = $_SESSION['user_id'];
$modo_actual = $_SESSION['modo_seleccionado'] 
    ?? (json_decode(file_get_contents("modo_juego.json"), true)['modo'] ?? 'marco');

$stmt = $pdo->prepare("SELECT * FROM cartones WHERE usuario_id = ?");
$stmt->execute([$user_id]);
$cartones = $stmt->fetchAll();

$numeros_sorteados = json_decode(file_get_contents("numeros_sorteados.json"), true);

// Obtener carton ganador si existe
$carton_ganador = isset($_SESSION['carton_ganador']) ? $_SESSION['carton_ganador'] : null;

?>

<!DOCTYPE html>
<html>
<head>
    <title>Mi Partida</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/jugar.css">
    <link rel="stylesheet" href="../assets/css/juego.css">
</head>
<body class="container mt-5">
    <h2>🎯 Juego en vivo</h2>

    <div class="alert alert-info" id="estadoJuego" style="display:none;">
        Juego en curso - Modo: <span id="modoActualDisplay"><?= ucfirst($modo_actual) ?></span>
    </div>

   

   

     <!-- NUEVO TABLERO DE BINGO -->
    <div class="bingo-board-container">
        <div class="bingo-board-header">
            <h3>SORTEO ACTUAL</h3>
            <h3>SORTEO ANTERIOR</h3>
        </div>
        
        <div class="sorteo-options">
            <div class="sorteo-controls">
                <div class="sorteo-tiempo">
                    <span>SORTEO AUTOMÁTICO</span>
                    <div>
                        <label>Tiempo entre los sorteos</label>
                        <select class="form-select form-select-sm" id="tiempoEntreSorteos">
                            <option value="5">5</option>
                            <option value="10">10</option>
                            <option value="15">15</option>
                            <option value="20">20</option>
                        </select>
                    </div>
                    <button class="btn btn-primary btn-sm" id="btnActivar">Activar</button>
                    <button class="btn btn-danger btn-sm" id="btnDesactivar">Desactivar</button>
                </div>
                
                <div class="sorteo-tiempo">
                    <span>Detener el sorteo cuando un cartón gana</span>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary btn-sm active">Si</button>
                        <button class="btn btn-outline-primary btn-sm">No</button>
                    </div>
                </div>
            </div>
            
            <div class="sorteo-action-buttons mt-3">
                 <form action="marcar_numero.php" method="POST" class="mb-3">
        <button class="btn btn-warning" type="submit">Sacar nuevo número</button>
        <a href="reiniciar.php" class="btn btn-danger ms-2">Reiniciar</a>
        <button id="autoBtn" class="btn btn-primary ms-2" type="button">Iniciar sorteo automático</button>
        <button id="continuarSorteoBtn" class="btn btn-success ms-2" type="button" style="display:none;">Continuar sorteo</button>
        <input type="hidden" name="modo" id="modoHidden" value="<?= $modo_actual ?>">
        <span id="timerDisplay" class="ms-3 text-danger fw-bold"></span>
    </form>

    <div class="mb-3 d-flex align-items-center">
        <label class="me-2 fw-bold">Modo de juego:</label>
        <select id="modoJuego" class="form-select w-auto me-3">
    <!-- Patrones básicos más comunes -->
    <option value="marco" <?= $modo_actual === 'marco' ? 'selected' : '' ?>>🟦 Marco Grande</option>
    <option value="marco_pequeno" <?= $modo_actual === 'marco_pequeno' ? 'selected' : '' ?>>🔲 Marco Pequeño</option>
    <option value="esquinas" <?= $modo_actual === 'esquinas' ? 'selected' : '' ?>>🟩 4 Esquinas</option>
    <option value="lleno" <?= $modo_actual === 'lleno' ? 'selected' : '' ?>>🏠 Cartón Lleno</option>
    <option value="x" <?= $modo_actual === 'x' ? 'selected' : '' ?>>❌ X (Doble Diagonal)</option>
    
    <!-- Líneas -->
    <optgroup label="━━ Líneas ━━">
        <option value="linea1" <?= $modo_actual === 'linea1' ? 'selected' : '' ?>>➖ Línea 1 (Superior)</option>
        <option value="linea2" <?= $modo_actual === 'linea2' ? 'selected' : '' ?>>➖ Línea 2</option>
        <option value="linea3" <?= $modo_actual === 'linea3' ? 'selected' : '' ?>>➖ Línea 3 (Centro)</option>
        <option value="linea4" <?= $modo_actual === 'linea4' ? 'selected' : '' ?>>➖ Línea 4</option>
        <option value="linea5" <?= $modo_actual === 'linea5' ? 'selected' : '' ?>>➖ Línea 5 (Inferior)</option>
        <option value="dos_lineas" <?= $modo_actual === 'dos_lineas' ? 'selected' : '' ?>>📊 Dos Líneas</option>
        <option value="tres_lineas" <?= $modo_actual === 'tres_lineas' ? 'selected' : '' ?>>📈 Tres Líneas</option>
    </optgroup>
    
    <!-- Columnas -->
    <optgroup label="━━ Columnas ━━">
        <option value="columna_b" <?= $modo_actual === 'columna_b' ? 'selected' : '' ?>>📏 Columna B</option>
        <option value="columna_i" <?= $modo_actual === 'columna_i' ? 'selected' : '' ?>>📏 Columna I</option>
        <option value="columna_n" <?= $modo_actual === 'columna_n' ? 'selected' : '' ?>>📏 Columna N</option>
        <option value="columna_g" <?= $modo_actual === 'columna_g' ? 'selected' : '' ?>>📏 Columna G</option>
        <option value="columna_o" <?= $modo_actual === 'columna_o' ? 'selected' : '' ?>>📏 Columna O</option>
    </optgroup>
    
    <!-- Diagonales -->
    <optgroup label="━━ Diagonales ━━">
        <option value="diagonal1" <?= $modo_actual === 'diagonal1' ? 'selected' : '' ?>>⟋ Diagonal Principal</option>
        <option value="diagonal2" <?= $modo_actual === 'diagonal2' ? 'selected' : '' ?>>⟍ Diagonal Secundaria</option>
    </optgroup>
    
    <!-- Letras y Números -->
    <optgroup label="━━ Letras y Números ━━">
        <option value="letra_h" <?= $modo_actual === 'letra_h' ? 'selected' : '' ?>>🅷 Letra H</option>
        <option value="letra_l" <?= $modo_actual === 'letra_l' ? 'selected' : '' ?>>🅻 Letra L</option>
        <option value="letra_t" <?= $modo_actual === 'letra_t' ? 'selected' : '' ?>>🅣 Letra T</option>
        <option value="letra_c" <?= $modo_actual === 'letra_c' ? 'selected' : '' ?>>🅒 Letra C</option>
        <option value="letra_u" <?= $modo_actual === 'letra_u' ? 'selected' : '' ?>>🅤 Letra U</option>
        <option value="letra_z" <?= $modo_actual === 'letra_z' ? 'selected' : '' ?>>🅩 Letra Z</option>
        <option value="numero_7" <?= $modo_actual === 'numero_7' ? 'selected' : '' ?>>7️⃣ Número 7</option>
    </optgroup>
    
    <!-- Formas -->
    <optgroup label="━━ Formas ━━">
        <option value="cruz" <?= $modo_actual === 'cruz' ? 'selected' : '' ?>>➕ Cruz</option>
        <option value="diamante" <?= $modo_actual === 'diamante' ? 'selected' : '' ?>>💎 Diamante</option>
        <option value="corazon" <?= $modo_actual === 'corazon' ? 'selected' : '' ?>>❤️ Corazón</option>
        <option value="estrella" <?= $modo_actual === 'estrella' ? 'selected' : '' ?>>⭐ Estrella</option>
        <option value="casa" <?= $modo_actual === 'casa' ? 'selected' : '' ?>>🏠 Casa</option>
        <option value="arbol" <?= $modo_actual === 'arbol' ? 'selected' : '' ?>>🎄 Árbol de Navidad</option>
    </optgroup>
    
    <!-- Patrones Especiales -->
    <optgroup label="━━ Patrones Especiales ━━">
        <option value="escalera" <?= $modo_actual === 'escalera' ? 'selected' : '' ?>>🪜 Escalera</option>
        <option value="reloj_arena" <?= $modo_actual === 'reloj_arena' ? 'selected' : '' ?>>⏳ Reloj de Arena</option>
        <option value="mariposa" <?= $modo_actual === 'mariposa' ? 'selected' : '' ?>>🦋 Mariposa</option>
        <option value="silla" <?= $modo_actual === 'silla' ? 'selected' : '' ?>>🪑 Silla</option>
        <option value="cactus" <?= $modo_actual === 'cactus' ? 'selected' : '' ?>>🌵 Cactus</option>
    </optgroup>
</select>

        <img id="imgModo" src="../assets/img/<?= $modo_actual ?>.png" alt="Modo" style="height: 50px;">
    </div>

    <h5 class="mb-2">Números sorteados: <span class="badge bg-primary"><?= count($numeros_sorteados) ?></span></h5>
    <div class="mb-3 tooltip-numeros" id="numerosSorteados" title="Clic para ver todos los números sorteados">
        <?php
        // Mostrar los últimos 15 números sorteados
        $ultimos_numeros = array_slice($numeros_sorteados, -15);
        foreach ($ultimos_numeros as $n) {
            $letra = obtenerLetraBingo($n);
            echo "<span class='badge bg-success me-1'>{$letra}{$n}</span>";
        }
        
        // Si hay más de 15 números, mostrar indicador
        if (count($numeros_sorteados) > 15) echo "<span class='badge bg-secondary me-1'>+". (count($numeros_sorteados) - 15) ." más</span>";
        ?>
    </div>
            </div>
        </div>

        <!-- Tablero de números BINGO -->
        <table class="bingo-board">
            <!-- FILA B -->
            <tr class="bingo-board-row">
                <td class="bingo-letter-cell">B</td>
                <td>
                    <div class="bingo-numbers-row">
                        <?php for ($i = 1; $i <= 15; $i++): ?>
                            <div class="bingo-number <?= in_array($i, $numeros_sorteados) ? 'called' : '' ?>" data-number="<?= $i ?>">
                                <?= $i ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </td>
            </tr>
            
            <!-- FILA I -->
            <tr class="bingo-board-row">
                <td class="bingo-letter-cell">I</td>
                <td>
                    <div class="bingo-numbers-row">
                        <?php for ($i = 16; $i <= 30; $i++): ?>
                            <div class="bingo-number <?= in_array($i, $numeros_sorteados) ? 'called' : '' ?>" data-number="<?= $i ?>">
                                <?= $i ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </td>
            </tr>
            
            <!-- FILA N -->
            <tr class="bingo-board-row">
                <td class="bingo-letter-cell">N</td>
                <td>
                    <div class="bingo-numbers-row">
                        <?php for ($i = 31; $i <= 45; $i++): ?>
                            <div class="bingo-number <?= in_array($i, $numeros_sorteados) ? 'called' : '' ?>" data-number="<?= $i ?>">
                                <?= $i ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </td>
            </tr>
            
            <!-- FILA G -->
            <tr class="bingo-board-row">
                <td class="bingo-letter-cell">G</td>
                <td>
                    <div class="bingo-numbers-row">
                        <?php for ($i = 46; $i <= 60; $i++): ?>
                            <div class="bingo-number <?= in_array($i, $numeros_sorteados) ? 'called' : '' ?>" data-number="<?= $i ?>">
                                <?= $i ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </td>
            </tr>
            
            <!-- FILA O -->
            <tr class="bingo-board-row">
                <td class="bingo-letter-cell">O</td>
                <td>
                    <div class="bingo-numbers-row">
                        <?php for ($i = 61; $i <= 75; $i++): ?>
                            <div class="bingo-number <?= in_array($i, $numeros_sorteados) ? 'called' : '' ?>" data-number="<?= $i ?>">
                                <?= $i ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </td>
            </tr>
        </table>
        
        <div class="bingo-game-info">
            <div>
                <i class="bi bi-hand-index-thumb"></i> Selección manual de los valores
            </div>
            <div>
                <strong>0 / 25</strong>
            </div>
            <div>
                <i class="bi bi-info-circle"></i> Información del juego
            </div>
        </div>
    </div>
// aqui se crean la cantidad de cartones 
    <div class="row">
        <?php for ($i = 1; $i <= 100; $i++): ?>
            <?php
                if (!isset($_SESSION['cartones'][$i])) {
                    $_SESSION['cartones'][$i] = generar_carton();
                }
                $numeros = $_SESSION['cartones'][$i];
                
                // Verificar si este es el cartón ganador
                $es_ganador = ($carton_ganador == $i);
                $clase_ganador = $es_ganador ? 'carton-ganador' : '';
            ?>
            <div class="col-carton">
            <label class="carton <?= $clase_ganador ?>" id="cartonLabel<?= $i ?>" for="carton<?= $i ?>">
                <div class="bingo-card">
                    <div class="bingo-header">BINGO MANÍA</div>
                    <span class="carton-label">Cartón No.</span>
                    <span class="carton-number"><?= $i ?></span>
                    <div class="bingo-subheader">
                        <span>B</span><span>I</span><span>N</span><span>G</span><span>O</span>
                    </div>
                    <div class="bingo-grid">
                        <?php 
                        // Obtener el patrón según el modo seleccionado
                        $patron = getPatronPorModo($modo_actual);
                        
                        for ($k = 0; $k < 25; $k++): ?>
                            <?php if ($k == 12): ?>
                                <div class="bingo-cell empty">🔵</div>
                            <?php else: ?>
                                <?php
                                    $numero_actual = $numeros[$k] ?? '';
                                    
                                    // Verificar si el número está sorteado Y si la posición está en el patrón
                                    $en_patron = in_array($k, $patron);
                                    $es_marcado = in_array($numero_actual, $numeros_sorteados) && $en_patron;
                                    
                                    // Determinar la letra de BINGO basada en el número
                                    $letra_bingo = obtenerLetraBingo($numero_actual);
                                    
                                    // Aplicar clase de celda en patrón para visualización
                                    $clase_base = $en_patron ? 'bingo-cell en-patron' : 'bingo-cell';
                                    $clase = $es_marcado ? $clase_base . ' marcado' : $clase_base;
                                ?>
                                <div class="<?= $clase ?>" data-numero="<?= $numero_actual ?>" data-letra="<?= $letra_bingo ?>"><?= $numero_actual ?></div>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="mt-2">
                    <button type="button" class="btn btn-success btn-sm seleccionar-ganador" data-carton="<?= $i ?>">
                        <?= $es_ganador ? '✓ Ganador' : 'Seleccionar' ?>
                    </button>
                    <?php if (!$es_ganador): ?>
                        <button type="button" class="btn btn-info btn-sm verificar-carton" data-carton="<?= $i ?>">
                            Verificar
                        </button>
                    <?php endif; ?>
                </div>

                <input type="checkbox" name="cartones[]" value="<?= $i ?>" id="carton<?= $i ?>" class="carton-checkbox">
            </label>
        </div>
        <?php endfor; ?>
    </div>

    <!-- Modal para mostrar todos los números sorteados -->
    <div class="modal fade" id="todosNumerosModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Todos los números sorteados</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="listaTodosNumeros" class="d-flex flex-wrap">
                        <?php foreach ($numeros_sorteados as $n): ?>
                            <?php $letra = obtenerLetraBingo($n); ?>
                            <span class='badge bg-success m-1'><?= $letra.$n ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<!-- Modal para verificación de cartón -->
<div class="modal fade" id="verificacionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-bingo">
        <div class="modal-content modal-verificacion">
            <div class="modal-header">
                <h5 class="modal-title">Verificación de Cartón <span id="numCartonVerificar"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="verificacion-flex-container">
                    <!-- Cartón de bingo -->
                    <div class="bingo-container">
                        <div id="cartonVerificacion"></div>
                    </div>
                    
                    <!-- Lista de números ganadores -->
                    <div class="numeros-ganadores">
                        <h4>Números del Patrón</h4>
                        <div class="lista-numeros-ganadores" id="numerosGanadoresList">
                            <!-- Aquí se cargarán dinámicamente los números ganadores -->
                        </div>
                    </div>
                </div>
                
                <!-- Resultado de verificación -->
                <div id="verificacionResultado" class="mt-3"></div>
                
                <!-- Botones de acción -->
                <div class="text-center mt-4">
                    <button type="button" class="btn btn-success seleccionar-verificado" data-carton="">
                        Confirmar como ganador
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>


<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


<?php
// Función PHP para obtener el patrón según el modo
function getPatronPorModo($modo) {
    // Posiciones del tablero 5x5:
    //  0  1  2  3  4
    //  5  6  7  8  9
    // 10 11 12 13 14
    // 15 16 17 18 19
    // 20 21 22 23 24
    
    $patrones = [
        // Patrones básicos
        'marco' => [0, 1, 2, 3, 4, 5, 9, 10, 14, 15, 19, 20, 21, 22, 23, 24],
        'marco_pequeno' => [6, 7, 8, 11, 13, 16, 17, 18], // Marco interior sin esquinas
        'esquinas' => [0, 4, 20, 24], // Solo las 4 esquinas
        'lleno' => array_diff(range(0, 24), [12]), // Todo excepto centro
        
        // Líneas horizontales
        'linea1' => [0, 1, 2, 3, 4], // Línea superior
        'linea2' => [5, 6, 7, 8, 9], // Segunda línea
        'linea3' => [10, 11, 12, 13, 14], // Línea central
        'linea4' => [15, 16, 17, 18, 19], // Cuarta línea
        'linea5' => [20, 21, 22, 23, 24], // Línea inferior
        'dos_lineas' => [0, 1, 2, 3, 4, 20, 21, 22, 23, 24], // Superior e inferior
        'tres_lineas' => [0, 1, 2, 3, 4, 10, 11, 12, 13, 14, 20, 21, 22, 23, 24], // 1, 3 y 5
        
        // Columnas verticales
        'columna_b' => [0, 5, 10, 15, 20],
        'columna_i' => [1, 6, 11, 16, 21],
        'columna_n' => [2, 7, 12, 17, 22],
        'columna_g' => [3, 8, 13, 18, 23],
        'columna_o' => [4, 9, 14, 19, 24],
        
        // Diagonales
        'diagonal1' => [0, 6, 12, 18, 24], // Principal (\)
        'diagonal2' => [4, 8, 12, 16, 20], // Secundaria (/)
        'x' => [0, 4, 6, 8, 12, 16, 18, 20, 24], // X completa
        
        // Letras - CORREGIDAS según imagen
        'letra_h' => [0, 4, 5, 9, 10, 11, 12, 13, 14, 15, 19, 20, 24], // H
        'letra_l' => [0, 5, 10, 15, 20, 21, 22, 23, 24], // L
        'letra_t' => [0, 1, 2, 3, 4, 7, 12, 17, 22], // T
        'letra_c' => [0, 1, 2, 3, 4, 5, 10, 15, 20, 21, 22, 23, 24], // C
        'letra_u' => [0, 4, 5, 9, 10, 14, 15, 19, 20, 21, 22, 23, 24], // U
        'letra_z' => [0, 1, 2, 3, 4, 8, 12, 16, 20, 21, 22, 23, 24], // Z
        
        // Números
        'numero_7' => [0, 1, 2, 3, 4, 8, 16, 20], // 7
        
        // Formas geométricas - CORREGIDAS
        'cruz' => [2, 7, 10, 11, 12, 13, 14, 17, 22], // Cruz +
        'diamante' => [1, 2, 3, 5, 6, 7, 8, 9, 10, 11, 13, 14, 16, 17, 18, 22], // Diamante ◊
        'corazon' => [1, 3, 5, 6, 7, 8, 9, 10, 11, 13, 14, 16, 17, 18, 22], // Corazón ♥
        'estrella' => [2, 6, 7, 8, 10, 11, 12, 13, 14, 16, 17, 18, 22], // Estrella ✦
        
        // Patrones especiales - CORREGIDOS según imagen
        'casa' => [2, 6, 8, 10, 11, 12, 13, 14, 15, 19, 20, 21, 22, 23, 24], // Casa 🏠
        'arbol' => [2, 6, 7, 8, 10, 11, 13, 14, 15, 16, 17, 18, 19, 22], // Árbol de Navidad 🎄
        'escalera' => [4, 8, 9, 13, 14, 16, 17, 18, 19, 20, 21, 22, 23, 24], // Escalera (diagonal)
        'reloj_arena' => [0, 1, 2, 3, 4, 6, 7, 8, 12, 16, 17, 18, 20, 21, 22, 23, 24], // ⏳
        'mariposa' => [1, 3, 5, 6, 8, 9, 11, 12, 13, 15, 16, 18, 19, 21, 23], // 🦋
        'silla' => [0, 5, 10, 11, 12, 13, 14, 15, 19, 20, 24], // 🪑
        'cactus' => [0, 2, 4, 5, 7, 9, 10, 11, 13, 14, 17, 22], // 🌵
        
        // Patrones de compatibilidad
        'h' => [0, 4, 5, 9, 10, 11, 12, 13, 14, 15, 19, 20, 24],
        'l' => [0, 5, 10, 15, 20, 21, 22, 23, 24],
        't' => [0, 1, 2, 3, 4, 7, 12, 17, 22],
        'doble_diagonal' => [0, 4, 6, 8, 12, 16, 18, 20, 24]
    ];
    
    return $patrones[$modo] ?? [];
}

/**
 * Genera un cartón de bingo con la estructura correcta BINGO:
 * - Columna B: números del 1 al 15
 * - Columna I: números del 16 al 30
 * - Columna N: números del 31 al 45 (con espacio libre en el centro)
 * - Columna G: números del 46 al 60
 * - Columna O: números del 61 al 75
 * 
 * @return array Array con 24 números (el centro se deja vacío)
 */
function generar_carton() {
    $carton = [];
    $columnas = [
        'B' => range(1, 15),    // 1-15
        'I' => range(16, 30),   // 16-30
        'N' => range(31, 45),   // 31-45
        'G' => range(46, 60),   // 46-60
        'O' => range(61, 75)    // 61-75
    ];
    
    // Desordenar cada rango de números
    foreach ($columnas as &$numeros) {
        shuffle($numeros);
    }
    
    // Seleccionar 5 números de cada columna (excepto N que serán 4 por el espacio libre)
    $numeros_por_columna = [
        'B' => array_slice($columnas['B'], 0, 5),
        'I' => array_slice($columnas['I'], 0, 5),
        'N' => array_slice($columnas['N'], 0, 4), // Columna N tiene 4 números (el centro es libre)
        'G' => array_slice($columnas['G'], 0, 5),
        'O' => array_slice($columnas['O'], 0, 5)
    ];
    
    // Construir el cartón en el orden adecuado (de arriba a abajo, columna por columna)
    $temp_carton = [];
    for ($fila = 0; $fila < 5; $fila++) {
        foreach (['B', 'I', 'N', 'G', 'O'] as $columna) {
            // Para la columna N, fila 2 (índice 2), dejamos espacio libre
            if ($columna == 'N' && $fila == 2) {
                $temp_carton[] = ''; // Espacio libre en el centro
            } else if ($columna == 'N' && $fila > 2) {
                // Para las filas después del centro en columna N, usamos índice -1
                $temp_carton[] = $numeros_por_columna[$columna][$fila - 1];
            } else {
                $temp_carton[] = $numeros_por_columna[$columna][$fila];
            }
        }
    }
    
    // Reorganizar el cartón por índices lineales como se usa en el código existente
    // 0  1  2  3  4
    // 5  6  7  8  9
    // 10 11 12 13 14
    // 15 16 17 18 19
    // 20 21 22 23 24
    $indices_reorganizados = [];
    for ($i = 0; $i < 5; $i++) {
        for ($j = 0; $j < 5; $j++) {
            $indices_reorganizados[] = $i * 5 + $j;
        }
    }
    
    foreach ($indices_reorganizados as $indice) {
        $valor = isset($temp_carton[$indice]) ? $temp_carton[$indice] : '';
        $carton[] = $valor;
    }
    
    return $carton;
}

?>