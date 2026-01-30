// Variables globales
let timerInterval;
let cartonesUsuario = window.cartonesUsuario || [];
let cartonesReservados = window.cartonesReservados || [];
let historialCompras = window.historialCompras || [];
let salasDisponibles = window.salasDisponibles || [];
let combosDisponibles = window.combosDisponibles || [];
let estadisticasJuego = window.estadisticasJuego || {};
let comboSeleccionado = null;

// Inicialización
document.addEventListener('DOMContentLoaded', function() {
    console.log('Panel de usuario cargado - Juego Bingo');
    
    // Actualizar hora actual cada segundo
    actualizarHora();
    setInterval(actualizarHora, 1000);
    
    // Cargar datos iniciales
    cargarCartones();
    cargarSalas();
    cargarHistorial();
    cargarResumenCompra();
    
    // Configurar eventos de combos
    configurarEventosCombos();
    
    // Iniciar temporizador si hay cartones reservados
    if (cartonesReservados.length > 0) {
        iniciarTemporizador();
    }
    
    // Configurar eventos
    configurarEventos();
    
    // Actualizar datos cada 30 segundos
    setInterval(actualizarDatos, 30000);
});

// Cargar cartones en la interfaz
function cargarCartones() {
    const container = document.getElementById('cartonesContainer');
    if (!container) return;
    
    if (cartonesUsuario.length === 0) {
        container.innerHTML = `
            <div class="col-12 text-center text-muted py-5">
                <i class="fas fa-ticket-alt fa-3x mb-3 opacity-50"></i>
                <h5>No tienes cartones</h5>
                <p>Aún no has comprado ningún cartón de bingo</p>
                <a href="#salas" class="btn btn-primary">
                    <i class="fas fa-shopping-cart me-2"></i>Comprar Cartones
                </a>
            </div>
        `;
        return;
    }
    
    let html = '';
    let cartonesActivos = 0;
    let cartonesGanadores = 0;
    
    // Ordenar cartones: ganadores primero, luego activos, luego pagados, luego reservados
    cartonesUsuario.sort((a, b) => {
        const ordenEstado = {
            'ganador': 0,
            'activo': 1,
            'pagado': 2,
            'reservado': 3
        };
        return ordenEstado[a.estado] - ordenEstado[b.estado];
    });
    
    cartonesUsuario.forEach(carton => {
        const estado = carton.estado || 'pagado';
        const estadoColor = getEstadoColor(estado);
        const estadoTexto = estado.charAt(0).toUpperCase() + estado.slice(1);
        const esGanador = estado === 'ganador';
        const esActivo = estado === 'activo';
        
        if (esActivo) cartonesActivos++;
        if (esGanador) cartonesGanadores++;
        
        html += `
            <div class="col-md-4 col-lg-3 mb-3 carton-item estado-${estado}" data-estado="${estado}">
                <div class="carton-card ${esGanador ? 'carton-ganador' : ''}" data-carton-id="${carton.id}">
                    <div class="card-body text-center position-relative">
                        <!-- Indicador de estado -->
                        <div class="carton-status-icon bg-${estadoColor} text-white">
                            ${getEstadoIcono(estado)}
                        </div>
                        
                        ${esGanador ? `
                        <div class="position-absolute top-0 start-0 m-2">
                            <span class="badge bg-success">
                                <i class="fas fa-trophy"></i> Ganador
                            </span>
                        </div>
                        ` : ''}
                        
                        ${carton.premio > 0 && esGanador ? `
                        <div class="position-absolute top-0 end-0 m-2">
                            <span class="badge bg-warning text-dark">
                                <i class="fas fa-gift"></i> ${formatearMoneda(carton.premio)}
                            </span>
                        </div>
                        ` : ''}
                        
                        <h6 class="card-title mt-3">Cartón #${carton.numero || carton.id}</h6>
                        <p class="card-text">
                            <small class="text-muted">${carton.sala_nombre || 'Sala Desconocida'}</small><br>
                            <span class="badge bg-${estadoColor}">
                                ${estadoTexto}
                            </span>
                        </p>
                        <p class="mb-3">
                            <strong>${formatearMoneda(carton.precio || 0)}</strong>
                            ${esGanador && carton.premio > 0 ? `
                            <br><small class="text-success">
                                +${formatearMoneda(carton.premio)} premio
                            </small>
                            ` : ''}
                        </p>
                        
                        <!-- Botones de acción -->
                        <div class="d-grid gap-2">
                            <button class="btn btn-sm btn-outline-primary" onclick="verCarton(${carton.id})">
                                <i class="fas fa-eye me-1"></i>Ver Cartón
                            </button>
                            
                            ${esActivo ? `
                            <button class="btn btn-sm btn-success" onclick="irAJuego(${carton.id_sala || 1})">
                                <i class="fas fa-play me-1"></i>Ir al Juego
                            </button>
                            ` : ''}
                            
                            ${esGanador ? `
                            <button class="btn btn-sm btn-warning" onclick="reclamarPremio(${carton.id})">
                                <i class="fas fa-gift me-1"></i>Reclamar Premio
                            </button>
                            ` : ''}
                        </div>
                        
                        <!-- Información adicional -->
                        <div class="mt-2">
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                ${formatearFecha(carton.fecha_compra || new Date().toISOString())}
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
    
    // Actualizar contadores en la interfaz
    actualizarContadoresCartones(cartonesActivos, cartonesGanadores);
}

// Cargar salas disponibles con información de combos
function cargarSalas() {
    const container = document.getElementById('salasContainer');
    if (!container) return;
    
    if (salasDisponibles.length === 0) {
        container.innerHTML = `
            <div class="text-center text-muted py-4">
                <i class="fas fa-door-closed fa-3x mb-3 opacity-50"></i>
                <h5>No hay salas disponibles</h5>
                <p>Pronto se abrirán nuevas salas de juego</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    
    salasDisponibles.forEach(sala => {
        const porcentajeJugadores = Math.min(100, (sala.jugadores / sala.max_jugadores) * 100);
        const tipoIcono = getTipoSalaIcono(sala.tipo);
        const tipoColor = getTipoSalaColor(sala.tipo);
        const combos = sala.combos_array || [];
        const cartonesDisponibles = sala.cartones_disponibles || (sala.max_jugadores * 3);
        
        html += `
            <div class="sala-card ${sala.estado}" data-sala-id="${sala.id}">
                <div class="row align-items-center">
                    <div class="col-md-5">
                        <h6 class="mb-2">
                            <i class="${tipoIcono} me-2" style="color: ${tipoColor}"></i>
                            ${sala.nombre}
                        </h6>
                        <div class="mb-2">
                            <span class="estado-badge estado-${sala.estado}">
                                ${sala.estado.charAt(0).toUpperCase() + sala.estado.slice(1)}
                            </span>
                            <span class="badge bg-secondary ms-2">
                                ${sala.tipo}
                            </span>
                        </div>
                        <small class="text-muted">
                            <i class="fas fa-clock me-1"></i>
                            Inicio: ${formatearHora(sala.inicio)}
                        </small>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h6 class="mb-1 text-warning">${formatearMoneda(sala.premio || 0)}</h6>
                            <small class="text-muted">Premio Total</small>
                        </div>
                        <div class="text-center mt-2">
                            <small class="text-muted">
                                <i class="fas fa-users me-1"></i>
                                ${sala.jugadores || 0}/${sala.max_jugadores || 50}
                            </small>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="mb-2">
                            <h6 class="mb-0">${formatearMoneda(sala.precio_carton || 5000)}</h6>
                            <small class="text-muted">por cartón</small>
                            <br>
                            <small class="text-info">
                                <i class="fas fa-ticket-alt me-1"></i>
                                ${cartonesDisponibles} disponibles
                            </small>
                        </div>
                        <div class="btn-group">
                            <button class="btn btn-sala btn-sm" onclick="comprarCartonSala(${sala.id})">
                                <i class="fas fa-shopping-cart me-1"></i>Comprar
                            </button>
                            <button class="btn btn-outline-primary btn-sm" onclick="verDetallesSala(${sala.id})">
                                <i class="fas fa-info-circle me-1"></i>Info
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Barra de progreso de jugadores -->
                <div class="mt-2">
                    <div class="d-flex justify-content-between mb-1">
                        <small>Disponibilidad:</small>
                        <small>${porcentajeJugadores.toFixed(0)}%</small>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar ${porcentajeJugadores > 80 ? 'bg-danger' : 'bg-success'}" 
                             style="width: ${porcentajeJugadores}%"></div>
                    </div>
                </div>
                
                <!-- Combos disponibles en esta sala -->
                ${combos.length > 0 ? `
                <div class="sala-combos mt-3">
                    <h6 class="mb-2">
                        <i class="fas fa-boxes me-2"></i>Combos disponibles:
                    </h6>
                    <div class="row">
                        ${combos.map(combo => `
                        <div class="col-md-6 mb-2">
                            <div class="sala-combo-item">
                                <div class="d-flex justify-content-between">
                                    <strong>${combo.nombre}</strong>
                                    <span class="text-primary">${formatearMoneda(combo.precio)}</span>
                                </div>
                                <button class="btn btn-sm btn-outline-success w-100 mt-1" 
                                        onclick="comprarComboSala(${sala.id}, '${combo.nombre}', ${combo.precio})">
                                    <i class="fas fa-cart-plus me-1"></i>Comprar
                                </button>
                            </div>
                        </div>
                        `).join('')}
                    </div>
                </div>
                ` : ''}
            </div>
        `;
    });
    
    container.innerHTML = html;
}

// Cargar historial de compras con tipos
function cargarHistorial() {
    const container = document.getElementById('historialTable');
    if (!container) return;
    
    if (historialCompras.length === 0) {
        container.innerHTML = `
            <tr>
                <td colspan="4" class="text-center text-muted py-3">
                    <i class="fas fa-clock me-2"></i>Sin historial aún
                </td>
            </tr>
        `;
        return;
    }
    
    let html = '';
    
    historialCompras.forEach(compra => {
        const tipoIcono = compra.tipo_compra === 'combo' ? 'fas fa-box' : 'fas fa-ticket-alt';
        const tipoColor = compra.tipo_compra === 'combo' ? 'info' : 'primary';
        const tipoTexto = compra.tipo_compra === 'combo' ? 'COMBO' : 'CARTÓN';
        
        html += `
            <tr>
                <td>
                    <small>${formatearFechaCorta(compra.fecha)}</small>
                </td>
                <td>
                    <span class="badge bg-${tipoColor}">
                        <i class="${tipoIcono} me-1"></i>${tipoTexto}
                    </span>
                    ${compra.combo ? `<br><small>${compra.combo}</small>` : ''}
                </td>
                <td>
                    <small class="fw-bold ${compra.total > 0 ? 'text-success' : 'text-danger'}">
                        ${formatearMoneda(compra.total || 0)}
                    </small>
                    ${compra.cartones > 1 ? `<br><small class="text-muted">${compra.cartones} cartones</small>` : ''}
                </td>
                <td>
                    <span class="badge ${compra.estado === 'completado' ? 'bg-success' : 'bg-warning'}" 
                          style="font-size: 0.7rem;">
                        ${(compra.estado || 'pendiente').toUpperCase()}
                    </span>
                </td>
            </tr>
        `;
    });
    
    container.innerHTML = html;
}

// Cancelar reserva de cartones
function cancelarReserva() {
    if (confirm('¿Estás seguro de que quieres cancelar todos los cartones reservados?')) {
        fetch('../api/cancelar_reserva.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                user_id: window.userId,
                cartones_ids: cartonesReservados.map(c => c.id)
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                mostrarNotificacion('Error al cancelar: ' + data.error, 'error');
            }
        })
        .catch(error => {
            mostrarNotificacion('Error de conexión', 'error');
        });
    }
}




