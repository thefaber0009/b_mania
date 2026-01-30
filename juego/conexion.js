// ========== FUNCIONES DE CONEXIÓN ENTRE PANELES ==========

// Variables globales para manejo de ventanas
let ventanasSalas = {};
let intervalosActualizacion = {};

// Función principal para abrir panel de sala
function abrirPanelSala(salaId) {
    const sala = buscarSalaPorId(salaId);
    
    if (!sala) {
        alert('Sala no encontrada');
        return;
    }

    // Verificar si ya hay una ventana abierta para esta sala
    if (ventanasSalas[salaId] && !ventanasSalas[salaId].closed) {
        // Enfocar ventana existente
        ventanasSalas[salaId].focus();
        return;
    }

    // Construir URL con parámetros
    const urlPanelSala = `panel-sala.php?sala_id=${salaId}&timestamp=${Date.now()}`;
    
    // Configuración de la ventana
    const configuracionVentana = {
        width: 1400,
        height: 900,
        left: Math.round((screen.width - 1400) / 2),
        top: Math.round((screen.height - 900) / 2),
        scrollbars: 'yes',
        resizable: 'yes',
        status: 'no',
        toolbar: 'no',
        menubar: 'no',
        location: 'no'
    };

    const opcionesVentana = Object.entries(configuracionVentana)
        .map(([key, value]) => `${key}=${value}`)
        .join(',');

    // Abrir nueva ventana
    const ventanaSala = window.open(urlPanelSala, `sala_${salaId}`, opcionesVentana);
    
    if (ventanaSala) {
        ventanasSalas[salaId] = ventanaSala;
        
        // Configurar comunicación con la ventana
        configurarComunicacionVentana(salaId, ventanaSala);
        
        // Iniciar monitoreo de la ventana
        iniciarMonitoreoVentana(salaId, ventanaSala);
        
        console.log(`Panel de sala ${salaId} abierto exitosamente`);
    } else {
        alert('No se pudo abrir el panel de sala. Verifica que no tengas bloqueado las ventanas emergentes.');
    }
}

// Configurar comunicación bidireccional con la ventana de sala
function configurarComunicacionVentana(salaId, ventana) {
    // Escuchar mensajes desde la ventana de sala
    window.addEventListener('message', function(event) {
        // Verificar origen del mensaje
        if (event.source !== ventana) return;
        
        switch(event.data.tipo) {
            case 'compra_realizada':
                manejarCompraRealizada(event.data);
                break;
                
            case 'actualizacion_sala':
                manejarActualizacionSala(event.data);
                break;
                
            case 'solicitar_datos_sala':
                enviarDatosSala(salaId, ventana);
                break;
                
            case 'sala_lista':
                // La ventana de la sala está lista para recibir datos
                enviarDatosSalaCompletos(salaId, ventana);
                break;
        }
    });

    // Enviar datos iniciales cuando la ventana esté lista
    ventana.addEventListener('load', function() {
        setTimeout(() => {
            enviarDatosSalaCompletos(salaId, ventana);
        }, 500);
    });
}

// Iniciar monitoreo de estado de la ventana
function iniciarMonitoreoVentana(salaId, ventana) {
    const intervalo = setInterval(function() {
        if (ventana.closed) {
            // Limpiar cuando la ventana se cierre
            clearInterval(intervalo);
            delete ventanasSalas[salaId];
            
            if (intervalosActualizacion[salaId]) {
                clearInterval(intervalosActualizacion[salaId]);
                delete intervalosActualizacion[salaId];
            }
            
            console.log(`Panel de sala ${salaId} cerrado`);
            
            // Actualizar estado en el panel principal
            actualizarEstadoSalaEnPanel(salaId, false);
        }
    }, 1000);
    
    // Iniciar actualizaciones periódicas
    iniciarActualizacionesPeriodicas(salaId);
}

