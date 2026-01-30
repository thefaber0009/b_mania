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
    <style>
         /* Estilo general del contenedor principal */
        .bingo-container {
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 10px;
        }

        /* Estilo mejorado para los cartones */
        .carton {
            display: block;
            width: 100%;
            margin-bottom: 15px;
            padding: 10px;
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
            position: relative;
        }

        .carton:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.2);
        }

        /* Estilizado para la tarjeta de bingo */
        .bingo-card {
            background: linear-gradient(135deg, #f5f7fa 0%, #e9eef2 100%);
            border: 2px solid #0d6efd;
            border-radius: 12px;
            padding: 8px;
            width: 100%;
        }

        .bingo-header {
            text-align: center;
            font-size: 1.1rem;
            font-weight: bold;
            color: #0d6efd;
            text-transform: uppercase;
            margin-bottom: 5px;
            background: rgba(13, 110, 253, 0.1);
            border-radius: 6px;
            padding: 3px 0;
        }

        .carton-label {
            font-size: 0.75rem;
            color: #6c757d;
            margin-right: 5px;
        }

        .carton-number {
            font-size: 0.9rem;
            font-weight: bold;
            color: #dc3545;
            background: rgba(220, 53, 69, 0.1);
            padding: 2px 6px;
            border-radius: 4px;
        }

        /* Estilo para las letras BINGO */
        .bingo-subheader {
            display: flex;
            justify-content: space-around;
            font-weight: bold;
            margin: 5px 0;
            color: #0d6efd;
            font-size: 0.9rem;
            background: rgba(13, 110, 253, 0.05);
            border-radius: 6px;
            padding: 2px 0;
        }

        /* Cuadrícula de números */
        .bingo-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 3px;
        }

        .bingo-cell {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            text-align: center;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 6px 2px;
            border-radius: 4px;
            position: relative;
            transition: all 0.2s;
        }

        .bingo-cell.empty {
            background-color: #d1ecf1;
            color: #0dcaf0;
            font-size: 1rem;
        }

        .bingo-cell.en-patron {
            background-color: #fff3cd;
            border: 1px dashed #ffc107;
        }

        .bingo-cell.marcado {
            background-color: #198754;
            color: white;
            transform: scale(1.05);
            box-shadow: 0 0 5px rgba(25, 135, 84, 0.5);
            z-index: 1;
        }

        /* Estilo para cartón ganador */
        .carton-ganador {
            border: 3px solid #198754 !important;
            box-shadow: 0 0 15px rgba(25, 135, 84, 0.7) !important;
            position: relative;
        }

        .carton-ganador::after {
            content: "¡GANADOR!";
            position: absolute;
            top: -10px;
            right: -10px;
            background-color: #198754;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 2;
        }

        /* Botones debajo del cartón */
        .mt-2 .btn {
            padding: 4px 8px;
            font-size: 0.75rem;
            border-radius: 4px;
            margin-right: 3px;
        }

        .seleccionar-ganador {
            font-weight: bold;
        }

        /* Estilo para checkboxes */
        .carton-checkbox {
            position: absolute;
            top: 10px;
            right: 10px;
            height: 18px;
            width: 18px;
            cursor: pointer;
        }

        /* Cinco cartones por fila */
        .row-cartones {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }

        .col-carton {
            width: 20%;
            padding: 0 10px;
            margin-bottom: 20px;
        }

        /* Responsividad */
        @media (max-width: 1400px) {
            .col-carton {
                width: 25%;
            }
        }

        @media (max-width: 1200px) {
            .col-carton {
                width: 33.33%;
            }
        }

        @media (max-width: 992px) {
            .col-carton {
                width: 33.33%;
            }
        }

        @media (max-width: 768px) {
            .col-carton {
                width: 50%;
            }
        }

        @media (max-width: 576px) {
            .col-carton {
                width: 100%;
            }
        }

        /* Estados de verificación */
        .bingo-cell.verificado {
            background-color: rgb(23, 255, 7);
            color: #000;
            font-weight: bold;
        }
        
        .badge.bg-success {
            font-family: monospace;
            min-width: 45px;
            text-align: center;
        }

        /* NUEVO ESTILO PARA EL TABLERO DE NÚMEROS */
        .bingo-board-container {
            margin: 20px 0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .bingo-board-header {
            display: flex;
            justify-content: space-between;
            background: #333;
            color: white;
            padding: 10px 15px;
        }

        .bingo-board-header h3 {
            margin: 0;
            font-size: 1.2rem;
        }

        .sorteo-options {
            background: #f0f0f0;
            padding: 10px 15px;
            border-bottom: 1px solid #ddd;
        }

        .sorteo-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .sorteo-tiempo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sorteo-action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .bingo-board {
            width: 100%;
            border-collapse: collapse;
        }

        .bingo-board-row {
            border-bottom: 1px solid #e9ecef;
        }

        .bingo-letter-cell {
            background-color: #0d6efd;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            width: 40px;
            text-align: center;
            padding: 8px;
        }

        .bingo-numbers-row {
            display: flex;
        }

        .bingo-number {
            flex: 1;
            text-align: center;
            padding: 10px 5px;
            font-weight: 500;
            border: 1px solid #e9ecef;
            transition: all 0.2s;
            cursor: pointer;
        }

        .bingo-number:hover {
            background-color: #f8f9fa;
        }

        .bingo-number.called {
            background-color: #198754;
            color: white;
            font-weight: bold;
        }

        .sorteo-actual-container {
            background: #003399;
            color: white;
            padding: 15px;
            text-align: center;
            border-bottom: 2px solid #001f5c;
        }

        .sorteo-actual-numero {
            width: 80px;
            height: 80px;
            background: white;
            color: #333;
            border-radius: 50%;
            font-size: 2rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
        }

        .action-button {
            background: #0c58a6;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 8px 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .action-button:hover {
            background: #0a4c8f;
        }

        .action-button.primary {
            background: #198754;
        }

        .action-button.primary:hover {
            background: #146c43;
        }

        .bingo-game-info {
            display: flex;
            justify-content: space-between;
            padding: 10px 15px;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
        }

        /* Contenedor del modal */
.modal-verificacion .modal-dialog {
    max-width: 600px;
    margin: auto;
}

.modal-verificacion .modal-content {
    border-radius: 12px;
    box-shadow: 0 0 20px rgba(0,0,0,0.2);
    padding: 20px;
    background-color: #fefefe;
}

/* Cartón dentro del modal */
/* Nuevos estilos para la verificación de cartones */
    .bingo-cell.verificado {
        background-color:rgb(23, 255, 7); /* Amarillo para números verificados */
        color: #000;
        font-weight: bold;
    }
    .carton-ganador {
        border: 3px solid #28a745 !important;
        box-shadow: 0 0 10px rgba(40, 167, 69, 0.5);
    }
    .modal-bingo {
        max-width: 90%;
        margin: 10px auto;
    }
    .modal-verificacion .bingo-card {
        margin: 0 auto;
        transform: scale(0.9); /* Cartón más pequeño */
        transform-origin: top center;
        margin-bottom: 20px;
    }
    #verificacionResultado {
        font-size: 1.2rem;
        font-weight: bold;
        text-align: center;
        margin: 20px 0;
    }
    /* Tooltip para mostrar todos los números sorteados */
    .tooltip-numeros {
        cursor: pointer;
        position: relative;
    }
    /* Estilos para las letras del bingo */
    .verificado:before {
        content: attr(data-letra);
        font-size: 0.7em;
        position: absolute;
        top: 2px;
        left: 2px;
    }
    
    .badge.bg-success {
        font-family: monospace;
        min-width: 45px;
        text-align: center;
    }

    /* Mejor diseño del modal de verificación */
    /* Contenedor del modal */
  /* Nuevos estilos para la verificación de cartones */

