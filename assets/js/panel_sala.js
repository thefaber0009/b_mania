
        let salaActual = null;
        let modosChart = null;
        let combosChart = null;

        // Función para formatear dinero (igual que en mostrarSalas)
        function formatMoney(amount) {
            return new Intl.NumberFormat('es-CO', {
                style: 'currency',
                currency: 'COP',
                minimumFractionDigits: 0
            }).format(amount || 0);
        }

        // Función para obtener el ID de la sala desde la URL
        function obtenerIdSala() {
            const urlParams = new URLSearchParams(window.location.search);
            return urlParams.get('id');
        }

        // Función para volver atrás
        function volverAtras() {
            window.history.back();
        }

        // Función para cargar datos de la sala desde la API
        async function cargarDatosSala() {
            const salaId = obtenerIdSala();
            
            if (!salaId) {
                mostrarError('No se especificó el ID de la sala');
                return;
            }

            try {
                mostrarCargando();
                
                // Hacer la llamada real a la API
                const sala = await obtenerDatosSalaAPI(salaId);
                
                if (!sala) {
                    throw new Error('Sala no encontrada');
                }

                salaActual = sala;
                mostrarDatosSala(sala);
                
            } catch (error) {
                console.error('Error cargando sala:', error);
                mostrarError(error.message);
            }
        }

        // Función para obtener datos de la sala desde la API
        async function obtenerDatosSalaAPI(salaId) {
            try {
                const response = await fetch(`sala_api.php?id=${salaId}`, {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });

                if (!response.ok) {
                    if (response.status === 404) {
                        throw new Error('Sala no encontrada');
                    } else if (response.status === 403) {
                        throw new Error('No tienes permisos para acceder a esta sala');
                    } else if (response.status >= 500) {
                        throw new Error('Error del servidor. Intenta más tarde');
                    } else {
                        throw new Error(`Error HTTP: ${response.status}`);
                    }
                }

                const responseData = await response.json();
                
                if (!responseData.success) {
                    throw new Error(responseData.message || 'Error al obtener datos de la sala');
                }

                const data = responseData.data;
                
                if (!data || !data.id) {
                    throw new Error('Datos de sala inválidos recibidos de la API');
                }

                return procesarDatosSala(data);

            } catch (error) {
                if (error.name === 'TypeError' && error.message.includes('fetch')) {
                    throw new Error('Error de conexión. Verifica tu conexión a internet');
                }
                
                console.error('Error obteniendo datos de la sala:', error);
                throw error;
            }
        }

        // Función para procesar y normalizar los datos de la sala
        function procesarDatosSala(rawData) {
            // Parsear modos si vienen como string JSON
            let modos = [];
            if (typeof rawData.modos === 'string') {
                try {
                    modos = JSON.parse(rawData.modos);
                } catch (e) {
                    console.warn('Error parsing modos:', e);
                    modos = [];
                }
            } else if (Array.isArray(rawData.modos)) {
                modos = rawData.modos;
            }

            // Parsear combos si vienen como string JSON
            let combos = [];
            if (typeof rawData.combos === 'string') {
                try {
                    combos = JSON.parse(rawData.combos);
                } catch (e) {
                    console.warn('Error parsing combos:', e);
                    combos = [];
                }
            } else if (Array.isArray(rawData.combos)) {
                combos = rawData.combos;
            }

            // Parsear capacidadJugadores si viene como string JSON
            let capacidadJugadores = { limitada: false };
            if (typeof rawData.capacidadJugadores === 'string') {
                try {
                    capacidadJugadores = JSON.parse(rawData.capacidadJugadores);
                } catch (e) {
                    console.warn('Error parsing capacidadJugadores:', e);
                }
            } else if (typeof rawData.capacidadJugadores === 'object' && rawData.capacidadJugadores !== null) {
                capacidadJugadores = rawData.capacidadJugadores;
            }

            // Parsear recurrencia si viene como string JSON
            let recurrencia = { activa: false };
            if (typeof rawData.recurrencia === 'string') {
                try {
                    recurrencia = JSON.parse(rawData.recurrencia);
                } catch (e) {
                    console.warn('Error parsing recurrencia:', e);
                }
            } else if (typeof rawData.recurrencia === 'object' && rawData.recurrencia !== null) {
                recurrencia = rawData.recurrencia;
            }

            return {
                id: rawData.id,
                nombre: rawData.nombre || 'Sala sin nombre',
                estado: rawData.estado || 'inactiva',
                tipo: rawData.tipo || 'general',
                cantidadCartones: parseInt(rawData.cantidadCartones) || 0,
                valorPremio: parseFloat(rawData.valorPremio) || 0,
                duracionMaxima: rawData.duracionMaxima ? parseInt(rawData.duracionMaxima) : null,
                fechaInicio: rawData.fechaInicio || new Date().toISOString(),
                capacidadJugadores: capacidadJugadores,
                jugadoresActivos: parseInt(rawData.jugadoresActivos) || 0,
                recurrencia: recurrencia,
                modos: modos.map(modo => ({
                    nombre: modo.nombre || 'Modo sin nombre',
                    precio: parseFloat(modo.precio) || 0
                })),
                combos: combos.map(combo => ({
                    nombre: combo.nombre || 'Combo sin nombre',
                    cantidad: parseInt(combo.cantidad) || 1,
                    precio: parseFloat(combo.precio) || 0
                }))
            };
        }

        // Función para obtener el icono según el tipo de sala
        function obtenerIconoSala(tipo) {
            switch(tipo.toLowerCase()) {
                case 'familiar':
                    return '<i class="fas fa-users"></i>';
                case 'express':
                    return '<i class="fas fa-bolt"></i>';
                case 'vip':
                case 'diamante':
                    return '<i class="fas fa-gem"></i>';
                default:
                    return '<i class="fas fa-ghost"></i>';
            }
        }

        // Función para obtener la clase CSS según el tipo
        function obtenerClaseTipo(tipo) {
            switch(tipo.toLowerCase()) {
                case 'familiar':
                    return 'tipo-familiar';
                case 'express':
                    return 'tipo-express';
                case 'vip':
                    return 'tipo-vip';
                case 'diamante':
                    return 'tipo-diamante';
                default:
                    return 'bg-secondary text-white';
            }
        }

        // Función para mostrar estado de carga
        function mostrarCargando() {
            document.getElementById('loadingState').classList.remove('d-none');
            document.getElementById('errorState').classList.add('d-none');
            document.getElementById('mainContent').classList.add('d-none');
        }

        // Función para mostrar error
        function mostrarError(mensaje) {
            document.getElementById('loadingState').classList.add('d-none');
            document.getElementById('errorState').classList.remove('d-none');
            document.getElementById('mainContent').classList.add('d-none');
            document.getElementById('errorMessage').textContent = mensaje;
        }

        // Función para mostrar los datos de la sala
        function mostrarDatosSala(sala) {
            document.getElementById('loadingState').classList.add('d-none');
            document.getElementById('errorState').classList.add('d-none');
            document.getElementById('mainContent').classList.remove('d-none');

            // Actualizar icono del header según el tipo
            const tipoIconHeader = document.getElementById('tipoIconHeader');
            tipoIconHeader.innerHTML = obtenerIconoSala(sala.tipo);
            tipoIconHeader.className = `tipo-icon ${obtenerClaseTipo(sala.tipo)} me-3`;

            // Actualizar título
            document.getElementById('salaSubtitle').textContent = `${sala.nombre} - ${sala.tipo.toUpperCase()}`;

            // Actualizar estadísticas
            document.getElementById('statCartones').textContent = sala.cantidadCartones || 0;
            document.getElementById('statPremio').textContent = formatMoney(sala.valorPremio);
            document.getElementById('statModos').textContent = sala.modos?.length || 0;
            document.getElementById('statJugadores').textContent = sala.jugadoresActivos || 0;

            // Mostrar todas las secciones
            mostrarInfoGeneral(sala);
            mostrarConfiguracionAvanzada(sala);
            mostrarRecurrenciaInfo(sala);
            mostrarCapacidadInfo(sala);
            mostrarModos(sala);
            mostrarCombos(sala);
            crearGraficos(sala);
        }

        // Función para mostrar información general
        
        // Función para mostrar configuración avanzada
        function mostrarConfiguracionAvanzada(sala) {
            let html = `
                <div class="info-row">
                    <i class="fas fa-hourglass-half me-2 text-warning"></i>
                    <strong>Duración Máxima:</strong>
                    <span class="ms-2">${sala.duracionMaxima ? `${sala.duracionMaxima} minutos` : 'Sin límite'}</span>
                </div>

                <div class="info-row">
                    <i class="fas fa-ticket-alt me-2 text-primary"></i>
                    <strong>Total Cartones:</strong>
                    <span class="badge bg-primary ms-2">${sala.cantidadCartones || 0}</span>
                </div>

                <div class="info-row">
                    <i class="fas fa-trophy me-2 text-success"></i>
                    <strong>Premio Total:</strong>
                    <span class="fw-bold text-success ms-2">${formatMoney(sala.valorPremio || 0)}</span>
                </div>

                <div class="info-row">
                    <i class="fas fa-gamepad me-2 text-info"></i>
                    <strong>Modos Disponibles:</strong>
                    <span class="badge bg-info ms-2">${Array.isArray(sala.modos) ? sala.modos.length : 0}</span>
                </div>
            `;

            document.getElementById('configuracionAvanzada').innerHTML = html;
        }

        // Función para mostrar información de recurrencia
       // Función para mostrar información de recurrencia
        function mostrarRecurrenciaInfo(sala) {
            let html = '';
            
            if (sala.recurrencia && sala.recurrencia.activa) {
                let diasTexto = '';
                if (Array.isArray(sala.recurrencia.dias) && sala.recurrencia.dias.length > 0) {
                    diasTexto = sala.recurrencia.dias.join(', ');
                } else {
                    diasTexto = 'No especificados';
                }
                
                html = `
                    <div class="recurrencia-card">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span class="fw-bold text-success">Recurrencia Activada</span>
                        </div>
                        
                        <div class="info-row">
                            <i class="fas fa-clock me-2 text-primary"></i>
                            <strong>Hora:</strong>
                            <span class="ms-2">${sala.recurrencia.hora || 'No especificada'}</span>
                        </div>
                        
                        <div class="info-row">
                            <i class="fas fa-calendar-week me-2 text-info"></i>
                            <strong>Días:</strong>
                            <span class="ms-2">${diasTexto}</span>
                        </div>
                        
                        ${sala.recurrencia.duracionSemanas ? `
                        <div class="info-row">
                            <i class="fas fa-calendar-alt me-2 text-warning"></i>
                            <strong>Duración:</strong>
                            <span class="ms-2">${sala.recurrencia.duracionSemanas} semanas</span>
                        </div>
                        ` : ''}
                    </div>
                `;
            } else {
                html = `
                    <div class="recurrencia-card bg-light">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-times-circle text-muted me-2"></i>
                            <span class="text-muted">Recurrencia no activada</span>
                        </div>
                        <p class="text-muted mb-0 mt-2 small">Esta sala no tiene configurada ninguna recurrencia automática.</p>
                    </div>
                `;
            }

            document.getElementById('recurrenciaInfo').innerHTML = html;
        }

        // Función para mostrar información de capacidad
        function mostrarCapacidadInfo(sala) {
            let html = '';
            
            if (sala.capacidadJugadores && sala.capacidadJugadores.limitada) {
                const porcentajeOcupacion = sala.capacidadJugadores.limite > 0 ? 
                    Math.round((sala.jugadoresActivos / sala.capacidadJugadores.limite) * 100) : 0;
                
                html = `
                    <div class="capacidad-card">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-users text-danger me-2"></i>
                            <span class="fw-bold text-danger">Capacidad Limitada</span>
                        </div>
                        
                        <div class="info-row">
                            <i class="fas fa-user-friends me-2 text-primary"></i>
                            <strong>Límite Máximo:</strong>
                            <span class="badge bg-primary ms-2">${sala.capacidadJugadores.limite}</span>
                        </div>
                        
                        <div class="info-row">
                            <i class="fas fa-user-check me-2 text-success"></i>
                            <strong>Jugadores Activos:</strong>
                            <span class="badge bg-success ms-2">${sala.jugadoresActivos || 0}</span>
                        </div>
                        
                        <div class="info-row">
                            <i class="fas fa-percentage me-2 text-info"></i>
                            <strong>Ocupación:</strong>
                            <span class="badge bg-info ms-2">${porcentajeOcupacion}%</span>
                        </div>
                        
                        <div class="mt-3">
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-info" role="progressbar" 
                                     style="width: ${porcentajeOcupacion}%" 
                                     aria-valuenow="${porcentajeOcupacion}" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100">
                                </div>
                            </div>
                            <small class="text-muted">
                                ${sala.capacidadJugadores.limite - (sala.jugadoresActivos || 0)} lugares disponibles
                            </small>
                        </div>
                    </div>
                `;
            } else {
                html = `
                    <div class="capacidad-card bg-light">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-infinity text-success me-2"></i>
                            <span class="fw-bold text-success">Capacidad Ilimitada</span>
                        </div>
                        <p class="text-muted mb-2 mt-2">Esta sala puede aceptar cualquier número de jugadores.</p>
                        
                        <div class="info-row">
                            <i class="fas fa-user-check me-2 text-success"></i>
                            <strong>Jugadores Activos:</strong>
                            <span class="badge bg-success ms-2">${sala.jugadoresActivos || 0}</span>
                        </div>
                    </div>
                `;
            }

            document.getElementById('capacidadInfo').innerHTML = html;
        }

        
      

        // Función para crear gráficos
        function crearGraficos(sala) {
            // Destruir gráficos existentes
            if (modosChart) {
                modosChart.destroy();
            }
            if (combosChart) {
                combosChart.destroy();
            }

            // Gráfico de distribución de precios por modo
            if (Array.isArray(sala.modos) && sala.modos.length > 0) {
                const ctxModos = document.getElementById('modosChart').getContext('2d');
                modosChart = new Chart(ctxModos, {
                    type: 'doughnut',
                    data: {
                        labels: sala.modos.map(modo => modo.nombre),
                        datasets: [{
                            data: sala.modos.map(modo => modo.precio),
                            backgroundColor: [
                                '#4f46e5',
                                '#10b981',
                                '#f59e0b',
                                '#ef4444',
                                '#8b5cf6',
                                '#3b82f6',
                                '#06b6d4',
                                '#84cc16'
                            ],
                            borderWidth: 0,
                            hoverOffset: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.label + ': ' + formatMoney(context.raw);
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // Gráfico de análisis de combos
            if (Array.isArray(sala.combos) && sala.combos.length > 0) {
                const ctxCombos = document.getElementById('combosChart').getContext('2d');
                combosChart = new Chart(ctxCombos, {
                    type: 'bar',
                    data: {
                        labels: sala.combos.map(combo => combo.nombre),
                        datasets: [{
                            label: 'Precio del Combo',
                            data: sala.combos.map(combo => combo.precio),
                            backgroundColor: '#10b981',
                            borderColor: '#059669',
                            borderWidth: 1,
                            yAxisID: 'y'
                        }, {
                            label: 'Cantidad de Cartones',
                            data: sala.combos.map(combo => combo.cantidad),
                            backgroundColor: '#3b82f6',
                            borderColor: '#2563eb',
                            borderWidth: 1,
                            yAxisID: 'y1'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        if (context.datasetIndex === 0) {
                                            return 'Precio: ' + formatMoney(context.raw);
                                        } else {
                                            return 'Cartones: ' + context.raw;
                                        }
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: {
                                    display: false
                                }
                            },
                            y: {
                                type: 'linear',
                                display: true,
                                position: 'left',
                                grid: {
                                    color: 'rgba(0,0,0,0.1)'
                                },
                                ticks: {
                                    callback: function(value) {
                                        return formatMoney(value);
                                    }
                                }
                            },
                            y1: {
                                type: 'linear',
                                display: true,
                                position: 'right',
                                grid: {
                                    drawOnChartArea: false,
                                },
                                ticks: {
                                    callback: function(value) {
                                        return value + ' cartones';
                                    }
                                }
                            }
                        }
                    }
                });
            }
        }

        // Función para abrir el panel de sala (referenciada en el código de mostrarSalas)
        function abrirPanelSala(salaId) {
            window.location.href = `panel_sala.php?id=${salaId}`;
        }

        // Inicializar cuando se carga la página
        document.addEventListener('DOMContentLoaded', function() {
            cargarDatosSala();
        });

        // Event listeners adicionales
        window.addEventListener('beforeunload', function() {
            // Limpiar gráficos antes de salir
            if (modosChart) modosChart.destroy();
            if (combosChart) combosChart.destroy();
        });

//inicio de script

        // Función mejorada para formatear fecha
function formatearFecha(fechaISO) {
    if (!fechaISO) return 'No establecida';
    
    const fecha = new Date(fechaISO);
    const opciones = {
        day: '2-digit',
        month: '2-digit', 
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    };
    
    return fecha.toLocaleString('es-CO', opciones);
}

// Función mejorada para mostrar información general
function mostrarInfoGeneral(sala) {
    const estadoColor = {
        'activa': 'success',
        'proceso': 'warning', 
        'inactiva': 'secondary'
    };

    const estadoTexto = {
        'activa': 'Activa',
        'proceso': 'En Proceso',
        'inactiva': 'Inactiva'
    };

    let html = `
        <div class="info-badge">
            <div class="d-flex align-items-center mb-2">
                <span class="status-indicator bg-${estadoColor[sala.estado]}"></span>
                <strong>Estado:</strong>
                <span class="badge bg-${estadoColor[sala.estado]} ms-2">${estadoTexto[sala.estado]}</span>
            </div>
        </div>
        
        <div class="info-badge">
            <strong><i class="fas fa-ticket-alt me-2 text-primary"></i>Cartones:</strong>
            <span>${sala.cantidadCartones} cartones</span>
        </div>
        
        <div class="info-badge">
            <strong><i class="fas fa-trophy me-2 text-success"></i>Premio:</strong>
            <span>${formatMoney(sala.valorPremio)}</span>
        </div>
        
        <div class="info-badge">
            <strong><i class="fas fa-clock me-2 text-warning"></i>Duración:</strong>
            <span>${sala.duracionMaxima ? sala.duracionMaxima + ' minutos' : 'Sin límite'}</span>
        </div>
        
        <div class="info-badge">
            <strong><i class="fas fa-calendar me-2 text-info"></i>Inicio:</strong>
            <span>${formatearFecha(sala.fechaInicio)}</span>
        </div>
    `;

    if (sala.recurrencia?.activa) {
        html += `
            <div class="info-badge">
                <strong><i class="fas fa-sync-alt me-2 text-info"></i>Recurrencia:</strong>
                <span>${sala.recurrencia.hora} - ${sala.recurrencia.dias.join(', ')}</span>
            </div>
        `;
    }

    document.getElementById('infoGeneral').innerHTML = html;
}

// Función mejorada para mostrar modos de juego
function mostrarModos(sala) {
    if (!sala.modos || sala.modos.length === 0) {
        document.getElementById('modosJuego').innerHTML = '<p class="text-muted">No hay modos configurados</p>';
        return;
    }

    let html = '<div class="row">';
    
    sala.modos.forEach((modo, index) => {
        const colors = ['primary', 'success', 'warning', 'info', 'danger', 'secondary'];
        const color = colors[index % colors.length];
        
        html += `
            <div class="col-md-4 mb-3">
                <div class="modo-item border-${color}">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1 fw-bold text-${color}">${modo.nombre}</h6>
                            <small class="text-muted">Modo de juego</small>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-${color} rounded-pill fs-6">${formatMoney(modo.precio)}</span>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    document.getElementById('modosJuego').innerHTML = html;
}

// Función mejorada para mostrar combos con mejor formato
function mostrarCombos(sala) {
    if (!sala.combos || sala.combos.length === 0) {
        document.getElementById('combosContainer').innerHTML = `
            <div class="text-center py-4">
                <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                <p class="text-muted">No hay combos disponibles</p>
            </div>`;
        return;
    }

    let html = `
        <div class="table-responsive">
            <table class="table table-hover combo-table">
                <thead class="table-dark">
                    <tr>
                        <th><i class="fas fa-tag me-2"></i>Combo</th>
                        <th><i class="fas fa-ticket-alt me-2"></i>Cartones</th>
                        <th><i class="fas fa-dollar-sign me-2"></i>Precio Total</th>
                        <th><i class="fas fa-calculator me-2"></i>Precio/Cartón</th>
                        <th><i class="fas fa-percentage me-2"></i>Descuento</th>
                    </tr>
                </thead>
                <tbody>
    `;

    // Calcular precio unitario base (promedio de modos)
    const precioBase = sala.modos.length > 0 ? 
        sala.modos.reduce((sum, modo) => sum + modo.precio, 0) / sala.modos.length : 0;

    sala.combos.forEach(combo => {
        const precioPorCarton = combo.precio / combo.cantidad;
        const precioSinDescuento = precioBase * combo.cantidad;
        const descuento = precioSinDescuento > 0 ? 
            ((precioSinDescuento - combo.precio) / precioSinDescuento * 100).toFixed(1) : 0;
        
        html += `
            <tr>
                <td class="fw-bold text-primary">${combo.nombre}</td>
                <td><span class="badge bg-primary rounded-pill">${combo.cantidad}</span></td>
                <td class="fw-bold text-success">${formatMoney(combo.precio)}</td>
                <td>${formatMoney(precioPorCarton)}</td>
                <td>
                    ${descuento > 0 ? 
                        `<span class="badge bg-success">${descuento}%</span>` : 
                        '<span class="text-muted">Sin descuento</span>'
                    }
                </td>
            </tr>
        `;
    });

    html += `
                </tbody>
            </table>
        </div>
    `;

    document.getElementById('combosContainer').innerHTML = html;
}

// Función para calcular jugadores activos (implementar según tu lógica)
async function obtenerJugadoresActivos(salaId) {
    try {
        // Aquí podrías hacer una llamada a otra API para obtener jugadores activos
        // const response = await fetch(`jugadores_api.php?sala_id=${salaId}`);
        // const data = await response.json();
        // return data.jugadores_activos || 0;
        
        // Por ahora retorna un número simulado
        return Math.floor(Math.random() * 20);
    } catch (error) {
        console.error('Error obteniendo jugadores activos:', error);
        return 0;
    }
}

// Modificar la función mostrarDatosSala para incluir jugadores activos
async function mostrarDatosSala(sala) {
    document.getElementById('loadingState').classList.add('d-none');
    document.getElementById('errorState').classList.add('d-none');
    document.getElementById('mainContent').classList.remove('d-none');

    // Actualizar título
    document.getElementById('salaSubtitle').textContent = `${sala.nombre} - ${sala.tipo.toUpperCase()}`;

    // Obtener jugadores activos
    const jugadoresActivos = await obtenerJugadoresActivos(sala.id);
    sala.jugadoresActivos = jugadoresActivos;

    // Actualizar estadísticas
    document.getElementById('statCartones').textContent = sala.cantidadCartones || 0;
    document.getElementById('statPremio').textContent = formatMoney(sala.valorPremio);
    document.getElementById('statModos').textContent = sala.modos?.length || 0;
    document.getElementById('statJugadores').textContent = sala.jugadoresActivos || 0;

    // Mostrar información
    mostrarInfoGeneral(sala);
    mostrarConfiguracion(sala);
    mostrarModos(sala);
    mostrarCombos(sala);
    crearGraficos(sala);
}
                