// Cargar resumen de compra
function cargarResumenCompra() {
    const container = document.getElementById('resumenCompra');
    if (!container) return;
    
    const cartonesTotales = cartonesUsuario.length;
    const combosTotales = historialCompras.filter(c => c.tipo_compra === 'combo').length;
    const subtotal = estadisticasJuego.total_gastado || 0;
    const totalReservados = estadisticasJuego.total_reservados || 0;
    
    document.getElementById('cantidadCartones').textContent = cartonesTotales;
    document.getElementById('cantidadCombos').textContent = combosTotales;
    document.getElementById('subtotal').textContent = formatearMoneda(subtotal);
    
    // Calcular descuento (20% en combos)
    let descuento = 0;
    historialCompras.forEach(compra => {
        if (compra.tipo_compra === 'combo' && compra.combo && compra.combo.includes('Pack')) {
            descuento += compra.total * 0.20; // 20% de descuento en combos
        }
    });
    
    document.getElementById('descuento').textContent = formatearMoneda(descuento);
    document.getElementById('totalCompra').textContent = formatearMoneda(subtotal - descuento);
}

// Configurar eventos para combos
function configurarEventosCombos() {
    // Evento para botones de compra de combos
    document.querySelectorAll('.btn-combo').forEach(btn => {
        btn.addEventListener('click', function() {
            const comboId = this.getAttribute('data-combo-id');
            const comboNombre = this.getAttribute('data-combo-nombre');
            const comboPrecio = this.getAttribute('data-combo-precio');
            const comboCartones = this.getAttribute('data-combo-cartones');
            
            abrirModalCombo(comboId, comboNombre, comboPrecio, comboCartones);
        });
    });
}