/* Estilos mejorados para el modal de verificación */
.modal-verificacion .modal-dialog {
    max-width: 900px;
    margin: auto;
}

.modal-verificacion .modal-content {
    border-radius: 12px;
    box-shadow: 0 0 20px rgba(0,0,0,0.2);
    padding: 20px;
    background-color: #fefefe;
}

/* Contenedor flexible para cartón y números ganadores */
.verificacion-flex-container {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}

/* Lista de números ganadores */
.numeros-ganadores {
    flex: 0 0 350px;
    background: #f8f9fa;
    border-radius: 10px;
    padding: 15px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    max-height: 500px;
    overflow-y: auto;
}

.numeros-ganadores h4 {
    color: #007bff;
    margin-bottom: 15px;
    text-align: center;
    border-bottom: 1px solid #dee2e6;
    padding-bottom: 8px;
}

.lista-numeros-ganadores {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 15px;
}

.numero-ganador {
    background: #28a745;
    color: white;
    font-weight: bold;
    padding: 5px 10px;
    border-radius: 5px;
    min-width: 50px;
    text-align: center;
}

/* Estilo para números que están en el patrón pero no han sido sorteados aún */
.numero-ganador.bg-secondary {
    background: #6c757d !important;
    opacity: 0.7;
}

/* Estilo para todos los números sorteados */
.lista-todos-numeros {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 10px;
}

