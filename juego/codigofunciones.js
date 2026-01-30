    <script>
        // Configuración de la API
const API_BASE_URL = '/api'; // Cambia esto por tu URL de API

// Clase para manejar las salas
class SalaManager {
    constructor() {
        this.tipoSalaSeleccionado = '';
        this.modosSeleccionados = [];
        this.combosConfiguracion = [];
        this.init();
    }

    // Inicializar eventos y cargar datos
    init() {
        this.setupEventListeners();
        this.cargarSalas();
        this.actualizarResumenCombos();
        this.actualizarResumenModos();
    }

    // Configurar todos los event listeners
    setupEventListeners() {
        // Combos de cartones
        this.setupComboEvents();
        
        // Selección de tipo de sala
        this.setupTipoSalaEvents();
        
        // Modos de juego
        this.setupModosJuegoEvents();
        
        // Configuración avanzada
        this.setupConfiguracionAvanzada();
        
        // Creación de sala
        this.setupCrearSalaEvents();
        
        // Filtros y búsqueda
        this.setupFiltrosEvents();
        
        // Eventos de salas existentes
        this.setupSalasEvents();
    }

    // Configurar eventos de combos
    setupComboEvents() {
        const btnAgregarCombo = document.getElementById('btnAgregarCombo');
        const combosContainer = document.getElementById('combosContainer');

        if (btnAgregarCombo) {
            btnAgregarCombo.addEventListener('click', () => this.agregarCombo());
        }

        // Configurar eventos para el combo inicial
        this.configurarEventosCombo(combosContainer.querySelector('.combo-item'));
    }