// Abrir modal para comprar combo
function abrirModalCombo(comboId, comboNombre, comboPrecio, comboCartones) {
    comboSeleccionado = {
        id: comboId,
        nombre: comboNombre,
        precio: comboPrecio,
        cartones: comboCartones
    };
    
    // Llenar información del combo
    const comboInfo = document.getElementById('comboInfo');
    comboInfo.innerHTML = `
        <div class="text-center">
            <h5 class="text-primary">${comboNombre}</h5>
            <p><i class="fas fa-ticket-alt me-2"></i>${comboCartones} cartones incluidos</p>
            <h3 class="text-success">${formatearMoneda(comboPrecio)}</h3>
            <p class="text-muted">${formatearMoneda(comboPrecio / comboCartones)} por cartón</p>
        </div>
    `;
    
    // Llenar select de salas
    const selectSala = document.getElementById('selectSalaCombo');
    selectSala.innerHTML = '<option value="">Selecciona una sala</option>';
    
    salasDisponibles.forEach(sala => {
        const option = document.createElement('option');
        option.value = sala.id;
        option.textContent = `${sala.nombre} - ${formatearMoneda(sala.premio)} premio`;
        selectSala.appendChild(option);
    });
    
    // Mostrar modal
    const modal = new bootstrap.Modal(document.getElementById('modalCombo'));
    modal.show();
}