.numero-sorteado {
    background: #f0f0f0;
    color: #333;
    padding: 3px 8px;
    border-radius: 4px;
    min-width: 45px;
    text-align: center;
    font-size: 0.85em;
    transition: all 0.2s;
}

.numero-sorteado:hover {
    transform: scale(1.1);
}

/* Números que están en el cartón */
.numero-sorteado.en-carton {
    background: #007bff;
    color: white;
}

/* Números que además están en el patrón del cartón */
.numero-sorteado.en-patron-carton {
    background: #28a745;
    color: white;
    font-weight: bold;
}

/* Cartón dentro del modal */
.modal-verificacion .bingo-container {
    flex: 1 1 400px;
    display: flex;
    justify-content: center;
}

.modal-verificacion .bingo-card {
    background: #ffffff;
    border: 2px solid #007bff;
    border-radius: 10px;
    padding: 15px;
    width: 100%;
    max-width: 400px;
    margin: 0 auto;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.modal-verificacion .bingo-header {
    text-align: center;
    font-size: 1.3rem;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 10px;
}

.modal-verificacion .bingo-subheader {
    display: flex;
    justify-content: space-around;
    font-weight: bold;
    margin-bottom: 10px;
    font-size: 1.1rem;
}

.modal-verificacion .bingo-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 6px;
}

.modal-verificacion .bingo-cell {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    text-align: center;
    font-weight: bold;
    font-size: 0.9rem;
    padding: 8px;
    border-radius: 5px;
    position: relative;
}

.modal-verificacion .bingo-cell.marcado {
    background-color: #28a745;
    color: #fff;
}

.modal-verificacion .bingo-cell.verificado {
    background-color: #ffc107;
    color: #000;
}

/* Nuevos estilos para celdas que están en el patrón pero no han sido sorteadas */
.modal-verificacion .bingo-cell.en-patron {
    background-color: #e9ecef;
    border: 2px dashed #6c757d;
}

.modal-verificacion .bingo-cell.empty {
    background-color: #d1ecf1;
    color: #17a2b8;
}

/* Resultado de la verificación */
#verificacionResultado {
    text-align: center;
    font-size: 1.1rem;
    margin-top: 15px;
}
/* Leyenda para los colores */
.leyenda-verificacion {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    font-size: 0.85rem;
}

.muestra-color {
    display: inline-block;
    width: 20px;
    height: 12px;
    margin-right: 4px;
    border-radius: 2px;
    vertical-align: middle;
    background-color: #f0f0f0;
}

.muestra-color.bg-success {

    background-color: #28a745;
}

.muestra-color.bg-secondary {
    background-color: #6c757d;
}

.muestra-color.en-patron-carton {
    background-color: #28a745;
}

.muestra-color.en-carton {
    background-color: #007bff;
}
    </style>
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
<script>
let intervalo = null;
let tiempoRestante = 5;
const autoBtn = document.getElementById("autoBtn");
const continuarSorteoBtn = document.getElementById("continuarSorteoBtn");
const timerDisplay = document.getElementById("timerDisplay");
const numerosSorteadosDiv = document.getElementById("numerosSorteados");
const modoJuego = document.getElementById("modoJuego");
const imgModo = document.getElementById("imgModo");
const modoHidden = document.getElementById("modoHidden");
const estadoJuego = document.getElementById("estadoJuego");
let juegoPausado = false;

// Verificar si el sorteo automático estaba activo antes del reload
if (sessionStorage.getItem("sorteoAutomatico") === "true" && 
    !sessionStorage.getItem("juegoPausado")) {
    iniciarSorteo(); // Reanudar automáticamente
    estadoJuego.style.display = "block";
}

