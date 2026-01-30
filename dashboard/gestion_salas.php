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

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Salas - Panel de Administración</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {
            background-color: #f8f9fa;
            transition: background-color 0.3s, color 0.3s;
        }

        .header {
            background-color: #007bff;
            color: #fff;
            padding: 1rem;
            text-align: center;
        }

        .sidebar {
            width: 250px;
            background-color: #343a40;
            padding: 1rem;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
        }

        .sidebar .btn {
            width: 100%;
            margin-bottom: 1rem;
        }

        .main-content {
            margin-left: 250px;
            padding: 2rem;
        }

        .dark-mode {
            background-color: #343a40;
            color: #f8f9fa;
        }

        .dark-mode .header {
            background-color: #1a1a1a;
        }
    </style>
</head>
<body>

    <!-- Barra Lateral -->
    <div class="sidebar">
        <div class="logo-container text-center mb-4">
            <img src="ruta_del_logo.png" alt="Logo" class="img-fluid" width="120">
        </div>

        <div class="text-center mb-4">
            <h5><?php echo htmlspecialchars($_SESSION['user']['nombre']); ?></h5>
            <small>Administrador</small>
        </div>

        <!-- Botón y opciones de crear sala -->
        <button class="btn btn-primary" onclick="mostrarOpciones()">➕ Crear Nueva Sala</button>

        <!-- Opciones de Sala -->
        <div id="opcionesSala" class="mt-3" style="display: none;">
            <button class="btn btn-outline-primary mb-2" onclick="crearSala('Sala Clásica')">Sala Clásica</button>
            <button class="btn btn-outline-success mb-2" onclick="crearSala('Sala Rápida')">Sala Rápida</button>
            <button class="btn btn-outline-warning mb-2" onclick="crearSala('Sala Premium')">Sala Premium</button>
        </div>
    </div>

    <!-- Encabezado -->
    <div class="header">
        <h2>🏢 Gestión de Salas</h2>
    </div>

    <!-- Contenido Principal -->
    <div class="main-content">
        <h3>Gestión de Salas Activas</h3>

        <div id="salasContainer" class="row">
            <!-- Aquí se cargarán las salas activas -->
        </div>
    </div>

    <script>
        // Mostrar/ocultar opciones de salas
        function mostrarOpciones() {
            const opciones = document.getElementById('opcionesSala');
            opciones.style.display = (opciones.style.display === 'none' || opciones.style.display === '') ? 'block' : 'none';
        }

        // Crear Sala según la opción escogida
        function crearSala(nombreBase) {
            const nuevaSala = {
                id: Date.now(),
                nombre: `${nombreBase} - ${Date.now().toString().slice(-4)}`,
                jugadores: Math.floor(Math.random() * 10)
            };
            agregarSala(nuevaSala);

            // Ocultar las opciones tras crear
            document.getElementById('opcionesSala').style.display = 'none';
        }

        // Agregar Sala al DOM
        function agregarSala(sala) {
            const salasContainer = document.getElementById('salasContainer');

            const salaDiv = document.createElement('div');
            salaDiv.classList.add('col-12', 'mb-2');
            salaDiv.innerHTML = `
                <div class="card p-3 bg-light">
                    <h5>${sala.nombre}</h5>
                    <p>Jugadores: ${sala.jugadores}</p>
                    <button class="btn btn-danger btn-sm" onclick="eliminarSala(${sala.id})">🗑️ Eliminar</button>
                </div>
            `;
            salaDiv.id = `sala-${sala.id}`;
            salasContainer.appendChild(salaDiv);
        }

        // Eliminar Sala
        function eliminarSala(salaId) {
            const salaDiv = document.getElementById(`sala-${salaId}`);
            if (salaDiv) {
                salaDiv.remove();
            }
        }
    </script>

</body>
</html>
