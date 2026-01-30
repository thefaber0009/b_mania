<?php
include("../includes/auth_check.php");
include("../includes/generate_cartones.php");

// Iniciar la sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Asegurar que la variable de sesión para cartones temporales esté definida
if (!isset($_SESSION['cartones_temp']) || !is_array($_SESSION['cartones_temp'])) {
    $_SESSION['cartones_temp'] = [];
}

// Asegurar que cartones esté definido
if (!isset($_SESSION['cartones']) || !is_array($_SESSION['cartones'])) {
    $_SESSION['cartones'] = [];
}

// Recuperamos el ID de la sala desde la URL (o usamos un valor predeterminado para demostración)
$id_sala = isset($_GET['sala']) ? $_GET['sala'] : 1;

// Nombre de la sala seleccionado
$salaSeleccionada = "Sala Bingo Tropical";

// Procesamiento de acciones de cartones
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    $accion = $_POST['accion'];
    
    if ($accion === 'seleccionar' && isset($_POST['id_carton'])) {
        $id_carton = $_POST['id_carton'];
        
        // Buscar el cartón en la lista de disponibles
        $carton_encontrado = false;
        foreach ($_SESSION['cartones'] as $num => $numeros) {
            if ($num == $id_carton) {
                $carton_encontrado = true;
                
                // Evitar duplicados
                $ya_seleccionado = false;
                foreach ($_SESSION['cartones_temp'] as $temp_carton) {
                    if ($temp_carton['id_carton'] == $id_carton) {
                        $ya_seleccionado = true;
                        break;
                    }
                }
                
                if (!$ya_seleccionado) {
                    // Agregar a la selección temporal
                    $_SESSION['cartones_temp'][] = [
                        'id_carton' => $id_carton,
                        'id_sala' => $id_sala,
                        'numero' => $id_carton,
                        'precio' => 5.00 // Precio fijo para este ejemplo
                    ];
                }
                break;
            }
        }
    } 
    elseif ($accion === 'quitar' && isset($_POST['id_carton'])) {
        $id_carton = $_POST['id_carton'];
        
        // Eliminar de la selección temporal
        foreach ($_SESSION['cartones_temp'] as $key => $temp_carton) {
            if ($temp_carton['id_carton'] == $id_carton) {
                unset($_SESSION['cartones_temp'][$key]);
                break;
            }
        }
        // Reindexar el array
        $_SESSION['cartones_temp'] = array_values($_SESSION['cartones_temp']);
    }
    elseif ($accion === 'confirmar' && isset($_POST['cartonesSeleccionados'])) {
        $cartones_ids = explode(',', $_POST['cartonesSeleccionados']);
        
        // Limpiar selección anterior
        $_SESSION['cartones_temp'] = [];
        
        // Agregar los cartones seleccionados
        foreach ($cartones_ids as $id_carton) {
            if (!empty($id_carton)) {
                $_SESSION['cartones_temp'][] = [
                    'id_carton' => $id_carton,
                    'id_sala' => $id_sala,
                    'numero' => $id_carton,
                    'precio' => 5.00 // Precio fijo para este ejemplo
                ];
            }
        }
        
        // Redirigir a la página de pago
        header("Location: procesar_pago.php");
        exit();
    }
}

// Calculamos el total de la selección actual
$total = 0;
foreach ($_SESSION['cartones_temp'] as $carton) {
    if ($carton['id_sala'] == $id_sala) {
        $total += $carton['precio'];
    }
}

