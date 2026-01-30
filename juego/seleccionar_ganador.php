<!-- Modal para mostrar cartones ganadores -->
<div class="modal fade" id="cartonesGanadoresModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">🏆 Cartones Ganadores</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-success mb-4">
                    <h4 class="alert-heading">¡Felicitaciones!</h4>
                    <p>Los siguientes cartones han completado el patrón <span id="patronGanadorNombre" class="fw-bold"></span>:</p>
                </div>
                
                <div id="cartonesGanadoresContainer" class="row"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" id="confirmarTodosGanadores">
                    Confirmar todos los ganadores
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modificaciones en JavaScript para mostrar los cartones ganadores -->
<script>
// Función para mostrar modal con todos los ganadores
function mostrarCartonesGanadores(cartonesIds, modo) {
    // Convertir a array si no lo es
    cartonesIds = Array.isArray(cartonesIds) ? cartonesIds : [cartonesIds];
    
    const container = document.getElementById('cartonesGanadoresContainer');
    container.innerHTML = '';
    
    // Asignar el nombre del patrón
    document.getElementById('patronGanadorNombre').textContent = modo.toUpperCase();
    
    // Crear una copia de cada cartón ganador
    cartonesIds.forEach(cartonId => {
        const cartonOriginal = document.querySelector(`#cartonLabel${cartonId} .bingo-card`);
        if (!cartonOriginal) return;
        
        // Crear un contenedor para este cartón
        const cartonContainer = document.createElement('div');
        cartonContainer.className = 'col-md-6 col-lg-4 mb-4';
        
        // Clonar el cartón
        const cartonClone = cartonOriginal.cloneNode(true);
        
        // Crear un wrapper con título y cartón
        const wrapper = document.createElement('div');
        wrapper.className = 'card h-100 border-success';
        
        // Añadir encabezado
        const header = document.createElement('div');
        header.className = 'card-header bg-success text-white';
        header.innerHTML = `<h5 class="mb-0">Cartón Ganador #${cartonId}</h5>`;
        
        // Cuerpo del card con el cartón
        const body = document.createElement('div');
        body.className = 'card-body d-flex justify-content-center align-items-center';
        body.appendChild(cartonClone);
        
        // Footer con botones
        const footer = document.createElement('div');
        footer.className = 'card-footer';
        footer.innerHTML = `
            <button type="button" class="btn btn-sm btn-info w-100 verificar-carton" data-carton="${cartonId}">
                Verificar este cartón
            </button>
        `;
        
        // Armar todo el card
        wrapper.appendChild(header);
        wrapper.appendChild(body);
        wrapper.appendChild(footer);
        cartonContainer.appendChild(wrapper);
        
        // Agregar al contenedor principal
        container.appendChild(cartonContainer);
    });
    
    // Configurar el botón para confirmar todos
    const btnConfirmarTodos = document.getElementById('confirmarTodosGanadores');
    btnConfirmarTodos.onclick = () => {
        confirmarGanadores(cartonesIds, modo);
        
        // Cerrar el modal
        const modalEl = document.getElementById('cartonesGanadoresModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        modal.hide();
    };
    
    // Agregar event listeners a los botones de verificar
    container.querySelectorAll('.verificar-carton').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const cartonId = btn.dataset.carton;
            mostrarVerificacion(cartonId);
            
            // Cerrar este modal
            const modalEl = document.getElementById('cartonesGanadoresModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            modal.hide();
        });
    });
    
    // Mostrar el modal
    const modal = new bootstrap.Modal(document.getElementById('cartonesGanadoresModal'));
    modal.show();
}

// Modificar la función verificarGanador para mostrar el modal de múltiples ganadores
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
    
    // Si hay ganadores, pausar el juego y mostrar el modal
    if (cartonesGanadores.length > 0) {
        pausarJuego(cartonesGanadores);
        mostrarCartonesGanadores(cartonesGanadores, modo);
    }
}

// Agregar código al DOMContentLoaded para recuperar cartones ganadores al cargar
document.addEventListener('DOMContentLoaded', () => {
    // Código existente...
    
    // Verificar si hay cartones ganadores en sessionStorage
    const cartonesGanadoresStr = sessionStorage.getItem("cartonesGanadores");
    if (cartonesGanadoresStr) {
        const cartonesGanadores = JSON.parse(cartonesGanadoresStr);
        if (cartonesGanadores.length > 0) {
            // Marcar visualmente los cartones ganadores
            cartonesGanadores.forEach(cartonId => {
                const cartonLabel = document.getElementById(`cartonLabel${cartonId}`);
                if (cartonLabel) {
                    cartonLabel.classList.add('carton-ganador');
                    
                    // Actualizar el botón
                    const btn = cartonLabel.querySelector('.seleccionar-ganador');
                    if (btn) {
                        btn.textContent = '✓ Ganador';
                    }
                }
            });
            
            // Mostrar botón de continuar
            continuarSorteoBtn.style.display = "inline-block";
        }
    }
});
</script>

<!-- Estilos adicionales para el modal de ganadores -->
<style>
/* Estilos para cartones ganadores */
.modal-ganadores .bingo-card {
    transform: scale(0.85);
    transform-origin: center;
}

.carton-ganador {
    animation: pulse-green 2s infinite;
}

@keyframes pulse-green {
    0% {
        box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(40, 167, 69, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(40, 167, 69, 0);
    }
}

/* Badge para número de ganadores */
.badge-ganadores {
    position: absolute;
    top: -8px;
    right: -8px;
    background-color: #dc3545;
    color: white;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 14px;
    border: 2px solid white;
    z-index: 100;
}

/* Botón para mostrar ganadores */
#mostrarGanadoresBtn {
    position: relative;
}
</style>