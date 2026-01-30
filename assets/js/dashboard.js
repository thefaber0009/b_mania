// ----- CÓDIGO PARA EL PANEL DE ADMINISTRACIÓN DE SALAS -----
// ----- CÓDIGO PARA EL PANEL DE ADMINISTRACIÓN DE SALAS -----
document.addEventListener('DOMContentLoaded', function() {
    // Referencia a elementos de la interfaz
    const panelSalas = document.getElementById('panelSalas');
    const panelJuego = document.getElementById('panelJuego');
    const botonesEntrarSala = document.querySelectorAll('.entrar-sala');
    const botonesVolverSalas = document.querySelectorAll('.volver-salas');
    const dropdownItems = document.querySelectorAll('.dropdown-item');
    const crearSalaOverlay = document.getElementById('crearSalaOverlay');
    const cerrarOverlay = document.getElementById('cerrarOverlay');
    const formCrearSala = document.getElementById('formCrearSala');
    const filtrosEstado = document.querySelectorAll('.filtro-btn');
    const inputBusqueda = document.querySelector('.search-input');
    const menuSalas = document.getElementById('menuSalas');
    
    // Referencias para el panel de juego
    const modoJuego = document.getElementById('modoJuego');
    const imgModo = document.getElementById('imgModo');
    const modoHidden = document.getElementById('modoHidden');
    const modoActualDisplay = document.getElementById('modoActualDisplay');
    const autoBtn = document.getElementById('autoBtn');
    const continuarSorteoBtn = document.getElementById('continuarSorteoBtn');
    const timerDisplay = document.getElementById('timerDisplay');
    const contadorNumeros = document.getElementById('contadorNumeros');
    const numerosSorteados = document.getElementById('numerosSorteados');
    const listaTodosNumeros = document.getElementById('listaTodosNumeros');
    const estadoJuego = document.getElementById('estadoJuego');
    
    // Variables para el juego
    let numerosSorteadosArray = [];
    let timer = null;
    let tiempoRestante = 0;
    let sorteoAutomatico = false;
    let salaActiva = null;

    // Eventos para los botones de entrar a sala
    botonesEntrarSala.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const salaId = this.getAttribute('data-sala-id');
            cargarSala(salaId);
        });
    });

    // Eventos para los botones de volver a salas
    botonesVolverSalas.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            mostrarPanelSalas();
        });
    });

    // Eventos para los items del dropdown de crear sala
    dropdownItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const tipoSala = this.getAttribute('data-tipo');
            mostrarFormularioCrearSala(tipoSala);
        });
    });

    // Clic en menú de salas
    if (menuSalas) {
        menuSalas.addEventListener('click', function(e) {
            e.preventDefault();
            mostrarPanelSalas();
        });
    }

    // Cerrar overlay
    cerrarOverlay.addEventListener('click', function() {
        crearSalaOverlay.classList.remove('active');
    });

    // Click fuera del overlay para cerrar
    crearSalaOverlay.addEventListener('click', function(e) {
        if (e.target === crearSaalaOverlay) {
            crearSalaOverlay.classList.remove('active');
        }
    });

    // Envío del formulario de crear sala
    formCrearSala.addEventListener('submit', function(e) {
        e.preventDefault();
        crearNuevaSala();
    });

    // Filtros de estado
    filtrosEstado.forEach(btn => {
        btn.addEventListener('click', function() {
            // Quitar clase active de todos los botones
            filtrosEstado.forEach(b => b.classList.remove('active'));
            // Añadir clase active al botón clickeado
            this.classList.add('active');
            
            const filtro = this.getAttribute('data-filter');
            filtrarSalas(filtro);
        });
    });

    // Búsqueda de salas
    inputBusqueda.addEventListener('input', function() {
        const textoBusqueda = this.value.toLowerCase();
        buscarSalas(textoBusqueda);
    });

    // Click en números sorteados para mostrar modal
    numerosSorteados.addEventListener('click', function() {
        // Mostrar modal de todos los números
        const todosNumerosModal = new bootstrap.Modal(document.getElementById('todosNumerosModal'));
        actualizarListaTodosNumeros();
        todosNumerosModal.show();
    });

    // Eventos para el panel de juego
    if (modoJuego) {
        modoJuego.addEventListener('change', function() {
            cambiarModoJuego(this.value);
        });
    }

    if (autoBtn) {
        autoBtn.addEventListener('click', function() {
            if (!sorteoAutomatico) {
                iniciarSorteoAutomatico();
            } else {
                detenerSorteoAutomatico();
            }
        });
    }

    if (continuarSorteoBtn) {
        continuarSorteoBtn.addEventListener('click', function() {
            continuarSorteo();
        });
    }

    // Funciones
    function mostrarPanelSalas() {
        panelJuego.style.display = 'none';
        panelSalas.style.display = 'block';
    }

    function cargarSala(salaId) {
        // Ocultar panel de salas y mostrar panel de juego
        panelSalas.style.display = 'none';
        panelJuego.style.display = 'block';
        
        // Guardar referencia de la sala activa
        salaActiva = salaId;
        
        // Cargar datos de la sala (esto sería con AJAX en un entorno real)
        cargarDatosSala(salaId);
        
        // Mostrar estado del juego
        estadoJuego.style.display = 'block';
        
        // Simular carga de cartones
        cargarCartones();
    }

    function cargarDatosSala(salaId) {
        // En un entorno real, aquí se haría una petición AJAX para obtener los datos
        // Como es un ejemplo, simulamos los datos
        
        // Reiniciar números sorteados
        numerosSorteadosArray = [];
        actualizarNumerosSorteados();
        
        // Establecer modo por defecto según la sala
        let modoDefecto = 'marco';
        if (salaId === '2') {
            modoDefecto = 'linea1';
        } else if (salaId === '3') {
            modoDefecto = 'lleno';
        }
        
        // Establecer modo de juego
        cambiarModoJuego(modoDefecto);
        if (modoJuego) {
            modoJuego.value = modoDefecto;
        }
    }

    function mostrarFormularioCrearSala(tipoSala) {
        // Establecer el tipo de sala en el selector
        document.getElementById('tipoSala').value = tipoSala;
        
        // Mostrar overlay
        crearSalaOverlay.classList.add('active');
    }

    function crearNuevaSala() {
        // Obtener datos del formulario
        const nombreSala = document.getElementById('nombreSala').value;
        const tipoSala = document.getElementById('tipoSala').value;
        const precioCarton = document.getElementById('precioCarton').value;
        const premioPrincipal = document.getElementById('premioPrincipal').value;
        const modoPredeterminado = document.getElementById('modoPredeterminado').value;
        
        // En un entorno real, enviarías estos datos al servidor
        // Como es un ejemplo, simularemos la creación añadiendo un elemento al DOM
        
        // Crear una nueva sala en la lista
        const nuevaSala = document.createElement('div');
        nuevaSala.className = 'sala-item';
        nuevaSala.setAttribute('data-estado', 'activa');
        
        const fechaActual = new Date().toLocaleDateString();
        const salaId = Math.floor(Math.random() * 1000); // ID aleatorio para el ejemplo
        
        // Obtener nombre de tipo para mostrar
        let tipoNombre = 'Normal';
        if (tipoSala === 'premium') tipoNombre = 'Premium';
        else if (tipoSala === 'express') tipoNombre = 'Express';
        
        nuevaSala.innerHTML = `
            <div class="sala-info">
                <div class="sala-title">${nombreSala}</div>
                <div class="sala-meta">
                    <div class="status-badge status-active">
                        <i class="fas fa-circle fa-sm me-1"></i> Activa
                    </div>
                    <div><i class="fas fa-calendar-alt"></i> ${fechaActual}</div>
                    <div><i class="fas fa-users"></i> 0 jugadores</div>
                    <div><i class="fas fa-money-bill-wave"></i> $${premioPrincipal}</div>
                </div>
            </div>
            <div class="sala-actions">
                <button class="btn btn-sm btn-primary entrar-sala" data-sala-id="${salaId}">
                    <i class="fas fa-play me-1"></i> Entrar
                </button>
                <button class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-cog"></i>
                </button>
            </div>
        `;
        
        // Añadir evento al botón de entrar
        const btnEntrar = nuevaSala.querySelector('.entrar-sala');
        btnEntrar.addEventListener('click', function(e) {
            e.preventDefault();
            cargarSala(salaId);
        });
        
        // Añadir la sala a la lista
        document.querySelector('.salas-list').prepend(nuevaSala);
        
        // Cerrar overlay
        crearSalaOverlay.classList.remove('active');
        
        // Resetear formulario
        formCrearSala.reset();
        
        // Mostrar mensaje de éxito (podrías usar un toast de Bootstrap)
        alert('Sala creada con éxito!');
    }

    function filtrarSalas(filtro) {
        const salas = document.querySelectorAll('.sala-item');
        
        salas.forEach(sala => {
            const estado = sala.getAttribute('data-estado');
            
            if (filtro === 'todos' || estado === filtro) {
                sala.style.display = 'flex';
            } else {
                sala.style.display = 'none';
            }
        });
    }

    function buscarSalas(texto) {
        const salas = document.querySelectorAll('.sala-item');
        
        salas.forEach(sala => {
            const titulo = sala.querySelector('.sala-title').textContent.toLowerCase();
            
            if (titulo.includes(texto)) {
                sala.style.display = 'flex';
            } else {
                sala.style.display = 'none';
            }
        });
    }

    // ----- FUNCIONES PARA EL PANEL DE JUEGO -----
    
    function cambiarModoJuego(modo) {
        // Actualizar imagen y valor del modo
        imgModo.src = `../assets/img/${modo}.png`;
        if (modoHidden) modoHidden.value = modo;
        if (modoActualDisplay) modoActualDisplay.textContent = getNombreModo(modo);
    }
    
    function getNombreModo(modo) {
        const modos = {
            'marco': 'Marco Grande',
            'h': 'Letra H',
            'l': 'Letra L',
            't': 'Letra T',
            'x': 'Letra X',
            'esquinas': '4 Esquinas',
            'lleno': 'Casa Llena',
            'linea1': '1 Línea',
            'linea2': '2 Líneas',
            'numero7': 'Número 7',
            'flecha': 'Flecha'
        };
        
        return modos[modo] || modo;
    }
    
    function iniciarSorteoAutomatico() {
        sorteoAutomatico = true;
        autoBtn.textContent = 'Detener sorteo automático';
        autoBtn.classList.remove('btn-primary');
        autoBtn.classList.add('btn-danger');
        
        tiempoRestante = 5; // 5 segundos entre cada número
        actualizarTimer();
        
        timer = setInterval(function() {
            tiempoRestante--;
            actualizarTimer();
            
            if (tiempoRestante <= 0) {
                sacarNuevoNumero();
                tiempoRestante = 5; // Reiniciar tiempo
            }
        }, 1000);
    }
    
    function detenerSorteoAutomatico() {
        sorteoAutomatico = false;
        clearInterval(timer);
        
        autoBtn.textContent = 'Iniciar sorteo automático';
        autoBtn.classList.remove('btn-danger');
        autoBtn.classList.add('btn-primary');
        
        timerDisplay.textContent = '';
        
        // Mostrar botón de continuar
        continuarSorteoBtn.style.display = 'inline-block';
    }
    
    function continuarSorteo() {
        continuarSorteoBtn.style.display = 'none';
        iniciarSorteoAutomatico();
    }
    
    function actualizarTimer() {
        timerDisplay.textContent = `Próximo número en: ${tiempoRestante}s`;
    }
    
    function sacarNuevoNumero() {
        // Generar un número aleatorio entre 1 y 75 que no haya salido antes
        let nuevoNumero;
        do {
            nuevoNumero = Math.floor(Math.random() * 75) + 1;
        } while (numerosSorteadosArray.includes(nuevoNumero));
        
        // Añadir el número a la lista
        numerosSorteadosArray.push(nuevoNumero);
        
        // Actualizar la interfaz
        actualizarNumerosSorteados();
        
        // Verificar cartones
        verificarCartones(nuevoNumero);
        
        // Si ya salieron todos los números, detener el sorteo
        if (numerosSorteadosArray.length >= 75) {
            detenerSorteoAutomatico();
            continuarSorteoBtn.style.display = 'none';
            alert('¡Se han sorteado todos los números!');
        }
    }
    
    function actualizarNumerosSorteados() {
        // Actualizar contador
        contadorNumeros.textContent = numerosSorteadosArray.length;
        
        // Mostrar los últimos 10 números
        const ultimosNumeros = numerosSorteadosArray.slice(-10).reverse();
        
        // Crear HTML para los números
        let html = ultimosNumeros.map(num => {
            const letra = obtenerLetraNumero(num);
            return `<span class="badge bg-secondary me-1 mb-1">${letra}${num}</span>`;
        }).join('');
        
        // Si no hay números, mostrar mensaje
        if (ultimosNumeros.length === 0) {
            html = '<span class="text-muted">Aún no se han sorteado números</span>';
        }
        
        // Actualizar el contenedor
        numerosSorteados.innerHTML = html;
    }
    
    function actualizarListaTodosNumeros() {
        // Crear HTML para todos los números sorteados
        let html = '';
        
        // Ordenar números por letra y valor
        const numerosOrdenados = [...numerosSorteadosArray].sort((a, b) => {
            const letraA = obtenerLetraNumero(a);
            const letraB = obtenerLetraNumero(b);
            
            if (letraA === letraB) {
                return a - b;
            } else {
                return letraA.localeCompare(letraB);
            }
        });
        
        numerosOrdenados.forEach(num => {
            const letra = obtenerLetraNumero(num);
            html += `<span class="badge bg-secondary me-1 mb-1">${letra}${num}</span>`;
        });
        
        // Si no hay números, mostrar mensaje
        if (numerosOrdenados.length === 0) {
            html = '<span class="text-muted">Aún no se han sorteado números</span>';
        }
        
        // Actualizar el contenedor
        listaTodosNumeros.innerHTML = html;
    }
    
    function obtenerLetraNumero(numero) {
        if (numero <= 15) return 'B';
        if (numero <= 30) return 'I';
        if (numero <= 45) return 'N';
        if (numero <= 60) return 'G';
        return 'O';
    }
    
    function cargarCartones() {
        const contenedorCartones = document.getElementById('contenedorCartones');
        if (!contenedorCartones) return;
        
        // Limpiar contenedor
        contenedorCartones.innerHTML = '';
        
        // Generar algunos cartones de ejemplo (en un entorno real, estos vendrían del servidor)
        const numeroCartones = 10; // Número de cartones a mostrar
        
        for (let i = 1; i <= numeroCartones; i++) {
            // Crear un div para el cartón
            const cartonDiv = document.createElement('div');
            cartonDiv.className = 'col-md-6 col-lg-4 mb-3';
            
            // Crear el cartón con números aleatorios
            const carton = generarCartonAleatorio(i);
            
            // Crear HTML para el cartón
            cartonDiv.innerHTML = `
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Cartón #${i}</span>
                        <button class="btn btn-sm btn-primary verificar-carton" data-carton="${i}">
                            Verificar
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="bingo-card" id="carton-${i}">
                            <div class="bingo-header">
                                <div class="bingo-letter">B</div>
                                <div class="bingo-letter">I</div>
                                <div class="bingo-letter">N</div>
                                <div class="bingo-letter">G</div>
                                <div class="bingo-letter">O</div>
                            </div>
                            <div class="bingo-body">
                                ${generarHTMLCarton(carton)}
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Añadir el cartón al contenedor
            contenedorCartones.appendChild(cartonDiv);
            
            // Añadir evento al botón de verificar
            const btnVerificar = cartonDiv.querySelector('.verificar-carton');
            btnVerificar.addEventListener('click', function() {
                const numCarton = this.getAttribute('data-carton');
                verificarCartonManual(numCarton);
            });
        }
    }
    
    function generarCartonAleatorio(id) {
        // Generar un cartón con números aleatorios
        const carton = {
            B: generarNumerosColumna(1, 15, 5),
            I: generarNumerosColumna(16, 30, 5),
            N: generarNumerosColumna(31, 45, 5),
            G: generarNumerosColumna(46, 60, 5),
            O: generarNumerosColumna(61, 75, 5)
        };
        
        // Espacio libre en el centro
        carton.N[2] = 0; // 0 representa el espacio libre
        
        // Almacenar el cartón en el DOM para futuras referencias
        window['carton_' + id] = carton;
        
        return carton;
    }
    
    function generarNumerosColumna(min, max, cantidad) {
        const numeros = [];
        while (numeros.length < cantidad) {
            const num = Math.floor(Math.random() * (max - min + 1)) + min;
            if (!numeros.includes(num)) {
                numeros.push(num);
            }
        }
        return numeros;
    }
    
    function generarHTMLCarton(carton) {
        let html = '';
        
        // Generar celdas para cada fila
        for (let fila = 0; fila < 5; fila++) {
            // B columna
            html += `<div class="bingo-cell" data-letra="B" data-numero="${carton.B[fila]}">${carton.B[fila]}</div>`;
            
            // I columna
            html += `<div class="bingo-cell" data-letra="I" data-numero="${carton.I[fila]}">${carton.I[fila]}</div>`;
            
            // N columna (con espacio libre en el centro)
            if (fila === 2) {
                html += `<div class="bingo-cell free-space" data-letra="N" data-numero="0">FREE</div>`;
            } else {
                html += `<div class="bingo-cell" data-letra="N" data-numero="${carton.N[fila]}">${carton.N[fila]}</div>`;
            }
            
            // G columna
            html += `<div class="bingo-cell" data-letra="G" data-numero="${carton.G[fila]}">${carton.G[fila]}</div>`;
            
            // O columna
            html += `<div class="bingo-cell" data-letra="O" data-numero="${carton.O[fila]}">${carton.O[fila]}</div>`;
        }
        
        return html;
    }
    
    function verificarCartones(numero) {
        // Marcar el número en todos los cartones
        document.querySelectorAll(`.bingo-cell[data-numero="${numero}"]`).forEach(celda => {
            celda.classList.add('verificado');
        });
        
        // En un entorno real, aquí se verificaría si algún cartón ha completado el patrón
        // y se mostraría un mensaje de ganador
    }
    
    function verificarCartonManual(numCarton) {
        // Obtener cartón
        const carton = window['carton_' + numCarton];
        if (!carton) return;
        
        // Obtener modo actual
        const modo = modoHidden ? modoHidden.value : 'marco';
        
        // Clonar cartón para mostrarlo en modal
        const cartonVerificacion = document.getElementById('cartonVerificacion');
        cartonVerificacion.innerHTML = `
            <div class="bingo-card" id="carton-verificacion">
                <div class="bingo-header">
                    <div class="bingo-letter">B</div>
                    <div class="bingo-letter">I</div>
                    <div class="bingo-letter">N</div>
                    <div class="bingo-letter">G</div>
                    <div class="bingo-letter">O</div>
                </div>
                <div class="bingo-body">
                    ${generarHTMLCartonVerificacion(carton)}
                </div>
            </div>
        `;
        
        // Establecer número de cartón en el modal
        document.getElementById('numCartonVerificar').textContent = numCarton;
        
        // Establecer botón confirmar
        document.querySelector('.seleccionar-verificado').setAttribute('data-carton', numCarton);
        
        // Verificar si es ganador
        const esGanador = verificarPatron(carton, modo);
        
        // Mostrar resultado
        const resultadoEl = document.getElementById('verificacionResultado');
        if (esGanador) {
            resultadoEl.innerHTML = `
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i>
                    ¡Este cartón cumple con el patrón "${getNombreModo(modo)}"!
                </div>
            `;
            document.querySelector('.seleccionar-verificado').style.display = 'inline-block';
        } else {
            resultadoEl.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-times-circle me-2"></i>
                    Este cartón NO cumple con el patrón "${getNombreModo(modo)}".
                </div>
            `;
            document.querySelector('.seleccionar-verificado').style.display = 'none';
        }
        
        // Mostrar modal
        const modal = new bootstrap.Modal(document.getElementById('verificacionModal'));
        modal.show();
    }
    
    function generarHTMLCartonVerificacion(carton) {
        let html = '';
        
        // Generar celdas para cada fila, marcando los números sorteados
        for (let fila = 0; fila < 5; fila++) {
            // B columna
            html += generarCeldaVerificacion('B', carton.B[fila]);
            
            // I columna
            html += generarCeldaVerificacion('I', carton.I[fila]);
            
            // N columna (con espacio libre en el centro)
            if (fila === 2) {
                html += `<div class="bingo-cell free-space verificado" data-letra="N" data-numero="0">FREE</div>`;
            } else {
                html += generarCeldaVerificacion('N', carton.N[fila]);
            }
            
            // G columna
            html += generarCeldaVerificacion('G', carton.G[fila]);
            
            // O columna
            html += generarCeldaVerificacion('O', carton.O[fila]);
        }
        
        return html;
    }
    
    function generarCeldaVerificacion(letra, numero) {
        const marcado = numerosSorteadosArray.includes(numero) ? ' verificado' : '';
        return `<div class="bingo-cell${marcado}" data-letra="${letra}" data-numero="${numero}">${numero}</div>`;
    }
    
    function verificarPatron(carton, modo) {
        // En un entorno real, aquí iría la lógica para verificar si el cartón
        // cumple con el patrón seleccionado según los números sorteados
        
        // Para este ejemplo, simplemente devolvemos true para simular
        // que el cartón es ganador
        return true;
    }
    
    // Inicialmente mostrar panel de salas
    mostrarPanelSalas();

});