// Manejar compra realizada desde la ventana de sala
function manejarCompraRealizada(datos) {
    const { salaId, compra } = datos;
    
    // Actualizar datos de la sala en el panel principal
    const sala = buscarSalaPorId(salaId);
    if (sala) {
        // Actualizar jugadores
        if (!sala.jugadoresActuales) sala.jugadoresActuales = 0;
        sala.jugadoresActuales += 1;
        
        // Actualizar cartones vendidos
        if (!sala.cartonesVendidos) sala.cartonesVendidos = 0;
        sala.cartonesVendidos += compra.cartones;
        
        // Actualizar ingresos
        if (!sala.ingresos) sala.ingresos = 0;
        sala.ingresos += compra.total;
        
        // Actualizar última actividad
        sala.ultimaActividad = new Date().toISOString();
        
        // Actualizar interfaz del panel principal
        actualizarTarjetaSala(salaId);
        
        // Mostrar notificación
        mostrarNotificacionCompra(sala.nombre, compra);
    }
}

// Manejar actualización de sala desde la ventana
function manejarActualizacionSala(datos) {
    const sala = buscarSalaPorId(datos.salaId);
    if (sala) {
        Object.assign(sala, datos.cambios);
        actualizarTarjetaSala(datos.salaId);
    }
}

// Enviar datos completos de la sala a la ventana
function enviarDatosSalaCompletos(salaId, ventana) {
    const sala = buscarSalaPorId(salaId);
    
    if (sala && !ventana.closed) {
        const datosCompletos = {
            ...sala,
            // Agregar datos calculados
            cartonesDisponibles: (sala.cantidadCartones || 200) - (sala.cartonesVendidos || 0),
            ocupacionPorcentaje: Math.round(((sala.cartonesVendidos || 0) / (sala.cantidadCartones || 200)) * 100),
            tiempoTranscurrido: sala.fechaCreacion ? 
                Math.floor((Date.now() - new Date(sala.fechaCreacion).getTime()) / 1000) : 0
        };
        
        ventana.postMessage({
            tipo: 'datos_sala_inicial',
            sala: datosCompletos
        }, '*');
    }
}

// Iniciar actualizaciones periódicas para la sala
function iniciarActualizacionesPeriodicas(salaId) {
    const intervalo = setInterval(function() {
        const ventana = ventanasSalas[salaId];
        
        if (ventana && !ventana.closed) {
            // Enviar actualizaciones periódicas
            enviarActualizacionPeriodica(salaId, ventana);
        } else {
            clearInterval(intervalo);
            delete intervalosActualizacion[salaId];
        }
    }, 5000); // Actualizar cada 5 segundos
    
    intervalosActualizacion[salaId] = intervalo;
}

// Enviar actualización periódica a la ventana de sala
function enviarActualizacionPeriodica(salaId, ventana) {
    const sala = buscarSalaPorId(salaId);
    
    if (sala) {
        ventana.postMessage({
            tipo: 'actualizacion_periodica',
            datos: {
                jugadoresActuales: sala.jugadoresActuales || 0,
                cartonesVendidos: sala.cartonesVendidos || 0,
                ultimaActividad: sala.ultimaActividad,
                estado: sala.estado
            }
        }, '*');
    }
}

// Buscar sala por ID en los datos existentes
function buscarSalaPorId(salaId) {
    // Esta función debe adaptarse según cómo tengas organizados los datos de las salas
    // Ejemplo asumiendo que tienes un array global 'salas' o similar
    if (typeof salas !== 'undefined' && Array.isArray(salas)) {
        return salas.find(sala => sala.id === salaId);
    }
    
    // Si usas otro sistema de almacenamiento, adaptalo aquí
    // Por ejemplo, si usas localStorage:
    const salasGuardadas = localStorage.getItem('salas');
    if (salasGuardadas) {
        const salasArray = JSON.parse(salasGuardadas);
        return salasArray.find(sala => sala.id === salaId);
    }
    
    return null;
}

// Actualizar tarjeta de sala en el panel principal
function actualizarTarjetaSala(salaId) {
    const sala = buscarSalaPorId(salaId);
    if (!sala) return;
    
    // Buscar el elemento de la tarjeta en el DOM
    const tarjetaSala = document.querySelector(`[data-sala-id="${salaId}"]`);
    
    if (tarjetaSala) {
        // Actualizar jugadores
        const jugadoresElement = tarjetaSala.querySelector('.jugadores-count');
        if (jugadoresElement) {
            jugadoresElement.textContent = sala.jugadoresActuales || 0;
        }
        
        // Actualizar cartones vendidos
        const cartonesElement = tarjetaSala.querySelector('.cartones-vendidos');
        if (cartonesElement) {
            cartonesElement.textContent = sala.cartonesVendidos || 0;
        }
        
        // Actualizar ingresos
        const ingresosElement = tarjetaSala.querySelector('.ingresos-total');
        if (ingresosElement) {
            ingresosElement.textContent = formatearMoneda(sala.ingresos || 0);
        }
        
        // Actualizar estado visual
        actualizarEstadoVisualSala(tarjetaSala, sala);
    }
}