// Mostrar detalles completos de la compra reciente
function mostrarDetallesCompraReciente() {
    if (cartonesReservados.length === 0) return;
    
    let detalles = '<h5>Detalles de la Compra Pendiente</h5><div class="table-responsive"><table class="table table-sm">';
    detalles += '<thead><tr><th>Cartón</th><th>Sala</th><th>Precio</th><th>Estado</th></tr></thead><tbody>';
    
    cartonesReservados.forEach(carton => {
        detalles += `
            <tr>
                <td>#${carton.numero || carton.id}</td>
                <td>${carton.sala_nombre || 'Sala ' + carton.id_sala}</td>
                <td>${formatearMoneda(carton.precio)}</td>
                <td><span class="badge bg-warning">${carton.estado}</span></td>
            </tr>
        `;
    });
    
    detalles += '</tbody></table></div>';
    
    // Mostrar en modal o alerta
    const modal = new bootstrap.Modal(document.getElementById('modalDetalles'));
    if (!document.getElementById('modalDetalles')) {
        // Crear modal dinámico
        const modalHTML = `
            <div class="modal fade" id="modalDetalles" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Detalles de Compra</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body" id="modalDetallesBody">
                            ${detalles}
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Cerrar</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHTML);
    } else {
        document.getElementById('modalDetallesBody').innerHTML = detalles;
    }
    
    modal.show();
}


// Confirmar compra de combo
function confirmarCompraCombo() {
    const selectSala = document.getElementById('selectSalaCombo');
    const salaId = selectSala.value;
    
    if (!salaId) {
        mostrarNotificacion('Por favor selecciona una sala', 'warning');
        return;
    }
    
    if (!comboSeleccionado) {
        mostrarNotificacion('Error al procesar la compra', 'error');
        return;
    }
    
    // Mostrar confirmación
    if (confirm(`¿Confirmar compra del combo ${comboSeleccionado.nombre} por ${formatearMoneda(comboSeleccionado.precio)}?`)) {
        // Enviar formulario
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
        
        const accionInput = document.createElement('input');
        accionInput.type = 'hidden';
        accionInput.name = 'accion';
        accionInput.value = 'comprar_combo';
        
        const comboInput = document.createElement('input');
        comboInput.type = 'hidden';
        comboInput.name = 'id_combo';
        comboInput.value = comboSeleccionado.id;
        
        const salaInput = document.createElement('input');
        salaInput.type = 'hidden';
        salaInput.name = 'id_sala';
        salaInput.value = salaId;
        
        form.appendChild(accionInput);
        form.appendChild(comboInput);
        form.appendChild(salaInput);
        document.body.appendChild(form);
        form.submit();
    }
}

// Funciones para compras
function comprarCartonSala(salaId) {
    const sala = salasDisponibles.find(s => s.id == salaId);
    if (!sala) return;
    
    if (confirm(`¿Comprar cartón en ${sala.nombre} por ${formatearMoneda(sala.precio_carton)}?`)) {
        // Simular compra - en producción enviarías esto al servidor
        mostrarNotificacion('Redirigiendo a compra...', 'info');
        setTimeout(() => {
            window.location.href = `comprar.php?sala=${salaId}&tipo=carton&precio=${sala.precio_carton}`;
        }, 1000);
    }
}

function comprarComboSala(salaId, comboNombre, comboPrecio) {
    if (confirm(`¿Comprar combo ${comboNombre} por ${formatearMoneda(comboPrecio)}?`)) {
        // Simular compra - en producción enviarías esto al servidor
        mostrarNotificacion('Redirigiendo a compra de combo...', 'info');
        setTimeout(() => {
            window.location.href = `comprar.php?sala=${salaId}&tipo=combo&nombre=${encodeURIComponent(comboNombre)}&precio=${comboPrecio}`;
        }, 1000);
    }
}

// Funciones de utilidad actualizadas
function getEstadoColor(estado) {
    switch(estado) {
        case 'reservado': return 'warning';
        case 'pagado': return 'secondary';
        case 'activo': return 'success';
        case 'ganador': return 'danger';
        default: return 'info';
    }
}

function getEstadoIcono(estado) {
    switch(estado) {
        case 'reservado': return '<i class="fas fa-shopping-cart"></i>';
        case 'pagado': return '<i class="fas fa-check-circle"></i>';
        case 'activo': return '<i class="fas fa-play-circle"></i>';
        case 'ganador': return '<i class="fas fa-trophy"></i>';
        default: return '<i class="fas fa-question-circle"></i>';
    }
}

function getTipoSalaIcono(tipo) {
    switch(tipo) {
        case 'vip': return 'fas fa-gem';
        case 'rapida': return 'fas fa-bolt';
        case 'premium': return 'fas fa-crown';
        case 'normal': return 'fas fa-users';
        default: return 'fas fa-door-open';
    }
}

function getTipoSalaColor(tipo) {
    switch(tipo) {
        case 'vip': return '#f59e0b';
        case 'rapida': return '#6366f1';
        case 'premium': return '#10b981';
        default: return '#3b82f6';
    }
}

function formatearMoneda(valor) {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 0
    }).format(valor);
}

function formatearFecha(fechaString) {
    const fecha = new Date(fechaString);
    return fecha.toLocaleDateString('es-CO', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatearFechaCorta(fechaString) {
    const fecha = new Date(fechaString);
    return fecha.toLocaleDateString('es-CO', {
        day: '2-digit',
        month: '2-digit'
    });
}

function formatearHora(fechaString) {
    const fecha = new Date(fechaString);
    return fecha.toLocaleTimeString('es-CO', {
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Actualizar hora actual
function actualizarHora() {
    const ahora = new Date();
    const horaElemento = document.getElementById('horaActual');
    if (horaElemento) {
        horaElemento.textContent = ahora.toLocaleTimeString('es-CO', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
    }
}

// Temporizador para cartones reservados (10 minutos)
function iniciarTemporizador() {
    let tiempoRestante = 10 * 60; // 10 minutos en segundos
    
    timerInterval = setInterval(() => {
        const minutos = Math.floor(tiempoRestante / 60);
        const segundos = tiempoRestante % 60;
        
        const elemento = document.getElementById('tiempoExpiracion');
        if (elemento) {
            elemento.textContent = 
                `${minutos.toString().padStart(2, '0')}:${segundos.toString().padStart(2, '0')}`;
            
            // Cambiar color según el tiempo restante
            if (tiempoRestante <= 60) {
                elemento.className = 'badge bg-danger countdown';
                elemento.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i>' + elemento.textContent;
            } else if (tiempoRestante <= 300) {
                elemento.className = 'badge bg-warning text-dark countdown';
            }
        }
        
        tiempoRestante--;
        
        if (tiempoRestante < 0) {
            clearInterval(timerInterval);
            mostrarNotificacion('⏰ ¡Tiempo agotado! Tu compra ha sido cancelada.', 'error');
            setTimeout(() => {
                location.reload();
            }, 3000);
        }
    }, 1000);
}

// Filtrar cartones por estado
function filtrarCartones(estado) {
    const cartonesItems = document.querySelectorAll('.carton-item');
    
    cartonesItems.forEach(item => {
        if (estado === 'todos' || item.getAttribute('data-estado') === estado) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
    
    // Actualizar mensaje
    const estados = {
        'todos': 'todos los cartones',
        'activos': 'cartones activos',
        'reservados': 'cartones reservados',
        'ganadores': 'cartones ganadores'
    };
    
    mostrarNotificacion(`Mostrando ${estados[estado]}`, 'info');
}

// Funciones nuevas para el juego
function reclamarPremio(cartonId) {
    const carton = cartonesUsuario.find(c => c.id == cartonId);
    if (!carton || carton.estado !== 'ganador') {
        mostrarNotificacion('Este cartón no es ganador', 'warning');
        return;
    }
    
    if (confirm(`¿Reclamar premio de ${formatearMoneda(carton.premio)} por el cartón #${carton.numero}?`)) {
        mostrarNotificacion('¡Premio reclamado exitosamente! El dinero será acreditado en tu cuenta.', 'success');
        // En producción, aquí enviarías una solicitud al servidor
    }
}

