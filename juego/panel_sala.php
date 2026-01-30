<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Sala - Administración</title>
    <link rel="stylesheet" href="../assets/css/panel_sala.css">
    <!-- Bootstrap CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    
    
</head>
<body>
    <div class="container-fluid">
        <div class="main-container">
            <!-- Header -->
            <div class="header-panel">
                <div class="d-flex justify-content-between align-items-center position-relative">
                    <div class="d-flex align-items-center">
                        <div id="tipoIconHeader" class="tipo-icon bg-white bg-opacity-20 me-3">
                            <i class="fas fa-ghost"></i>
                        </div>
                        <div>
                            <h1 class="mb-2">
                                <i class="fas fa-tachometer-alt me-3"></i>
                                Panel de Sala
                            </h1>
                            <p class="mb-0 opacity-75" id="salaSubtitle">Cargando información...</p>
                        </div>
                    </div>
                    <button class="btn btn-back" onclick="volverAtras()">
                        <i class="fas fa-arrow-left me-2"></i>
                        Volver
                    </button>
                </div>
            </div>

            <!-- Loading State -->
            <div id="loadingState" class="loading-spinner">
                <div class="text-center">
                    <div class="spinner-border text-primary mb-3" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                    <p class="text-muted">Cargando datos de la sala...</p>
                </div>
            </div>

            <!-- Error State -->
            <div id="errorState" class="d-none p-4">
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                    <h3>Error al cargar la sala</h3>
                    <p id="errorMessage">No se pudo encontrar la información de la sala.</p>
                    <button class="btn btn-primary" onclick="cargarDatosSala()">
                        <i class="fas fa-refresh me-2"></i>
                        Reintentar
                    </button>
                </div>
            </div>

            <!-- Main Content -->
            <div id="mainContent" class="d-none p-4">
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stats-card">
                            <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                                <i class="fas fa-ticket-alt"></i>
                            </div>
                            <h3 class="fw-bold mb-1" id="statCartones">0</h3>
                            <p class="text-muted mb-0">Cartones Totales</p>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stats-card">
                            <div class="stat-icon bg-success bg-opacity-10 text-success">
                                <i class="fas fa-trophy"></i>
                            </div>
                            <h3 class="fw-bold mb-1" id="statPremio">$0</h3>
                            <p class="text-muted mb-0">Premio Total</p>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stats-card">
                            <div class="stat-icon bg-info bg-opacity-10 text-info">
                                <i class="fas fa-gamepad"></i>
                            </div>
                            <h3 class="fw-bold mb-1" id="statModos">0</h3>
                            <p class="text-muted mb-0">Modos de Juego</p>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stats-card">
                            <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                                <i class="fas fa-users"></i>
                            </div>
                            <h3 class="fw-bold mb-1" id="statJugadores">0</h3>
                            <p class="text-muted mb-0">Jugadores Activos</p>
                        </div>
                    </div>
                </div>

                <!-- Information Cards Row 1 -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-4">
                        <div class="stats-card">
                            <h5 class="fw-bold mb-3">
                                <i class="fas fa-info-circle text-primary me-2"></i>
                                Información General
                            </h5>
                            <div id="infoGeneral">
                                <!-- Se llenará dinámicamente -->
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="stats-card">
                            <h5 class="fw-bold mb-3">
                                <i class="fas fa-cog text-secondary me-2"></i>
                                Configuración Avanzada
                            </h5>
                            <div id="configuracionAvanzada">
                                <!-- Se llenará dinámicamente -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Information Cards Row 2 -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-4">
                        <div class="stats-card">
                            <h5 class="fw-bold mb-3">
                                <i class="fas fa-sync-alt text-purple me-2"></i>
                                Recurrencia
                            </h5>
                            <div id="recurrenciaInfo">
                                <!-- Se llenará dinámicamente -->
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="stats-card">
                            <h5 class="fw-bold mb-3">
                                <i class="fas fa-users text-danger me-2"></i>
                                Capacidad de Jugadores
                            </h5>
                            <div id="capacidadInfo">
                                <!-- Se llenará dinámicamente -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modos de Juego -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="stats-card">
                            <h5 class="fw-bold mb-3">
                                <i class="fas fa-gamepad text-info me-2"></i>
                                Modos de Juego Disponibles
                            </h5>
                            <div id="modosJuego">
                                <!-- Se llenará dinámicamente -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Combos -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="stats-card">
                            <h5 class="fw-bold mb-3">
                                <i class="fas fa-tags text-success me-2"></i>
                                Combos Disponibles
                            </h5>
                            <div id="combosContainer">
                                <!-- Se llenará dinámicamente -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráficos -->
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="chart-container">
                            <h5 class="fw-bold mb-3">
                                <i class="fas fa-chart-pie text-warning me-2"></i>
                                Distribución de Precios por Modo
                            </h5>
                            <canvas id="modosChart"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="chart-container">
                            <h5 class="fw-bold mb-3">
                                <i class="fas fa-chart-bar text-info me-2"></i>
                                Análisis de Combos
                            </h5>
                            <canvas id="combosChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>   
    <script src="../assets/js/panel_sala.js"></script>
</body>

</html>