// Actualizar estado visual de la sala
function actualizarEstadoVisualSala(tarjeta, sala) {
    const estadoElement = tarjeta.querySelector('.estado-sala');
    const ocupacion = ((sala.cartonesVendidos || 0) / (sala.cantidadCartones || 200)) * 100;
    
    // Actualizar clase de estado según ocupación
    tarjeta.classList.remove('sala-llena', 'sala-media', 'sala-vacia');
    
    if (ocupacion >= 80) {
        tarjeta.classList.add('sala-llena');
        estadoElement.innerHTML = '<i class="fas fa-fire"></i> Muy Popular';
    } else if (ocupacion >= 50) {
        tarjeta.classList.add('sala-media');
        estadoElement.innerHTML = '<i class="fas fa-users"></i> Activa';
    } else {
        tarjeta.classList.add('sala-vacia');
        estadoElement.innerHTML = '<i class="fas fa-clock"></i> Esperando';
    }
}

// Mostrar notificación de compra
function mostrarNotificacionCompra(nombreSala, compra) {
    // Crear notificación toast
    const toast = document.createElement('div');
    toast.className = 'toast show position-fixed top-0 end-0 m-3';
    toast.style.zIndex = '9999';
    
    toast.innerHTML = `
        <div class="toast-header bg-success text-white">
            <i class="fas fa-shopping-cart me-2"></i>
            <strong class="me-auto">Nueva Compra</strong>
            <small>Ahora</small>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body">
            <strong>${nombreSala}</strong><br>
            ${compra.cartones} cartones vendidos<br>
            <span class="text-success fw-bold">${formatearMoneda(compra.total)}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    // Auto-eliminar después de 5 segundos
    setTimeout(() => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }, 5000);
}

// Cerrar todas las ventanas de salas
function cerrarTodasLasVentanasSalas() {
    Object.keys(ventanasSalas).forEach(salaId => {
        const ventana = ventanasSalas[salaId];
        if (ventana && !ventana.closed) {
            ventana.close();
        }
    });
    
    ventanasSalas = {};
    
    // Limpiar intervalos
    Object.values(intervalosActualizacion).forEach(intervalo => {
        clearInterval(intervalo);
    });
    intervalosActualizacion = {};
}

// Función para agregar botón "Ver Sala" a las tarjetas existentes
function agregarBotonesVerSala() {
    document.querySelectorAll('.sala-card').forEach(tarjeta => {
        const salaId = tarjeta.dataset.salaId;
        
        if (salaId && !tarjeta.querySelector('.btn-ver-sala')) {
            const boton = document.createElement('button');
            boton.className = 'btn btn-primary btn-sm btn-ver-sala';
            boton.innerHTML = '<i class="fas fa-eye me-1"></i>Ver Sala';
            boton.onclick = () => abrirPanelSala(salaId);
            
            // Buscar el contenedor de acciones o crear uno
            let contenedorAcciones = tarjeta.querySelector('.card-actions');
            if (!contenedorAcciones) {
                contenedorAcciones = document.createElement('div');
                contenedorAcciones.className = 'card-actions mt-2 d-flex gap-2';
                
                const cardBody = tarjeta.querySelector('.card-body');
                if (cardBody) {
                    cardBody.appendChild(contenedorAcciones);
                }
            }
            
            contenedorAcciones.appendChild(boton);
        }
    });
}

// Función principal para abrir panel de sala
function abrirPanelSala(salaId) {
    const sala = buscarSalaPorId(salaId);
    
    if (!sala) {
        alert('Sala no encontrada');
        return;
    }

    // Verificar si ya hay una ventana abierta para esta sala
    if (ventanasSalas[salaId] && !ventanasSalas[salaId].closed) {
        // Enfocar ventana existente
        ventanasSalas[salaId].focus();
        return;
    }

    // Construir URL con parámetros
    const urlPanelSala = `panel-sala.php?sala_id=${salaId}&timestamp=${Date.now()}`;
    
    // Configuración de la ventana
    const configuracionVentana = {
        width: 1400,
        height: 900,
        left: Math.round((screen.width - 1400) / 2),
        top: Math.round((screen.height - 900) / 2),
        scrollbars: 'yes',
        resizable: 'yes',
        status: 'no',
        toolbar: 'no',
        menubar: 'no',
        location: 'no'
    };

    const opcionesVentana = Object.entries(configuracionVentana)
        .map(([key, value]) => `${key}=${value}`)
        .join(',');

    // Abrir nueva ventana
    const ventanaSala = window.open(urlPanelSala, `sala_${salaId}`, opcionesVentana);
    
    if (ventanaSala) {
        ventanasSalas[salaId] = ventanaSala;
        
        // Configurar comunicación con la ventana
        configurarComunicacionVentana(salaId, ventanaSala);
        
        // Iniciar monitoreo de la ventana
        iniciarMonitoreoVentana(salaId, ventanaSala);
        
        console.log(`Panel de sala ${salaId} abierto exitosamente`);
    } else {
        alert('No se pudo abrir el panel de sala. Verifica que no tengas bloqueado las ventanas emergentes.');
    }
}

// Configurar comunicación bidireccional con la ventana de sala
function configurarComunicacionVentana(salaId, ventana) {
    // Escuchar mensajes desde la ventana de sala
    window.addEventListener('message', function(event) {
        // Verificar origen del mensaje
        if (event.source !== ventana) return;
        
        switch(event.data.tipo) {
            case 'compra_realizada':
                manejarCompraRealizada(event.data);
                break;
                
            case 'actualizacion_sala':
                manejarActualizacionSala(event.data);
                break;
                
            case 'solicitar_datos_sala':
                enviarDatosSala(salaId, ventana);
                break;
                
            case 'sala_lista':
                // La ventana de la sala está lista para recibir datos
                enviarDatosSalaCompletos(salaId, ventana);
                break;
        }
    });

    // Enviar datos iniciales cuando la ventana esté lista
    ventana.addEventListener('load', function() {
        setTimeout(() => {
            enviarDatosSalaCompletos(salaId, ventana);
        }, 500);
    });
}

// Iniciar monitoreo de estado de la ventana
function iniciarMonitoreoVentana(salaId, ventana) {
    const intervalo = setInterval(function() {
        if (ventana.closed) {
            // Limpiar cuando la ventana se cierre
            clearInterval(intervalo);
            delete ventanasSalas[salaId];
            
            if (intervalosActualizacion[salaId]) {
                clearInterval(intervalosActualizacion[salaId]);
                delete intervalosActualizacion[salaId];
            }
            
            console.log(`Panel de sala ${salaId} cerrado`);
            
            // Actualizar estado en el panel principal
            actualizarEstadoSalaEnPanel(salaId, false);
        }
    }, 1000);
    
    // Iniciar actualizaciones periódicas
    iniciarActualizacionesPeriodicas(salaId);
}

// Manejar compra realizada desde la ventana de sala
function manejarCompraRealizada(datos) {
    const { salaId, compra } = datos;
    
    // Actualizar datos de la sala en el panel principal
    const sala = buscarSalaPorId(salaId);
    if (sala) {
        // Actualizar jugadores
        if (!sala.jugadoresActuales) sala.jugadoresActuales = 0;
        sala.jugadoresActuales += 1;
        
        // Actualizar cartones vendidos
        if (!sala.cartonesVendidos) sala.cartonesVendidos = 0;
        sala.cartonesVendidos += compra.cartones;
        
        // Actualizar ingresos
        if (!sala.ingresos) sala.ingresos = 0;
        sala.ingresos += compra.total;
        
        // Actualizar última actividad
        sala.ultimaActividad = new Date().toISOString();
        
        // Actualizar interfaz del panel principal
        actualizarTarjetaSala(salaId);
        
        // Mostrar notificación
        mostrarNotificacionCompra(sala.nombre, compra);
    }
}

// Manejar actualización de sala desde la ventana
function manejarActualizacionSala(datos) {
    const sala = buscarSalaPorId(datos.salaId);
    if (sala) {
        Object.assign(sala, datos.cambios);
        actualizarTarjetaSala(datos.salaId);
    }
}

// Enviar datos completos de la sala a la ventana
function enviarDatosSalaCompletos(salaId, ventana) {
    const sala = buscarSalaPorId(salaId);
    
    if (sala && !ventana.closed) {
        const datosCompletos = {
            ...sala,
            // Agregar datos calculados
            cartonesDisponibles: (sala.cantidadCartones || 200) - (sala.cartonesVendidos || 0),
            ocupacionPorcentaje: Math.round(((sala.cartonesVendidos || 0) / (sala.cantidadCartones || 200)) * 100),
            tiempoTranscurrido: sala.fechaCreacion ? 
                Math.floor((Date.now() - new Date(sala.fechaCreacion).getTime()) / 1000) : 0
        };
        
        ventana.postMessage({
            tipo: 'datos_sala_inicial',
            sala: datosCompletos
        }, '*');
    }
}

// Iniciar actualizaciones periódicas para la sala
function iniciarActualizacionesPeriodicas(salaId) {
    const intervalo = setInterval(function() {
        const ventana = ventanasSalas[salaId];
        
        if (ventana && !ventana.closed) {
            // Enviar actualizaciones periódicas
            enviarActualizacionPeriodica(salaId, ventana);
        } else {
            clearInterval(intervalo);
            delete intervalosActualizacion[salaId];
        }
    }, 5000); // Actualizar cada 5 segundos
    
    intervalosActualizacion[salaId] = intervalo;
}

// Enviar actualización periódica a la ventana de sala
function enviarActualizacionPeriodica(salaId, ventana) {
    const sala = buscarSalaPorId(salaId);
    
    if (sala) {
        ventana.postMessage({
            tipo: 'actualizacion_periodica',
            datos: {
                jugadoresActuales: sala.jugadoresActuales || 0,
                cartonesVendidos: sala.cartonesVendidos || 0,
                ultimaActividad: sala.ultimaActividad,
                estado: sala.estado
            }
        }, '*');
    }
}

// Buscar sala por ID en los datos existentes
function buscarSalaPorId(salaId) {
    // Esta función debe adaptarse según cómo tengas organizados los datos de las salas
    // Ejemplo asumiendo que tienes un array global 'salas' o similar
    if (typeof salas !== 'undefined' && Array.isArray(salas)) {
        return salas.find(sala => sala.id === salaId);
    }
    
    // Si usas otro sistema de almacenamiento, adaptalo aquí
    // Por ejemplo, si usas datos simulados en memoria
    if (typeof datosSalas !== 'undefined') {
        return datosSalas.find(sala => sala.id == salaId);
    }
    
    return null;
}

// Actualizar tarjeta de sala en el panel principal
function actualizarTarjetaSala(salaId) {
    const sala = buscarSalaPorId(salaId);
    if (!sala) return;
    
    // Buscar el elemento de la tarjeta en el DOM
    const tarjetaSala = document.querySelector(`[data-sala-id="${salaId}"]`);
    
    if (tarjetaSala) {
        // Actualizar jugadores
        const jugadoresElement = tarjetaSala.querySelector('.jugadores-count');
        if (jugadoresElement) {
            jugadoresElement.textContent = sala.jugadoresActuales || 0;
        }
        
        // Actualizar cartones vendidos
        const cartonesElement = tarjetaSala.querySelector('.cartones-vendidos');
        if (cartonesElement) {
            cartonesElement.textContent = sala.cartonesVendidos || 0;
        }
        
        // Actualizar ingresos
        const ingresosElement = tarjetaSala.querySelector('.ingresos-total');
        if (ingresosElement) {
            ingresosElement.textContent = formatearMoneda(sala.ingresos || 0);
        }
        
        // Actualizar estado visual
        actualizarEstadoVisualSala(tarjetaSala, sala);
    }
}

// Actualizar estado visual de la sala
function actualizarEstadoVisualSala(tarjeta, sala) {
    const estadoElement = tarjeta.querySelector('.estado-sala');
    const ocupacion = ((sala.cartonesVendidos || 0) / (sala.cantidadCartones || 200)) * 100;
    
    // Actualizar clase de estado según ocupación
    tarjeta.classList.remove('sala-llena', 'sala-media', 'sala-vacia');
    
    if (ocupacion >= 80) {
        tarjeta.classList.add('sala-llena');
        if (estadoElement) {
            estadoElement.innerHTML = '<i class="fas fa-fire"></i> Muy Popular';
        }
    } else if (ocupacion >= 50) {
        tarjeta.classList.add('sala-media');
        if (estadoElement) {
            estadoElement.innerHTML = '<i class="fas fa-users"></i> Activa';
        }
    } else {
        tarjeta.classList.add('sala-vacia');
        if (estadoElement) {
            estadoElement.innerHTML = '<i class="fas fa-clock"></i> Esperando';
        }
    }
}

// Actualizar estado de sala en el panel principal
function actualizarEstadoSalaEnPanel(salaId, estaAbierta) {
    const tarjetaSala = document.querySelector(`[data-sala-id="${salaId}"]`);
    if (tarjetaSala) {
        const btnVerSala = tarjetaSala.querySelector('.btn-ver-sala');
        if (btnVerSala) {
            if (estaAbierta) {
                btnVerSala.innerHTML = '<i class="fas fa-external-link-alt me-1"></i>Panel Abierto';
                btnVerSala.classList.add('btn-success');
                btnVerSala.classList.remove('btn-primary');
            } else {
                btnVerSala.innerHTML = '<i class="fas fa-eye me-1"></i>Ver Sala';
                btnVerSala.classList.add('btn-primary');
                btnVerSala.classList.remove('btn-success');
            }
        }
    }
}

// Mostrar notificación de compra
function mostrarNotificacionCompra(nombreSala, compra) {
    // Crear notificación toast
    const toast = document.createElement('div');
    toast.className = 'toast show position-fixed top-0 end-0 m-3';
    toast.style.zIndex = '9999';
    
    toast.innerHTML = `
        <div class="toast-header bg-success text-white">
            <i class="fas fa-shopping-cart me-2"></i>
            <strong class="me-auto">Nueva Compra</strong>
            <small>Ahora</small>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body">
            <strong>${nombreSala}</strong><br>
            ${compra.cartones} cartones vendidos<br>
            <span class="text-success fw-bold">${formatearMoneda(compra.total)}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    // Auto-eliminar después de 5 segundos
    setTimeout(() => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }, 5000);
}

