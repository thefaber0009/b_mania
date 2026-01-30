
document.addEventListener('DOMContentLoaded', function() {
    // Elementos del formulario
    const nombreSalaInput = document.getElementById('nombreSala');
    const cantidadCartonesInput = document.getElementById('cantidadCartones');
    const valorPremioInput = document.getElementById('valorPremio');
    const tipoSalaOptions = document.querySelectorAll('.tipo-sala-option');
    const btnCrearSala = document.getElementById('btnCrearSala');
    const btnAgregarCombo = document.getElementById('btnAgregarCombo');
    const combosContainer = document.getElementById('combosContainer');
    const modoCheckboxes = document.querySelectorAll('.modo-checkbox');
    const capacidadLimitadaRadio = document.getElementById('capacidadLimitada');
    const limiteJugadoresContainer = document.getElementById('limiteJugadoresContainer');
    const salaRecurrenteCheck = document.getElementById('salaRecurrente');
    const recurrenciaContainer = document.getElementById('recurrenciaContainer');
    
    // Variables para almacenamiento
    let tipoSalaSeleccionado = null;
    



    
    // ==========================================
    // EVENTOS DE FORMULARIO
    // ==========================================
    
    // Selección de tipo de sala
    tipoSalaOptions.forEach(option => {
        option.addEventListener('click', function() {
            // Quitar clase selected de todas las opciones
            tipoSalaOptions.forEach(opt => opt.classList.remove('selected'));
            // Añadir clase selected a la opción elegida
            this.classList.add('selected');
            // Guardar tipo seleccionado
            tipoSalaSeleccionado = this.getAttribute('data-tipo');
            // Actualizar resumen
            actualizarResumen();
        });
    });
    
    // Mostrar/ocultar límite de jugadores
    capacidadLimitadaRadio.addEventListener('change', function() {
        if (this.checked) {
            limiteJugadoresContainer.classList.add('show');
        } else {
            limiteJugadoresContainer.classList.remove('show');
        }
    });
    
    document.getElementById('capacidadIlimitada').addEventListener('change', function() {
        if (this.checked) {
            limiteJugadoresContainer.classList.remove('show');
        }
    });
    
    // Mostrar/ocultar opciones de recurrencia
    salaRecurrenteCheck.addEventListener('change', function() {
        if (this.checked) {
            recurrenciaContainer.classList.add('show');
        } else {
            recurrenciaContainer.classList.remove('show');
        }
    });
    
    // Habilitar/deshabilitar campos de precio de modos
    modoCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const precioInput = this.closest('.modo-check').querySelector('.precio-modo');
            precioInput.disabled = !this.checked;
            
            if (this.checked && !precioInput.value) {
                // Asignar precio predeterminado según el modo
                switch(this.value) {
                    case 'Casa Llena':
                        precioInput.value = 5000;
                        break;
                    case '1 Línea':
                    case '2 Líneas':
                        precioInput.value = 2000;
                        break;
                    default:
                        precioInput.value = 3000;
                }
            }
            
            // Actualizar resumen
            actualizarResumen();
        });
    });
    
    // ==========================================
    // GESTIÓN DE COMBOS
    // ==========================================
    
    // Agregar combo
    btnAgregarCombo.addEventListener('click', function() {
        agregarNuevoCombo();
    });
    
    // Inicializar eliminar combo para el primer combo por defecto
    document.querySelector('.eliminar-combo').addEventListener('click', function() {
        if (document.querySelectorAll('.combo-item').length > 1) {
            this.closest('.combo-item').remove();
            actualizarResumen();
        }
    });
    
    // Función para agregar nuevo combo
    function agregarNuevoCombo() {
        const nuevoCombo = document.createElement('div');
        nuevoCombo.className = 'combo-item card mb-2';
        nuevoCombo.innerHTML = `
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
        `;
        
        combosContainer.appendChild(nuevoCombo);
        
        // Agregar evento al botón eliminar del nuevo combo
        nuevoCombo.querySelector('.eliminar-combo').addEventListener('click', function() {
            this.closest('.combo-item').remove();
            actualizarResumen();
        });
        
        // Agregar eventos para actualizar resumen cuando se modifican valores
        const inputs = nuevoCombo.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('change', actualizarResumen);
            input.addEventListener('keyup', actualizarResumen);
        });
    }
    
    // Eventos para actualizar resumen al cambiar valores en combos iniciales
    document.querySelectorAll('.combo-nombre, .combo-cantidad, .combo-precio').forEach(input => {
        input.addEventListener('change', actualizarResumen);
        input.addEventListener('keyup', actualizarResumen);
    });
    
    // ==========================================
    // ACTUALIZACIÓN DE RESUMEN
    // ==========================================
    
    // Actualizar resumen de configuración
    function actualizarResumen() {
        actualizarResumenModos();
        actualizarResumenCombos();
    }
    
    // Actualizar resumen de modos
    function actualizarResumenModos() {
        const resumenContainer = document.getElementById('resumenModosPreciosContainer');
        let modosSeleccionados = [];
        
        modoCheckboxes.forEach(checkbox => {
            if (checkbox.checked) {
                const precio = checkbox.closest('.modo-check').querySelector('.precio-modo').value || 0;
                modosSeleccionados.push({
                    nombre: checkbox.value,
                    precio: precio
                });
            }
        });
        
        if (modosSeleccionados.length === 0) {
            resumenContainer.innerHTML = `
                <div class="text-center text-muted">
                    <p>Selecciona modos y establece precios para ver el resumen</p>
                </div>
            `;
            return;
        }
        
        let html = '<ul class="list-group list-group-flush">';
        modosSeleccionados.forEach(modo => {
            html += `
                <li class="list-group-item d-flex justify-content-between align-items-center p-2">
                    <span>${modo.nombre}</span>
                    <span class="badge bg-primary rounded-pill">$${new Intl.NumberFormat().format(modo.precio)}</span>
                </li>
            `;
        });
        html += '</ul>';
        
        resumenContainer.innerHTML = html;
    }
    
    // Actualizar resumen de combos
    function actualizarResumenCombos() {
        const resumenContainer = document.getElementById('resumenCombosContainer');
        let combos = [];
        
        document.querySelectorAll('.combo-item').forEach(comboEl => {
            const nombre = comboEl.querySelector('.combo-nombre').value;
            const cantidad = comboEl.querySelector('.combo-cantidad').value;
            const precio = comboEl.querySelector('.combo-precio').value;
            
            if (nombre && cantidad && precio) {
                combos.push({
                    nombre: nombre,
                    cantidad: cantidad,
                    precio: precio
                });
            }
        });
        
        if (combos.length === 0) {
            resumenContainer.innerHTML = `
                <div class="text-center text-muted">
                    <p>Configura combos para ver el resumen</p>
                </div>
            `;
            return;
        }
        
        let html = '<ul class="list-group list-group-flush">';
        combos.forEach(combo => {
            html += `
                <li class="list-group-item d-flex justify-content-between align-items-center p-2">
                    <div>
                        <span class="fw-bold">${combo.nombre}</span>
                        <span class="badge bg-secondary ms-2 rounded-pill">${combo.cantidad} cartones</span>
                    </div>
                    <span class="badge bg-success rounded-pill">$${new Intl.NumberFormat().format(combo.precio)}</span>
                </li>
            `;
        });
        html += '</ul>';
        
        resumenContainer.innerHTML = html;
    }
    
    // ==========================================
    // CREACIÓN DE SALA
    // ==========================================
    
    // Crear sala
    btnCrearSala.addEventListener('click', function() {
        if (!validarFormulario()) {
            return;
        }
        
        // Recopilar datos del formulario
        const salaData = recopilarDatosSala();
        
        // Simular creación de sala (aquí se haría la petición al servidor)
        crearSala(salaData);
    });
    
    // Validar datos del formulario
    function validarFormulario() {
        // Verificar nombre de sala
        if (!nombreSalaInput.value.trim()) {
            mostrarError('Por favor, ingresa un nombre para la sala');
            nombreSalaInput.focus();
            return false;
        }
        
        // Verificar tipo de sala
        if (!tipoSalaSeleccionado) {
            mostrarError('Por favor, selecciona un tipo de sala');
            return false;
        }
        
        // Verificar cantidad de cartones
        if (!cantidadCartonesInput.value || cantidadCartonesInput.value < 1) {
            mostrarError('Por favor, ingresa una cantidad válida de cartones');
            cantidadCartonesInput.focus();
            return false;
        }
        
        // Verificar que al menos un modo de juego esté seleccionado
        let hayModoSeleccionado = false;
        modoCheckboxes.forEach(checkbox => {
            if (checkbox.checked) {
                hayModoSeleccionado = true;
            }
        });
        
        if (!hayModoSeleccionado) {
            mostrarError('Por favor, selecciona al menos un modo de juego');
            return false;
        }
        
        // Verificar valor del premio
        if (!valorPremioInput.value || valorPremioInput.value <= 0) {
            mostrarError('Por favor, ingresa un valor válido para el premio');
            valorPremioInput.focus();
            return false;
        }
        
        // Verificar capacidad limitada
        if (capacidadLimitadaRadio.checked) {
            const limiteJugadores = document.getElementById('limiteJugadores');
            if (!limiteJugadores.value || limiteJugadores.value < 2) {
                mostrarError('Por favor, ingresa un límite válido de jugadores (mínimo 2)');
                limiteJugadores.focus();
                return false;
            }
        }
        
        // Verificar recurrencia
        if (salaRecurrenteCheck.checked) {
            const horaRecurrencia = document.getElementById('horaRecurrencia');
            let hayDiaSeleccionado = false;
            
            document.querySelectorAll('[id^="rec"]').forEach(checkbox => {
                if (checkbox.checked) {
                    hayDiaSeleccionado = true;
                }
            });
            
            if (!hayDiaSeleccionado) {
                mostrarError('Por favor, selecciona al menos un día para la recurrencia');
                return false;
            }
            
            if (!horaRecurrencia.value) {
                mostrarError('Por favor, ingresa una hora para la recurrencia');
                horaRecurrencia.focus();
                return false;
            }
        }
        
        return true;
    }
    
    // Recopilar datos completos de la sala
    function recopilarDatosSala() {
        // Datos básicos
        const salaData = {
            nombre: nombreSalaInput.value.trim(),
            tipo: tipoSalaSeleccionado,
            cantidadCartones: parseInt(cantidadCartonesInput.value),
            valorPremio: parseInt(valorPremioInput.value),
            modos: [],
            combos: []
        };
        
        // Configuración avanzada
        const duracionMaxima = document.getElementById('duracionMaxima');
        if (duracionMaxima.value) {
            salaData.duracionMaxima = parseInt(duracionMaxima.value);
        }
        
        // Capacidad de jugadores
        if (capacidadLimitadaRadio.checked) {
            salaData.capacidadJugadores = {
                limitada: true,
                limite: parseInt(document.getElementById('limiteJugadores').value)
            };
        } else {
            salaData.capacidadJugadores = {
                limitada: false
            };
        }
        
        // Fecha de inicio
        const fechaInicio = document.getElementById('fechaInicio');
        if (fechaInicio.value) {
            salaData.fechaInicio = fechaInicio.value;
        }
        
        // Recurrencia
        if (salaRecurrenteCheck.checked) {
            salaData.recurrencia = {
                activa: true,
                dias: [],
                hora: document.getElementById('horaRecurrencia').value
            };
            
            // Recopilar días seleccionados
            const diasSemanaIds = ['recLunes', 'recMartes', 'recMiercoles', 'recJueves', 'recViernes', 'recSabado', 'recDomingo'];
            diasSemanaIds.forEach(id => {
                const checkbox = document.getElementById(id);
                if (checkbox.checked) {
                    salaData.recurrencia.dias.push(checkbox.value);
                }
            });
        } else {
            salaData.recurrencia = {
                activa: false
            };
        }
        
        // Modos de juego
        modoCheckboxes.forEach(checkbox => {
            if (checkbox.checked) {
                const precioInput = checkbox.closest('.modo-check').querySelector('.precio-modo');
                salaData.modos.push({
                    nombre: checkbox.value,
                    precio: parseInt(precioInput.value) || 0
                });
            }
        });
        
        // Combos de cartones
        document.querySelectorAll('.combo-item').forEach(comboEl => {
            const nombre = comboEl.querySelector('.combo-nombre').value.trim();
            const cantidad = comboEl.querySelector('.combo-cantidad').value;
            const precio = comboEl.querySelector('.combo-precio').value;
            
            if (nombre && cantidad && precio) {
                salaData.combos.push({
                    nombre: nombre,
                    cantidad: parseInt(cantidad),
                    precio: parseInt(precio)
                });
            }
        });
        
        return salaData;
    }
    
    // Función para crear sala (simulación)
    // Función para crear sala (AJAX real)
