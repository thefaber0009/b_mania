// Esperar a que el DOM esté completamente cargado
document.addEventListener('DOMContentLoaded', function() {
    // Cargar salas desde la base de datos al iniciar
    cargarSalasDesdeDB();
    
    // Filtros de salas
    document.querySelectorAll('.filtro-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            // Quitar active de todos los botones
            document.querySelectorAll('.filtro-btn').forEach(b => b.classList.remove('active'));
            // Agregar active al botón clickeado
            this.classList.add('active');
            
            const filtro = this.getAttribute('data-filter');
            filtrarSalas(filtro);
        });
    });
    
    function filtrarSalas(filtro) {
        const salas = document.querySelectorAll('.sala-item');
        
        salas.forEach(sala => {
            if (filtro === 'todos' || sala.getAttribute('data-estado') === filtro) {
                sala.style.display = 'block';
            } else {
                sala.style.display = 'none';
            }
        });
    }
    
    // Búsqueda de salas
    document.getElementById('searchSala').addEventListener('input', function() {
        const busqueda = this.value.toLowerCase();
        const salas = document.querySelectorAll('.sala-item');
        
        salas.forEach(sala => {
            const titulo = sala.querySelector('.sala-header h5').textContent.toLowerCase();
            if (titulo.includes(busqueda)) {
                sala.style.display = 'block';
            } else {
                sala.style.display = 'none';
            }
        });
    });
    
    // Tipo de sala selección
    document.querySelectorAll('.tipo-sala-option').forEach(option => {
        option.addEventListener('click', function() {
            // Remover clase seleccionada de todas las opciones
            document.querySelectorAll('.tipo-sala-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            
            // Agregar clase seleccionada a esta opción
            this.classList.add('selected');
        });
    });
    
    // Manejar la habilitación/deshabilitación de campos de precio según los checkboxes
    document.querySelectorAll('.modo-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const precioInput = this.closest('.modo-check').querySelector('.precio-modo');
            precioInput.disabled = !this.checked;
            
            // Si se marca el checkbox, habilitar el campo de precio y establecer un valor predeterminado
            if (this.checked) {
                precioInput.disabled = false;
                if (!precioInput.value) {
                    precioInput.value = "1000"; // Valor predeterminado
                }
            } else {
                precioInput.disabled = true;
                precioInput.value = ""; // Limpiar el campo al desmarcar
            }
            
            // Actualizar resumen
            actualizarResumenModos();
        });
    });
    
    // Actualizar resumen cuando cambian los valores de precio
    document.querySelectorAll('.precio-modo').forEach(input => {
        input.addEventListener('input', actualizarResumenModos);
    });
    
    // Función para actualizar el resumen de modos y precios
    function actualizarResumenModos() {
        const resumenContainer = document.getElementById('resumenModosPreciosContainer');
        const modosSeleccionados = [];
        
        document.querySelectorAll('.modo-checkbox:checked').forEach(checkbox => {
            const modoNombre = checkbox.value;
            const precioInput = checkbox.closest('.modo-check').querySelector('.precio-modo');
            const precio = precioInput.value || '0';
            
            modosSeleccionados.push({
                nombre: modoNombre,
                precio: precio
            });
        });
        
        if (modosSeleccionados.length > 0) {
            let resumenHTML = '<ul class="list-group">';
            
            modosSeleccionados.forEach(modo => {
                resumenHTML += `
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        ${modo.nombre}
                        <span class="badge bg-primary rounded-pill">$${formatearNumero(modo.precio)}</span>
                    </li>
                `;
            });
            
            resumenHTML += '</ul>';
            resumenContainer.innerHTML = resumenHTML;
        } else {
            resumenContainer.innerHTML = `
                <div class="text-center text-muted">
                    <p>Selecciona modos y establece precios para ver el resumen</p>
                </div>
            `;
        }
    }
    
    // Crear una nueva sala
    document.getElementById('btnCrearSala').addEventListener('click', function() {
        const modal = bootstrap.Modal.getInstance(document.getElementById('crearSalaModal'));
        
        // Obtener datos de la sala
        const salaDatos = obtenerDatosSala();
        
        // Guardar en base de datos
        guardarSalaEnDB(salaDatos, function(salaId) {
            // Una vez guardada, agregar al DOM
            salaDatos.id = salaId;
            const nuevaSala = crearElementoSala(salaDatos);
            document.getElementById('salasList').prepend(nuevaSala);
            
            // Cerrar el modal y mostrar notificación
            modal.hide();
            mostrarNotificacion('Sala creada con éxito');
            
            // Limpiar formulario
            limpiarFormularioSala();
        });
    });
    
    // Limpiar formulario después de crear sala
    function limpiarFormularioSala() {
        document.getElementById('nombreSala').value = '';
        document.querySelectorAll('.tipo-sala-option').forEach(opt => opt.classList.remove('selected'));
        document.querySelector('.tipo-sala-option').classList.add('selected'); // Seleccionar primera opción por defecto
        
        // Limpiar checkboxes y precios
        document.querySelectorAll('.modo-checkbox').forEach(check => {
            check.checked = false;
            const precioInput = check.closest('.modo-check').querySelector('.precio-modo');
            precioInput.disabled = true;
            precioInput.value = '';
        });
        
        document.getElementById('valorPremio').value = '';
        actualizarResumenModos();
    }
    
    // Obtener datos del formulario
