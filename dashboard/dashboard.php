<!DOCTYPE html>
<html>
<head>
    <title>Panel de Gestión - Bingo Manía</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
     <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/jugar.css">
    <link rel="stylesheet" href="../assets/css/juego.css">    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Barra superior -->
    <div class="topbar">
        <div class="logo">
            <i class="fas fa-dice"></i> BINGO MANÍA
        </div>
        <div class="ms-auto d-flex align-items-center">
            <div class="me-4">
                <i class="fas fa-user-circle me-1"></i>
                <span id="nombreUsuario">Administrador</span>
            </div>
            <div>
                <button class="btn btn-sm btn-light">
                    <i class="fas fa-sign-out-alt"></i> Salir
                </button>
            </div>
        </div>
    </div>

    <!-- Barra lateral -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-title">Panel de Control</div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="#" class="active"><i class="fas fa-home"></i> Inicio</a></li>
            <li><a href="#" onclick="mostrarPanel('panelIframe', '../juego/salas_de_juego.php')"><i class="fas fa-gamepad"></i> Salas de Juego</a></li>
            <li><a href="#"><i class="fas fa-users"></i> Jugadores</a></li>
            <li><a href="#"><i class="fas fa-trophy"></i> Premios</a></li>
            <li><a href="#" id="resetCartonesBtn" class="menu-link"><i class="fas fa-redo"></i> Reiniciar Cartones</a></li>
            <li><a href="#"><i class="fas fa-chart-bar"></i> Estadísticas</a></li>
            <li><a href="#"><i class="fas fa-cog"></i> Configuración</a></li>
        </ul>
    </div>

    <!-- Contenido principal -->
    <div class="main-content">
       
        <div id="panelIframe" class="panel" style="display: none;">
           <iframe id="iframePanel" src="salas_de_juego.php" style="width: 100%; height: 800px; border: none;"></iframe>
        </div>
    </div>


<script>
function mostrarPanel(panelId, url = null) {
    // Oculta todos los paneles si hay más
    document.querySelectorAll('.panel').forEach(p => p.style.display = 'none');

    // Muestra el panel deseado
    const panel = document.getElementById(panelId);
    if (panel) {
        panel.style.display = 'block';
        if (url && panel.querySelector('iframe')) {
            panel.querySelector('iframe').src = url;
        }
    }
}
</script>

<script>
function reiniciarCartones() {
    console.log('Iniciando reinicio de cartones...');
    
    if (!confirm('¿Estás seguro de que deseas reiniciar todos los cartones? Esta acción no se puede deshacer.')) {
        console.log('Reinicio cancelado por el usuario');
        return;
    }

    const resetBtn = document.getElementById('resetCartonesBtn');
    
    // Deshabilitar botón
    if (resetBtn) {
        const originalHTML = resetBtn.innerHTML;
        resetBtn.style.pointerEvents = 'none';
        resetBtn.style.opacity = '0.6';
        resetBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Reiniciando...';
    
        fetch('../reset_cartones/ajax_reset_cartones.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({action: 'reset'})
        })
        .then(response => {
            console.log('Respuesta recibida:', response);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Datos recibidos:', data);
            if (data.success) {
                alert('✅ Cartones reiniciados exitosamente\n' + (data.message || ''));
            } else {
                alert('❌ Error al reiniciar cartones: ' + (data.message || data.error || 'Error desconocido'));
            }
        })
        .catch(error => {
            console.error('Error en la petición:', error);
            alert('❌ Error de conexión al intentar reiniciar los cartones: ' + error.message);
        })
        .finally(() => {
            console.log('Finalizando reinicio...');
            // Rehabilitar botón
            if (resetBtn) {
                resetBtn.style.pointerEvents = 'auto';
                resetBtn.style.opacity = '1';
                resetBtn.innerHTML = originalHTML;
            }
        });
    }
}

// Event listener para el botón de reiniciar cartones en el menú
document.addEventListener('DOMContentLoaded', function() {
    const resetCartonesBtn = document.getElementById('resetCartonesBtn');
    if (resetCartonesBtn) {
        resetCartonesBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            reiniciarCartones();
        });
    }
});
</script>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/dashboard.js"></script>