function verDetallesSala(salaId) {
    const sala = salasDisponibles.find(s => s.id == salaId);
    if (!sala) return;
    
    let detalles = `
        <h5>${sala.nombre}</h5>
        <p><strong>Tipo:</strong> ${sala.tipo}</p>
        <p><strong>Premio Total:</strong> ${formatearMoneda(sala.premio)}</p>
        <p><strong>Cartones Disponibles:</strong> ${sala.cartones_disponibles || 'No limitado'}</p>
        <p><strong>Jugadores:</strong> ${sala.jugadores}/${sala.max_jugadores}</p>
        <p><strong>Inicia:</strong> ${formatearFecha(sala.inicio)}</p>
    `;
    
    if (sala.combos_array && sala.combos_array.length > 0) {
        detalles += '<p><strong>Combos Disponibles:</strong></p><ul>';
        sala.combos_array.forEach(combo => {
            detalles += `<li>${combo.nombre} - ${formatearMoneda(combo.precio)}</li>`;
        });
        detalles += '</ul>';
    }
    
    alert(detalles);
}

function verDetallesCombo(comboId) {
    const combo = combosDisponibles.find(c => c.id == comboId);
    if (!combo) return;
    
    const precioIndividual = combo.precio / combo.cantidad_cartones;
    const precioFinalIndividual = combo.precio_final / combo.cantidad_cartones;
    const ahorroPorCarton = precioIndividual - precioFinalIndividual;
    const ahorroTotal = ahorroPorCarton * combo.cantidad_cartones;
    
    let detalles = `
        <h5>${combo.nombre}</h5>
        <p>${combo.descripcion}</p>
        <hr>
        <p><strong>Cartones incluidos:</strong> ${combo.cantidad_cartones}</p>
        <p><strong>Precio regular:</strong> ${formatearMoneda(combo.precio)}</p>
        <p><strong>Descuento:</strong> ${combo.descuento}%</p>
        <p><strong>Precio final:</strong> ${formatearMoneda(combo.precio_final)}</p>
        <p><strong>Ahorro total:</strong> ${formatearMoneda(ahorroTotal)}</p>
        <p><strong>Precio por cartón:</strong> ${formatearMoneda(precioFinalIndividual)}</p>
    `;
    
    alert(detalles);
}