// Cerrar todas las ventanas de salas
function cerrarTodasLasVentanasSalas() {
    Object.keys(ventanasSalas).forEach(salaId => {
        const ventana = ventanasSalas[salaId];
        if (ventana && !ventana.closed) {
            ventana.close();
        }
    });
    
    ventanasSalas = {};
    
    // Limpiar intervalos
    Object.values(intervalosActualizacion).forEach(intervalo => {
        clearInterval(intervalo);
    });
    intervalosActualizacion = {};
}

// Función para agregar botón "Ver Sala" a las tarjetas existentes
function agregarBotonesVerSala() {
    document.querySelectorAll('.sala-card').forEach(tarjeta => {
        const salaId = tarjeta.dataset.salaId;
        
        if (salaId && !tarjeta.querySelector('.btn-ver-sala')) {
            const boton = document.createElement('button');
            boton.className = 'btn btn-primary btn-sm btn-ver-sala';
            boton.innerHTML = '<i class="fas fa-eye me-1"></i>Ver Sala';
            boton.onclick = () => abrirPanelSala(salaId);
            
            // Agregar el botón al contenedor de acciones de la tarjeta
            const accionesContainer = tarjeta.querySelector('.acciones-sala');
            if (accionesContainer) {
                accionesContainer.appendChild(boton);
            } else {
                // Si no existe un contenedor, crearlo
                const cardBody = tarjeta.querySelector('.card-body');
                if (cardBody) {
                    const divAcciones = document.createElement('div');
                    divAcciones.className = 'acciones-sala mt-2';
                    divAcciones.appendChild(boton);
                    cardBody.appendChild(divAcciones);
                }
            }
        }
    });
}

