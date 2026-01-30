
let intervalo = null;
let tiempoRestante = 5;
const autoBtn = document.getElementById("autoBtn");
const continuarSorteoBtn = document.getElementById("continuarSorteoBtn");
const timerDisplay = document.getElementById("timerDisplay");
const numerosSorteadosDiv = document.getElementById("numerosSorteados");
const modoJuego = document.getElementById("modoJuego");
const imgModo = document.getElementById("imgModo");
const modoHidden = document.getElementById("modoHidden");
const estadoJuego = document.getElementById("estadoJuego");
let juegoPausado = false;

// Verificar si el sorteo automático estaba activo antes del reload
if (sessionStorage.getItem("sorteoAutomatico") === "true" && 
    !sessionStorage.getItem("juegoPausado")) {
    iniciarSorteo(); // Reanudar automáticamente
    estadoJuego.style.display = "block";
}

// Actualizar el modo cuando cambia el selector
modoJuego.addEventListener("change", () => {
    imgModo.src = `../assets/img/${modoJuego.value}.png`;
    modoHidden.value = modoJuego.value;
    
    // Guardar el modo seleccionado en sesión mediante Ajax
    fetch("guardar_modo.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
        },
        body: `modo=${modoJuego.value}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            // Recargar la página para aplicar el nuevo modo
            location.reload();
        }
    });
});

// Click en todos los números sorteados
numerosSorteadosDiv.addEventListener("click", () => {
    const modal = new bootstrap.Modal(document.getElementById('todosNumerosModal'));
    modal.show();
});

autoBtn.addEventListener("click", () => {
    if (intervalo) {
        detenerSorteo();
    } else {
        iniciarSorteo();
    }
});

continuarSorteoBtn.addEventListener("click", () => {
    // Eliminar el estado de juego pausado
    sessionStorage.removeItem("juegoPausado");
    sessionStorage.removeItem("cartonGanador");
    juegoPausado = false;
    
    // Ocultar botón de continuar y mostrar el estado del juego
    continuarSorteoBtn.style.display = "none";
    estadoJuego.style.display = "block";
    
    // Continuar con el sorteo automático si estaba activo
    iniciarSorteo();
    
    // Enviar petición al servidor para continuar
    fetch("continuar_juego.php", {
        method: "POST"
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            location.reload();
        }
    });
});

function iniciarSorteo() {
    autoBtn.textContent = "Detener sorteo automático";
    tiempoRestante = 5;
    sessionStorage.setItem("sorteoAutomatico", "true");
    estadoJuego.style.display = "block";

    timerDisplay.textContent = `Próximo número en: ${tiempoRestante}s`;

    intervalo = setInterval(() => {
        tiempoRestante--;
        timerDisplay.textContent = `Próximo número en: ${tiempoRestante}s`;

        if (tiempoRestante <= 0) {
            sacarNumero();
            tiempoRestante = 5;
        }
    }, 1000);
}

function detenerSorteo() {
    clearInterval(intervalo);
    intervalo = null;
    autoBtn.textContent = "Iniciar sorteo automático";
    timerDisplay.textContent = "";
    sessionStorage.removeItem("sorteoAutomatico");
}

function pausarJuego(cartonId) {
    detenerSorteo();
    juegoPausado = true;
    sessionStorage.setItem("juegoPausado", "true");
    sessionStorage.setItem("cartonGanador", cartonId);
    continuarSorteoBtn.style.display = "inline-block";
    estadoJuego.style.display = "none";
}

function sacarNumero() {
    const modo = modoJuego.value;

    fetch("marcar_numero.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "XMLHttpRequest"
        },
        body: `modo=${modo}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            // Recargar para reflejar los cambios
            location.reload();
        } else if (data.status === "fin") {
            detenerSorteo();
            alert(data.mensaje);
        }
    })
    .catch(err => {
        console.error("Error:", err);
        detenerSorteo();
        alert("Error al obtener nuevo número.");
    });
}


// Modificación 1: Cambiar la función verificarGanador para detectar múltiples ganadores