function actualizarContadoresCartones(activos, ganadores) {
    // Actualizar estadísticas en tiempo real
    const estadisticasElement = document.querySelector('.estadisticas-juego');
    if (estadisticasElement) {
        estadisticasElement.innerHTML = `
            <small>Activos: ${activos} | Ganadores: ${ganadores}</small>
        `;
    }
}

// Configurar eventos
function configurarEventos() {
    // Formulario de pago
    const formPagar = document.getElementById('formPagar');
    if (formPagar) {
        formPagar.addEventListener('submit', function(e) {
            const total = estadisticasJuego.total_reservados || 0;
            if (!confirm(`¿Confirmar pago de ${formatearMoneda(total)}?`)) {
                e.preventDefault();
            }
        });
    }
    
    // Confirmación antes de cerrar si hay cartones reservados
    if (cartonesReservados.length > 0) {
        window.addEventListener('beforeunload', (e) => {
            e.preventDefault();
            e.returnValue = 'Tienes compras pendientes de pago. ¿Estás seguro de que quieres salir?';
        });
    }
}

// Funciones de navegación actualizadas
function irAJuego(salaId) {
    window.location.href = `juego.php?sala=${salaId}`;
}

function irASalas() {
    document.getElementById('salas').scrollIntoView({
        behavior: 'smooth'
    });
}