// Actualizar el modo cuando cambia el selector
modoJuego.addEventListener("change", () => {
    imgModo.src = `../assets/img/${modoJuego.value}.png`;
    modoHidden.value = modoJuego.value;
    
    // Guardar el modo seleccionado en sesión mediante Ajax
    fetch("guardar_modo.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
        },
        body: `modo=${modoJuego.value}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            // Recargar la página para aplicar el nuevo modo
            location.reload();
        }
    });
});

// Click en todos los números sorteados
numerosSorteadosDiv.addEventListener("click", () => {
    const modal = new bootstrap.Modal(document.getElementById('todosNumerosModal'));
    modal.show();
});

autoBtn.addEventListener("click", () => {
    if (intervalo) {
        detenerSorteo();
    } else {
        iniciarSorteo();
    }
});

continuarSorteoBtn.addEventListener("click", () => {
    // Eliminar el estado de juego pausado
    sessionStorage.removeItem("juegoPausado");
    sessionStorage.removeItem("cartonGanador");
    juegoPausado = false;
    
    // Ocultar botón de continuar y mostrar el estado del juego
    continuarSorteoBtn.style.display = "none";
    estadoJuego.style.display = "block";
    
    // Continuar con el sorteo automático si estaba activo
    iniciarSorteo();
    
    // Enviar petición al servidor para continuar
    fetch("continuar_juego.php", {
        method: "POST"
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            location.reload();
        }
    });
});

function iniciarSorteo() {
    autoBtn.textContent = "Detener sorteo automático";
    tiempoRestante = 5;
    sessionStorage.setItem("sorteoAutomatico", "true");
    estadoJuego.style.display = "block";

    timerDisplay.textContent = `Próximo número en: ${tiempoRestante}s`;

    intervalo = setInterval(() => {
        tiempoRestante--;
        timerDisplay.textContent = `Próximo número en: ${tiempoRestante}s`;

        if (tiempoRestante <= 0) {
            sacarNumero();
            tiempoRestante = 5;
        }
    }, 1000);
}

function detenerSorteo() {
    clearInterval(intervalo);
    intervalo = null;
    autoBtn.textContent = "Iniciar sorteo automático";
    timerDisplay.textContent = "";
    sessionStorage.removeItem("sorteoAutomatico");
}

function pausarJuego(cartonId) {
    detenerSorteo();
    juegoPausado = true;
    sessionStorage.setItem("juegoPausado", "true");
    sessionStorage.setItem("cartonGanador", cartonId);
    continuarSorteoBtn.style.display = "inline-block";
    estadoJuego.style.display = "none";
}

function sacarNumero() {
    const modo = modoJuego.value;

    fetch("marcar_numero.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "XMLHttpRequest"
        },
        body: `modo=${modo}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            // Recargar para reflejar los cambios
            location.reload();
        } else if (data.status === "fin") {
            detenerSorteo();
            alert(data.mensaje);
        }
    })
    .catch(err => {
        console.error("Error:", err);
        detenerSorteo();
        alert("Error al obtener nuevo número.");
    });
}


// Modificación 1: Cambiar la función verificarGanador para detectar múltiples ganadores

// Reemplazar la función verificarGanador en el script de JavaScript
function verificarGanador() {
    const modo = modoJuego.value;
    const patron = getPatronPorModoJS(modo);
    let cartonesGanadores = [];
    
    for (let i = 1; i <= 100; i++) {
        const carton = document.querySelector(`#cartonLabel${i} .bingo-grid`);
        if (!carton) continue;
        
        const celdas = Array.from(carton.querySelectorAll(".bingo-cell"));
        let todasMarcadas = true;
        
        // Verificar si todas las celdas que forman parte del patrón están marcadas
        patron.forEach(indice => {
            if (indice === 12) return; // Saltamos la celda central
            const celda = celdas[indice];
            if (celda && !celda.classList.contains('marcado')) {
                todasMarcadas = false;
            }
        });
        
        if (todasMarcadas && patron.length > 0) {
            cartonesGanadores.push(i);
        }
    }
    
    // Si hay ganadores, pausar el juego y mostrar alerta
    if (cartonesGanadores.length > 0) {
        pausarJuego(cartonesGanadores);
        
        const listaGanadores = cartonesGanadores.join(', ');
        const mensajeGanadores = cartonesGanadores.length === 1 ? 
            `🎉 ¡Cartón ganador encontrado: #${listaGanadores} con el patrón ${modo.toUpperCase()}! ¿Confirmar como ganador?` :
            `🎉 ¡Múltiples cartones ganadores encontrados: #${listaGanadores} con el patrón ${modo.toUpperCase()}! ¿Confirmar estos ganadores?`;
            
        if (confirm(mensajeGanadores)) {
            confirmarGanadores(cartonesGanadores, modo);
        } else {
            continuarSorteoBtn.click(); // Continuar automáticamente si no se confirma
        }
    }
}