    // Agregar un nuevo combo
    agregarCombo() {
        const combosContainer = document.getElementById('combosContainer');
        const nuevoCombo = document.createElement('div');
        nuevoCombo.className = 'combo-item card mb-2';
        nuevoCombo.innerHTML = `
            <div class="card-body p-2">
                <div class="d-flex gap-2 align-items-center">
                    <div class="flex-grow-1">
                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text">Nombre</span>
                            <input type="text" class="form-control combo-nombre" placeholder="Ej: Combo básico" required>
                        </div>
                        <div class="d-flex gap-2">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fas fa-ticket-alt"></i></span>
                                <input type="number" class="form-control combo-cantidad" placeholder="Cantidad" min="2" required>
                            </div>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fas fa-dollar-sign"></i></span>
                                <input type="number" class="form-control combo-precio" placeholder="Precio" min="0" step="0.01" required>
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
        this.configurarEventosCombo(nuevoCombo);
    }

    // Configurar eventos para un combo específico
    configurarEventosCombo(comboElement) {
        if (!comboElement) return;

        const btnEliminar = comboElement.querySelector('.eliminar-combo');
        const inputs = comboElement.querySelectorAll('input');

        if (btnEliminar) {
            btnEliminar.addEventListener('click', () => {
                comboElement.remove();
                this.actualizarResumenCombos();
            });
        }

        inputs.forEach(input => {
            input.addEventListener('input', () => this.actualizarResumenCombos());
        });
    }

    // Actualizar resumen de combos
    actualizarResumenCombos() {
        const combosContainer = document.getElementById('combosContainer');
        const resumenCombosContainer = document.getElementById('resumenCombosContainer');
        const combos = combosContainer.querySelectorAll('.combo-item');

        if (combos.length === 0) {
            resumenCombosContainer.innerHTML = `
                <div class="text-center text-muted">
                    <p>Configura combos para ver el resumen</p>
                </div>
            `;
            return;
        }

        let resumenHTML = '<ul class="list-group list-group-flush">';
        let hayComboValido = false;

        combos.forEach(combo => {
            const nombre = combo.querySelector('.combo-nombre').value.trim();
            const cantidad = parseInt(combo.querySelector('.combo-cantidad').value) || 0;
            const precio = parseFloat(combo.querySelector('.combo-precio').value) || 0;

            if (nombre && cantidad > 0 && precio > 0) {
                hayComboValido = true;
                resumenHTML += `
                    <li class="list-group-item d-flex justify-content-between align-items-center p-2">
                        <div>
                            <strong>${nombre}</strong>
                            <div><small>${cantidad} cartones</small></div>
                        </div>
                        <span class="badge bg-primary rounded-pill">$${precio.toLocaleString()}</span>
                    </li>
                `;
            }
        });

        resumenHTML += '</ul>';

        if (!hayComboValido) {
            resumenCombosContainer.innerHTML = `
                <div class="text-center text-muted">
                    <p>Complete la información de los combos</p>
                </div>
            `;
        } else {
            resumenCombosContainer.innerHTML = resumenHTML;
        }
    }

    // Configurar eventos de tipo de sala
    setupTipoSalaEvents() {
        const tipoSalaOptions = document.querySelectorAll('.tipo-sala-option');

        tipoSalaOptions.forEach(option => {
            option.addEventListener('click', () => {
                // Quitar selección previa
                tipoSalaOptions.forEach(opt => opt.classList.remove('selected'));
                // Seleccionar la actual
                option.classList.add('selected');
                this.tipoSalaSeleccionado = option.getAttribute('data-tipo');
                
                // Actualizar interfaz según el tipo seleccionado
                this.actualizarInterfazPorTipo(this.tipoSalaSeleccionado);
            });
        });
    }

    // Actualizar interfaz según tipo de sala
    actualizarInterfazPorTipo(tipo) {
        const configsPorTipo = {
            'vip': {
                precio: 500000,
                modos: ['modo-lleno', 'modo-linea1', 'modo-linea2', 'modo-marco', 'modo-x'],
                duracion: 90,
                precios: {
                    'modo-lleno': 200000,
                    'modo-linea1': 100000,
                    'modo-linea2': 150000,
                    'modo-marco': 75000,
                    'modo-x': 75000
                }
            },
            'premium': {
                precio: 300000,
                modos: ['modo-lleno', 'modo-linea1', 'modo-linea2', 'modo-h'],
                duracion: 75,
                precios: {
                    'modo-lleno': 150000,
                    'modo-linea1': 75000,
                    'modo-linea2': 100000,
                    'modo-h': 50000
                }
            },
            'estandar': {
                precio: 150000,
                modos: ['modo-lleno', 'modo-linea1'],
                duracion: 60,
                precios: {
                    'modo-lleno': 100000,
                    'modo-linea1': 50000
                }
            },
            'familiar': {
                precio: 100000,
                modos: ['modo-lleno', 'modo-linea1', 'modo-esquinas'],
                duracion: 50,
                precios: {
                    'modo-lleno': 60000,
                    'modo-linea1': 25000,
                    'modo-esquinas': 15000
                }
            },
            'express': {
                precio: 75000,
                modos: ['modo-lleno'],
                duracion: 30,
                precios: {
                    'modo-lleno': 75000
                }
            },
            'principiante': {
                precio: 50000,
                modos: ['modo-linea1', 'modo-lleno'],
                duracion: 45,
                precios: {
                    'modo-linea1': 20000,
                    'modo-lleno': 30000
                }
            },
            'tematica': {
                precio: 200000,
                modos: ['modo-piramide', 'modo-zig-zag', 'modo-lleno'],
                duracion: 70,
                precios: {
                    'modo-piramide': 80000,
                    'modo-zig-zag': 60000,
                    'modo-lleno': 60000
                }
            },
            'especial': {
                precio: 750000,
                modos: ['modo-lleno', 'modo-linea1', 'modo-linea2', 'modo-x', 'modo-h', 'modo-t', 'modo-l'],
                duracion: 120,
                precios: {
                    'modo-lleno': 300000,
                    'modo-linea1': 100000,
                    'modo-linea2': 150000,
                    'modo-x': 75000,
                    'modo-h': 50000,
                    'modo-t': 50000,
                    'modo-l': 25000
                }
            }
        };

        if (configsPorTipo[tipo]) {
            const config = configsPorTipo[tipo];
            
            // Establecer valores por defecto
            this.setInputValue('valorPremio', config.precio);
            this.setInputValue('duracionMaxima', config.duracion);
            
            // Pre-seleccionar modos de juego
            document.querySelectorAll('.modo-checkbox').forEach(checkbox => {
                const modoId = checkbox.id;
                const precioInput = checkbox.closest('.modo-check').querySelector('.precio-modo');
                
                if (config.modos.includes(modoId)) {
                    checkbox.checked = true;
                    precioInput.disabled = false;
                    precioInput.value = config.precios[modoId] || 0;
                } else {
                    checkbox.checked = false;
                    precioInput.disabled = true;
                    precioInput.value = '';
                }
            });
            
            this.actualizarResumenModos();
        }
    }

    // Configurar eventos de modos de juego
    setupModosJuegoEvents() {
        document.querySelectorAll('.modo-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', () => {
                const precioInput = checkbox.closest('.modo-check').querySelector('.precio-modo');
                precioInput.disabled = !checkbox.checked;
                
                if (checkbox.checked && !precioInput.value) {
                    // Sugerir precio automático
                    this.sugerirPrecioModo(precioInput);
                }
                this.actualizarResumenModos();
            });
        });

        // Actualizar resumen cuando cambien los precios
        document.querySelectorAll('.precio-modo').forEach(input => {
            input.addEventListener('input', () => this.actualizarResumenModos());
        });

        // Actualizar precios al cambiar valor del premio
        const valorPremioInput = document.getElementById('valorPremio');
        if (valorPremioInput) {
            valorPremioInput.addEventListener('input', () => this.redistribuirPremios());
        }
    }

    // Sugerir precio para un modo específico
    sugerirPrecioModo(precioInput) {
        const valorPremio = parseInt(document.getElementById('valorPremio').value) || 0;
        const modosSeleccionados = document.querySelectorAll('.modo-checkbox:checked').length;
        
        if (valorPremio > 0 && modosSeleccionados > 0) {
            const precioPorModo = Math.round(valorPremio / modosSeleccionados);
            precioInput.value = precioPorModo;
        }
    }

    // Redistribuir premios entre modos seleccionados
    redistribuirPremios() {
        const valorPremio = parseInt(document.getElementById('valorPremio').value) || 0;
        const modosSeleccionados = document.querySelectorAll('.modo-checkbox:checked');
        
        if (valorPremio > 0 && modosSeleccionados.length > 0) {
            const precioPorModo = Math.round(valorPremio / modosSeleccionados.length);
            modosSeleccionados.forEach(modo => {
                const precioInput = modo.closest('.modo-check').querySelector('.precio-modo');
                if (!precioInput.value || precioInput.value == 0) {
                    precioInput.value = precioPorModo;
                }
            });
            this.actualizarResumenModos();
        }
    }

    // Actualizar resumen de modos
    actualizarResumenModos() {
        const resumenModosContainer = document.getElementById('resumenModosPreciosContainer');
        const modosSeleccionados = document.querySelectorAll('.modo-checkbox:checked');

        if (modosSeleccionados.length === 0) {
            resumenModosContainer.innerHTML = `
                <div class="text-center text-muted">
                    <p>Selecciona modos y establece precios para ver el resumen</p>
                </div>
            `;
            return;
        }

        let resumenHTML = '<ul class="list-group list-group-flush">';
        let totalPremio = 0;

        modosSeleccionados.forEach(modo => {
            const nombreModo = modo.value;
            const precioInput = modo.closest('.modo-check').querySelector('.precio-modo');
            const precioModo = parseInt(precioInput.value) || 0;
            totalPremio += precioModo;

            resumenHTML += `
                <li class="list-group-item d-flex justify-content-between align-items-center p-2">
                    <div>
                        <strong>${nombreModo}</strong>
                    </div>
                    <span class="badge bg-primary rounded-pill">$${precioModo.toLocaleString()}</span>
                </li>
            `;
        });

        resumenHTML += `
            <li class="list-group-item d-flex justify-content-between align-items-center p-2 fw-bold bg-light">
                <div>Total</div>
                <span class="badge bg-success rounded-pill">$${totalPremio.toLocaleString()}</span>
            </li>
        </ul>`;

        resumenModosContainer.innerHTML = resumenHTML;
    }

    // Configurar eventos de configuración avanzada
    setupConfiguracionAvanzada() {
        const capacidadLimitada = document.getElementById('capacidadLimitada');
        const capacidadIlimitada = document.getElementById('capacidadIlimitada');
        const salaRecurrente = document.getElementById('salaRecurrente');

        if (capacidadLimitada) {
            capacidadLimitada.addEventListener('change', () => {
                if (capacidadLimitada.checked) {
                    document.getElementById('limiteJugadoresContainer')?.classList.add('show');
                }
            });
        }

        if (capacidadIlimitada) {
            capacidadIlimitada.addEventListener('change', () => {
                if (capacidadIlimitada.checked) {
                    document.getElementById('limiteJugadoresContainer')?.classList.remove('show');
                }
            });
        }

        if (salaRecurrente) {
            salaRecurrente.addEventListener('change', () => {
                const recurrenciaContainer = document.getElementById('recurrenciaContainer');
                if (salaRecurrente.checked) {
                    recurrenciaContainer?.classList.add('show');
                } else {
                    recurrenciaContainer?.classList.remove('show');
                }
            });
        }
    }

    // Configurar eventos para crear sala
    setupCrearSalaEvents() {
        const btnCrearSala = document.getElementById('btnCrearSala');
        if (btnCrearSala) {
            btnCrearSala.addEventListener('click', () => this.crearSala());
        }
    }

    // Validar datos de la sala
    validarDatosSala() {
        const errores = [];
        
        // Validar nombre
        const nombre = document.getElementById('nombreSala').value.trim();
        if (!nombre) {
            errores.push('El nombre de la sala es obligatorio');
        }

        // Validar tipo
        if (!this.tipoSalaSeleccionado) {
            errores.push('Debe seleccionar un tipo de sala');
        }

        // Validar cantidad de cartones
        const cantidadCartones = parseInt(document.getElementById('cantidadCartones').value);
        if (!cantidadCartones || cantidadCartones < 1) {
            errores.push('La cantidad de cartones debe ser mayor a 0');
        }

        // Validar modos de juego
        const modosSeleccionados = document.querySelectorAll('.modo-checkbox:checked');
        if (modosSeleccionados.length === 0) {
            errores.push('Debe seleccionar al menos un modo de juego');
        }

        // Validar precios de modos
        let preciosValidos = true;
        modosSeleccionados.forEach(modo => {
            const precio = parseInt(modo.closest('.modo-check').querySelector('.precio-modo').value);
            if (!precio || precio <= 0) {
                preciosValidos = false;
            }
        });
        if (!preciosValidos) {
            errores.push('Todos los modos seleccionados deben tener un precio válido');
        }

        // Validar valor del premio
        const valorPremio = parseInt(document.getElementById('valorPremio').value);
        if (!valorPremio || valorPremio <= 0) {
            errores.push('El valor del premio debe ser mayor a 0');
        }

        return errores;
    }

    // Recopilar datos de la sala
    recopilarDatosSala() {
        // Datos básicos
        const datosSala = {
            nombre: document.getElementById('nombreSala').value.trim(),
            tipo: this.tipoSalaSeleccionado,
            cantidadCartones: parseInt(document.getElementById('cantidadCartones').value),
            valorPremio: parseInt(document.getElementById('valorPremio').value)
        };

        // Configuración avanzada
        const duracionMaxima = document.getElementById('duracionMaxima')?.value;
        if (duracionMaxima) {
            datosSala.duracionMaxima = parseInt(duracionMaxima);
        }

        // Capacidad de jugadores
        const capacidadLimitada = document.getElementById('capacidadLimitada')?.checked;
        if (capacidadLimitada) {
            datosSala.capacidadJugadores = {
                tipo: 'limitada',
                limite: parseInt(document.getElementById('limiteJugadores').value)
            };
        } else {
            datosSala.capacidadJugadores = { tipo: 'ilimitada' };
        }

        // Programación
        const fechaInicio = document.getElementById('fechaInicio')?.value;
        if (fechaInicio) {
            datosSala.fechaInicio = fechaInicio;
        }

        const salaRecurrente = document.getElementById('salaRecurrente')?.checked;
        if (salaRecurrente) {
            const diasRecurrencia = [];
            document.querySelectorAll('#recurrenciaContainer input[type="checkbox"]:checked').forEach(cb => {
                diasRecurrencia.push(cb.value);
            });
            datosSala.recurrencia = {
                activa: true,
                dias: diasRecurrencia,
                hora: document.getElementById('horaRecurrencia').value
            };
        }

        // Modos de juego
        datosSala.modosJuego = [];
        document.querySelectorAll('.modo-checkbox:checked').forEach(modo => {
            const precio = parseInt(modo.closest('.modo-check').querySelector('.precio-modo').value);
            datosSala.modosJuego.push({
                nombre: modo.value,
                precio: precio
            });
        });

        // Combos
        datosSala.combos = [];
        document.querySelectorAll('.combo-item').forEach(combo => {
            const nombre = combo.querySelector('.combo-nombre').value.trim();
            const cantidad = parseInt(combo.querySelector('.combo-cantidad').value);
            const precio = parseFloat(combo.querySelector('.combo-precio').value);

            if (nombre && cantidad > 0 && precio > 0) {
                datosSala.combos.push({ nombre, cantidad, precio });
            }
        });

        return datosSala;
    }

    // Crear sala
    async crearSala() {
        try {
            // Validar datos
            const errores = this.validarDatosSala();
            if (errores.length > 0) {
                this.mostrarError('Por favor corrija los siguientes errores:\n' + errores.join('\n'));
                return;
            }

            // Recopilar datos
            const datosSala = this.recopilarDatosSala();

            // Mostrar loading
            const btnCrear = document.getElementById('btnCrearSala');
            const textoOriginal = btnCrear.innerHTML;
            btnCrear.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creando...';
            btnCrear.disabled = true;

            // Enviar a la API
            const response = await fetch(`${API_BASE_URL}/salas`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(datosSala)
            });

            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.message || 'Error al crear la sala');
            }

            const salaCreada = await response.json();

            // Cerrar modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('crearSalaModal'));
            modal.hide();

            // Limpiar formulario
            this.limpiarFormulario();

            // Mostrar notificación
            this.mostrarNotificacion('Sala creada con éxito', 'success');

            // Recargar lista de salas
            await this.cargarSalas();

        } catch (error) {
            console.error('Error al crear sala:', error);
            this.mostrarError(error.message || 'Error al crear la sala');
        } finally {
            // Restaurar botón
            const btnCrear = document.getElementById('btnCrearSala');
            btnCrear.innerHTML = 'Crear Sala';
            btnCrear.disabled = false;
        }
    }

    // Configurar filtros y búsqueda
    setupFiltrosEvents() {
        // Filtros por estado
        document.querySelectorAll('.filtro-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.filtro-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                const filtro = btn.getAttribute('data-filter');
                this.filtrarSalas(filtro);
            });
        });

        // Buscador
        const searchInput = document.getElementById('searchSala');
        if (searchInput) {
            let timeoutId;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(timeoutId);
                timeoutId = setTimeout(() => {
                    this.buscarSalas(e.target.value);
                }, 300);
            });
        }
    }

    // Configurar eventos de salas existentes
    setupSalasEvents() {
        const salasList = document.getElementById('salasList');
        if (salasList) {
            salasList.addEventListener('click', (e) => {
                if (e.target.classList.contains('btn-eliminar-sala') || 
                    e.target.parentElement.classList.contains('btn-eliminar-sala')) {
                    const salaCard = e.target.closest('.col-md-4, .col-lg-3');
                    const nombreSala = salaCard.querySelector('h5').textContent;
                    const salaId = salaCard.dataset.salaId;
                    this.mostrarModalEliminar(nombreSala, salaId, salaCard);
                }
                
                if (e.target.classList.contains('btn-iniciar-juego') || 
                    e.target.parentElement.classList.contains('btn-iniciar-juego')) {
                    const salaCard = e.target.closest('.col-md-4, .col-lg-3');
                    const salaId = salaCard.dataset.salaId;
                    this.iniciarJuego(salaId);
                }
            });
        }
    }

    // Cargar salas desde la API
    async cargarSalas() {
        try {
            const response = await fetch(`${API_BASE_URL}/salas`);
            
            if (!response.ok) {
                throw new Error('Error al cargar las salas');
            }

            const salas = await response.json();
            this.renderizarSalas(salas);
            
        } catch (error) {
            console.error('Error al cargar salas:', error);
            this.mostrarError('Error al cargar las salas');
            
            // Cargar salas de ejemplo como fallback
            this.cargarSalasEjemplo();
        }
    }

    // Renderizar lista de salas
    renderizarSalas(salas) {
        const salasList = document.getElementById('salasList');
        const iconosPorTipo = {
            'vip': 'diamond',
            'premium': 'crown',
            'estandar': 'ticket',
            'familiar': 'users',
            'express': 'bolt',
            'principiante': 'seedling',
            'tematica': 'theater-masks',
            'especial': 'star'
        };

        const colorPorEstado = {
            'activa': 'success',
            'proceso': 'warning',
            'inactiva': 'secondary',
            'finalizada': 'danger'
        };

        if (salas.length === 0) {
            salasList.innerHTML = `
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <h4>No hay salas disponibles</h4>
                        <p class="text-muted">Crea una nueva sala para comenzar</p>
                    </div>
                </div>
            `;
            return;
        }

        const salasHTML = salas.map(sala => {
            const icono = iconosPorTipo[sala.tipo] || 'ticket';
            const color = colorPorEstado[sala.estado] || 'secondary';
            const estadoTexto = sala.estado.charAt(0).toUpperCase() + sala.estado.slice(1);

            return `
                <div class="col-md-4 col-lg-3 mb-4" data-sala-id="${sala.id}" data-estado="${sala.estado}">
                    <div class="card sala-card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">${sala.nombre}</h5>
                            <span class="badge bg-${color}">${estadoTexto}</span>
                        </div>
                        <div class="card-body">
                            <div class="sala-info">
                                <p><i class="fas fa-${icono}"></i> Tipo: <span class="text-capitalize">${sala.tipo}</span></p>
                                <p><i class="fas fa-users"></i> Jugadores: ${sala.jugadoresActivos || 0}/${sala.capacidadJugadores?.limite || '∞'}</p>
                                <p><i class="fas fa-ticket-alt"></i> Cartones: ${sala.cartonesVendidos || 0}/${sala.cantidadCartones}</p>
                                <p><i class="fas fa-dollar-sign"></i> Premio: $${(sala.valorPremio || 0).toLocaleString()}</p>
                                <p><i class="fas fa-clock"></i> Creada: ${new Date(sala.fechaCreacion).toLocaleDateString()}</p>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent">
                            <div class="d-grid gap-2">
                                ${sala.estado === 'activa' ? `
                                    <button class="btn btn-primary btn-sm btn-iniciar-juego">
                                        <i class="fas fa-play"></i> Iniciar Juego
                                    </button>
                                ` : ''}
                                <div class="btn-group" role="group">
                                    <button class="btn btn-outline-secondary btn-sm" onclick="window.open('/sala/${sala.id}/editar', '_blank')">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <button class="btn btn-outline-info btn-sm" onclick="window.open('/sala/${sala.id}/detalles', '_blank')">
                                        <i class="fas fa-info-circle"></i> Detalles
                                    </button>
                                    <button class="btn btn-outline-danger btn-sm btn-eliminar-sala">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        salasList.innerHTML = salasHTML;
    }

