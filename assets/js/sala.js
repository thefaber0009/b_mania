
// Variables globales
let datosSala = {};
let cartonesSeleccionados = [];
let comboSeleccionado = null;
let salaId = null;

// Inicialización
document.addEventListener('DOMContentLoaded', function() {
    // Obtener ID de la sala desde la URL
    const urlParams = new URLSearchParams(window.location.search);
    salaId = urlParams.get('sala') || urlParams.get('sala_id') || 1;
    
    // Cargar datos guardados localmente o datos de ejemplo
    cargarDatosLocales();
    
    // Configurar eventos
    configurarEventos();
    
    // Inicializar la funcionalidad de selección de cartones
    inicializarSeleccionCartones();
    
    // Actualizar resumen inicial
    actualizarResumen();
});

// Funciones de almacenamiento local
function guardarDatosLocales() {
    const datosAGuardar = {
        salaId: salaId,
        cartonesSeleccionados: cartonesSeleccionados,
        comboSeleccionado: comboSeleccionado,
        datosSala: datosSala,
        timestamp: new Date().getTime()
    };
    
    try {
        // Usar variables en memoria en lugar de localStorage
        window.datosTemporales = datosAGuardar;
    } catch (error) {
        console.warn('No se pudieron guardar los datos temporalmente:', error);
    }
}

function cargarDatosLocales() {
    try {
        // Intentar cargar datos temporales
        const datosGuardados = window.datosTemporales;
        
        if (datosGuardados && datosGuardados.salaId == salaId) {
            // Verificar que los datos no sean muy antiguos (máximo 1 hora)
            const horaActual = new Date().getTime();
            const diferencia = horaActual - datosGuardados.timestamp;
            const unaHora = 60 * 60 * 1000;
            
            if (diferencia < unaHora) {
                cartonesSeleccionados = datosGuardados.cartonesSeleccionados || [];
                comboSeleccionado = datosGuardados.comboSeleccionado;
                datosSala = datosGuardados.datosSala || {};
                
                if (Object.keys(datosSala).length > 0) {
                    inicializarSala();
                    return;
                }
            }
        }
    } catch (error) {
        console.warn('No se pudieron cargar los datos temporales:', error);
    }
    
    // Si no hay datos guardados o son muy antiguos, cargar datos de ejemplo
    cargarDatosEjemplo();
}

function limpiarDatosLocales() {
    try {
        delete window.datosTemporales;
    } catch (error) {
        console.warn('Error al limpiar datos temporales:', error);
    }
}

// Datos de ejemplo para demostración
function cargarDatosEjemplo() {
    datosSala = {
        id: salaId || 1,
        nombre: "Sala Diamante VIP",
        tipo: "vip",
        estado: "activa",
        cantidadCartones: 100,
        valorPremio: 1000000,
        duracionMaxima: 30,
        modos: [
            { nombre: "Casa Llena", precio: 5000 },
            { nombre: "1 Línea", precio: 2000 },
            { nombre: "2 Líneas", precio: 3000 },
            { nombre: "4 Esquinas", precio: 2500 }
        ],
        combos: [
            { nombre: "Combo Básico", cantidad: 5, precio: 20000, ahorro: 5000 },
            { nombre: "Combo Premium", cantidad: 10, precio: 35000, ahorro: 15000 },
            { nombre: "Combo VIP", cantidad: 20, precio: 60000, ahorro: 40000 }
        ],
        jugadoresActuales: 15,
        capacidadJugadores: { limitada: true, limite: 50 }
    };
    
    inicializarSala();
}

// Inicializar la interfaz de la sala
function inicializarSala() {
    // Actualizar información básica
    document.getElementById('nombreSala').textContent = datosSala.nombre;
    document.getElementById('salaId').textContent = '#' + datosSala.id;
    document.getElementById('totalCartones').textContent = datosSala.cantidadCartones;
    document.getElementById('valorPremio').textContent = formatearMoneda(datosSala.valorPremio);
    document.getElementById('jugadoresActuales').textContent = datosSala.jugadoresActuales || 0;

    // Generar modos de juego
    generarModos();
    
    // Generar combos si existen
    if (datosSala.combos && datosSala.combos.length > 0) {
        generarCombos();
        document.getElementById('combosSection').style.display = 'block';
    }

    // Inicializar temporizador si hay duración
    if (datosSala.duracionMaxima) {
        iniciarTemporizador();
    }
    
    // Actualizar resumen inicial
    actualizarResumen();
    
    // Guardar datos después de inicializar
    guardarDatosLocales();
}