// Reemplazar la función verificarGanador en el script de JavaScript
function verificarGanador() {
    const modo = modoJuego.value;
    const patron = getPatronPorModoJS(modo);
    let cartonesGanadores = [];
    
    for (let i = 1; i <= 100; i++) {
        const carton = document.querySelector(`#cartonLabel${i} .bingo-grid`);
        if (!carton) continue;
        
        const celdas = Array.from(carton.querySelectorAll(".bingo-cell"));
        let todasMarcadas = true;
        
        // Verificar si todas las celdas que forman parte del patrón están marcadas
        patron.forEach(indice => {
            if (indice === 12) return; // Saltamos la celda central
            const celda = celdas[indice];
            if (celda && !celda.classList.contains('marcado')) {
                todasMarcadas = false;
            }
        });
        
        if (todasMarcadas && patron.length > 0) {
            cartonesGanadores.push(i);
        }
    }
    
    // Si hay ganadores, pausar el juego y mostrar alerta
    if (cartonesGanadores.length > 0) {
        pausarJuego(cartonesGanadores);
        
        const listaGanadores = cartonesGanadores.join(', ');
        const mensajeGanadores = cartonesGanadores.length === 1 ? 
            `🎉 ¡Cartón ganador encontrado: #${listaGanadores} con el patrón ${modo.toUpperCase()}! ¿Confirmar como ganador?` :
            `🎉 ¡Múltiples cartones ganadores encontrados: #${listaGanadores} con el patrón ${modo.toUpperCase()}! ¿Confirmar estos ganadores?`;
            
        if (confirm(mensajeGanadores)) {
            confirmarGanadores(cartonesGanadores, modo);
        } else {
            continuarSorteoBtn.click(); // Continuar automáticamente si no se confirma
        }
    }
}

// Modificación 2: Actualizar la función pausarJuego para manejar múltiples ganadores
function pausarJuego(cartonesIds) {
    detenerSorteo();
    juegoPausado = true;
    sessionStorage.setItem("juegoPausado", "true");
    sessionStorage.setItem("cartonesGanadores", JSON.stringify(Array.isArray(cartonesIds) ? cartonesIds : [cartonesIds]));
    continuarSorteoBtn.style.display = "inline-block";
    estadoJuego.style.display = "none";
}

// Modificación 3: Nueva función para confirmar múltiples ganadores
function confirmarGanadores(cartonesIds, modo) {
    // Convertir a array si no lo es
    cartonesIds = Array.isArray(cartonesIds) ? cartonesIds : [cartonesIds];
    
    // Reportar los ganadores al servidor
    fetch("registrar_ganador.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify({
            cartones: cartonesIds,
            modo: modo
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            const mensaje = cartonesIds.length === 1 ?
                `Ganador confirmado: Cartón No. ${cartonesIds[0]}` :
                `Ganadores confirmados: Cartones No. ${cartonesIds.join(', ')}`;
                
            alert(mensaje);
            location.reload();
        }
    });
}

// Modificación 4: Actualizar el código para mostrar múltiples ganadores en el DOM
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(verificarGanador, 1000);
    
    // Si hay un juego pausado, mostrar el botón continuar
    if (sessionStorage.getItem("juegoPausado")) {
        continuarSorteoBtn.style.display = "inline-block";
        estadoJuego.style.display = "none";
        
        // Obtener y resaltar visualmente todos los cartones ganadores
        const cartonesGanadores = JSON.parse(sessionStorage.getItem("cartonesGanadores") || "[]");
        cartonesGanadores.forEach(cartonId => {
            const cartonLabel = document.getElementById(`cartonLabel${cartonId}`);
            if (cartonLabel) {
                cartonLabel.classList.add('carton-ganador');
                
                // Actualizar el botón para mostrar que es un ganador
                const btn = cartonLabel.querySelector('.seleccionar-ganador');
                if (btn) {
                    btn.textContent = '✓ Ganador';
                }
            }
        });
    }
    
    // Configurar verificación de cartones
    document.querySelectorAll(".verificar-carton").forEach(btn => {
        btn.addEventListener("click", (e) => {
            e.stopPropagation(); // Evitar que el evento llegue al label
            const cartonId = btn.dataset.carton;
            mostrarVerificacion(cartonId);
        });
    });
});

// Modificación 5: Actualizar la función seleccionarGanador para manejar múltiples ganadores
function seleccionarGanador(cartonId) {
    // Convertir a array si no es ya un array
    const cartones = Array.isArray(cartonId) ? cartonId : [cartonId];
    pausarJuego(cartones);
    
    fetch("seleccionar_ganador.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            cartones: cartones
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            const mensaje = cartones.length === 1 ?
                `Ganador confirmado: Cartón No. ${cartones[0]}` :
                `Ganadores confirmados: Cartones No. ${cartones.join(', ')}`;
                
            alert(mensaje);
            location.reload();
        } else {
            alert("Error al seleccionar el ganador.");
        }
    });
}