    // Cargar salas de ejemplo como fallback
    cargarSalasEjemplo() {
        const salasEjemplo = [
            {
                id: 1,
                nombre: "Sala Diamante VIP",
                tipo: "vip",
                estado: "activa",
                jugadoresActivos: 25,
                capacidadJugadores: { tipo: "limitada", limite: 50 },
                cartonesVendidos: 45,
                cantidadCartones: 100,
                valorPremio: 500000,
                fechaCreacion: new Date().toISOString()
            },
            {
                id: 2,
                nombre: "Sala Familiar Express",
                tipo: "familiar",
                estado: "proceso",
                jugadoresActivos: 15,
                capacidadJugadores: { tipo: "ilimitada" },
                cartonesVendidos: 30,
                cantidadCartones: 80,
                valorPremio: 100000,
                fechaCreacion: new Date(Date.now() - 86400000).toISOString()
            },
            {
                id: 3,
                nombre: "Sala Premium Gold",
                tipo: "premium",
                estado: "activa",
                jugadoresActivos: 40,
                capacidadJugadores: { tipo: "limitada", limite: 100 },
                cartonesVendidos: 75,
                cantidadCartones: 150,
                valorPremio: 300000,
                fechaCreacion: new Date(Date.now() - 172800000).toISOString()
            }
        ];

        this.renderizarSalas(salasEjemplo);
    }