// Contar cartones seleccionados para esta sala
$cartones_seleccionados_count = 0;
foreach ($_SESSION['cartones_temp'] as $carton) {
    if ($carton['id_sala'] == $id_sala) {
        $cartones_seleccionados_count++;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seleccionar Cartones - Bingo en Línea</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
        <link rel="stylesheet" href="seleccionar.css">
</head>
<body>

<!-- Barra Superior -->
<nav class="navbar d-flex justify-content-between">
    <div class="d-flex align-items-center">
        <button class="btn btn-link text-white d-md-none me-3 toggle-sidebar-btn">
            <i class="fas fa-bars"></i>
        </button>
        <h4 class="m-0">Bingo en Línea - Selección de Cartones</h4>
    </div>
    <div>
        <span class="badge bg-light text-primary rounded-pill">
            <i class="fas fa-user me-1"></i> <?= $_SESSION['username'] ?? 'Usuario' ?>
        </span>
    </div>
</nav>

<!-- Barra Lateral -->
<div class="sidebar" id="sidebar">
    <div class="logo">
        <img src="../assets/img/logo.png" alt="Logo">
    </div>
    <div class="sala-info">
        <h5><i class="fas fa-dice me-2"></i>Sala:</h5>
        <p><?= $salaSeleccionada ?></p>
        <hr>
        <h5><i class="fas fa-shopping-cart me-2"></i>Cartones Seleccionados:</h5>
        <div id="cartonesSeleccionadosLista">
            <?php if (empty($_SESSION['cartones_temp'])): ?>
                <p class="text-white-50">No has seleccionado ningún cartón todavía.</p>
            <?php else: ?>
                <?php foreach ($_SESSION['cartones_temp'] as $carton): ?>
                    <div class="carton-preview mb-2">
                        <div>
                            <strong class="text-white">Cartón #<?= $carton['numero'] ?></strong>
                            <div class="text-white-50">$<?= number_format($carton['precio'], 2) ?></div>
                        </div>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="accion" value="quitar">
                            <input type="hidden" name="id_carton" value="<?= $carton['id_carton'] ?>">
                            <button type="submit" class="btn btn-sm btn-light">
                                <i class="fas fa-times"></i>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
                <div class="d-flex justify-content-between text-white mt-3 mb-3">
                    <strong>Total:</strong>
                    <strong>$<?= number_format($total, 2) ?></strong>
                </div>
            <?php endif; ?>
        </div>
        <hr>
        <h5><i class="fas fa-credit-card me-2"></i>Método de Pago:</h5>
        <form action="procesar_pago.php" method="POST" id="cartonesForm">
            <select class="form-control mb-3" name="metodo" required>
                <option value="transferencia">Transferencia Bancaria</option>
                <option value="online">Pago en línea</option>
                <option value="paypal">PayPal</option>
            </select>
            <input type="hidden" id="cartonesSeleccionados" name="cartonesSeleccionados" value="">
            <input type="hidden" name="accion" value="confirmar">
            <button type="submit" class="btn btn-primary w-100">
                <i class="fas fa-check-circle me-2"></i>Confirmar Selección
            </button>
        </form>
    </div>
</div>

<!-- Botón para mostrar/ocultar sidebar en móvil -->
<button class="toggle-sidebar" id="toggleSidebar">
    <i class="fas fa-bars"></i>
</button>

<!-- Contador de cartones seleccionados -->
<div class="contador-cartones" id="contadorCartones">
    <i class="fas fa-ticket-alt"></i>
    Cartones seleccionados: <span class="badge" id="numeroCartones"><?= $cartones_seleccionados_count ?></span>
</div>

<!-- Contenido Principal -->
<div class="content">
    <h3 class="mb-4"><i class="fas fa-ticket-alt me-2"></i>Selecciona tus cartones</h3>
    
    <div class="row-cartones" id="cartonesContainer">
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

<script>
    // Agregar los eventos una vez que el DOM esté completamente cargado
    document.addEventListener('DOMContentLoaded', function() {
        // Capturar todos los cartones
        const cartones = document.querySelectorAll('.carton');
        const contadorElement = document.getElementById('numeroCartones');
        
        // Agregar evento de clic a cada cartón
        cartones.forEach(function(carton) {
            carton.addEventListener('click', function(e) {
                const cartonId = this.getAttribute('data-carton-id');
                const checkbox = document.getElementById(`carton${cartonId}`);
                
                // Si se hizo clic en un botón de quitar, no hacemos nada aquí
                if (e.target.closest('button')) {
                    return;
                }
                
                // Cambiar el estado del checkbox
                checkbox.checked = !checkbox.checked;
                
                // Actualizar la apariencia visual
                this.classList.toggle('selected', checkbox.checked);
                
                // Enviar una solicitud AJAX para actualizar la selección
                const formData = new FormData();
                formData.append('accion', checkbox.checked ? 'seleccionar' : 'quitar');
                formData.append('id_carton', cartonId);
                formData.append('id_sala', <?= $id_sala ?>);
                
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (response.ok) {
                        // Actualizar el contador
                        updateSelectedCartones();
                        
                        // Recargar la página para actualizar el estado
                        location.reload();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
            });
        });
        
        // Actualizar el campo oculto con los cartones seleccionados
        function updateSelectedCartones() {
            const seleccionados = [];
            const checkboxes = document.querySelectorAll('input[name="cartones[]"]:checked');
            
            checkboxes.forEach(function(checkbox) {
                seleccionados.push(checkbox.value);
            });
            
            document.getElementById('cartonesSeleccionados').value = seleccionados.join(',');
            
            // Actualizar contador
            contadorElement.textContent = seleccionados.length;
        }
        
        // Validar el formulario antes de enviar
        document.getElementById('cartonesForm').addEventListener('submit', function(e) {
            const checkboxes = document.querySelectorAll('input[name="cartones[]"]:checked');
            if (checkboxes.length === 0) {
                e.preventDefault();
                alert('Por favor, selecciona al menos un cartón antes de continuar.');
            } else {
                // Asegurar que el campo oculto tenga los valores actualizados
                updateSelectedCartones();
            }
        });
        
        // Manejo de sidebar en móvil
        const toggleSidebarBtn = document.getElementById('toggleSidebar');
        const sidebarElement = document.getElementById('sidebar');
        
        if (toggleSidebarBtn) {
            toggleSidebarBtn.addEventListener('click', function() {
                sidebarElement.classList.toggle('show');
            });
        }
        
        // También cerrar sidebar al hacer clic fuera de ella
        document.addEventListener('click', function(e) {
            if (window.innerWidth < 992 && 
                !e.target.closest('#sidebar') && 
                !e.target.closest('#toggleSidebar') && 
                sidebarElement.classList.contains('show')) {
                sidebarElement.classList.remove('show');
            }
        });
        
        // Llamar a updateSelectedCartones al cargar la página
        updateSelectedCartones();
    });
</script>

</body>
</html>