function verHistorialCompleto() {
    window.location.href = 'historial.php';
}

// Sistema de notificaciones
function mostrarNotificacion(mensaje, tipo = 'info') {
    const iconos = {
        'info': 'fas fa-info-circle',
        'success': 'fas fa-check-circle',
        'warning': 'fas fa-exclamation-triangle',
        'error': 'fas fa-times-circle'
    };
    
    const colores = {
        'info': '#0dcaf0',
        'success': '#198754',
        'warning': '#ffc107',
        'error': '#dc3545'
    };
    
    // Crear elemento de notificación
    const notificacion = document.createElement('div');
    notificacion.className = 'alert alert-dismissible fade show position-fixed';
    notificacion.style.cssText = `
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        background-color: ${colores[tipo]}15;
        border-color: ${colores[tipo]};
        color: #212529;
        animation: slideIn 0.3s ease-out;
    `;
    notificacion.innerHTML = `
        <i class="${iconos[tipo]} me-2" style="color: ${colores[tipo]}"></i>
        ${mensaje}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notificacion);
    
    // Auto-eliminar después de 5 segundos
    setTimeout(() => {
        if (notificacion.parentNode) {
            notificacion.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => {
                if (notificacion.parentNode) {
                    notificacion.remove();
                }
            }, 300);
        }
    }, 5000);
    
    // Añadir estilos de animación
    if (!document.getElementById('notificacion-estilos')) {
        const style = document.createElement('style');
        style.id = 'notificacion-estilos';
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOut {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }
}

// Actualizar datos del usuario
async function actualizarDatos() {
    try {
        const response = await fetch(`../api/obtener_datos_juego.php?id=${window.userId}`);
        const data = await response.json();
        
        if (data.success) {
            // Actualizar datos
            cartonesUsuario = data.cartones || [];
            cartonesReservados = data.cartones_reservados || [];
            estadisticasJuego = data.estadisticas || {};
            
            // Actualizar la interfaz si hay cambios
            cargarCartones();
            cargarResumenCompra();
            
            // Actualizar contador de cartones reservados
            if (cartonesReservados.length === 0 && document.getElementById('alertaReservados')) {
                document.getElementById('alertaReservados').style.display = 'none';
                clearInterval(timerInterval);
            }
            
            mostrarNotificacion('Datos actualizados', 'success');
        }
    } catch (error) {
        console.error('Error al actualizar datos:', error);
    }
}

// Exportar funciones al scope global
window.verCarton = verCarton;
window.reclamarPremio = reclamarPremio;
window.filtrarCartones = filtrarCartones;
window.comprarCartonSala = comprarCartonSala;
window.comprarComboSala = comprarComboSala;
window.verDetallesSala = verDetallesSala;
window.verDetallesCombo = verDetallesCombo;
window.irAJuego = irAJuego;
window.irASalas = irASalas;
window.verHistorialCompleto = verHistorialCompleto;