    // Filtrar salas por estado
    filtrarSalas(filtro) {
        const salaCards = document.querySelectorAll('#salasList .col-md-4');
        
        salaCards.forEach(card => {
            const estado = card.dataset.estado;
            
            if (filtro === 'todos' || estado === filtro) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Buscar salas por nombre
    buscarSalas(termino) {
        const salaCards = document.querySelectorAll('#salasList .col-md-4');
        const terminoLower = termino.toLowerCase();
        
        salaCards.forEach(card => {
            const nombreSala = card.querySelector('h5').textContent.toLowerCase();
            
            if (nombreSala.includes(terminoLower) || termino === '') {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Mostrar modal de confirmación para eliminar
    mostrarModalEliminar(nombreSala, salaId, salaCard) {
        const modal = new bootstrap.Modal(document.getElementById('confirmDeleteModal'));
        const nombreSpan = document.getElementById('nombreSalaEliminar');
        const btnConfirmar = document.getElementById('btnConfirmarEliminar');
        
        nombreSpan.textContent = nombreSala;
        
        // Configurar evento de confirmación
        btnConfirmar.onclick = () => {
            this.eliminarSala(salaId, salaCard);
            modal.hide();
        };
        
        modal.show();
    }

    // Eliminar sala
    async eliminarSala(salaId, salaCard) {
        try {
            const response = await fetch(`${API_BASE_URL}/salas/${salaId}`, {
                method: 'DELETE'
            });

            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.message || 'Error al eliminar la sala');
            }

            // Remover la tarjeta de la vista
            salaCard.remove();
            
            // Mostrar notificación
            this.mostrarNotificacion('Sala eliminada con éxito', 'success');
            
        } catch (error) {
            console.error('Error al eliminar sala:', error);
            this.mostrarError(error.message || 'Error al eliminar la sala');
        }
    }

    // Iniciar juego en sala
    async iniciarJuego(salaId) {
        try {
            const response = await fetch(`${API_BASE_URL}/salas/${salaId}/iniciar`, {
                method: 'POST'
            });

            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.message || 'Error al iniciar el juego');
            }

            const juegoData = await response.json();
            
            // Mostrar notificación
            this.mostrarNotificacion('Juego iniciado con éxito', 'success');
            
            // Redirigir a la sala de juego o cargar el juego embebido
            if (juegoData.url) {
                window.open(juegoData.url, '_blank');
            } else {
                this.cargarJuegoEmbebido(salaId, juegoData);
            }
            
            // Actualizar el estado de la sala en la vista
            this.actualizarEstadoSala(salaId, 'proceso');
            
        } catch (error) {
            console.error('Error al iniciar juego:', error);
            this.mostrarError(error.message || 'Error al iniciar el juego');
        }
    }

    // Cargar juego embebido
    cargarJuegoEmbebido(salaId, juegoData) {
        const juegoContainer = document.getElementById('juegoContainer');
        
        if (!juegoContainer) {
            console.error('Contenedor de juego no encontrado');
            return;
        }

        // Crear iframe para el juego
        const iframe = document.createElement('iframe');
        iframe.src = `/juego/sala/${salaId}`;
        iframe.width = '100%';
        iframe.height = '600px';
        iframe.style.border = 'none';
        iframe.style.borderRadius = '8px';
        
        // Limpiar contenedor y agregar iframe
        juegoContainer.innerHTML = `
            <div class="modal fade" id="juegoModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-fullscreen">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Sala de Juego - ${juegoData.nombreSala || 'Sin nombre'}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-0">
                            <div id="juegoFrame"></div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.getElementById('juegoFrame').appendChild(iframe);
        
        // Mostrar modal
        const modal = new bootstrap.Modal(document.getElementById('juegoModal'));
        modal.show();
    }

    // Actualizar estado de sala en la vista
    actualizarEstadoSala(salaId, nuevoEstado) {
        const salaCard = document.querySelector(`[data-sala-id="${salaId}"]`);
        if (!salaCard) return;

        const badge = salaCard.querySelector('.badge');
        const colorPorEstado = {
            'activa': 'success',
            'proceso': 'warning',
            'inactiva': 'secondary',
            'finalizada': 'danger'
        };

        badge.className = `badge bg-${colorPorEstado[nuevoEstado] || 'secondary'}`;
        badge.textContent = nuevoEstado.charAt(0).toUpperCase() + nuevoEstado.slice(1);
        
        // Actualizar data attribute
        salaCard.dataset.estado = nuevoEstado;
        
        // Actualizar botones según el estado
        const cardFooter = salaCard.querySelector('.card-footer');
        if (nuevoEstado === 'proceso') {
            const btnIniciar = cardFooter.querySelector('.btn-iniciar-juego');
            if (btnIniciar) {
                btnIniciar.innerHTML = '<i class="fas fa-eye"></i> Ver Juego';
                btnIniciar.onclick = () => this.verJuegoEnProceso(salaId);
            }
        }
    }

    // Ver juego en proceso
    verJuegoEnProceso(salaId) {
        // Abrir la sala de juego en una nueva ventana
        window.open(`/juego/sala/${salaId}`, '_blank');
    }

    // Limpiar formulario del modal
    limpiarFormulario() {
        // Limpiar campos básicos
        this.setInputValue('nombreSala', '');
        this.setInputValue('cantidadCartones', '');
        this.setInputValue('valorPremio', '');
        this.setInputValue('duracionMaxima', '');
        this.setInputValue('limiteJugadores', '');
        this.setInputValue('fechaInicio', '');
        this.setInputValue('horaRecurrencia', '');

        // Limpiar selección de tipo de sala
        document.querySelectorAll('.tipo-sala-option').forEach(option => {
            option.classList.remove('selected');
        });
        this.tipoSalaSeleccionado = '';

        // Limpiar modos de juego
        document.querySelectorAll('.modo-checkbox').forEach(checkbox => {
            checkbox.checked = false;
            const precioInput = checkbox.closest('.modo-check').querySelector('.precio-modo');
            precioInput.disabled = true;
            precioInput.value = '';
        });

        // Limpiar radiobuttons
        document.getElementById('capacidadIlimitada').checked = true;
        document.getElementById('capacidadLimitada').checked = false;
        document.getElementById('salaRecurrente').checked = false;

        // Ocultar secciones colapsables
        document.getElementById('limiteJugadoresContainer')?.classList.remove('show');
        document.getElementById('recurrenciaContainer')?.classList.remove('show');

        // Limpiar dias de recurrencia
        document.querySelectorAll('#recurrenciaContainer input[type="checkbox"]').forEach(cb => {
            cb.checked = false;
        });

        // Limpiar combos (mantener solo uno vacío)
        const combosContainer = document.getElementById('combosContainer');
        combosContainer.innerHTML = `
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
        `;

        // Reconfigurar eventos del combo inicial
        this.configurarEventosCombo(combosContainer.querySelector('.combo-item'));

        // Actualizar resúmenes
        this.actualizarResumenCombos();
        this.actualizarResumenModos();
    }

    // Función auxiliar para establecer valores en inputs
    setInputValue(id, value) {
        const element = document.getElementById(id);
        if (element) {
            element.value = value;
        }
    }

    // Mostrar notificación
    mostrarNotificacion(mensaje, tipo = 'success') {
        const notificacion = document.getElementById('notificacion');
        if (!notificacion) return;

        // Configurar clases según el tipo
        const clases = {
            'success': 'notificacion-success',
            'error': 'notificacion-error',
            'warning': 'notificacion-warning',
            'info': 'notificacion-info'
        };

        notificacion.className = `notificacion ${clases[tipo] || 'notificacion-success'}`;
        notificacion.textContent = mensaje;
        notificacion.style.display = 'block';

        // Auto-ocultar después de 5 segundos
        setTimeout(() => {
            notificacion.style.display = 'none';
        }, 5000);
    }

    // Mostrar error
    mostrarError(mensaje) {
        this.mostrarNotificacion(mensaje, 'error');
    }

    // Mostrar advertencia
    mostrarAdvertencia(mensaje) {
        this.mostrarNotificacion(mensaje, 'warning');
    }

    // Mostrar información
    mostrarInfo(mensaje) {
        this.mostrarNotificacion(mensaje, 'info');
    }

    // Obtener estadísticas de salas
    async obtenerEstadisticas() {
        try {
            const response = await fetch(`${API_BASE_URL}/salas/estadisticas`);
            
            if (!response.ok) {
                throw new Error('Error al obtener estadísticas');
            }

            const estadisticas = await response.json();
            this.actualizarEstadisticas(estadisticas);
            
        } catch (error) {
            console.error('Error al obtener estadísticas:', error);
        }
    }

    // Actualizar estadísticas en la interfaz
    actualizarEstadisticas(estadisticas) {
        // Implementar actualización de widgets de estadísticas si existen
        console.log('Estadísticas recibidas:', estadisticas);
    }

    // Exportar datos de salas
    async exportarSalas(formato = 'json') {
        try {
            const response = await fetch(`${API_BASE_URL}/salas/exportar?formato=${formato}`);
            
            if (!response.ok) {
                throw new Error('Error al exportar datos');
            }

            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `salas_${new Date().toISOString().split('T')[0]}.${formato}`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
            
            this.mostrarNotificacion('Datos exportados con éxito', 'success');
            
        } catch (error) {
            console.error('Error al exportar:', error);
            this.mostrarError('Error al exportar los datos');
        }
    }

    // Función para actualizar una sala existente
    async actualizarSala(salaId, datosActualizados) {
        try {
            const response = await fetch(`${API_BASE_URL}/salas/${salaId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(datosActualizados)
            });

            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.message || 'Error al actualizar la sala');
            }

            const salaActualizada = await response.json();
            this.mostrarNotificacion('Sala actualizada con éxito', 'success');
            
            // Recargar la lista de salas
            await this.cargarSalas();
            
            return salaActualizada;
            
        } catch (error) {
            console.error('Error al actualizar sala:', error);
            this.mostrarError(error.message || 'Error al actualizar la sala');
            throw error;
        }
    }

    // Función para duplicar una sala
    async duplicarSala(salaId) {
        try {
            const response = await fetch(`${API_BASE_URL}/salas/${salaId}/duplicar`, {
                method: 'POST'
            });

            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.message || 'Error al duplicar la sala');
            }

            const salaDuplicada = await response.json();
            this.mostrarNotificacion('Sala duplicada con éxito', 'success');
            
            // Recargar la lista de salas
            await this.cargarSalas();
            
            return salaDuplicada;
            
        } catch (error) {
            console.error('Error al duplicar sala:', error);
            this.mostrarError(error.message || 'Error al duplicar la sala');
            throw error;
        }
    }

    // Función para pausar/reanudar una sala
    async cambiarEstadoSala(salaId, accion) {
        try {
            const response = await fetch(`${API_BASE_URL}/salas/${salaId}/${accion}`, {
                method: 'POST'
            });

            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.message || `Error al ${accion} la sala`);
            }

            const resultado = await response.json();
            this.mostrarNotificacion(`Sala ${accion === 'pausar' ? 'pausada' : 'reanudada'} con éxito`, 'success');
            
            // Actualizar el estado en la interfaz
            this.actualizarEstadoSala(salaId, resultado.nuevoEstado);
            
            return resultado;
            
        } catch (error) {
            console.error(`Error al ${accion} sala:`, error);
            this.mostrarError(error.message || `Error al ${accion} la sala`);
            throw error;
        }
    }

    // Función para obtener detalles completos de una sala
    async obtenerDetallesSala(salaId) {
        try {
            const response = await fetch(`${API_BASE_URL}/salas/${salaId}`);
            
            if (!response.ok) {
                throw new Error('Error al obtener detalles de la sala');
            }

            const detalles = await response.json();
            return detalles;
            
        } catch (error) {
            console.error('Error al obtener detalles:', error);
            this.mostrarError('Error al obtener los detalles de la sala');
            throw error;
        }
    }
}