// Función de utilidad para formatear moneda
function formatearMoneda(valor) {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 0
    }).format(valor);
}

// ========== FUNCIONES DE INICIALIZACIÓN ==========

// Inicializar sistema de conexión entre paneles
function inicializarSistemaConexion() {
    console.log('Inicializando sistema de conexión entre paneles...');
    
    // Agregar botones a tarjetas existentes
    agregarBotonesVerSala();
    
    // Escuchar cambios en el DOM para nuevas tarjetas
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'childList') {
                mutation.addedNodes.forEach(function(node) {
                    if (node.nodeType === 1 && node.classList.contains('sala-card')) {
                        // Nueva tarjeta agregada, agregar botón
                        const salaId = node.dataset.salaId;
                        if (salaId && !node.querySelector('.btn-ver-sala')) {
                            setTimeout(() => agregarBotonesVerSala(), 100);
                        }
                    }
                });
            }
        });
    });
    
    // Observar cambios en el contenedor de salas
    const salaContainer = document.querySelector('.salas-container') || document.body;
    observer.observe(salaContainer, {
        childList: true,
        subtree: true
    });
    
    console.log('Sistema de conexión inicializado correctamente');
}

// ========== FUNCIONES DE GESTIÓN DE ESTADO ==========

// Obtener estado de todas las ventanas abiertas
function obtenerEstadoVentanas() {
    const estado = {};
    
    Object.keys(ventanasSalas).forEach(salaId => {
        const ventana = ventanasSalas[salaId];
        estado[salaId] = {
            abierta: ventana && !ventana.closed,
            url: ventana ? ventana.location.href : null,
            titulo: ventana ? ventana.document.title : null
        };
    });
    
    return estado;
}