// Generar modos de juego
function generarModos() {
    const container = document.getElementById('modosContainer');
    if (!container) return;
    
    let html = '';
    datosSala.modos.forEach(modo => {
        html += `
            <span class="modo-badge">
                ${modo.nombre} - ${formatearMoneda(modo.precio)}
            </span>
        `;
    });
    container.innerHTML = html;
}

// Generar combos disponibles
function generarCombos() {
    const container = document.getElementById('combosContainer');
    if (!container) return;
    
    let html = '';
    datosSala.combos.forEach((combo, index) => {
        const precioUnitario = Math.round(combo.precio / combo.cantidad);
        const ahorro = combo.ahorro || ((datosSala.modos[0]?.precio || 5000) * combo.cantidad - combo.precio);
        
        html += `
            <div class="combo-card" onclick="seleccionarCombo(${index})" data-combo="${index}">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1">${combo.nombre}</h5>
                        <p class="mb-0">${combo.cantidad} cartones por ${formatearMoneda(combo.precio)}</p>
                        <small class="opacity-75">Precio por cartón: ${formatearMoneda(precioUnitario)}</small>
                    </div>
                    <div class="text-end">
                        <div class="badge bg-warning text-dark">
                            Ahorra ${formatearMoneda(ahorro)}
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    container.innerHTML = html;
}

// Inicializar selección de cartones
function inicializarSeleccionCartones() {
    // Obtener todos los cartones del DOM
    const cartones = document.querySelectorAll('.carton');
    
    cartones.forEach(carton => {
        const cartonId = parseInt(carton.getAttribute('data-carton-id'));
        const checkbox = carton.querySelector(`input[type="checkbox"]`);
        
        // Agregar evento de click al cartón completo
        carton.addEventListener('click', function(e) {
            e.preventDefault();
            toggleCarton(cartonId);
        });
        
        // Restaurar estado guardado
        if (cartonesSeleccionados.includes(cartonId)) {
            carton.classList.add('selected');
            if (checkbox) checkbox.checked = true;
        }
    });
    
    // Restaurar combo seleccionado si existe
    if (comboSeleccionado) {
        const comboIndex = datosSala.combos.findIndex(combo => 
            combo.nombre === comboSeleccionado.nombre && combo.cantidad === comboSeleccionado.cantidad
        );
        if (comboIndex !== -1) {
            document.querySelectorAll('.combo-card').forEach((card, i) => {
                card.classList.toggle('selected', i === comboIndex);
            });
        }
    }
}

// Configurar eventos de la interfaz
function configurarEventos() {
    // Filtros de cartones
    const filtros = document.querySelectorAll('.btn-filtro');
    filtros.forEach(btn => {
        btn.addEventListener('click', function() {
            // Remover clase active de todos los filtros
            filtros.forEach(b => b.classList.remove('active'));
            // Agregar clase active al filtro seleccionado
            this.classList.add('active');
            filtrarCartones(this.dataset.filtro);
        });
    });

    // Guardar datos antes de cerrar la página
    window.addEventListener('beforeunload', function() {
        guardarDatosLocales();
    });

    // Guardar datos periódicamente cada 30 segundos
    setInterval(guardarDatosLocales, 30000);
}

// Seleccionar/deseleccionar cartón
function toggleCarton(cartonId) {
    const carton = document.querySelector(`[data-carton-id="${cartonId}"]`);
    const checkbox = document.getElementById(`carton${cartonId}`);
    
    if (!carton || !checkbox) return;

    // Verificar si el cartón está ocupado
    if (carton.classList.contains('ocupado')) {
        return; // No se puede seleccionar si está ocupado
    }

    const index = cartonesSeleccionados.indexOf(cartonId);
    
    if (index > -1) {
        // Deseleccionar
        cartonesSeleccionados.splice(index, 1);
        carton.classList.remove('selected');
        checkbox.checked = false;
    } else {
        // Seleccionar
        cartonesSeleccionados.push(cartonId);
        carton.classList.add('selected');
        checkbox.checked = true;
    }

    // Verificar si coincide con algún combo
    verificarCombo();
    actualizarResumen();
    guardarDatosLocales();
}

// Seleccionar combo
function seleccionarCombo(index) {
    const combo = datosSala.combos[index];
    if (!combo) return;
    
    // Limpiar selección anterior
    limpiarSeleccion();
    
    // Marcar combo como seleccionado
    document.querySelectorAll('.combo-card').forEach((card, i) => {
        card.classList.toggle('selected', i === index);
    });
    
    comboSeleccionado = combo;
    
    // Seleccionar cartones automáticamente
    seleccionarCartonesParaCombo(combo.cantidad);
    
    actualizarResumen();
    guardarDatosLocales();
}

// Seleccionar cartones para combo
function seleccionarCartonesParaCombo(cantidad) {
    const cartonesDisponibles = document.querySelectorAll('.carton:not(.selected):not(.ocupado)');
    const cartonesArray = Array.from(cartonesDisponibles);
    
    // Seleccionar cartones aleatoriamente hasta completar la cantidad
    for (let i = 0; i < Math.min(cantidad, cartonesArray.length); i++) {
        const carton = cartonesArray[i];
        const cartonId = parseInt(carton.getAttribute('data-carton-id'));
        
        if (!cartonesSeleccionados.includes(cartonId)) {
            cartonesSeleccionados.push(cartonId);
            carton.classList.add('selected');
            const checkbox = document.getElementById(`carton${cartonId}`);
            if (checkbox) checkbox.checked = true;
        }
    }
}

// Verificar si la selección actual coincide con algún combo
function verificarCombo() {
    const cantidadSeleccionados = cartonesSeleccionados.length;
    
    // Buscar combo que coincida con la cantidad seleccionada
    const comboEncontrado = datosSala.combos.find(combo => combo.cantidad === cantidadSeleccionados);
    
    if (comboEncontrado && !comboSeleccionado) {
        // Marcar combo automáticamente
        const index = datosSala.combos.indexOf(comboEncontrado);
        document.querySelectorAll('.combo-card').forEach((card, i) => {
            card.classList.toggle('selected', i === index);
        });
        comboSeleccionado = comboEncontrado;
    } else if (!comboEncontrado && comboSeleccionado) {
        // Quitar selección de combo si ya no coincide
        document.querySelectorAll('.combo-card').forEach(card => {
            card.classList.remove('selected');
        });
        comboSeleccionado = null;
    }
}

// Selección aleatoria de cartones
function seleccionarAleatorio() {
    const cantidad = prompt('¿Cuántos cartones deseas seleccionar aleatoriamente?', '5');
    if (!cantidad || isNaN(cantidad) || cantidad <= 0) return;
    
    limpiarSeleccion();
    
    const cartonesDisponibles = Array.from(document.querySelectorAll('.carton:not(.ocupado)'))
        .map(el => parseInt(el.getAttribute('data-carton-id')))
        .filter(id => !isNaN(id));
    
    const cantidadNum = Math.min(parseInt(cantidad), cartonesDisponibles.length);
    const seleccionados = [];
    
    // Selección aleatoria sin repetición
    while (seleccionados.length < cantidadNum) {
        const randomIndex = Math.floor(Math.random() * cartonesDisponibles.length);
        const cartonId = cartonesDisponibles[randomIndex];
        
        if (!seleccionados.includes(cartonId)) {
            seleccionados.push(cartonId);
            toggleCarton(cartonId);
        }
    }
}

// Limpiar selección
function limpiarSeleccion() {
    // Limpiar cartones seleccionados
    cartonesSeleccionados.forEach(cartonId => {
        const carton = document.querySelector(`[data-carton-id="${cartonId}"]`);
        const checkbox = document.getElementById(`carton${cartonId}`);
        
        if (carton) {
            carton.classList.remove('selected');
        }
        if (checkbox) {
            checkbox.checked = false;
        }
    });

    // Limpiar combo seleccionado
    document.querySelectorAll('.combo-card').forEach(card => {
        card.classList.remove('selected');
    });

    cartonesSeleccionados = [];
    comboSeleccionado = null;
    
    actualizarResumen();
    guardarDatosLocales();
}

// Filtrar cartones
function filtrarCartones(filtro) {
    const cartones = document.querySelectorAll('.col-carton');
    
    cartones.forEach(col => {
        const carton = col.querySelector('.carton');
        let mostrar = true;
        
        switch(filtro) {
            case 'disponibles':
                mostrar = !carton.classList.contains('selected') && !carton.classList.contains('ocupado');
                break;
            case 'seleccionados':
                mostrar = carton.classList.contains('selected');
                break;
            case 'ocupados':
                mostrar = carton.classList.contains('ocupado');
                break;
            case 'todos':
            default:
                mostrar = true;
                break;
        }
        
        col.style.display = mostrar ? 'block' : 'none';
    });
}

// Actualizar resumen de compra
// Actualizar resumen de compra
function actualizarResumen() {
    const cantidadSeleccionados = cartonesSeleccionados.length;
    const contadorElement = document.getElementById('cartonesSeleccionados');
    const contadorCompraElement = document.getElementById('contadorCompra');
    
    if (contadorElement) {
        contadorElement.textContent = cantidadSeleccionados;
    }
    if (contadorCompraElement) {
        contadorCompraElement.textContent = cantidadSeleccionados;
    }

    let precioTotal = 0;
    let descuento = 0;
    let precioIndividual = datosSala.modos && datosSala.modos[0] ? datosSala.modos[0].precio : 5000;

    // Calcular precios
    if (comboSeleccionado && cantidadSeleccionados === comboSeleccionado.cantidad) {
        precioTotal = comboSeleccionado.precio;
        const precioSinCombo = precioIndividual * cantidadSeleccionados;
        descuento = precioSinCombo - precioTotal;
        
        const comboElement = document.getElementById('comboSeleccionado');
        const infoComboElement = document.getElementById('infoCombo');
        if (comboElement && infoComboElement) {
            comboElement.style.display = 'block';
            infoComboElement.innerHTML = `
                <strong>${comboSeleccionado.nombre}</strong><br>
                ${comboSeleccionado.cantidad} cartones por ${formatearMoneda(comboSeleccionado.precio)}<br>
                <small class="text-success">Ahorras: ${formatearMoneda(descuento)}</small>
            `;
        }
    } else {
        precioTotal = precioIndividual * cantidadSeleccionados;
        const comboElement = document.getElementById('comboSeleccionado');
        if (comboElement) {
            comboElement.style.display = 'none';
        }
    }

    // Actualizar detalles de precio
    const precioIndividualesElement = document.getElementById('precioIndividuales');
    const descuentoComboElement = document.getElementById('descuentoCombo');
    const totalPagarElement = document.getElementById('totalPagar');
    
    if (precioIndividualesElement) {
        precioIndividualesElement.textContent = formatearMoneda(precioIndividual * cantidadSeleccionados);
    }
    if (descuentoComboElement) {
        descuentoComboElement.textContent = descuento > 0 ? '-' + formatearMoneda(descuento) : '$0';
    }
    if (totalPagarElement) {
        totalPagarElement.textContent = formatearMoneda(precioTotal);
    }

    // Habilitar/deshabilitar botón de comprar
    const btnComprar = document.getElementById('btnComprar');
    if (btnComprar) {
        btnComprar.disabled = cantidadSeleccionados === 0;
        
        if (cantidadSeleccionados > 0) {
            btnComprar.classList.remove('pulse');
            btnComprar.classList.add('pulse');
        } else {
            btnComprar.classList.remove('pulse');
        }
    }
}

// Procesar compra
// ============== FUNCIÓN ÚNICA Y SIMPLIFICADA procesarCompra ==============
function procesarCompra() {
    console.log('procesarCompra() ejecutada');
    
    if (cartonesSeleccionados.length === 0) {
        alert('Debes seleccionar al menos un cartón');
        return;
    }
    
    // Verificar si el usuario está logueado
    if (!window.usuarioAutenticado) {
        alert('Debes iniciar sesión para comprar cartones');
        window.location.href = '../auth/login.php?redirect=sala&sala_id=' + salaId;
        return;
    }
    
    // Calcular total
    const total = calcularTotal();
    const precioUnitario = comboSeleccionado ? 
        (comboSeleccionado.precio / comboSeleccionado.cantidad) : 
        (datosSala.modos && datosSala.modos[0] ? datosSala.modos[0].precio : 5000);
    
    // Confirmar compra
    const mensajeConfirmacion = `
¿Confirmar compra de ${cartonesSeleccionados.length} cartones?

• Sala: ${datosSala.nombre}
• Cartones: ${cartonesSeleccionados.sort((a,b) => a-b).join(', ')}
${comboSeleccionado ? `• Combo: ${comboSeleccionado.nombre}` : ''}
• Total: ${formatearMoneda(total)}

Los cartones se reservarán por 10 minutos.
    `;
    
    if (!confirm(mensajeConfirmacion)) {
        return;
    }
    
    // Crear formulario de compra
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '../dashboard/panel_usuarios.php';
    form.style.display = 'none';
    
    // Campos básicos
    const campos = {
        'accion': 'procesar_compra_sala',
        'sala_id': salaId,
        'sala_nombre': datosSala.nombre,
        'cartones': JSON.stringify(cartonesSeleccionados),
        'total': total,
        'precio_unitario': precioUnitario,
        'combo_nombre': comboSeleccionado ? comboSeleccionado.nombre : '',
        'combo_cantidad': comboSeleccionado ? comboSeleccionado.cantidad : '',
        'combo_precio': comboSeleccionado ? comboSeleccionado.precio : 0,
        'combo_ahorro': comboSeleccionado ? (comboSeleccionado.ahorro || 0) : 0,
        'timestamp': Date.now()
    };
    
    // Agregar todos los campos
    for (const [key, value] of Object.entries(campos)) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = value;
        form.appendChild(input);
    }
    
    // Mostrar mensaje de procesamiento
    console.log('Procesando compra...', campos);
    
    // Agregar formulario al documento y enviar
    document.body.appendChild(form);
    form.submit();
}

// ============== FUNCIÓN ÚNICA confirmarCompra ==============
// ============== FUNCIÓN MODIFICADA confirmarCompra ==============
function confirmarCompra() {
    console.log('confirmarCompra() ejecutada');
    
    // Preparar datos de la compra COMPLETOS
    const datosCompra = {
        salaId: salaId,
        salaNombre: datosSala.nombre,
        cartonesSeleccionados: cartonesSeleccionados,
        comboSeleccionado: comboSeleccionado,
        total: calcularTotal(),
        datosSala: {
            nombre: datosSala.nombre,
            valorPremio: datosSala.valorPremio,
            modos: datosSala.modos,
            tipo: datosSala.tipo,
            estado: datosSala.estado
        },
        fecha: new Date().toISOString(),
        precioPorCarton: comboSeleccionado ? 
            (comboSeleccionado.precio / comboSeleccionado.cantidad) : 
            (datosSala.modos && datosSala.modos[0] ? datosSala.modos[0].precio : 5000)
    };
    
    console.log('Datos de compra completos:', datosCompra);
    
    // IMPORTANTE: Guardar en sessionStorage para transferencia inmediata
    sessionStorage.setItem('compraReciente', JSON.stringify({
        accion: 'procesar_compra_sala',
        datos: datosCompra,
        timestamp: Date.now()
    }));
    
    // También guardar en localStorage por si acaso
    localStorage.setItem('ultimaCompra', JSON.stringify(datosCompra));
    
    // Redirigir al panel de usuario
    console.log('Redirigiendo al panel de usuario...');
    window.location.href = '../dashboard/panel_usuarios.php?compra_reciente=true';
}

// Verificar si el usuario está logueado (simulación)
// Función para verificar si el usuario está logueado (REAL)
function verificarSesion() {
    // Usar la variable pasada desde PHP
    if (typeof window.usuarioAutenticado !== 'undefined') {
        return window.usuarioAutenticado;
    }
    
    // Si no está definida, intentar verificar de otra manera
    // (puedes hacer una petición AJAX al servidor si es necesario)
    console.warn('Variable de autenticación no definida, verificando con método alternativo');
    
    // Hacer una petición rápida al servidor para verificar sesión
    // Esta es una solución temporal
    try {
        const cookies = document.cookie;
        return cookies.includes('PHPSESSID') || cookies.includes('session');
    } catch (e) {
        console.error('Error verificando sesión:', e);
        return false;
    }
}

// Mostrar modal de confirmación
function mostrarModalConfirmacion() {
    // Calcular total
    let precioTotal = calcularTotal();

    // Llenar modal de confirmación
    const resumenHtml = `
        <div class="row mb-3">
            <div class="col-6"><strong>Sala:</strong></div>
            <div class="col-6">${datosSala.nombre}</div>
        </div>
        <div class="row mb-3">
            <div class="col-6"><strong>Cartones:</strong></div>
            <div class="col-6">${cartonesSeleccionados.length} cartones</div>
        </div>
        <div class="row mb-3">
            <div class="col-6"><strong>Números:</strong></div>
            <div class="col-6">${cartonesSeleccionados.sort((a,b) => a-b).join(', ')}</div>
        </div>
        ${comboSeleccionado ? `
        <div class="row mb-3">
            <div class="col-6"><strong>Combo:</strong></div>
            <div class="col-6">${comboSeleccionado.nombre}</div>
        </div>
        ` : ''}
        <div class="row mb-3">
            <div class="col-6"><strong>Total:</strong></div>
            <div class="col-6"><strong>${formatearMoneda(precioTotal)}</strong></div>
        </div>
    `;

    const resumenElement = document.getElementById('resumenCompraModal');
    if (resumenElement) {
        resumenElement.innerHTML = resumenHtml;
    }
    
    // Mostrar modal
    const modalElement = document.getElementById('confirmacionModal');
    if (modalElement) {
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }
}



// Calcular total de la compra
function calcularTotal() {
    let precioIndividual = datosSala.modos && datosSala.modos[0] ? datosSala.modos[0].precio : 5000;
    
    if (comboSeleccionado && cartonesSeleccionados.length === comboSeleccionado.cantidad) {
        return comboSeleccionado.precio;
    } else {
        return precioIndividual * cartonesSeleccionados.length;
    }
}

// Actualizar datos de la sala
function actualizarSala() {
    cargarDatosEjemplo();
    
    // Animación de actualización
    const btnActualizar = document.querySelector('button[onclick="actualizarSala()"]');
    if (btnActualizar) {
        const icono = btnActualizar.querySelector('i');
        if (icono) {
            icono.classList.add('fa-spin');
            
            setTimeout(() => {
                icono.classList.remove('fa-spin');
            }, 1000);
        }
    }
}

// Iniciar temporizador de la sala
function iniciarTemporizador() {
    let tiempoRestante = datosSala.duracionMaxima * 60; // Convertir a segundos
    
    const actualizarTiempo = () => {
        const minutos = Math.floor(tiempoRestante / 60);
        const segundos = tiempoRestante % 60;
        
        const tiempoElement = document.getElementById('tiempoRestante');
        if (tiempoElement) {
            tiempoElement.textContent = 
                `${minutos.toString().padStart(2, '0')}:${segundos.toString().padStart(2, '0')}`;
        }
        
        if (tiempoRestante > 0) {
            tiempoRestante--;
            setTimeout(actualizarTiempo, 1000);
        } else {
            // Tiempo agotado
            if (tiempoElement) {
                tiempoElement.textContent = '00:00';
            }
            const estadoElement = document.getElementById('estadoSala');
            if (estadoElement) {
                estadoElement.innerHTML = '<i class="fas fa-stop-circle me-1"></i> Finalizada';
                estadoElement.className = 'sala-estado estado-proceso';
            }
        }
    };
    
    actualizarTiempo();
}

// Formatear moneda
function formatearMoneda(valor) {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 0
    }).format(valor);
}

// Función para transferir datos al servidor después del login
function transferirDatosAlServidor() {
    const datosGuardados = window.datosTemporales;
    
    if (datosGuardados && datosGuardados.cartonesSeleccionados) {
        // Aquí enviarías los datos al servidor mediante AJAX
        fetch('/api/guardar_seleccion_temporal.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(datosGuardados)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Datos transferidos al servidor exitosamente');
                limpiarDatosLocales();
            }
        })
        .catch(error => {
            console.error('Error al transferir datos:', error);
        });
    }
}

// Funciones de utilidad exportadas para uso externo
window.salaFunctions = {
    obtenerEstadoSala: function() {
        return {
            id: datosSala.id,
            nombre: datosSala.nombre,
            estado: datosSala.estado,
            jugadores: datosSala.jugadoresActuales,
            cartonesVendidos: document.querySelectorAll('.carton.ocupado').length,
            cartonesDisponibles: document.querySelectorAll('.carton:not(.ocupado):not(.selected)').length,
            cartonesSeleccionados: cartonesSeleccionados.length
        };
    },
    
    actualizarJugadores: function(cantidad) {
        datosSala.jugadoresActuales = cantidad;
        const element = document.getElementById('jugadoresActuales');
        if (element) element.textContent = cantidad;
        guardarDatosLocales();
    },
    
    limpiarSeleccion: limpiarSeleccion,
    seleccionarAleatorio: seleccionarAleatorio,
    actualizarSala: actualizarSala,
    obtenerDatosTemporales: () => window.datosTemporales,
    transferirDatosAlServidor: transferirDatosAlServidor,
    
    // Función para ser llamada después del login exitoso
    restaurarDespuesDeLogin: function() {
        cargarDatosLocales();
        if (window.datosTemporales && window.datosTemporales.urlRegreso) {
            // Opcional: regresar a la URL anterior
            // window.location.href = window.datosTemporales.urlRegreso;
        }
    }
};   

// Función para congelar cartones con candado
function congelarCartones(cartonesIds, tiempoReserva = 300000) { // 5 minutos por defecto
    if (!Array.isArray(cartonesIds) || cartonesIds.length === 0) {
        console.warn('No hay cartones para congelar');
        return;
    }
    
    // Guardar información de cartones congelados
    if (!window.cartonesCongelados) {
        window.cartonesCongelados = new Map();
    }
    
    const tiempoExpiracion = Date.now() + tiempoReserva;
    
    cartonesIds.forEach(cartonId => {
        const carton = document.querySelector(`[data-carton-id="${cartonId}"]`);
        if (!carton) return;
        
        // Agregar clases de estado congelado
        carton.classList.add('congelado', 'reservado');
        carton.classList.remove('selected'); // Quitar selección visual
        
        // Agregar ícono de candado
        let candadoIcon = carton.querySelector('.candado-icon');
        if (!candadoIcon) {
            candadoIcon = document.createElement('div');
            candadoIcon.className = 'candado-icon';
            candadoIcon.innerHTML = '<i class="fas fa-lock"></i>';
            carton.appendChild(candadoIcon);
        }
        
        // Agregar temporizador visual
        let temporizador = carton.querySelector('.temporizador-reserva');
        if (!temporizador) {
            temporizador = document.createElement('div');
            temporizador.className = 'temporizador-reserva';
            carton.appendChild(temporizador);
        }
        
        // Deshabilitar interacción
        carton.style.pointerEvents = 'none';
        carton.setAttribute('data-congelado', 'true');
        carton.setAttribute('data-expira', tiempoExpiracion);
        
        // Guardar en el mapa de cartones congelados
        window.cartonesCongelados.set(cartonId, {
            tiempoExpiracion: tiempoExpiracion,
            elemento: carton,
            temporizador: temporizador
        });
        
        // Iniciar cuenta regresiva visual
        iniciarCuentaRegresiva(cartonId, temporizador, tiempoExpiracion);
    });
    
    console.log(`Congelados ${cartonesIds.length} cartones por ${tiempoReserva/1000} segundos`);
    
    // Programar descongelación automática
    setTimeout(() => {
        descongelarCartones(cartonesIds);
    }, tiempoReserva);
}

// Función para la cuenta regresiva visual
function iniciarCuentaRegresiva(cartonId, elemento, tiempoExpiracion) {
    const actualizarTemporizador = () => {
        const ahora = Date.now();
        const tiempoRestante = Math.max(0, tiempoExpiracion - ahora);
        
        if (tiempoRestante > 0) {
            const minutos = Math.floor(tiempoRestante / 60000);
            const segundos = Math.floor((tiempoRestante % 60000) / 1000);
            
            elemento.innerHTML = `${minutos}:${segundos.toString().padStart(2, '0')}`;
            elemento.style.display = 'block';
            
            // Cambiar color cuando queda poco tiempo
            if (tiempoRestante < 60000) { // Menos de 1 minuto
                elemento.classList.add('tiempo-critico');
            } else if (tiempoRestante < 120000) { // Menos de 2 minutos
                elemento.classList.add('tiempo-advertencia');
            }
            
            setTimeout(actualizarTemporizador, 1000);
        } else {
            elemento.style.display = 'none';
            // El cartón se descongelará automáticamente
        }
    };
    
    actualizarTemporizador();
}

// Función para descongelar cartones
function descongelarCartones(cartonesIds) {
    if (!Array.isArray(cartonesIds)) {
        cartonesIds = [cartonesIds];
    }
    
    cartonesIds.forEach(cartonId => {
        const carton = document.querySelector(`[data-carton-id="${cartonId}"]`);
        if (!carton) return;
        
        // Remover clases de estado congelado
        carton.classList.remove('congelado', 'reservado');
        
        // Remover ícono de candado
        const candadoIcon = carton.querySelector('.candado-icon');
        if (candadoIcon) {
            candadoIcon.remove();
        }
        
        // Remover temporizador
        const temporizador = carton.querySelector('.temporizador-reserva');
        if (temporizador) {
            temporizador.remove();
        }
        
        // Rehabilitar interacción
        carton.style.pointerEvents = 'auto';
        carton.removeAttribute('data-congelado');
        carton.removeAttribute('data-expira');
        
        // Remover del mapa de cartones congelados
        if (window.cartonesCongelados) {
            window.cartonesCongelados.delete(cartonId);
        }
    });
    
    console.log(`Descongelados ${cartonesIds.length} cartones`);
}

// Función para verificar si un cartón está congelado
function estaCongelado(cartonId) {
    const carton = document.querySelector(`[data-carton-id="${cartonId}"]`);
    return carton && carton.hasAttribute('data-congelado');
}

// Función para obtener tiempo restante de reserva
function tiempoRestanteReserva(cartonId) {
    if (!window.cartonesCongelados || !window.cartonesCongelados.has(cartonId)) {
        return 0;
    }
    
    const datosCarton = window.cartonesCongelados.get(cartonId);
    const tiempoRestante = Math.max(0, datosCarton.tiempoExpiracion - Date.now());
    return tiempoRestante;
}

// Modificar la función procesarCompra existente para incluir el congelamiento
function procesarCompraConCongelamiento() {
    if (cartonesSeleccionados.length === 0) {
        alert('Debes seleccionar al menos un cartón');
        return;
    }

    // Verificar si hay sesión activa
    const usuarioLogueado = verificarSesion();
    
    if (!usuarioLogueado) {
        // Congelar cartones antes de ir al login
        congelarCartones([...cartonesSeleccionados], 300000); // 5 minutos
        
        // Mostrar mensaje informativo
        alert('Tus cartones han sido reservados por 5 minutos. Completa el login para finalizar la compra.');
        
        // Guardar datos antes de redirigir al login
        guardarDatosLocales();
        
        if (confirm('Necesitas iniciar sesión para completar la compra. ¿Deseas ir al login ahora?')) {
            const urlActual = window.location.href;
            if (window.datosTemporales) {
                window.datosTemporales.urlRegreso = urlActual;
            }
            
            window.location.href = '../auth/login.php';
        }
        return;
    }

    // Si está logueado, congelar cartones y proceder
    congelarCartones([...cartonesSeleccionados], 300000); // 5 minutos
    mostrarModalConfirmacion();
}

// Función para extender tiempo de reserva
function extenderReserva(cartonId, tiempoAdicional = 300000) {
    if (!window.cartonesCongelados || !window.cartonesCongelados.has(cartonId)) {
        console.warn('El cartón no está congelado');
        return false;
    }
    
    const datosCarton = window.cartonesCongelados.get(cartonId);
    datosCarton.tiempoExpiracion += tiempoAdicional;
    
    const carton = document.querySelector(`[data-carton-id="${cartonId}"]`);
    if (carton) {
        carton.setAttribute('data-expira', datosCarton.tiempoExpiracion);
    }
    
    console.log(`Extendida reserva del cartón ${cartonId} por ${tiempoAdicional/1000} segundos`);
    return true;
}

// Agregar estilos CSS necesarios (agregar al final del <head> o en style.css)
const estilosCongelado = `
<style>
.carton.congelado {
    opacity: 0.7;
    background: linear-gradient(45deg, #f8f9fa 25%, transparent 25%), 
                linear-gradient(-45deg, #f8f9fa 25%, transparent 25%), 
                linear-gradient(45deg, transparent 75%, #f8f9fa 75%), 
                linear-gradient(-45deg, transparent 75%, #f8f9fa 75%);
    background-size: 10px 10px;
    background-position: 0 0, 0 5px, 5px -5px, -5px 0px;
    position: relative;
    border: 2px solid #ffc107;
}

.carton.congelado::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(255, 193, 7, 0.1);
    z-index: 1;
}

.candado-icon {
    position: absolute;
    top: 5px;
    right: 5px;
    background: #ffc107;
    color: #000;
    border-radius: 50%;
    width: 25px;
    height: 25px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    z-index: 2;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.temporizador-reserva {
    position: absolute;
    bottom: 5px;
    right: 5px;
    background: #007bff;
    color: white;
    padding: 2px 6px;
    border-radius: 10px;
    font-size: 10px;
    font-weight: bold;
    z-index: 2;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.temporizador-reserva.tiempo-advertencia {
    background: #ffc107;
    color: #000;
}

.temporizador-reserva.tiempo-critico {
    background: #dc3545;
    color: white;
    animation: parpadeo 1s infinite;
}

@keyframes parpadeo {
    0%, 50% { opacity: 1; }
    51%, 100% { opacity: 0.5; }
}

.carton.congelado:hover {
    cursor: not-allowed;
}
</style>
`;

// Insertar estilos en el documento
if (!document.getElementById('estilos-congelado')) {
    const styleElement = document.createElement('div');
    styleElement.id = 'estilos-congelado';
    styleElement.innerHTML = estilosCongelado;
    document.head.appendChild(styleElement);
}