// Instancia global del manager
let salaManager;

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    salaManager = new SalaManager();
    
    // Configurar eventos globales adicionales
    setupGlobalEvents();
});

// Configurar eventos globales
function setupGlobalEvents() {
    // Manejar cierre de modales
    document.addEventListener('hidden.bs.modal', (e) => {
        if (e.target.id === 'crearSalaModal') {
            // Opcional: limpiar formulario al cerrar modal
            // salaManager.limpiarFormulario();
        }
    });

    // Manejar teclas de escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            // Cerrar notificaciones abiertas
            const notificacion = document.getElementById('notificacion');
            if (notificacion && notificacion.style.display === 'block') {
                notificacion.style.display = 'none';
            }
        }
    });

    // Auto-refresh de salas cada 30 segundos
    setInterval(() => {
        if (salaManager && typeof salaManager.cargarSalas === 'function') {
            salaManager.cargarSalas();
        }
    }, 30000);
}

// Función auxiliar para formatear fechas
function formatearFecha(fecha) {
    const opciones = {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return new Date(fecha).toLocaleDateString('es-ES', opciones);
}

// Función auxiliar para formatear números de moneda
function formatearMoneda(cantidad) {
    return new Intl.NumberFormat('es-ES', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 0
    }).format(cantidad);
}

// Función para validar formularios
function validarFormulario(formulario) {
    const inputs = formulario.querySelectorAll('input[required], select[required], textarea[required]');
    let esValido = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('is-invalid');
            esValido = false;
        } else {
            input.classList.remove('is-invalid');
        }
    });
    
    return esValido;
}

// Exportar funciones para uso global si es necesario
window.salaManager = null; // Se asignará cuando se inicialice
window.formatearFecha = formatearFecha;
window.formatearMoneda = formatearMoneda;
window.validarFormulario = validarFormulario;