// Obtener datos del formulario actualizado
function obtenerDatosSala() {
    const nombreSala = document.getElementById('nombreSala').value || 'Nueva Sala';
    const tipoSala = document.querySelector('.tipo-sala-option.selected')?.dataset.tipo || 'estandar';
    const cantidadCartones = document.getElementById('cantidadCartones').value || '100';
    
    // Obtener los combos configurados
    const combos = [];
    document.querySelectorAll('.combo-item').forEach(item => {
        const nombre = item.querySelector('.combo-nombre').value;
        const cantidad = item.querySelector('.combo-cantidad').value;
        const precio = item.querySelector('.combo-precio').value;
        
        if (nombre && cantidad && precio) {
            combos.push({
                nombre: nombre,
                cantidad: cantidad,
                precio: precio
            });
        }
    });
    
    // Obtener los modos de juego seleccionados con sus precios
    const modosSeleccionados = [];
    document.querySelectorAll('.modo-checkbox:checked').forEach(check => {
        const precioInput = check.closest('.modo-check').querySelector('.precio-modo');
        modosSeleccionados.push({
            nombre: check.value,
            precio: precioInput.value || '0'
        });
    });
    
    const premio = document.getElementById('valorPremio').value || '100000';
    
    return {
        nombre: nombreSala,
        tipo: tipoSala,
        cantidadCartones: cantidadCartones,
        combos: combos,
        modos: modosSeleccionados,
        premio: premio,
        estado: 'inactiva',
        jugadores: 0
    };
}
    

   // Función para crear el HTML de una sala mejorada