function crearSala(salaData) {
    console.log('Creando sala con los siguientes datos:', salaData);
    
    // Mostrar indicador de carga
    const btnCrearSala = document.getElementById('btnCrearSala');
    const btnTextoOriginal = btnCrearSala.innerHTML;
    btnCrearSala.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creando...';
    btnCrearSala.disabled = true;
    
    // Realizar petición AJAX al servidor
    fetch('sala_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            accion: 'guardar',
            ...salaData
        })
    })
    .then(response => response.json())
    .then(data => {
        // Restaurar botón
        btnCrearSala.innerHTML = btnTextoOriginal;
        btnCrearSala.disabled = false;
        
        if (data.success) {
            // Añadir la sala a la lista
            agregarSalaALista(salaData);
            
            // Cerrar modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('crearSalaModal'));
            modal.hide();
            
            // Mostrar notificación
            mostrarNotificacion('Sala creada con éxito');
            
            // Limpiar formulario
            resetearFormulario();
        } else {
            mostrarError('Error al crear la sala: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        btnCrearSala.innerHTML = btnTextoOriginal;
        btnCrearSala.disabled = false;
        mostrarError('Error de conexión al servidor');
    });
}
    
    // Función para agregar sala a la lista
    function agregarSalaALista(salaData) {
        const salasList = document.getElementById('salasList');
        
        // Generar un ID único para la sala
        const salaId = 'sala_' + Date.now();
        
        // Crear elemento de sala
        const salaElement = document.createElement('div');
        salaElement.className = 'col-md-6 col-lg-4 mb-4';
        salaElement.id = salaId;
        
        // Icono según tipo de sala
        let iconoTipo = 'fa-ticket';
        let colorTipo = 'primary';
        
        switch(salaData.tipo) {
            case 'vip':
                iconoTipo = 'fa-gem';
                colorTipo = 'purple';
                break;
            case 'premium':
                iconoTipo = 'fa-crown';
                colorTipo = 'warning';
                break;
            case 'estandar':
                iconoTipo = 'fa-ticket';
                colorTipo = 'success';
                break;
            case 'familiar':
                iconoTipo = 'fa-users';
                colorTipo = 'info';
                break;
            case 'express':
                iconoTipo = 'fa-bolt';
                colorTipo = 'danger';
                break;
            case 'principiante':
                iconoTipo = 'fa-seedling';
                colorTipo = 'success';
                break;
            case 'tematica':
                iconoTipo = 'fa-theater-masks';
                colorTipo = 'purple';
                break;
            case 'especial':
                iconoTipo = 'fa-star';
                colorTipo = 'warning';
                break;
        }
        
        // Crear estado aleatorio para simular
        const estados = ['activa', 'proceso', 'inactiva'];
        const estadoAleatorio = estados[Math.floor(Math.random() * estados.length)];
        let estadoTexto, estadoClase;
        
        switch(estadoAleatorio) {
            case 'activa':
                estadoTexto = 'Activa';
                estadoClase = 'bg-success';
                break;
            case 'proceso':
                estadoTexto = 'En proceso';
                estadoClase = 'bg-warning';
                break;
            case 'inactiva':
                estadoTexto = 'Inactiva';
                estadoClase = 'bg-secondary';
                break;
        }
        
        // Crear HTML para la sala
        salaElement.innerHTML = `
            <div class="card h-100 sala-card" data-estado="${estadoAleatorio}">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 d-flex align-items-center">
                        <i class="fas ${iconoTipo} me-2 text-${colorTipo}"></i>
                        ${salaData.nombre}
                    </h5>
                    <span class="badge ${estadoClase}">${estadoTexto}</span>
                </div>
                <div class="card-body">
                    <div class="sala-details">
                        <div class="detail-item">
                            <i class="fas fa-ticket-alt"></i>
                            <span>${salaData.cantidadCartones} cartones</span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-trophy"></i>
                            <span>Premio: $${new Intl.NumberFormat().format(salaData.valorPremio)}</span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-gamepad"></i>
                            <span>${salaData.modos.length} modos de juego</span>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <button class="btn btn-sm btn-outline-primary btn-editar-sala" data-id="${salaId}">
                        <i class="fas fa-edit"></i> Editar
                    </button>
                    <button class="btn btn-sm btn-outline-danger btn-eliminar-sala" data-id="${salaId}" data-nombre="${salaData.nombre}">
                        <i class="fas fa-trash"></i> Eliminar
                    </button>
                </div>
            </div>
        `;
        
        // Añadir a la lista
        salasList.prepend(salaElement);
        
        // Añadir eventos
        const btnEliminar = salaElement.querySelector('.btn-eliminar-sala');
        btnEliminar.addEventListener('click', function() {
            const nombreSala = this.getAttribute('data-nombre');
            const idSala = this.getAttribute('data-id');
            confirmarEliminarSala(idSala, nombreSala);
        });
        
        const btnEditar = salaElement.querySelector('.btn-editar-sala');
        btnEditar.addEventListener('click', function() {
            const idSala = this.getAttribute('data-id');
            alert(`Editar sala con ID: ${idSala}`);
            // Aquí iría la lógica para editar
        });
    }
    
    // ==========================================
    // FUNCIONES AUXILIARES
    // ==========================================
    
    // Mostrar error
    function mostrarError(mensaje) {
        // Aquí puedes usar un toast, alert o cualquier otro sistema
        alert(mensaje);
    }
    
    // Mostrar notificación
    function mostrarNotificacion(mensaje) {
        const notificacion = document.getElementById('notificacion');
        notificacion.textContent = mensaje;
        notificacion.classList.add('show');
        
        setTimeout(() => {
            notificacion.classList.remove('show');
        }, 3000);
    }
    
    // Resetear formulario
    function resetearFormulario() {
        // Limpiar inputs
        nombreSalaInput.value = '';
        cantidadCartonesInput.value = '';
        valorPremioInput.value = '';
        document.getElementById('duracionMaxima').value = '';
        document.getElementById('fechaInicio').value = '';
        document.getElementById('horaRecurrencia').value = '';
        document.getElementById('limiteJugadores').value = '';
        
        // Deseleccionar tipo de sala
        tipoSalaOptions.forEach(opt => opt.classList.remove('selected'));
        tipoSalaSeleccionado = null;
        
        // Restablecer checkboxes y radios
        document.getElementById('capacidadIlimitada').checked = true;
        document.getElementById('capacidadLimitada').checked = false;
        salaRecurrenteCheck.checked = false;
        
        // Ocultar contenedores colapsables
        limiteJugadoresContainer.classList.remove('show');
        recurrenciaContainer.classList.remove('show');
        
        // Restablecer checkboxes de días
        const diasSemanaIds = ['recLunes', 'recMartes', 'recMiercoles', 'recJueves', 'recViernes', 'recSabado', 'recDomingo'];
        diasSemanaIds.forEach(id => {
            document.getElementById(id).checked = false;
        });
        
        // Restablecer modos de juego
        modoCheckboxes.forEach(checkbox => {
            checkbox.checked = false;
            const precioInput = checkbox.closest('.modo-check').querySelector('.precio-modo');
            precioInput.value = '';
            precioInput.disabled = true;
        });
        
        // Restablecer combos (dejar solo uno)
        while (combosContainer.childElementCount > 1) {
            combosContainer.removeChild(combosContainer.lastChild);
        }
        
        // Limpiar primer combo
        const primerCombo = combosContainer.firstElementChild;
        primerCombo.querySelector('.combo-nombre').value = '';
        primerCombo.querySelector('.combo-cantidad').value = '';
        primerCombo.querySelector('.combo-precio').value = '';
        
        // Actualizar resumen
        actualizarResumen();
    }
    
    // Confirmar eliminación de sala
    function confirmarEliminarSala(idSala, nombreSala) {
        const modal = document.getElementById('confirmDeleteModal');
        const spanNombre = document.getElementById('nombreSalaEliminar');
        const btnConfirmar = document.getElementById('btnConfirmarEliminar');
        
        // Establecer nombre de sala
        spanNombre.textContent = nombreSala;
        
        // Configurar botón de confirmación
        btnConfirmar.onclick = function() {
            eliminarSala(idSala);
            bootstrap.Modal.getInstance(modal).hide();
        };
        
        // Mostrar modal
        const modalBS = new bootstrap.Modal(modal);
        modalBS.show();
    }
    
    // Eliminar sala
    function eliminarSala(idSala) {
        const salaElement = document.getElementById(idSala);
        if (salaElement) {
            // Animar eliminación
            salaElement.style.transition = 'opacity 0.3s ease';
            salaElement.style.opacity = '0';
            
            setTimeout(() => {
                salaElement.remove();
                // Mostrar notificación
                mostrarNotificacion('Sala eliminada con éxito');
            }, 300);
        }
    }
    
    // ==========================================
    // INICIALIZACIÓN Y FILTROS
    // ==========================================
    
    // Funcionalidad de filtros de estado
    const filtrosBtn = document.querySelectorAll('.filtro-btn');
    filtrosBtn.forEach(btn => {
        btn.addEventListener('click', function() {
            // Quitar clase activa de todos los botones
            filtrosBtn.forEach(b => b.classList.remove('active'));
            // Agregar clase activa al botón clickeado
            this.classList.add('active');
            
            // Aplicar filtro
            const filtro = this.getAttribute('data-filter');
            aplicarFiltroEstado(filtro);
        });
    });
    
    // Función para aplicar filtro por estado
    function aplicarFiltroEstado(filtro) {
        const salasCards = document.querySelectorAll('.sala-card');
        
        salasCards.forEach(card => {
            const estadoSala = card.getAttribute('data-estado');
            const salaContainer = card.closest('.col-md-6');
            
            if (filtro === 'todos' || estadoSala === filtro) {
                salaContainer.style.display = 'block';
            } else {
                salaContainer.style.display = 'none';
            }
        });
    }
    
    // Funcionalidad de búsqueda
    const searchInput = document.getElementById('searchSala');
    searchInput.addEventListener('keyup', function() {
        const texto = this.value.toLowerCase().trim();
        buscarSalas(texto);
    });
    
    // Función para buscar salas
    function buscarSalas(texto) {
        const salasCards = document.querySelectorAll('.sala-card');
        
        salasCards.forEach(card => {
            const nombreSala = card.querySelector('.card-header h5').textContent.toLowerCase();
            const salaContainer = card.closest('.col-md-6');
            
            if (nombreSala.includes(texto)) {
                salaContainer.style.display = 'block';
            } else {
                salaContainer.style.display = 'none';
            }
        });
    }
    

 cargarSalas();
    // Documento principal para gestión de salas de bingo
document.addEventListener('DOMContentLoaded', function() {
    // Cargar salas al iniciar
    cargarSalas();
    
    // Configurar eventos para filtros
    document.querySelectorAll('.filtro-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.filtro-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            filtrarSalasPorEstado(this.dataset.filter);
        });
    });
    
    // Configurar búsqueda
    document.getElementById('searchSala').addEventListener('input', function() {
        buscarSalas(this.value);
    });
    
    // Configurar eventos del formulario de creación de sala
    configurarFormularioSala();
});