// Modificación 2: Actualizar la función pausarJuego para manejar múltiples ganadores
function pausarJuego(cartonesIds) {
    detenerSorteo();
    juegoPausado = true;
    sessionStorage.setItem("juegoPausado", "true");
    sessionStorage.setItem("cartonesGanadores", JSON.stringify(Array.isArray(cartonesIds) ? cartonesIds : [cartonesIds]));
    continuarSorteoBtn.style.display = "inline-block";
    estadoJuego.style.display = "none";
}

// Modificación 3: Nueva función para confirmar múltiples ganadores
function confirmarGanadores(cartonesIds, modo) {
    // Convertir a array si no lo es
    cartonesIds = Array.isArray(cartonesIds) ? cartonesIds : [cartonesIds];
    
    // Reportar los ganadores al servidor
    fetch("registrar_ganador.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify({
            cartones: cartonesIds,
            modo: modo
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            const mensaje = cartonesIds.length === 1 ?
                `Ganador confirmado: Cartón No. ${cartonesIds[0]}` :
                `Ganadores confirmados: Cartones No. ${cartonesIds.join(', ')}`;
                
            alert(mensaje);
            location.reload();
        }
    });
}

// Modificación 4: Actualizar el código para mostrar múltiples ganadores en el DOM
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(verificarGanador, 1000);
    
    // Si hay un juego pausado, mostrar el botón continuar
    if (sessionStorage.getItem("juegoPausado")) {
        continuarSorteoBtn.style.display = "inline-block";
        estadoJuego.style.display = "none";
        
        // Obtener y resaltar visualmente todos los cartones ganadores
        const cartonesGanadores = JSON.parse(sessionStorage.getItem("cartonesGanadores") || "[]");
        cartonesGanadores.forEach(cartonId => {
            const cartonLabel = document.getElementById(`cartonLabel${cartonId}`);
            if (cartonLabel) {
                cartonLabel.classList.add('carton-ganador');
                
                // Actualizar el botón para mostrar que es un ganador
                const btn = cartonLabel.querySelector('.seleccionar-ganador');
                if (btn) {
                    btn.textContent = '✓ Ganador';
                }
            }
        });
    }
    
    // Configurar verificación de cartones
    document.querySelectorAll(".verificar-carton").forEach(btn => {
        btn.addEventListener("click", (e) => {
            e.stopPropagation(); // Evitar que el evento llegue al label
            const cartonId = btn.dataset.carton;
            mostrarVerificacion(cartonId);
        });
    });
});

// Modificación 5: Actualizar la función seleccionarGanador para manejar múltiples ganadores
function seleccionarGanador(cartonId) {
    // Convertir a array si no es ya un array
    const cartones = Array.isArray(cartonId) ? cartonId : [cartonId];
    pausarJuego(cartones);
    
    fetch("seleccionar_ganador.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            cartones: cartones
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            const mensaje = cartones.length === 1 ?
                `Ganador confirmado: Cartón No. ${cartones[0]}` :
                `Ganadores confirmados: Cartones No. ${cartones.join(', ')}`;
                
            alert(mensaje);
            location.reload();
        } else {
            alert("Error al seleccionar el ganador.");
        }
    });
}