function crearElementoSala(sala) {
    const columna = document.createElement('div');
    columna.className = 'col-xl-4 col-md-6 sala-item';
    columna.setAttribute('data-estado', sala.estado);
    columna.setAttribute('data-id', sala.id);
    
    const modosTexto = sala.modos && sala.modos.length > 0 
        ? sala.modos.map(modo => `${modo.nombre} ($${formatearNumero(modo.precio)})`).join(', ') 
        : 'Sin definir';
    
    let estadoClase, estadoIcono, estadoTexto;
    
    switch(sala.estado) {
        case 'activa':
            estadoClase = 'estado-activa';
            estadoIcono = 'fa-circle-check';
            estadoTexto = 'Activa';
            break;
        case 'proceso':
            estadoClase = 'estado-proceso';
            estadoIcono = 'fa-circle-play';
            estadoTexto = 'En Proceso';
            break;
        default:
            estadoClase = 'estado-inactiva';
            estadoIcono = 'fa-circle-xmark';
            estadoTexto = 'Inactiva';
    }
    
    // Añadir información sobre cartones si está disponible
    const cartonesInfo = sala.cantidadCartones ? 
        `<p><strong>Cartones disponibles:</strong> ${sala.cantidadCartones}</p>` : '';
    
    // Añadir información de combos si están disponibles
    let combosInfo = '';
    if (sala.combos && sala.combos.length > 0) {
        combosInfo = '<p><strong>Combos disponibles:</strong> ' + 
            sala.combos.map(combo => `${combo.nombre} (${combo.cantidad} cartones - $${formatearNumero(combo.precio)})`).join(', ') + 
            '</p>';
    }
    
    columna.innerHTML = `
        <div class="sala-card">
            <div class="sala-header">
                <h5>${sala.nombre}</h5>
                <span class="estado-badge ${estadoClase}">
                    <i class="fas ${estadoIcono} me-1"></i>${estadoTexto}
                </span>
            </div>
            <div class="sala-body">
                <p><strong>Tipo:</strong> ${sala.tipo.charAt(0).toUpperCase() + sala.tipo.slice(1)}</p>
                <p><strong>Modos:</strong> ${modosTexto}</p>
                ${cartonesInfo}
                ${combosInfo}
                <p><strong>Jugadores:</strong> ${sala.jugadores}/${sala.cantidadCartones || 100}</p>
                <p><strong>Premio Actual:</strong> $${formatearNumero(sala.premio)}</p>
            </div>
            <div class="sala-footer">
                <div class="btn-group w-100">
                    <button class="btn btn-primary cargar-sala" data-sala-id="${sala.id}">
                        <i class="fas fa-play me-1"></i> Administrar
                    </button>
                    <button class="btn btn-outline-primary cambiar-estado-sala dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fas fa-cog"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button class="dropdown-item cambiar-estado" data-estado="activa" data-sala-id="${sala.id}"><i class="fas fa-circle-check me-2 text-success"></i>Activar</button></li>
                        <li><button class="dropdown-item cambiar-estado" data-estado="proceso" data-sala-id="${sala.id}"><i class="fas fa-circle-play me-2 text-warning"></i>En proceso</button></li>
                        <li><button class="dropdown-item cambiar-estado" data-estado="inactiva" data-sala-id="${sala.id}"><i class="fas fa-circle-pause me-2 text-danger"></i>Desactivar</button></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><button class="dropdown-item eliminar-sala" data-sala-id="${sala.id}" data-sala-nombre="${sala.nombre}"><i class="fas fa-trash me-2 text-danger"></i>Eliminar</button></li>
                    </ul>
                </div>
            </div>
        </div>
    `;
    
    // Agregar evento para cargar la sala
    columna.querySelector('.cargar-sala').addEventListener('click', function() {
        const salaId = this.getAttribute('data-sala-id');
        cargarSala(salaId);
    });
    
    // Agregar eventos para cambiar estados
    columna.querySelectorAll('.cambiar-estado').forEach(btn => {
        btn.addEventListener('click', function() {
            const salaId = this.getAttribute('data-sala-id');
            const nuevoEstado = this.getAttribute('data-estado');
            cambiarEstadoSala(salaId, nuevoEstado);
        });
    });
    
    // Agregar evento para eliminar sala
    columna.querySelector('.eliminar-sala').addEventListener('click', function() {
        const salaId = this.getAttribute('data-sala-id');
        const salaNombre = this.getAttribute('data-sala-nombre');
        confirmarEliminarSala(salaId, salaNombre);
    });
    
    return columna;
}
    
    // Abrir modal de confirmación para eliminar sala
    function confirmarEliminarSala(salaId, salaNombre) {
        const modal = document.getElementById('confirmDeleteModal');
        const nombreSala = document.getElementById('nombreSalaEliminar');
        
        nombreSala.textContent = salaNombre;
        
        const btnConfirmar = document.getElementById('btnConfirmarEliminar');
        btnConfirmar.setAttribute('data-sala-id', salaId);
        
        // Limpiar evento anterior y asignar nuevo
        btnConfirmar.replaceWith(btnConfirmar.cloneNode(true));
        document.getElementById('btnConfirmarEliminar').addEventListener('click', function() {
            eliminarSala(salaId);
        });
        
        const modalInstance = new bootstrap.Modal(modal);
        modalInstance.show();
    }
    
    // Eliminar sala
    function eliminarSala(salaId) {
        // Llamada a API para eliminar
        fetch('api/salas.php?action=eliminar', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: salaId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Eliminar del DOM
                const sala = document.querySelector(`.sala-item[data-id="${salaId}"]`);
                if (sala) {
                    sala.remove();
                }
                
                // Cerrar modal y mostrar notificación
                const modal = bootstrap.Modal.getInstance(document.getElementById('confirmDeleteModal'));
                modal.hide();
                mostrarNotificacion('Sala eliminada con éxito');
            } else {
                mostrarNotificacion('Error al eliminar sala: ' + data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            mostrarNotificacion('Error al eliminar sala', 'error');
        });
    }
    
    // Cambiar estado de una sala
    function cambiarEstadoSala(salaId, nuevoEstado) {
        // Llamada a API para cambiar estado
        fetch('api/salas.php?action=cambiarEstado', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                id: salaId,
                estado: nuevoEstado
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Actualizar UI
                const sala = document.querySelector(`.sala-item[data-id="${salaId}"]`);
                if (sala) {
                    sala.setAttribute('data-estado', nuevoEstado);
                    
                    // Actualizar badge de estado
                    const estadoBadge = sala.querySelector('.estado-badge');
                    estadoBadge.className = 'estado-badge';
                    
                    let estadoClase, estadoIcono, estadoTexto;
                    
                    switch(nuevoEstado) {
                        case 'activa':
                            estadoClase = 'estado-activa';
                            estadoIcono = 'fa-circle-check';
                            estadoTexto = 'Activa';
                            break;
                        case 'proceso':
                            estadoClase = 'estado-proceso';
                            estadoIcono = 'fa-circle-play';
                            estadoTexto = 'En Proceso';
                            break;
                        default:
                            estadoClase = 'estado-inactiva';
                            estadoIcono = 'fa-circle-xmark';
                            estadoTexto = 'Inactiva';
                    }
                    
                    estadoBadge.classList.add(estadoClase);
                    estadoBadge.innerHTML = `<i class="fas ${estadoIcono} me-1"></i>${estadoTexto}`;
                }
                
                mostrarNotificacion(`Estado de sala cambiado a "${nuevoEstado}"`);
            } else {
                mostrarNotificacion('Error al cambiar estado: ' + data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            mostrarNotificacion('Error al cambiar estado', 'error');
        });
    }
    
    // Cargar salas desde la DB
    function cargarSalasDesdeDB() {
        fetch('api/salas.php?action=listar')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.salas) {
                const salasContainer = document.getElementById('salasList');
                salasContainer.innerHTML = '';
                
                data.salas.forEach(sala => {
                    const salaElement = crearElementoSala(sala);
                    salasContainer.appendChild(salaElement);
                });
            } else {
                console.error('Error al cargar salas:', data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }


// Función mejorada para guardar sala en base de datos
// Función mejorada para guardar sala en base de datos
function guardarSalaEnDB(salaDatos, callback) {
    console.log('Enviando datos de sala:', JSON.stringify(salaDatos));
    
    // Validación básica antes de enviar
    if (!salaDatos.nombre) {
        mostrarNotificacion('Error: El nombre de la sala es obligatorio', 'error');
        return;
    }
    
    if (salaDatos.modos.length === 0) {
        mostrarNotificacion('Error: Debes seleccionar al menos un modo de juego', 'error');
        return;
    }
    
    // Verificar que el API esté accesible antes de enviar
    fetch('api/salas.php?action=ping')
    .then(response => {
        if (!response.ok) {
            throw new Error(`Error de conexión con el servidor: ${response.status}`);
        }
        return response.json();
    })
    .then(() => {
        // Si la conexión está bien, ahora enviamos los datos
        return fetch('api/salas.php?action=crear', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(salaDatos)
        });
    })
    .then(response => {
        // Verificar si la respuesta es válida
        if (!response.ok) {
            return response.text().then(text => {
                console.error('Error en respuesta HTTP:', text);
                throw new Error(`Error HTTP: ${response.status}`);
            });
        }
        // Intentar parsear la respuesta como JSON
        return response.text().then(text => {
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('Error parseando JSON:', text);
                throw new Error('La respuesta no es un JSON válido');
            }
        });
    })
    .then(data => {
        console.log('Respuesta recibida:', data);
        if (data.success && data.id) {
            callback(data.id);
        } else {
            mostrarNotificacion('Error al guardar sala: ' + (data.message || 'Respuesta inválida'), 'error');
        }
    })
    .catch(error => {
        console.error('Error al guardar sala:', error);
        mostrarNotificacion('Error al guardar sala: ' + error.message, 'error');
    });
}
    
    // Cargar sala para administración
    function cargarSala(salaId) {
        console.log(`Cargando sala con ID: ${salaId}`);
        
        // Obtener datos actualizados de la sala
        fetch(`api/salas.php?action=obtener&id=${salaId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.sala) {
                const sala = data.sala;
                
                // Simulación de interfaz de administración
                const juegoContainer = document.getElementById('juegoContainer');
                juegoContainer.style.display = 'block';
                juegoContainer.innerHTML = `
                    <div class="admin-panel p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h3>Administración de Sala: ${sala.nombre}</h3>
                            <div>
                                <span class="estado-badge ${sala.estado === 'activa' ? 'estado-activa' : sala.estado === 'proceso' ? 'estado-proceso' : 'estado-inactiva'}">
                                    <i class="fas ${sala.estado === 'activa' ? 'fa-circle-check' : sala.estado === 'proceso' ? 'fa-circle-play' : 'fa-circle-xmark'} me-1"></i>
                                    ${sala.estado === 'activa' ? 'Activa' : sala.estado === 'proceso' ? 'En Proceso' : 'Inactiva'}
                                </span>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-header bg-primary text-white">
                                        <h5 class="mb-0">Detalles de la Sala</h5>
                                    </div>
                                    <div class="card-body">
                                        <p><strong>ID:</strong> ${sala.id}</p>
                                        <p><strong>Tipo:</strong> ${sala.tipo.charAt(0).toUpperCase() + sala.tipo.slice(1)}</p>
                                        <p><strong>Premio actual:</strong> $${formatearNumero(sala.premio)}</p>
                                        <p><strong>Jugadores:</strong> ${sala.jugadores}/100</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-8">
                                <div class="card">
                                    <div class="card-header bg-primary text-white">
                                        <h5 class="mb-0">Modos de Juego Disponibles</h5>
                                    </div>
                                    <div class="card-body">
                                        <ul class="list-group">
                                            ${sala.modos.map(modo => `
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    ${modo.nombre}
                                                    <span class="badge bg-primary rounded-pill">$${formatearNumero(modo.precio)}</span>
                                                </li>
                                            `).join('')}
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Aquí iría el panel de control del juego para esta sala específica.
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-end mt-3">
                            <button class="btn btn-secondary" onclick="document.getElementById('juegoContainer').style.display='none'">
                                <i class="fas fa-times me-1"></i> Cerrar
                            </button>
                        </div>
                    </div>
                `;
                
                // Desplazar a la vista del juego
                juegoContainer.scrollIntoView({ behavior: 'smooth' });
            } else {
                mostrarNotificacion('Error al cargar sala: ' + (data.message || 'No se encontró la sala'), 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            mostrarNotificacion('Error al cargar sala', 'error');
        });
    }
    
    // Funciones auxiliares
    function formatearNumero(numero) {
        return parseInt(numero).toLocaleString('es-ES');
    }
    
    function mostrarNotificacion(mensaje, tipo = 'success') {
        const notificacion = document.getElementById('notificacion');
        notificacion.textContent = mensaje;
        
        // Cambiar color según tipo
        notificacion.className = 'notificacion';
        if (tipo === 'error') {
            notificacion.classList.add('error');
            notificacion.style.backgroundColor = '#dc3545';
        } else {
            notificacion.style.backgroundColor = '#28a745';
        }
        
        notificacion.classList.add('show');
        
        setTimeout(() => {
            notificacion.classList.remove('show');
        }, 3000);
    }
    
    // Inicializar la primera opción por defecto
    document.querySelector('.tipo-sala-option').classList.add('selected');
    
    // Inicializar el resumen de modos
    actualizarResumenModos();
});