// Función para cargar salas desde el backend
function cargarSalas() {
    console.log("Iniciando carga de salas desde la API...");
    // Mostrar indicador de carga
    document.getElementById('salasList').innerHTML = '<div class="col-12 text-center"><p>Cargando salas...</p></div>';
    
    // Realizar petición AJAX con mayor detalle en manejo de errores
    fetch('sala_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            accion: 'obtener'
        })
    })
    .then(response => {
        console.log("Status de respuesta:", response.status);
        if (!response.ok) {
            throw new Error('Error en la respuesta del servidor: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log("Datos recibidos de la API:", data);
        
        if (data.success && Array.isArray(data.salas)) {
            if (data.salas.length > 0) {
                console.log(`Se encontraron ${data.salas.length} salas en la base de datos.`);
                mostrarSalas(data.salas);
            } else {
                console.log("La API devolvió un array vacío de salas.");
                document.getElementById('salasList').innerHTML = 
                    '<div class="col-12 text-center"><p>No hay salas registradas en la base de datos.</p></div>';
            }
        } else {
            console.error("Error en la estructura de datos recibida:", data);
            document.getElementById('salasList').innerHTML = 
                '<div class="col-12 text-center"><p>Error al procesar los datos de las salas.</p></div>';
        }
    })
    .catch(error => {
        console.error("Error en la petición:", error);
        document.getElementById('salasList').innerHTML = 
            '<div class="col-12 text-center"><p>Error al conectar con el servidor: ' + error.message + '</p></div>';
    });
}

// Función para mostrar las salas en la interfaz con validación mejorada
function mostrarSalas(salas) {
    console.log("Iniciando renderizado de salas con diseño mejorado y datos completos.");
    const salasListDiv = document.getElementById('salasList');
    
    if (!salas || salas.length === 0) {
        salasListDiv.innerHTML = '<div class="col-12 text-center"><p>No hay salas disponibles.</p></div>';
        return;
    }
    
    let html = '';
    salas.forEach(sala => {
        // Validación de datos requeridos
        if (!sala.id || !sala.nombre || !sala.estado || !sala.tipo) {
            console.error("Sala con datos incompletos:", sala);
            return; // Saltar esta sala
        }
        
        console.log(`Procesando sala ID ${sala.id}: ${sala.nombre} (${sala.estado})`);
        
        // Determinar clases y texto según el estado
        let estadoClase = '';
        let estadoBadge = '';
        switch(sala.estado) {
            case 'activa':
                estadoClase = 'success';
                estadoBadge = 'Activa';
                break;
            case 'proceso':
                estadoClase = 'warning';
                estadoBadge = 'En proceso';
                break;
            case 'inactiva':
                estadoClase = 'secondary';
                estadoBadge = 'Inactiva';
                break;
            default:
                estadoClase = 'secondary';
                estadoBadge = 'Inactiva';
        }

        // Elige un icono según el tipo de sala
        let iconoSala = '';
        switch(sala.tipo.toLowerCase()) {
            case 'familiar':
                iconoSala = '<i class="fas fa-users"></i>';
                break;
            case 'express':
                iconoSala = '<i class="fas fa-bolt"></i>';
                break;
            case 'vip':
            case 'diamante':
                iconoSala = '<i class="fas fa-gem"></i>';
                break;
            default:
                iconoSala = '<i class="fas fa-ghost"></i>';
        }

        // Formatear fecha de inicio si existe
        let fechaInicio = '';
        if (sala.fechaInicio) {
            try {
                const fecha = new Date(sala.fechaInicio);
                fechaInicio = fecha.toLocaleDateString() + ' ' + fecha.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            } catch (e) {
                console.error("Error formateando fecha:", e);
                fechaInicio = sala.fechaInicio;
            }
        }

        // Formatear información de recurrencia
        let recurrenciaHtml = '';
        if (sala.recurrencia && sala.recurrencia.activa) {
            let diasTexto = '';
            if (Array.isArray(sala.recurrencia.dias) && sala.recurrencia.dias.length > 0) {
                diasTexto = sala.recurrencia.dias.join(', ');
            } else {
                diasTexto = 'No especificados';
            }
            
            recurrenciaHtml = `
            <div class="info-row mb-2">
                <i class="fas fa-sync-alt me-2 text-purple"></i>
                <span>Recurrente: ${sala.recurrencia.hora || ''} - ${diasTexto}</span>
            </div>`;
        }

        // Información sobre capacidad
        let capacidadHtml = '';
        if (sala.capacidadJugadores && sala.capacidadJugadores.limitada) {
            capacidadHtml = `
            <div class="info-row mb-2">
                <i class="fas fa-users me-2 text-danger"></i>
                <span>Límite: <span class="fw-bold">${sala.capacidadJugadores.limite || 0}</span> jugadores</span>
            </div>`;
        }

        // Información sobre duración
        let duracionHtml = '';
        if (sala.duracionMaxima) {
            duracionHtml = `
            <div class="info-row mb-2">
                <i class="fas fa-hourglass-half me-2 text-secondary"></i>
                <span>Duración: <span class="fw-bold">${sala.duracionMaxima}</span> minutos</span>
            </div>`;
        }

        // Información sobre la fecha de inicio
        let fechaInicioHtml = '';
        if (fechaInicio) {
            fechaInicioHtml = `
            <div class="info-row mb-2">
                <i class="fas fa-calendar-alt me-2 text-success"></i>
                <span>Inicio: <span class="fw-bold">${fechaInicio}</span></span>
            </div>`;
        }

        // Construir HTML para los combos
        let combosHtml = '';
        if (Array.isArray(sala.combos) && sala.combos.length > 0) {
            combosHtml = `
            <div class="combos-container mt-3">
                <div class="info-row mb-2">
                    <i class="fas fa-tags me-2 text-success"></i>
                    <span class="fw-bold">Combos disponibles:</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Combo</th>
                                <th>Cartones</th>
                                <th>Precio</th>
                            </tr>
                        </thead>
                        <tbody>`;
            
            sala.combos.forEach(combo => {
                combosHtml += `
                            <tr>
                                <td>${combo.nombre}</td>
                                <td>${combo.cantidad}</td>
                                <td>${formatMoney(combo.precio)}</td>
                            </tr>`;
            });
            
            combosHtml += `
                        </tbody>
                    </table>
                </div>
            </div>`;
        }

        // Construir HTML para cada sala con diseño mejorado
        html += `
        <div class="col-md-6 col-lg-4 mb-4 sala-item" data-estado="${sala.estado || 'inactiva'}">
            <div class="card sala-card h-100 border-0 shadow-sm">
                <div class="card-header border-0 bg-white pt-3 pb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="sala-icon text-${estadoClase} me-2">
                            ${iconoSala}
                        </div>
                        <h5 class="mb-0 fw-bold text-dark flex-grow-1">${sala.nombre}</h5>
                        <span class="badge bg-${estadoClase} rounded-pill px-3 py-2">${estadoBadge}</span>
                    </div>
                </div>
                <div class="card-body pt-3">
                    <div class="sala-info">
                        <div class="info-row mb-2">
                            <i class="fas fa-ticket-alt me-2 text-primary"></i>
                            <span class="fw-bold">${sala.cantidadCartones || 0}</span>&nbsp;cartones
                        </div>
                        <div class="info-row mb-2">
                            <i class="fas fa-trophy me-2 text-warning"></i>
                            Premio: <span class="fw-bold">${formatMoney(sala.valorPremio || 0)}</span>
                        </div>
                        
                        ${duracionHtml}
                        ${capacidadHtml}
                        ${fechaInicioHtml}
                        ${recurrenciaHtml}
                        
                        <div class="info-row mb-3">
                            <i class="fas fa-gamepad me-2 text-info"></i>
                            <span class="fw-bold">${Array.isArray(sala.modos) ? sala.modos.length : 0}</span>&nbsp;modos de juego
                        </div>
                        
                        <div class="modos-container">
                            ${Array.isArray(sala.modos) && sala.modos.length > 0 ? 
                                sala.modos.map(modo => 
                                    `<span class="modo-badge bg-light text-dark rounded-pill px-3 py-1 me-2 mb-2 d-inline-block">
                                        ${modo.nombre}&nbsp;(${formatMoney(modo.precio)})
                                    </span>`
                                ).join('') : 
                                '<span class="text-muted">Sin modos definidos</span>'}
                        </div>
                        
                        ${combosHtml}
                    </div>
                </div>
                
                <div class="card-footer bg-white border-0 pt-0 pb-3">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <div class="btn-group" role="group">
                            <button class="btn btn-outline-primary btn-sm" onclick="editarSala(${sala.id})">
                                <i class="fas fa-edit me-1"></i> Editar
                            </button>
                            <button class="btn btn-outline-danger btn-sm" onclick="prepararEliminarSala(${sala.id}, '${sala.nombre}')">
                                <i class="fas fa-trash me-1"></i> Eliminar
                            </button>
                            <button class="btn btn-outline-info btn-sm" onclick="abrirPanelSala(${sala.id})">
                                <i class="fas fa-tachometer-alt me-1"></i> Panel
                            </button>
                            <button class="btn btn-outline-info btn-sm" onclick="window.location.href='../juego/jugar.php'">
                              <i class="fas fa-tachometer-alt me-1"></i> Iniciar
                            </button>

                        </div>
                        
                        <div>
                            ${sala.estado === 'inactiva' ? 
                                `<button class="btn btn-success btn-sm" onclick="cambiarEstadoSala(${sala.id}, 'activa')">
                                    <i class="fas fa-play me-1"></i> Activar
                                </button>` : 
                                sala.estado === 'activa' ? 
                                `<button class="btn btn-warning btn-sm" onclick="cambiarEstadoSala(${sala.id}, 'proceso')">
                                    <i class="fas fa-pause me-1"></i> En Proceso
                                </button>` :
                                `<button class="btn btn-secondary btn-sm" onclick="cambiarEstadoSala(${sala.id}, 'inactiva')">
                                    <i class="fas fa-stop me-1"></i> Inactivar
                                </button>`
                            }
                                
                        </div>
                    </div>
                </div>
            </div>
        </div>
        `;
    });
    
    salasListDiv.innerHTML = html;
    console.log("Salas mostradas correctamente con el nuevo diseño y datos completos.");
}


// SOLUCIÓN PRINCIPAL: Función simplificada y efectiva
function abrirPanelSala(salaId) {
    console.log(`Abriendo panel para sala ID: ${salaId}`);
    
    // Validación del ID
    if (!salaId || isNaN(salaId) || parseInt(salaId) <= 0) {
        console.error('ID de sala inválido:', salaId);
        alert('Error: ID de sala inválido');
        return;
    }
    
    // Redirigir directamente
    const panelUrl = `panel_sala.php?id=${parseInt(salaId)}`;
    window.location.href = panelUrl;
}


// ALTERNATIVA 1: Con validación de existencia de archivo (mejorada)
function abrirPanelSala_alternativa1(salaId) {
    console.log(`Intentando abrir panel para sala ID: ${salaId}`);
    
    if (!salaId || isNaN(salaId) || salaId <= 0) {
        console.error('ID de sala inválido:', salaId);
        alert('Error: ID de sala inválido');
        return;
    }
    
    const panelUrl = `panel_sala.php?id=${salaId}`;
    
    // Verificar si la página existe (método mejorado)
    fetch(panelUrl, { 
        method: 'HEAD',
        cache: 'no-cache'
    })
    .then(response => {
        if (response.ok || response.status === 200) {
            window.location.href = panelUrl;
        } else {
            console.warn('Página no encontrada, redirigiendo de todos modos...');
            // Redirigir de todos modos por si el servidor no soporta HEAD
            window.location.href = panelUrl;
        }
    })
    .catch(error => {
        console.warn('Error verificando la página, redirigiendo de todos modos:', error);
        // Si hay error en la verificación, redirigir de todos modos
        window.location.href = panelUrl;
    });
}

// ALTERNATIVA 2: Abrir en nueva pestaña
function abrirPanelSala_nuevaPestana(salaId) {
    console.log(`Abriendo panel en nueva pestaña para sala ID: ${salaId}`);
    
    if (!salaId || isNaN(salaId) || salaId <= 0) {
        console.error('ID de sala inválido:', salaId);
        alert('Error: ID de sala inválido');
        return;
    }
    
    const panelUrl = `panel_sala.php?id=${salaId}`;
    const nuevaVentana = window.open(panelUrl, '_blank');
    
    // Verificar si se pudo abrir la nueva ventana
    if (!nuevaVentana || nuevaVentana.closed || typeof nuevaVentana.closed == 'undefined') {
        alert('No se pudo abrir el panel. Verifique que los pop-ups estén habilitados o use Ctrl+Click.');
        // Como fallback, abrir en la misma ventana
        window.location.href = panelUrl;
    }
}

// ALTERNATIVA 3: Con diferentes rutas según la estructura de carpetas
function abrirPanelSala_rutaEspecifica(salaId) {
    console.log(`Abriendo panel para sala ID: ${salaId}`);
    
    if (!salaId || isNaN(salaId) || salaId <= 0) {
        console.error('ID de sala inválido:', salaId);
        alert('Error: ID de sala inválido');
        return;
    }
    
    // Ajustar según tu estructura de carpetas:
    
    // Si panel-sala.html está en la misma carpeta:
    let panelUrl = `panel_sala.php?id=${salaId}`;
    
    // Si está en una subcarpeta 'panels':
    // let panelUrl = `panels/panel-sala.html?id=${salaId}`;
    
    // Si está en una carpeta padre:
    // let panelUrl = `../panels/panel-sala.html?id=${salaId}`;
    
    // Si está en la raíz del proyecto:
    // let panelUrl = `/panel-sala.html?id=${salaId}`;
    
    console.log('Redirigiendo a:', panelUrl);
    window.location.href = panelUrl;
}

// ALTERNATIVA 4: Con parámetros adicionales y mejor debugging
function abrirPanelSala_debug(salaId) {
    console.log(`=== DEBUGGING PANEL SALA ===`);
    console.log(`ID recibido: ${salaId}`);
    console.log(`Tipo: ${typeof salaId}`);
    console.log(`Es válido: ${!isNaN(salaId) && salaId > 0}`);
    
    if (!salaId || isNaN(salaId) || salaId <= 0) {
        console.error('ID de sala inválido:', salaId);
        alert('Error: ID de sala inválido');
        return;
    }
    
    // Construir URL con parámetros adicionales
    const baseUrl = 'panel_sala.php';
    const params = new URLSearchParams({
        id: salaId,
        from: 'lista-salas',
        timestamp: Date.now()
    });
    
    const fullUrl = `${baseUrl}?${params.toString()}`;
    
    console.log('URL construida:', fullUrl);
    console.log('URL actual:', window.location.href);
    console.log('Base URL:', window.location.origin);
    
    try {
        window.location.href = fullUrl;
        console.log('Redirección iniciada exitosamente');
    } catch (error) {
        console.error('Error en la redirección:', error);
        alert('Error al abrir el panel de la sala: ' + error.message);
    }
}

// FUNCIÓN PARA DIAGNOSTICAR PROBLEMAS
function diagnosticarPanel() {
    console.log('=== DIAGNÓSTICO DEL SISTEMA ===');
    console.log('URL actual:', window.location.href);
    console.log('Protocolo:', window.location.protocol);
    console.log('Host:', window.location.host);
    console.log('Pathname:', window.location.pathname);
    
    // Verificar si panel-sala. existe
    fetch('panel-sala.php', { method: 'HEAD' })
        .then(response => {
            console.log('panel_sala.php existe:', response.ok);
            console.log('Status:', response.status);
        })
        .catch(error => {
            console.log('Error verificando panel-sala.php:', error);
        });
}

// FUNCIÓN PARA REEMPLAZAR LA ACTUAL (RECOMENDADA)
function abrirPanelSala(salaId) {
    console.log('=== ABRIENDO PANEL DE SALA ===');
    console.log('ID recibido:', salaId, 'Tipo:', typeof salaId);
    
    // Validación mejorada
    if (!salaId || isNaN(parseInt(salaId)) || parseInt(salaId) <= 0) {
        console.error('❌ ID de sala inválido:', salaId);
        alert('Error: ID de sala inválido');
        return false;
    }
    
    // Convertir a entero
    const idSala = parseInt(salaId);
    console.log('✅ ID válido:', idSala);
    
    // Construir URL
    const panelUrl = `panel-sala.php?id=${idSala}`;
    console.log('📍 URL destino:', panelUrl);
    console.log('🌍 URL actual:', window.location.href);
    
    try {
        // Redireccionar
        console.log('🚀 Iniciando redirección...');
        window.location.href = panelUrl;
        return true;
    } catch (error) {
        console.error('❌ Error en redirección:', error);
        alert('Error al abrir el panel: ' + error.message);
        return false;
    }
}
// fin panel salas


// Añade estos estilos adicionales para los nuevos elementos
function agregarEstilosActualizados() {
    const style = document.createElement('style');
    style.textContent = `
        .sala-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .sala-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
        }
        
        .sala-icon {
            font-size: 24px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background-color: rgba(0,0,0,0.05);
        }
        
        .info-row {
            display: flex;
            align-items: center;
        }
        
        .modo-badge {
            font-size: 0.85rem;
            border: 1px solid rgba(0,0,0,0.1);
            transition: all 0.2s ease;
        }
        
        .modo-badge:hover {
            background-color: #f0f0f0;
        }
        
        .btn-group .btn {
            border-radius: 8px;
            margin-right: 5px;
        }
        
        .card-header, .card-footer {
            background-color: transparent;
        }
        
        .filtro-btn {
            border-radius: 20px;
            padding: 8px 16px;
            margin-right: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        
        .filtro-btn.active {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        #searchSala {
            border-radius: 20px;
            padding: 10px 20px;
            border: 1px solid rgba(0,0,0,0.1);
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .btn-nueva-sala {
            border-radius: 10px;
            padding: 8px 16px;
            font-weight: 500;
        }
        
        .combos-container {
            border-top: 1px solid rgba(0,0,0,0.05);
            padding-top: 1rem;
        }
        
        .table-responsive {
            margin-top: 0.5rem;
            max-height: 150px;
            overflow-y: auto;
        }
        
        .table-sm th, .table-sm td {
            padding: 0.3rem;
            font-size: 0.85rem;
        }
        
        .text-purple {
            color: #6f42c1;
        }
    `;
    document.head.appendChild(style);
}

// Reemplaza la función existente o agrégala al final del archivo
window.onload = function() {
    agregarEstilosActualizados();
};


// Actualiza los botones de filtro
function actualizarBotonesFiltro() {
    const filterContainer = document.querySelector('.filtro-btn').parentElement;
    
    if (filterContainer) {
        filterContainer.innerHTML = `
            <button class="btn btn-primary filtro-btn active" data-filter="todas">
                <i class="fas fa-th me-1"></i> Todas
            </button>
            <button class="btn btn-outline-success filtro-btn" data-filter="activa">
                <i class="fas fa-play-circle me-1"></i> Activas
            </button>
            <button class="btn btn-outline-warning filtro-btn" data-filter="proceso">
                <i class="fas fa-clock me-1"></i> En proceso
            </button>
            <button class="btn btn-outline-secondary filtro-btn" data-filter="inactiva">
                <i class="fas fa-pause-circle me-1"></i> Inactivas
            </button>
        `;
        
        // Reconfigurar eventos para los botones de filtro
        document.querySelectorAll('.filtro-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.filtro-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                filtrarSalasPorEstado(this.dataset.filter);
            });
        });
    }
}

