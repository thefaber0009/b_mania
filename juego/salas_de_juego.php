
<!DOCTYPE html>
<html>
<head>
    <title>Salas de Juego - Bingo Manía</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
       <link rel="stylesheet" href="../assets/css/salas_de_juego.css"> 
    <!-- Cargar el script ANTES del contenido -->
<script src="tu-archivo-javascript.js"></script>

<!-- O incluir la función directamente -->
<script>
function abrirPanelSala(salaId) {
    console.log('=== ABRIENDO PANEL DE SALA ===');
    console.log('ID recibido:', salaId, 'Tipo:', typeof salaId);
    
    if (!salaId || isNaN(parseInt(salaId)) || parseInt(salaId) <= 0) {
        console.error('❌ ID de sala inválido:', salaId);
        alert('Error: ID de sala inválido');
        return false;
    }
    
    const idSala = parseInt(salaId);
    const panelUrl = `panel_sala.php?id=${idSala}`;
    
    try {
        window.location.href = panelUrl;
        return true;
    } catch (error) {
        console.error('❌ Error en redirección:', error);
        alert('Error al abrir el panel: ' + error.message);
        return false;
    }
}
</script>


    
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="main-header">
        <div class="container">
            <h1 class="text-center mb-0">Gestión de Salas de Bingo</h1>
        </div>
    </div>

    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Salas de Juego</h2>
            <div class="search-container">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="search-input" id="searchSala" placeholder="Buscar sala...">
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="filtros-estado">
                <button class="filtro-btn active" data-filter="todos">Todas</button>
                <button class="filtro-btn" data-filter="activa">Activas</button>
                <button class="filtro-btn" data-filter="proceso">En proceso</button>
                <button class="filtro-btn" data-filter="inactiva">Inactivas</button>
            </div>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#crearSalaModal">
                    <i class="fas fa-plus"></i> Nueva Sala
                </button>
            </div>
        </div>

        <!-- Lista de salas -->
        <div class="row" id="salasList">
            <!-- Las salas se cargarán dinámicamente desde la base de datos -->
        </div>
    </div>

    <!-- Modal para crear sala -->
    <div class="modal fade" id="crearSalaModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Crear Nueva Sala</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre de la Sala</label>
                        <input type="text" class="form-control" id="nombreSala" placeholder="Ej: Sala Diamante">
                    </div>
                    
                    <label class="form-label">Tipo de Sala</label>
                    <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-3">
                        <!-- Primera fila de tipos de sala -->
                        <div class="col">
                            <div class="tipo-sala-option text-center" data-tipo="vip">
                                <i class="fas fa-gem"></i>
                                <h5>VIP</h5>
                                <p class="mb-0">Premio mayor, cartón premium</p>
                            </div>
                        </div>
                        <div class="col">
                            <div class="tipo-sala-option text-center" data-tipo="premium">
                                <i class="fas fa-crown"></i>
                                <h5>Premium</h5>
                                <p class="mb-0">Premio intermedio, alta calidad</p>
                            </div>
                        </div>
                        <div class="col">
                            <div class="tipo-sala-option text-center" data-tipo="estandar">
                                <i class="fas fa-ticket"></i>
                                <h5>Estándar</h5>
                                <p class="mb-0">Premio básico, económico</p>
                            </div>
                        </div>
                        <div class="col">
                            <div class="tipo-sala-option text-center" data-tipo="familiar">
                                <i class="fas fa-users"></i>
                                <h5>Familiar</h5>
                                <p class="mb-0">Para toda la familia, divertido</p>
                            </div>
                        </div>
                        <!-- Segunda fila de tipos de sala -->
                        <div class="col">
                            <div class="tipo-sala-option text-center" data-tipo="express">
                                <i class="fas fa-bolt"></i>
                                <h5>Express</h5>
                                <p class="mb-0">Partidas rápidas, premios ágiles</p>
                            </div>
                        </div>
                        <div class="col">
                            <div class="tipo-sala-option text-center" data-tipo="principiante">
                                <i class="fas fa-seedling"></i>
                                <h5>Principiante</h5>
                                <p class="mb-0">Ideal para nuevos jugadores</p>
                            </div>
                        </div>
                        <div class="col">
                            <div class="tipo-sala-option text-center" data-tipo="tematica">
                                <i class="fas fa-theater-masks"></i>
                                <h5>Temática</h5>
                                <p class="mb-0">Salas con temas especiales</p>
                            </div>
                        </div>
                        <div class="col">
                            <div class="tipo-sala-option text-center" data-tipo="especial">
                                <i class="fas fa-star"></i>
                                <h5>Especial</h5>
                                <p class="mb-0">Eventos exclusivos y limitados</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Campo para cantidad de cartones -->
                    <div class="mb-3 mt-3">
                        <label class="form-label">Cantidad de Cartones</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="cantidadCartones" placeholder="Ej: 100" min="1">
                            <span class="input-group-text"><i class="fas fa-ticket-alt"></i></span>
                        </div>
                        <small class="form-text text-muted">Número máximo de cartones disponibles para esta sala</small>
                    </div>
                    
                    <!-- Sección de Configuración Avanzada (colapsable) -->
                    <div class="mb-3">
                        <button class="btn btn-outline-secondary w-100 mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#configAvanzada" aria-expanded="false">
                            <i class="fas fa-cog me-2"></i>Configuración Avanzada
                            <i class="fas fa-chevron-down ms-2"></i>
                        </button>
                        <div class="collapse" id="configAvanzada">
                            <div class="card card-body">
                                <!-- Duración máxima -->
                                <div class="mb-3">
                                    <label class="form-label">Duración Máxima (minutos)</label>
                                    <input type="number" class="form-control" id="duracionMaxima" placeholder="Ej: 60" min="10">
                                    <small class="form-text text-muted">Tiempo máximo para completar todos los juegos en esta sala</small>
                                </div>
                                
                                <!-- Modalidad de jugadores -->
                                <div class="mb-3">
                                    <label class="form-label">Capacidad de Jugadores</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="capacidadJugadores" id="capacidadIlimitada" value="ilimitada" checked>
                                            <label class="form-check-label" for="capacidadIlimitada">
                                                Ilimitada
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="capacidadJugadores" id="capacidadLimitada" value="limitada">
                                            <label class="form-check-label" for="capacidadLimitada">
                                                Limitada
                                            </label>
                                        </div>
                                    </div>
                                    <div class="mt-2 collapse" id="limiteJugadoresContainer">
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-users"></i></span>
                                            <input type="number" class="form-control" id="limiteJugadores" placeholder="Ej: 50" min="2">
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Programación de sala -->
                                <div class="mb-3">
                                    <label class="form-label">Programación de la Sala</label>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label class="form-label small">Fecha de Inicio</label>
                                            <input type="datetime-local" class="form-control" id="fechaInicio">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small">¿Sala Recurrente?</label>
                                            <div class="input-group">
                                                <div class="form-check form-switch ms-2">
                                                    <input class="form-check-input" type="checkbox" id="salaRecurrente">
                                                    <label class="form-check-label" for="salaRecurrente">Activar</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="collapse mt-2" id="recurrenciaContainer">
                                        <div class="card card-body p-2">
                                            <div class="d-flex gap-2 flex-wrap">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="lun" id="recLunes">
                                                    <label class="form-check-label" for="recLunes">Lun</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="mar" id="recMartes">
                                                    <label class="form-check-label" for="recMartes">Mar</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="mie" id="recMiercoles">
                                                    <label class="form-check-label" for="recMiercoles">Mié</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="jue" id="recJueves">
                                                    <label class="form-check-label" for="recJueves">Jue</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="vie" id="recViernes">
                                                    <label class="form-check-label" for="recViernes">Vie</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="sab" id="recSabado">
                                                    <label class="form-check-label" for="recSabado">Sáb</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="dom" id="recDomingo">
                                                    <label class="form-check-label" for="recDomingo">Dom</label>
                                                </div>
                                            </div>
                                            <div class="mt-2">
                                                <label class="form-label small">Hora</label>
                                                <input type="time" class="form-control" id="horaRecurrencia">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sección de Combos de Cartones -->
                    <div class="mb-3">
                        <label class="form-label d-flex justify-content-between align-items-center">
                            <span>Combos de Cartones</span>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAgregarCombo">
                                <i class="fas fa-plus"></i> Agregar Combo
                            </button>
                        </label>
                        <div id="combosContainer">
                            <div class="combo-item card mb-2">
                                <div class="card-body p-2">
                                    <div class="d-flex gap-2 align-items-center">
                                        <div class="flex-grow-1">
                                            <div class="input-group input-group-sm mb-2">
                                                <span class="input-group-text">Nombre</span>
                                                <input type="text" class="form-control combo-nombre" placeholder="Ej: Combo básico">
                                            </div>
                                            <div class="d-flex gap-2">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text"><i class="fas fa-ticket-alt"></i></span>
                                                    <input type="number" class="form-control combo-cantidad" placeholder="Cantidad" min="2">
                                                </div>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text"><i class="fas fa-dollar-sign"></i></span>
                                                    <input type="number" class="form-control combo-precio" placeholder="Precio" min="0">
                                                </div>
                                                <button type="button" class="btn btn-sm btn-outline-danger eliminar-combo">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <small class="form-text text-muted">Configura paquetes de múltiples cartones a precios especiales</small>
                    </div>
                    
                    <div class="mt-3">
                        <label class="form-label">Modos de Juego con Precios</label>
                        <div class="modos-container" id="modosContainer">
                            <div class="modo-check">
                                <div class="d-flex align-items-center">
                                    <input type="checkbox" id="modo-marco" value="Marco Grande" class="modo-checkbox">
                                    <label for="modo-marco" class="ms-2">Marco Grande</label>
                                </div>
                                <input type="number" class="form-control precio-modo" placeholder="Precio" disabled>
                            </div>
                            <div class="modo-check">
                                <div class="d-flex align-items-center">
                                    <input type="checkbox" id="modo-h" value="Letra H" class="modo-checkbox">
                                    <label for="modo-h" class="ms-2">Letra H</label>
                                </div>
                                <input type="number" class="form-control precio-modo" placeholder="Precio" disabled>
                            </div>
                            <div class="modo-check">
                                <div class="d-flex align-items-center">
                                    <input type="checkbox" id="modo-l" value="Letra L" class="modo-checkbox">
                                    <label for="modo-l" class="ms-2">Letra L</label>
                                </div>
                                <input type="number" class="form-control precio-modo" placeholder="Precio" disabled>
                            </div>
                            <div class="modo-check">
                                <div class="d-flex align-items-center">
                                    <input type="checkbox" id="modo-t" value="Letra T" class="modo-checkbox">
                                    <label for="modo-t" class="ms-2">Letra T</label>
                                </div>
                                <input type="number" class="form-control precio-modo" placeholder="Precio" disabled>
                            </div>
                            <div class="modo-check">
                                <div class="d-flex align-items-center">
                                    <input type="checkbox" id="modo-x" value="Letra X" class="modo-checkbox">
                                    <label for="modo-x" class="ms-2">Letra X</label>
                                </div>
                                <input type="number" class="form-control precio-modo" placeholder="Precio" disabled>
                            </div>
                            <div class="modo-check">
                                <div class="d-flex align-items-center">
                                    <input type="checkbox" id="modo-esquinas" value="4 Esquinas" class="modo-checkbox">
                                    <label for="modo-esquinas" class="ms-2">4 Esquinas</label>
                                </div>
                                <input type="number" class="form-control precio-modo" placeholder="Precio" disabled>
                            </div>
                            <div class="modo-check">
                                <div class="d-flex align-items-center">
                                    <input type="checkbox" id="modo-lleno" value="Casa Llena" class="modo-checkbox">
                                    <label for="modo-lleno" class="ms-2">Casa Llena</label>
                                </div>
                                <input type="number" class="form-control precio-modo" placeholder="Precio" disabled>
                            </div>
                            <div class="modo-check">
                                <div class="d-flex align-items-center">
                                    <input type="checkbox" id="modo-linea1" value="1 Línea" class="modo-checkbox">
                                    <label for="modo-linea1" class="ms-2">1 Línea</label>
                                </div>
                                <input type="number" class="form-control precio-modo" placeholder="Precio" disabled>
                            </div>
                            <div class="modo-check">
                                <div class="d-flex align-items-center">
                                    <input type="checkbox" id="modo-linea2" value="2 Líneas" class="modo-checkbox">
                                    <label for="modo-linea2" class="ms-2">2 Líneas</label>
                                </div>
                                <input type="number" class="form-control precio-modo" placeholder="Precio" disabled>
                            </div>
                            <div class="modo-check">
                                <div class="d-flex align-items-center">
                                    <input type="checkbox" id="modo-zig-zag" value="Zig-Zag" class="modo-checkbox">
                                    <label for="modo-zig-zag" class="ms-2">Zig-Zag</label>
                                </div>
                                <input type="number" class="form-control precio-modo" placeholder="Precio" disabled>
                            </div>
                            <div class="modo-check">
                                <div class="d-flex align-items-center">
                                    <input type="checkbox" id="modo-piramide" value="Pirámide" class="modo-checkbox">
                                    <label for="modo-piramide" class="ms-2">Pirámide</label>
                                </div>
                                <input type="number" class="form-control precio-modo" placeholder="Precio" disabled>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3 mt-3">
                        <label class="form-label">Valor del Premio Total</label>
                        <input type="number" class="form-control" id="valorPremio" placeholder="Ej: 500000">
                    </div>

                    <!-- Resumen de modos y precios -->
                    <div class="card mt-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">Resumen de Configuración</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <h6 class="mb-2">Modos de Juego</h6>
                                    <div id="resumenModosPreciosContainer">
                                        <div class="text-center text-muted">
                                            <p>Selecciona modos y establece precios para ver el resumen</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="mb-2">Combos de Cartones</h6>
                                    <div id="resumenCombosContainer">
                                        <div class="text-center text-muted">
                                            <p>Configura combos para ver el resumen</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnCrearSala">Crear Sala</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Contenedor para el juego embebido -->
    <div id="juegoContainer"></div>

    <!-- Notificación -->
    <div class="notificacion" id="notificacion">Sala creada con éxito</div>
    <!-- Modal de confirmación para eliminar sala -->
    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirmar Eliminación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>¿Estás seguro de que deseas eliminar la sala <span id="nombreSalaEliminar"></span>?</p>
                    <p class="text-danger"><strong>Esta acción no se puede deshacer.</strong></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="btnConfirmarEliminar">Eliminar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/salas_de_juego.js"></script>
</body>
</html>