
        let tipoSalaSeleccionado = '';
        
        // Función para cerrar el modal
        function cerrarModal() {
            // Enviar mensaje al padre para cerrar el iframe
            window.parent.postMessage({ action: 'cerrarModal' }, '*');
        }

        // Selección de tipo de sala
        document.querySelectorAll('.tipo-sala-option').forEach(option => {
            option.addEventListener('click', function() {
                // Remover selección anterior
                document.querySelectorAll('.tipo-sala-option').forEach(opt => opt.classList.remove('selected'));
                // Agregar selección actual
                this.classList.add('selected');
                tipoSalaSeleccionado = this.dataset.tipo;
            });
        });

        // Habilitar/deshabilitar campos de precio según checkbox
        document.querySelectorAll('.modo-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const precioInput = this.closest('.modo-check').querySelector('.precio-modo');
                precioInput.disabled = !this.checked;
                if (!this.checked) {
                    precioInput.value = '';
                }
                actualizarResumen();
            });
        });

        // Mostrar/ocultar límite de jugadores
        document.querySelectorAll('input[name="capacidadJugadores"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const limiteContainer = document.getElementById('limiteJugadoresContainer');
                if (this.value === 'limitada') {
                    limiteContainer.classList.add('show');
                } else {
                    limiteContainer.classList.remove('show');
                }
            });
        });

        // Mostrar/ocultar opciones de recurrencia
        document.getElementById('salaRecurrente').addEventListener('change', function() {
            const recurrenciaContainer = document.getElementById('recurrenciaContainer');
            if (this.checked) {
                recurrenciaContainer.classList.add('show');
            } else {
                recurrenciaContainer.classList.remove('show');
            }
        });

        // Agregar combo
        document.getElementById('btnAgregarCombo').addEventListener('click', function() {
            const combosContainer = document.getElementById('combosContainer');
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
            actualizarResumen();
        });

        // Eliminar combo
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('eliminar-combo') || e.target.parentElement.classList.contains('eliminar-combo')) {
                const comboItem = e.target.closest('.combo-item');
                comboItem.remove();
                actualizarResumen();
            }
        });

        // Actualizar resumen
        function actualizarResumen() {
            // Resumen de modos de juego
            const modosSeleccionados = [];
            document.querySelectorAll('.modo-checkbox:checked').forEach(checkbox => {
                const precioInput = checkbox.closest('.modo-check').querySelector('.precio-modo');
                const precio = precioInput.value || '0';
                modosSeleccionados.push({
                    nombre: checkbox.value,
                    precio: precio
                });
            });

            const resumenModosContainer = document.getElementById('resumenModosPreciosContainer');
            if (modosSeleccionados.length > 0) {
                resumenModosContainer.innerHTML = modosSeleccionados.map(modo => 
                    `<div class="d-flex justify-content-between">
                        <span>${modo.nombre}</span>
                        <span>$${modo.precio}</span>
                    </div>`
                ).join('');
            } else {
                resumenModosContainer.innerHTML = '<div class="text-center text-muted"><p>Selecciona modos y establece precios para ver el resumen</p></div>';
            }

            // Resumen de combos
            const combos = [];
            document.querySelectorAll('.combo-item').forEach(combo => {
                const nombre = combo.querySelector('.combo-nombre').value;
                const cantidad = combo.querySelector('.combo-cantidad').value;
                const precio = combo.querySelector('.combo-precio').value;
                if (nombre && cantidad && precio) {
                    combos.push({ nombre, cantidad, precio });
                }
            });

            const resumenCombosContainer = document.getElementById('resumenCombosContainer');
            if (combos.length > 0) {
                resumenCombosContainer.innerHTML = combos.map(combo => 
                    `<div class="d-flex justify-content-between">
                        <span>${combo.nombre} (${combo.cantidad})</span>
                        <span>$${combo.precio}</span>
                    </div>`
                ).join('');
            } else {
                resumenCombosContainer.innerHTML = '<div class="text-center text-muted"><p>Configura combos para ver el resumen</p></div>';
            }
        }

        // Crear sala
        document.getElementById('btnCrearSala').addEventListener('click', function() {
            // Recopilar datos del formulario
            const datosFormulario = {
                nombre: document.getElementById('nombreSala').value,
                tipo: tipoSalaSeleccionado,
                cantidadCartones: document.getElementById('cantidadCartones').value,
                duracionMaxima: document.getElementById('duracionMaxima').value,
                capacidadJugadores: document.querySelector('input[name="capacidadJugadores"]:checked').value,
                limiteJugadores: document.getElementById('limiteJugadores').value,
                fechaInicio: document.getElementById('fechaInicio').value,
                salaRecurrente: document.getElementById('salaRecurrente').checked,
                valorPremio: document.getElementById('valorPremio').value,
                modos: [],
                combos: [],
                recurrencia: {}
            };

            // Recopilar modos seleccionados
            document.querySelectorAll('.modo-checkbox:checked').forEach(checkbox => {
                const precioInput = checkbox.closest('.modo-check').querySelector('.precio-modo');
                datosFormulario.modos.push({
                    nombre: checkbox.value,
                    precio: precioInput.value || '0'
                });
            });

            // Recopilar combos
            document.querySelectorAll('.combo-item').forEach(combo => {
                const nombre = combo.querySelector('.combo-nombre').value;
                const cantidad = combo.querySelector('.combo-cantidad').value;
                const precio = combo.querySelector('.combo-precio').value;
                if (nombre && cantidad && precio) {
                    datosFormulario.combos.push({ nombre, cantidad, precio });
                }
            });

            // Recopilar recurrencia si está habilitada
            if (document.getElementById('salaRecurrente').checked) {
                const diasSeleccionados = [];
                document.querySelectorAll('input[type="checkbox"][value]').forEach(checkbox => {
                    if (checkbox.checked && ['lun', 'mar', 'mie', 'jue', 'vie', 'sab', 'dom'].includes(checkbox.value)) {
                        diasSeleccionados.push(checkbox.value);
                    }
                });
                datosFormulario.recurrencia = {
                    dias: diasSeleccionados,
                    hora: document.getElementById('horaRecurrencia').value
                };
            }

            // Validar datos básicos
            if (!datosFormulario.nombre) {
                alert('Por favor, ingresa el nombre de la sala');
                return;
            }

            if (!tipoSalaSeleccionado) {
                alert('Por favor, selecciona un tipo de sala');
                return;
            }

            if (!datosFormulario.cantidadCartones || datosFormulario.cantidadCartones <= 0) {
                alert('Por favor, ingresa una cantidad válida de cartones');
                return;
            }

            if (datosFormulario.modos.length === 0) {
                alert('Por favor, selecciona al menos un modo de juego');
                return;
            }

            // Enviar datos al padre
            window.parent.postMessage({ 
                action: 'crearSala', 
                datos: datosFormulario 
            }, '*');
        });

        // Agregar eventos para actualizar resumen en tiempo real
        document.addEventListener('input', function(e) {
            if (e.target.classList.contains('precio-modo') || 
                e.target.classList.contains('combo-nombre') || 
                e.target.classList.contains('combo-cantidad') || 
                e.target.classList.contains('combo-precio')) {
                actualizarResumen();
            }
        });

        // Inicializar resumen
        actualizarResumen();
    