// Actualiza el campo de búsqueda
function actualizarCampoBusqueda() {
    const searchContainer = document.getElementById('searchSala').parentElement;
    
    if (searchContainer) {
        searchContainer.innerHTML = `
            <div class="input-group">        
                </span>
                <input type="text" class="form-control border-start-0" id="searchSala" placeholder="Buscar sala...">
            </div>
        `;
        
        // Reconfigurar evento para el campo de búsqueda
        document.getElementById('searchSala').addEventListener('input', function() {
            buscarSalas(this.value);
        });
    }
}

// Actualiza el botón de Nueva Sala
function actualizarBotonNuevaSala() {
    const btnNuevaSala = document.querySelector('button:contains("Nueva Sala")');
    
    if (btnNuevaSala) {
        btnNuevaSala.className = 'btn btn-primary btn-nueva-sala';
        btnNuevaSala.innerHTML = '<i class="fas fa-plus me-1"></i> Nueva Sala';
    }
}

// Función para inicializar todo el diseño mejorado
function inicializarDisenoMejorado() {
    agregarEstilos();
    
    // Ejecutar después de que se carguen las salas
    setTimeout(() => {
        actualizarBotonesFiltro();
        actualizarCampoBusqueda();
        actualizarBotonNuevaSala();
    }, 100);
}