function confirmarGanador(cartonId, modo) {
    // Reportar el ganador al servidor
    fetch("registrar_ganador.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
        },
        body: `carton=${cartonId}&modo=${modo}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            alert(`Ganador confirmado: Cartón No. ${cartonId}`);
            location.reload();
        }
    });
}

// Versión JavaScript de getPatronPorModo
function getPatronPorModoJS(modo) {
    const patrones = {
        // Patrones básicos
        marco: [0, 1, 2, 3, 4, 5, 9, 10, 14, 15, 19, 20, 21, 22, 23, 24],
        marco_pequeno: [6, 7, 8, 11, 13, 16, 17, 18],
        esquinas: [0, 4, 20, 24],
        lleno: [...Array(25).keys()].filter(i => i !== 12),
        
        // Líneas horizontales
        linea1: [0, 1, 2, 3, 4],
        linea2: [5, 6, 7, 8, 9],
        linea3: [10, 11, 12, 13, 14],
        linea4: [15, 16, 17, 18, 19],
        linea5: [20, 21, 22, 23, 24],
        dos_lineas: [0, 1, 2, 3, 4, 20, 21, 22, 23, 24],
        tres_lineas: [0, 1, 2, 3, 4, 10, 11, 12, 13, 14, 20, 21, 22, 23, 24],
        
        // Columnas verticales
        columna_b: [0, 5, 10, 15, 20],
        columna_i: [1, 6, 11, 16, 21],
        columna_n: [2, 7, 12, 17, 22],
        columna_g: [3, 8, 13, 18, 23],
        columna_o: [4, 9, 14, 19, 24],
        
        // Diagonales
        diagonal1: [0, 6, 12, 18, 24],
        diagonal2: [4, 8, 12, 16, 20],
        x: [0, 4, 6, 8, 12, 16, 18, 20, 24],
        
        // Letras - CORREGIDAS
        letra_h: [0, 4, 5, 9, 10, 11, 12, 13, 14, 15, 19, 20, 24],
        letra_l: [0, 5, 10, 15, 20, 21, 22, 23, 24],
        letra_t: [0, 1, 2, 3, 4, 7, 12, 17, 22],
        letra_c: [0, 1, 2, 3, 4, 5, 10, 15, 19, 20, 21, 22, 23],
        letra_u: [0, 4, 5, 9, 10, 14, 15, 19, 20, 21, 22, 23, 24],
        letra_z: [0, 1, 2, 3, 4, 8, 12, 16, 20, 21, 22, 23, 24],
        
        // Números
        numero_7: [0, 1, 2, 3, 4, 8, 16, 20],
        
        // Formas - CORREGIDAS
        cruz: [2, 7, 10, 11, 12, 13, 14, 17, 22],
        diamante: [1, 2, 3, 5, 6, 7, 8, 9, 10, 11, 13, 14, 16, 17, 18, 22],
        corazon: [1, 3, 5, 6, 7, 8, 9, 10, 11, 13, 14, 16, 17, 18, 22],
        estrella: [2, 6, 7, 8, 10, 11, 12, 13, 14, 16, 17, 18, 22],
        
        // Patrones especiales - CORREGIDOS
        casa: [2, 6, 8, 10, 11, 12, 13, 14, 15, 20, 21, 22, 23, 24, 25],
        arbol: [2, 6, 7, 8, 10, 11, 13, 14, 15, 16, 17, 18, 19, 22],
        escalera: [4, 8, 9, 13, 14, 16, 17, 18, 19, 20, 21, 22, 23, 24],
        reloj_arena: [0, 1, 2, 3, 4, 6, 7, 8, 12, 16, 17, 18, 20, 21, 22, 23, 24],
        mariposa: [1, 3, 5, 6, 8, 9, 11, 12, 13, 15, 16, 18, 19, 21, 23],
        silla: [0, 5, 10, 11, 12, 13, 14, 15, 19, 20, 24],
        cactus: [0, 2, 4, 5, 7, 9, 10, 11, 13, 14, 17, 22],
        
        // Compatibilidad
        h: [0, 4, 5, 9, 10, 11, 12, 13, 14, 15, 19, 20, 24],
        l: [0, 5, 10, 15, 20, 21, 22, 23, 24],
        t: [0, 1, 2, 3, 4, 7, 12, 17, 22],
        doble_diagonal: [0, 4, 6, 8, 12, 16, 18, 20, 24]
    };

    return patrones[modo] || [];
}

// Función JavaScript para determinar la letra del bingo basada en el número
function obtenerLetraBingoJS(numero) {
    if (numero >= 1 && numero <= 15) return 'B';
    if (numero >= 16 && numero <= 30) return 'I';
    if (numero >= 31 && numero <= 45) return 'N';
    if (numero >= 46 && numero <= 60) return 'G';
    if (numero >= 61 && numero <= 75) return 'O';
    return '';
}

// Verificar ganadores después de cargar la página
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(verificarGanador, 1000);
    
    // Si hay un juego pausado, mostrar el botón continuar
    if (sessionStorage.getItem("juegoPausado")) {
        continuarSorteoBtn.style.display = "inline-block";
        estadoJuego.style.display = "none";
    }
    
    // Configurar verificación de cartones
    document.querySelectorAll(".verificar-carton").forEach(btn => {
        btn.addEventListener("click", (e) => {
            e.stopPropagation(); // Evitar que el evento llegue al label
            const cartonId = btn.dataset.carton;
            mostrarVerificacion(cartonId);
        });
    });
});


// Función para mostrar la verificación de un cartón
function mostrarVerificacion(cartonId) {
    const cartonOriginal = document.querySelector(`#cartonLabel${cartonId} .bingo-card`);
    if (!cartonOriginal) return;
    
    // Obtener el modo actual y el patrón correspondiente
    const modo = modoJuego.value;
    const patron = getPatronPorModoJS(modo);
    
    // Obtener todos los números sorteados
    const numSorteados = Array.from(document.querySelectorAll('#listaTodosNumeros .badge'))
        .map(badge => {
            return parseInt(badge.textContent.replace(/[BINGO]/g, ''));
        });
    
    // Clonar el cartón para mostrarlo en el modal
    const cartonClone = cartonOriginal.cloneNode(true);
    
    // Obtener los números del cartón
    const celdasCarton = Array.from(cartonOriginal.querySelectorAll('.bingo-cell:not(.empty)'));
    const numerosCarton = celdasCarton.map((celda, index) => {
        return {
            indice: index,
            numero: parseInt(celda.textContent),
            enPatron: patron.includes(index)
        };
    });
    
    // Variables para contar y registrar los números
    let numerosCorrectos = 0;
    let totalNumeros = celdasCarton.length;
    
    // Crear un mapa de números del cartón para buscar rápidamente
    const mapaNumeros = {};
    numerosCarton.forEach(item => {
        if (!isNaN(item.numero)) {
            mapaNumeros[item.numero] = item;
        }
    });
    
    // Crear array con todos los números que forman parte del patrón en este cartón
    const numerosEnPatron = numerosCarton.filter(item => item.enPatron && !isNaN(item.numero))
        .map(item => {
            return {
                indice: item.indice,
                numero: item.numero,
                letra: obtenerLetraBingoJS(item.numero),
                sorteado: numSorteados.includes(item.numero)
            };
        });
    
    // Actualizar las celdas del clon para el modal
    const celdasClon = cartonClone.querySelectorAll('.bingo-cell:not(.empty)');
    celdasClon.forEach((celda, index) => {
        const numero = parseInt(celda.textContent);
        if (isNaN(numero)) return;
        
        const letra = obtenerLetraBingoJS(numero);
        celda.setAttribute('data-letra', letra);
        
        // Verificar si el número está sorteado
        const estaSorteado = numSorteados.includes(numero);
        if (estaSorteado) {
            celda.classList.add('verificado');
            numerosCorrectos++;
            
            // Si además está en el patrón, marcarlo especialmente
            if (patron.includes(index)) {
                celda.classList.add('marcado');
            }
        }
        // Resaltar todos los números que están en el patrón (sorteados o no)
        else if (patron.includes(index)) {
            celda.classList.add('en-patron');
        }
    });
    
    // Actualizar el modal con la información
    document.getElementById('numCartonVerificar').textContent = cartonId;
    document.getElementById('cartonVerificacion').innerHTML = '';
    document.getElementById('cartonVerificacion').appendChild(cartonClone);
    
    // Calcular cuántos números del patrón han sido sorteados
    const numerosPatronSorteados = numerosEnPatron.filter(item => item.sorteado).length;
    const totalNumerosPatron = numerosEnPatron.length;
    const porcentajePatron = totalNumerosPatron > 0 ? Math.round((numerosPatronSorteados / totalNumerosPatron) * 100) : 0;
    
    // Mostrar resultado de la verificación
    const porcentajeTotal = Math.round((numerosCorrectos / totalNumeros) * 100);
    document.getElementById('verificacionResultado').innerHTML = `
        <div class="alert alert-info">
            <strong>Verificación del cartón:</strong> <span class="text-success">${numerosCorrectos}</span> de <span class="text-primary">${totalNumeros}</span> números sorteados (${porcentajeTotal}%)
            <br>
            <strong>Progreso del patrón:</strong> <span class="text-success">${numerosPatronSorteados}</span> de <span class="text-primary">${totalNumerosPatron}</span> números del patrón sorteados (${porcentajePatron}%)
        </div>
    `;
    
    // Actualizar botón para confirmar ganador
    const btnConfirmar = document.querySelector('.seleccionar-verificado');
    btnConfirmar.dataset.carton = cartonId;
    btnConfirmar.disabled = (numerosPatronSorteados < totalNumerosPatron);
    
    // Construir la lista de números sorteados, resaltando los que están en el cartón
    const numerosSorteadosOrdenados = [...numSorteados].sort((a, b) => a - b);
    
    // Llenar la lista de números ganadores
    const numerosGanadoresList = document.getElementById('numerosGanadoresList');
    numerosGanadoresList.innerHTML = '';
    
    // Agregar encabezado con estadísticas
    numerosGanadoresList.innerHTML = `
        <div class="text-center mb-3">
            <strong>${numerosPatronSorteados}/${totalNumerosPatron}</strong> números del patrón sorteados
        </div>
        <div class="mb-3 fw-bold">Números del patrón en este cartón:</div>
    `;
    
    // Primero agregamos los números que forman parte del patrón en este cartón
    numerosEnPatron.sort((a, b) => a.numero - b.numero).forEach(item => {
        const numeroSpan = document.createElement('span');
        numeroSpan.className = item.sorteado ? 'numero-ganador' : 'numero-ganador bg-secondary';
        numeroSpan.textContent = `${item.letra}-${item.numero}`;
        numerosGanadoresList.appendChild(numeroSpan);
    });
    
    // Agregar sección de todos los números sorteados
    numerosGanadoresList.innerHTML += `
        <div class="mt-4 mb-2 fw-bold">Todos los números sorteados:</div>
        <div class="lista-todos-numeros">
            ${numerosSorteadosOrdenados.map(num => {
                const letra = obtenerLetraBingoJS(num);
                const estaEnCarton = mapaNumeros[num] !== undefined;
                const estaEnPatron = estaEnCarton && mapaNumeros[num].enPatron;
                
                let clase = 'numero-sorteado';
                if (estaEnPatron) {
                    clase += ' en-patron-carton';
                } else if (estaEnCarton) {
                    clase += ' en-carton';
                }
                
                return `<span class="${clase}" title="${estaEnPatron ? 'En patrón y cartón' : (estaEnCarton ? 'En cartón' : 'No está en el cartón')}">${letra}-${num}</span>`;
            }).join('')}
        </div>
        <div class="mt-3 text-center">
            <div class="leyenda-verificacion">
                <span class="muestra-color bg-success"></span> Número sorteado en patrón
                <span class="muestra-color bg-secondary"></span> Número en patrón no sorteado
            </div>
            <div class="leyenda-verificacion mt-2">
                <span class="muestra-color en-patron-carton"></span> Número sorteado en patrón del cartón
                <span class="muestra-color en-carton"></span> Número sorteado en cartón
                <span class="muestra-color"></span> Número sorteado
            </div>
        </div>
    `;
    
    // Mostrar modal
    const modal = new bootstrap.Modal(document.getElementById('verificacionModal'));
    modal.show();
}

// Agregar event listeners para los botones de seleccionar ganador
document.querySelectorAll(".seleccionar-ganador").forEach(btn => {
    btn.addEventListener("click", (e) => {
        e.stopPropagation(); // Evitar que el evento llegue al label
        const cartonId = btn.dataset.carton;
        if (confirm(`¿Confirmar Cartón No. ${cartonId} como ganador?`)) {
            seleccionarGanador(cartonId);
        }
    });
});

// Agregar event listener para el botón de confirmar desde la verificación
document.querySelector(".seleccionar-verificado").addEventListener("click", (e) => {
    const cartonId = e.target.dataset.carton;
    seleccionarGanador(cartonId);
    
    // Cerrar el modal
    const modalEl = document.getElementById('verificacionModal');
    const modal = bootstrap.Modal.getInstance(modalEl);
    modal.hide();
});

function seleccionarGanador(cartonId) {
    // Pausar el juego antes de seleccionar
    pausarJuego(cartonId);
    
    fetch("seleccionar_ganador.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: `carton_id=${cartonId}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "ok") {
            alert(`Ganador confirmado: Cartón No. ${cartonId}`);
            location.reload();
        } else {
            alert("Error al seleccionar el ganador.");
        }
    });
}