function confirmarGanador(cartonId, modo) {
    // Reportar el ganador al servidor
    fetch("registrar_ganador.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
        },
        body: `carton=${cartonId}&modo=${modo}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            alert(`Ganador confirmado: Cartón No. ${cartonId}`);
            location.reload();
        }
    });
}

// Versión JavaScript de getPatronPorModo
function getPatronPorModoJS(modo) {
    const patrones = {
        // Patrones básicos
        marco: [0, 1, 2, 3, 4, 5, 9, 10, 14, 15, 19, 20, 21, 22, 23, 24],
        marco_pequeno: [6, 7, 8, 11, 13, 16, 17, 18],
        esquinas: [0, 4, 20, 24],
        lleno: [...Array(25).keys()].filter(i => i !== 12),
        
        // Líneas horizontales
        linea1: [0, 1, 2, 3, 4],
        linea2: [5, 6, 7, 8, 9],
        linea3: [10, 11, 12, 13, 14],
        linea4: [15, 16, 17, 18, 19],
        linea5: [20, 21, 22, 23, 24],
        dos_lineas: [0, 1, 2, 3, 4, 20, 21, 22, 23, 24],
        tres_lineas: [0, 1, 2, 3, 4, 10, 11, 12, 13, 14, 20, 21, 22, 23, 24],
        
        // Columnas verticales
        columna_b: [0, 5, 10, 15, 20],
        columna_i: [1, 6, 11, 16, 21],
        columna_n: [2, 7, 12, 17, 22],
        columna_g: [3, 8, 13, 18, 23],
        columna_o: [4, 9, 14, 19, 24],
        
        // Diagonales
        diagonal1: [0, 6, 12, 18, 24],
        diagonal2: [4, 8, 12, 16, 20],
        x: [0, 4, 6, 8, 12, 16, 18, 20, 24],
        
        // Letras - CORREGIDAS
        letra_h: [0, 4, 5, 9, 10, 11, 12, 13, 14, 15, 19, 20, 24],
        letra_l: [0, 5, 10, 15, 20, 21, 22, 23, 24],
        letra_t: [0, 1, 2, 3, 4, 7, 12, 17, 22],
        letra_c: [0, 1, 2, 3, 4, 5, 10, 15, 19, 20, 21, 22, 23],
        letra_u: [0, 4, 5, 9, 10, 14, 15, 19, 20, 21, 22, 23, 24],
        letra_z: [0, 1, 2, 3, 4, 8, 12, 16, 20, 21, 22, 23, 24],
        
        // Números
        numero_7: [0, 1, 2, 3, 4, 8, 16, 20],
        
        // Formas - CORREGIDAS
        cruz: [2, 7, 10, 11, 12, 13, 14, 17, 22],
        diamante: [1, 2, 3, 5, 6, 7, 8, 9, 10, 11, 13, 14, 16, 17, 18, 22],
        corazon: [1, 3, 5, 6, 7, 8, 9, 10, 11, 13, 14, 16, 17, 18, 22],
        estrella: [2, 6, 7, 8, 10, 11, 12, 13, 14, 16, 17, 18, 22],
        
        // Patrones especiales - CORREGIDOS
        casa: [2, 6, 8, 10, 11, 12, 13, 14, 15, 20, 21, 22, 23, 24, 25],
        arbol: [2, 6, 7, 8, 10, 11, 13, 14, 15, 16, 17, 18, 19, 22],
        escalera: [4, 8, 9, 13, 14, 16, 17, 18, 19, 20, 21, 22, 23, 24],
        reloj_arena: [0, 1, 2, 3, 4, 6, 7, 8, 12, 16, 17, 18, 20, 21, 22, 23, 24],
        mariposa: [1, 3, 5, 6, 8, 9, 11, 12, 13, 15, 16, 18, 19, 21, 23],
        silla: [0, 5, 10, 11, 12, 13, 14, 15, 19, 20, 24],
        cactus: [0, 2, 4, 5, 7, 9, 10, 11, 13, 14, 17, 22],
        
        // Compatibilidad
        h: [0, 4, 5, 9, 10, 11, 12, 13, 14, 15, 19, 20, 24],
        l: [0, 5, 10, 15, 20, 21, 22, 23, 24],
        t: [0, 1, 2, 3, 4, 7, 12, 17, 22],
        doble_diagonal: [0, 4, 6, 8, 12, 16, 18, 20, 24]
    };

    return patrones[modo] || [];
}

// Función JavaScript para determinar la letra del bingo basada en el número
function obtenerLetraBingoJS(numero) {
    if (numero >= 1 && numero <= 15) return 'B';
    if (numero >= 16 && numero <= 30) return 'I';
    if (numero >= 31 && numero <= 45) return 'N';
    if (numero >= 46 && numero <= 60) return 'G';
    if (numero >= 61 && numero <= 75) return 'O';
    return '';
}

// Verificar ganadores después de cargar la página
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(verificarGanador, 1000);
    
    // Si hay un juego pausado, mostrar el botón continuar
    if (sessionStorage.getItem("juegoPausado")) {
        continuarSorteoBtn.style.display = "inline-block";
        estadoJuego.style.display = "none";
    }
    
    // Configurar verificación de cartones
    document.querySelectorAll(".verificar-carton").forEach(btn => {
        btn.addEventListener("click", (e) => {
            e.stopPropagation(); // Evitar que el evento llegue al label
            const cartonId = btn.dataset.carton;
            mostrarVerificacion(cartonId);
        });
    });
});


// Función para mostrar la verificación de un cartón
function mostrarVerificacion(cartonId) {
    const cartonOriginal = document.querySelector(`#cartonLabel${cartonId} .bingo-card`);
    if (!cartonOriginal) return;
    
    // Obtener el modo actual y el patrón correspondiente
    const modo = modoJuego.value;
    const patron = getPatronPorModoJS(modo);
    
    // Obtener todos los números sorteados
    const numSorteados = Array.from(document.querySelectorAll('#listaTodosNumeros .badge'))
        .map(badge => {
            return parseInt(badge.textContent.replace(/[BINGO]/g, ''));
        });
    
    // Clonar el cartón para mostrarlo en el modal
    const cartonClone = cartonOriginal.cloneNode(true);
    
    // Obtener los números del cartón
    const celdasCarton = Array.from(cartonOriginal.querySelectorAll('.bingo-cell:not(.empty)'));
    const numerosCarton = celdasCarton.map((celda, index) => {
        return {
            indice: index,
            numero: parseInt(celda.textContent),
            enPatron: patron.includes(index)
        };
    });
    
    // Variables para contar y registrar los números
    let numerosCorrectos = 0;
    let totalNumeros = celdasCarton.length;
    
    // Crear un mapa de números del cartón para buscar rápidamente
    const mapaNumeros = {};
    numerosCarton.forEach(item => {
        if (!isNaN(item.numero)) {
            mapaNumeros[item.numero] = item;
        }
    });
    
    // Crear array con todos los números que forman parte del patrón en este cartón
    const numerosEnPatron = numerosCarton.filter(item => item.enPatron && !isNaN(item.numero))
        .map(item => {
            return {
                indice: item.indice,
                numero: item.numero,
                letra: obtenerLetraBingoJS(item.numero),
                sorteado: numSorteados.includes(item.numero)
            };
        });
    
    // Actualizar las celdas del clon para el modal
    const celdasClon = cartonClone.querySelectorAll('.bingo-cell:not(.empty)');
    celdasClon.forEach((celda, index) => {
        const numero = parseInt(celda.textContent);
        if (isNaN(numero)) return;
        
        const letra = obtenerLetraBingoJS(numero);
        celda.setAttribute('data-letra', letra);
        
        // Verificar si el número está sorteado
        const estaSorteado = numSorteados.includes(numero);
        if (estaSorteado) {
            celda.classList.add('verificado');
            numerosCorrectos++;
            
            // Si además está en el patrón, marcarlo especialmente
            if (patron.includes(index)) {
                celda.classList.add('marcado');
            }
        }
        // Resaltar todos los números que están en el patrón (sorteados o no)
        else if (patron.includes(index)) {
            celda.classList.add('en-patron');
        }
    });
    
    // Actualizar el modal con la información
    document.getElementById('numCartonVerificar').textContent = cartonId;
    document.getElementById('cartonVerificacion').innerHTML = '';
    document.getElementById('cartonVerificacion').appendChild(cartonClone);
    
    // Calcular cuántos números del patrón han sido sorteados
    const numerosPatronSorteados = numerosEnPatron.filter(item => item.sorteado).length;
    const totalNumerosPatron = numerosEnPatron.length;
    const porcentajePatron = totalNumerosPatron > 0 ? Math.round((numerosPatronSorteados / totalNumerosPatron) * 100) : 0;
    
    // Mostrar resultado de la verificación
    const porcentajeTotal = Math.round((numerosCorrectos / totalNumeros) * 100);
    document.getElementById('verificacionResultado').innerHTML = `
        <div class="alert alert-info">
            <strong>Verificación del cartón:</strong> <span class="text-success">${numerosCorrectos}</span> de <span class="text-primary">${totalNumeros}</span> números sorteados (${porcentajeTotal}%)
            <br>
            <strong>Progreso del patrón:</strong> <span class="text-success">${numerosPatronSorteados}</span> de <span class="text-primary">${totalNumerosPatron}</span> números del patrón sorteados (${porcentajePatron}%)
        </div>
    `;
    
    // Actualizar botón para confirmar ganador
    const btnConfirmar = document.querySelector('.seleccionar-verificado');
    btnConfirmar.dataset.carton = cartonId;
    btnConfirmar.disabled = (numerosPatronSorteados < totalNumerosPatron);
    
    // Construir la lista de números sorteados, resaltando los que están en el cartón
    const numerosSorteadosOrdenados = [...numSorteados].sort((a, b) => a - b);
    
    // Llenar la lista de números ganadores
    const numerosGanadoresList = document.getElementById('numerosGanadoresList');
    numerosGanadoresList.innerHTML = '';
    
    // Agregar encabezado con estadísticas
    numerosGanadoresList.innerHTML = `
        <div class="text-center mb-3">
            <strong>${numerosPatronSorteados}/${totalNumerosPatron}</strong> números del patrón sorteados
        </div>
        <div class="mb-3 fw-bold">Números del patrón en este cartón:</div>
    `;
    
    // Primero agregamos los números que forman parte del patrón en este cartón
    numerosEnPatron.sort((a, b) => a.numero - b.numero).forEach(item => {
        const numeroSpan = document.createElement('span');
        numeroSpan.className = item.sorteado ? 'numero-ganador' : 'numero-ganador bg-secondary';
        numeroSpan.textContent = `${item.letra}-${item.numero}`;
        numerosGanadoresList.appendChild(numeroSpan);
    });
    
    // Agregar sección de todos los números sorteados
    numerosGanadoresList.innerHTML += `
        <div class="mt-4 mb-2 fw-bold">Todos los números sorteados:</div>
        <div class="lista-todos-numeros">
            ${numerosSorteadosOrdenados.map(num => {
                const letra = obtenerLetraBingoJS(num);
                const estaEnCarton = mapaNumeros[num] !== undefined;
                const estaEnPatron = estaEnCarton && mapaNumeros[num].enPatron;
                
                let clase = 'numero-sorteado';
                if (estaEnPatron) {
                    clase += ' en-patron-carton';
                } else if (estaEnCarton) {
                    clase += ' en-carton';
                }
                
                return `<span class="${clase}" title="${estaEnPatron ? 'En patrón y cartón' : (estaEnCarton ? 'En cartón' : 'No está en el cartón')}">${letra}-${num}</span>`;
            }).join('')}
        </div>
        <div class="mt-3 text-center">
            <div class="leyenda-verificacion">
                <span class="muestra-color bg-success"></span> Número sorteado en patrón
                <span class="muestra-color bg-secondary"></span> Número en patrón no sorteado
            </div>
            <div class="leyenda-verificacion mt-2">
                <span class="muestra-color en-patron-carton"></span> Número sorteado en patrón del cartón
                <span class="muestra-color en-carton"></span> Número sorteado en cartón
                <span class="muestra-color"></span> Número sorteado
            </div>
        </div>
    `;
    
    // Mostrar modal
    const modal = new bootstrap.Modal(document.getElementById('verificacionModal'));
    modal.show();
}

// Agregar event listeners para los botones de seleccionar ganador
document.querySelectorAll(".seleccionar-ganador").forEach(btn => {
    btn.addEventListener("click", (e) => {
        e.stopPropagation(); // Evitar que el evento llegue al label
        const cartonId = btn.dataset.carton;
        if (confirm(`¿Confirmar Cartón No. ${cartonId} como ganador?`)) {
            seleccionarGanador(cartonId);
        }
    });
});

// Agregar event listener para el botón de confirmar desde la verificación
document.querySelector(".seleccionar-verificado").addEventListener("click", (e) => {
    const cartonId = e.target.dataset.carton;
    seleccionarGanador(cartonId);
    
    // Cerrar el modal
    const modalEl = document.getElementById('verificacionModal');
    const modal = bootstrap.Modal.getInstance(modalEl);
    modal.hide();
});

function seleccionarGanador(cartonId) {
    // Pausar el juego antes de seleccionar
    pausarJuego(cartonId);
    
    fetch("seleccionar_ganador.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: `carton_id=${cartonId}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            alert(`Ganador confirmado: Cartón No. ${cartonId}`);
            location.reload();
        } else {
            alert("Error al seleccionar el ganador.");
        }
    });
}
</script>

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