// Sobrescribir la función original de document.addEventListener
const originalAddEventListener = document.addEventListener;
document.addEventListener = function(event, callback) {
    if (event === 'DOMContentLoaded') {
        originalAddEventListener.call(this, event, function() {
            callback();
            inicializarDisenoMejorado();
        });
    } else {
        originalAddEventListener.call(this, event, callback);
    }
};

// Si el DOM ya está cargado, inicializar directamente
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inicializarDisenoMejorado);
} else {
    inicializarDisenoMejorado();
}

// Funciones auxiliares
function capitalizeFirstLetter(string) {
    if (!string) return '';
    return string.charAt(0).toUpperCase() + string.slice(1);
}

function formatMoney(amount) {
    if (isNaN(amount)) amount = 0;
    return '$ ' + parseInt(amount).toLocaleString();
}

// Asegúrate de que esta función NUNCA se llame
// function cargarSalasEjemplo() {
//     // Esta función NO debe usarse - está totalmente comentada
//     console.log("AVISO: Se intentó cargar salas de ejemplo, pero esta función está deshabilitada");
// }

// Función para editar sala
function editarSala(salaId) {
    console.log("Editar sala:", salaId);
    // Implementar lógica de edición
    alert('Funcionalidad de edición en desarrollo para sala ID: ' + salaId);
}