// Sincronizar datos entre panel principal y ventanas de sala
function sincronizarDatosGlobales() {
    Object.keys(ventanasSalas).forEach(salaId => {
        const ventana = ventanasSalas[salaId];
        if (ventana && !ventana.closed) {
            enviarDatosSalaCompletos(salaId, ventana);
        }
    });
}

// Función para limpiar recursos al cerrar la aplicación
function limpiarRecursosSistema() {
    // Cerrar todas las ventanas
    cerrarTodasLasVentanasSalas();
    
    // Limpiar eventos
    window.removeEventListener('beforeunload', limpiarRecursosSistema);
    
    console.log('Recursos del sistema de conexión limpiados');
}

// ========== EVENTOS GLOBALES ==========

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    // Esperar un poco para que otros scripts se inicialicen
    setTimeout(inicializarSistemaConexion, 500);
});

// Limpiar recursos al cerrar la ventana principal
window.addEventListener('beforeunload', limpiarRecursosSistema);

// ========== INTERFAZ PÚBLICA ==========

// Exportar funciones principales para uso externo
window.SistemaConexionSalas = {
    // Funciones principales
    abrirPanelSala: abrirPanelSala,
    cerrarTodasLasVentanas: cerrarTodasLasVentanasSalas,
    agregarBotonesVerSala: agregarBotonesVerSala,
    
    // Funciones de estado
    obtenerEstadoVentanas: obtenerEstadoVentanas,
    sincronizarDatos: sincronizarDatosGlobales,
    
    // Funciones de utilidad
    formatearMoneda: formatearMoneda,
    buscarSalaPorId: buscarSalaPorId,
    
    // Variables de estado (solo lectura)
    get ventanasAbiertas() {
        return Object.keys(ventanasSalas).filter(id => ventanasSalas[id] && !ventanasSalas[id].closed);
    },
    
    get totalVentanas() {
        return Object.keys(ventanasSalas).length;
    }
};

// ========== FUNCIONES DE DEPURACIÓN ==========

// Función para debug y desarrollo
function debugSistemaConexion() {
    console.group('Debug Sistema Conexión Salas');
    console.log('Ventanas abiertas:', ventanasSalas);
    console.log('Intervalos activos:', intervalosActualizacion);
    console.log('Estado ventanas:', obtenerEstadoVentanas());
    console.groupEnd();
}

// Hacer disponible la función de debug en consola
window.debugConexionSalas = debugSistemaConexion;