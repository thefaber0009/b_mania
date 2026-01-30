<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Administrar Salas</title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto&display=swap" rel="stylesheet"/>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
   <link rel="stylesheet" href="../../assets/css/salas_client.css"> 
</head>
<body>

  <header>
    <div class="logo-container">
      <img src="../../assets/img/logo.png" alt="Bingo en Línea" width="80">
    </div>

    <button class="menu-toggle" id="menuToggle">☰</button>

    <nav id="mainNav">
      <a href="#">Inicio</a>
      <a href="#">Mis Cartones</a>
      <a href="#">Histórico</a>
      <button class="usuario-btn">👤 Usuario ▼</button>
    </nav>
  </header>

  <main>
    <h1>Salas Disponibles</h1>

    <div class="container" id="salasContainer">
      <!-- Las salas se cargarán dinámicamente aquí -->
    </div>
  </main>

  <footer>
    <div class="footer-content">
      <div class="footer-links">
        <a href="#"> Copyright  &copy; 2025 Bingo en Línea. Todos los derechos reservados.</a>
      </div>
      <div class="copyright">
        Sitio creado por: 360 Ingenierias
      </div>
    </div>
  </footer>
<script src="../../assets/js/salas/salas_client.js"></script>
</body>
</html>