// Función para preparar eliminación de sala
function prepararEliminarSala(salaId, nombreSala) {
    console.log("Preparar eliminación de sala:", salaId);
    
    if (confirm(`¿Está seguro que desea eliminar la sala "${nombreSala}"?`)) {
        eliminarSala(salaId);
    }
}

// Función para eliminar sala
function eliminarSala(salaId) {
    console.log("Eliminando sala:", salaId);
    
    fetch('sala_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            accion: 'eliminar',
            salaId: salaId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            cargarSalas(); // Recargar la lista
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error("Error:", error);
        alert('Error al conectar con el servidor');
    });
}



// Función para cambiar estado de sala
function cambiarEstadoSala(salaId, nuevoEstado) {
    console.log('Función cambiarEstadoSala llamada con:', salaId, nuevoEstado);
    
    // Validar parámetros
    if (!salaId || !nuevoEstado) {
        console.error('Parámetros inválidos para cambiar estado de sala');
        alert('Error: Parámetros inválidos');
        return;
    }
    
    // Confirmar la acción con el usuario
    let mensaje = '';
    switch(nuevoEstado) {
        case 'activa':
            mensaje = '¿Estás seguro de que deseas activar esta sala?';
            break;
        case 'proceso':
            mensaje = '¿Estás seguro de que deseas poner esta sala en proceso?';
            break;
        case 'inactiva':
            mensaje = '¿Estás seguro de que deseas inactivar esta sala?';
            break;
        default:
            mensaje = '¿Estás seguro de que deseas cambiar el estado de esta sala?';
    }
    
    if (!confirm(mensaje)) {
        console.log('Usuario canceló la acción');
        return;
    }
    
    // Encontrar el elemento de la sala en el DOM
    const salaElement = document.querySelector(`[data-estado] .card-footer button[onclick*="${salaId}"]`)?.closest('.sala-item');
    
    // Mostrar indicador de carga
    if (salaElement) {
        salaElement.style.opacity = '0.6';
        salaElement.style.pointerEvents = 'none';
    }
    
    console.log(`Cambiando estado de sala ${salaId} a ${nuevoEstado}`);
    
    // Preparar datos para enviar
    const datos = {
        accion: 'actualizar_estado',
        salaId: parseInt(salaId),
        estado: nuevoEstado
    };
    
    console.log('Datos a enviar:', datos);
    
    // Realizar la petición AJAX
    fetch('sala_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(datos)
    })
    .then(response => {
        console.log('Respuesta HTTP status:', response.status);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Respuesta del servidor:', data);
        
        if (data.success) {
            // Éxito: recargar las salas para mostrar el estado actualizado
            console.log('Estado actualizado correctamente, recargando salas...');
            cargarSalas();
            
            // Mostrar mensaje de éxito
            alert(data.message || 'Estado actualizado correctamente');
            
        } else {
            // Error: mostrar mensaje de error
            console.error('Error del servidor:', data.message);
            alert('Error: ' + (data.message || 'No se pudo actualizar el estado'));
        }
    })
    .catch(error => {
        console.error('Error en la petición:', error);
        alert('Error de conexión: No se pudo actualizar el estado de la sala');
    })
    .finally(() => {
        // Restaurar la interacción del elemento
        if (salaElement) {
            salaElement.style.opacity = '1';
            salaElement.style.pointerEvents = 'auto';
        }
    });
}

