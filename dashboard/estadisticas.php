<?php
// Inicia la sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verifica si el usuario está autenticado y tiene el rol adecuado
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    echo '⛔ Acceso denegado. Solo administradores.';
    exit;
}
?>

<?php
// Aquí van las estadísticas que desees mostrar
// Estos datos pueden ser obtenidos de una base de datos o ser estáticos

// Ejemplo de estadísticas simples:
$cartonesActivos = 150; // Puedes obtener estos datos de la base de datos
$usuariosConectados = 24; // Lo mismo aquí
$ultimaPartida = '08/05/2025 15:30'; // Ejemplo, también puede provenir de la base de datos

?>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card p-3 bg-info text-white">
            <h5>Cartones Activos</h5>
            <h3><?php echo $cartonesActivos; ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 bg-success text-white">
            <h5>Usuarios Conectados</h5>
            <h3><?php echo $usuariosConectados; ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 bg-warning text-white">
            <h5>Última Partida</h5>
            <h3><?php echo $ultimaPartida; ?></h3>
        </div>
    </div>
</div>

<!-- Aquí el gráfico de actividad -->
<canvas id="activityChart" width="400" height="200"></canvas>

<script>
    // Gráfico de Actividad
    const ctx = document.getElementById('activityChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes'],
            datasets: [{
                label: 'Partidas Jugadas',
                data: [5, 10, 3, 7, 8],
                backgroundColor: '#007bff',
            }]
        }
    });
</script>