// Función auxiliar para cargar las salas
function cargarSalas() {
    console.log('Cargando salas desde el servidor...');
    
    fetch('sala_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            accion: 'obtener'
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Respuesta de cargar salas:', data);
        
        if (data.success && Array.isArray(data.salas)) {
            mostrarSalas(data.salas);
            console.log(`${data.salas.length} salas cargadas correctamente`);
        } else {
            console.error('Error al cargar salas:', data.message);
            document.getElementById('salasList').innerHTML = 
                '<div class="col-12 text-center"><p class="text-danger">Error al cargar las salas</p></div>';
        }
    })
    .catch(error => {
        console.error('Error en cargarSalas:', error);
        document.getElementById('salasList').innerHTML = 
            '<div class="col-12 text-center"><p class="text-danger">Error de conexión al cargar las salas</p></div>';
    });
}

// Función para formatear dinero (si no existe)
function formatMoney(amount) {
    if (typeof amount !== 'number') {
        amount = parseFloat(amount) || 0;
    }
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 0
    }).format(amount);
}

// Función para preparar eliminar sala (si no existe)
function prepararEliminarSala(salaId, nombreSala) {
    if (confirm(`¿Estás seguro de que deseas eliminar la sala "${nombreSala}"?`)) {
        eliminarSala(salaId);
    }
}

// Función para eliminar sala (si no existe)
function eliminarSala(salaId) {
    fetch('sala_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            accion: 'eliminar',
            salaId: parseInt(salaId)
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Sala eliminada correctamente');
            cargarSalas();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error de conexión al eliminar la sala');
    });
}

// Función para editar sala (placeholder si no existe)
function editarSala(salaId) {
    console.log('Editar sala:', salaId);
    alert('Función de editar sala pendiente de implementar');
}

// Verificar que las funciones están disponibles
console.log('Funciones de sala cargadas correctamente');
console.log('cambiarEstadoSala:', typeof cambiarEstadoSala);
console.log('cargarSalas:', typeof cargarSalas);



// Función para configurar el formulario de sala
function configurarFormularioSala() {
    // Implementar cuando sea necesario
    console.log("Formulario de sala configurado");
}

});
