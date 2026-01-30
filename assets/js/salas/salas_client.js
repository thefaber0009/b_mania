
    // Cargar salas al iniciar la página
    document.addEventListener('DOMContentLoaded', function() {
      cargarSalas();
      
      // Configurar menú móvil
      const menuToggle = document.getElementById('menuToggle');
      const mainNav = document.getElementById('mainNav');
      
      menuToggle.addEventListener('click', function() {
        mainNav.classList.toggle('active');
      });
      
      // Cerrar menú al hacer clic fuera
      document.addEventListener('click', function(e) {
        if (!menuToggle.contains(e.target) && !mainNav.contains(e.target)) {
          mainNav.classList.remove('active');
        }
      });
    });

    // Función para cargar salas desde el backend
    function cargarSalas() {
      console.log("Iniciando carga de salas desde la API...");
      const container = document.getElementById('salasContainer');
      
      container.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Cargando salas...</div>';
      
      fetch('../../public/salas/sala_api.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          accion: 'obtener'
        })
      })
      .then(response => {
        console.log("Status de respuesta:", response.status);
        if (!response.ok) {
          throw new Error('Error en la respuesta del servidor: ' + response.status);
        }
        return response.json();
      })
      .then(data => {
        console.log("Datos recibidos de la API:", data);
        
        if (data.success && Array.isArray(data.salas)) {
          if (data.salas.length > 0) {
            console.log(`Se encontraron ${data.salas.length} salas en la base de datos.`);
            mostrarSalas(data.salas);
          } else {
            console.log("La API devolvió un array vacío de salas.");
            container.innerHTML = '<div class="no-salas"><i class="fas fa-ghost"></i><br>No hay salas disponibles en este momento.</div>';
          }
        } else {
          console.error("Error en la estructura de datos recibida:", data);
          container.innerHTML = '<div class="error-message"><i class="fas fa-exclamation-triangle"></i><br>Error al procesar los datos de las salas.</div>';
        }
      })
      .catch(error => {
        console.error("Error en la petición:", error);
        container.innerHTML = `<div class="error-message"><i class="fas fa-exclamation-triangle"></i><br>Error al conectar con el servidor: ${error.message}</div>`;
      });
    }

    // Función para mostrar las salas
    function mostrarSalas(salas) {
      console.log("Iniciando renderizado de salas con todos los datos completos.");
      const container = document.getElementById('salasContainer');
      
      if (!salas || salas.length === 0) {
        container.innerHTML = '<div class="no-salas"><i class="fas fa-ghost"></i><br>No hay salas disponibles.</div>';
        return;
      }
      
      let html = '';
      salas.forEach(sala => {
        if (!sala.id || !sala.nombre || !sala.estado || !sala.tipo) {
          console.error("Sala con datos incompletos:", sala);
          return;
        }
        
        console.log(`Procesando sala ID ${sala.id}: ${sala.nombre} (${sala.estado})`);
        
        // Determinar clase CSS según el tipo
        let tipoClase = 'sala-clasica';
        if (sala.tipo) {
          switch(sala.tipo.toLowerCase()) {
            case 'rapida':
              tipoClase = 'sala-rapida';
              break;
            case 'premium':
              tipoClase = 'sala-premium';
              break;
            case 'familiar':
              tipoClase = 'sala-familiar';
              break;
            case 'express':
              tipoClase = 'sala-express';
              break;
            case 'vip':
            case 'diamante':
              tipoClase = 'sala-vip';
              break;
          }
        }

        // Elige un icono según el tipo de sala
        let iconoSala = '';
        switch(sala.tipo.toLowerCase()) {
            case 'familiar':
                iconoSala = '<i class="fas fa-users"></i>';
                break;
            case 'express':
                iconoSala = '<i class="fas fa-bolt"></i>';
                break;
            case 'vip':
            case 'diamante':
                iconoSala = '<i class="fas fa-gem"></i>';
                break;
            case 'rapida':
                iconoSala = '<i class="fas fa-rocket"></i>';
                break;
            case 'premium':
                iconoSala = '<i class="fas fa-crown"></i>';
                break;
            default:
                iconoSala = '<i class="fas fa-ghost"></i>';
        }
        
        // Determinar estado
        let estadoClase = 'estado-inactivo';
        let estadoTexto = 'Inactiva';
        if (sala.estado) {
          switch(sala.estado.toLowerCase()) {
            case 'activa':
              estadoClase = 'estado-activo';
              estadoTexto = 'Activa';
              break;
            case 'proceso':
              estadoClase = 'estado-proceso';
              estadoTexto = 'En Proceso';
              break;
          }
        }
        
        // Formatear fecha de inicio si existe
        let fechaInicio = 'No definida';
        if (sala.fechaInicio) {
          try {
            const fecha = new Date(sala.fechaInicio);
            fechaInicio = fecha.toLocaleDateString() + ' ' + fecha.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
          } catch (e) {
            console.error("Error formateando fecha:", e);
            fechaInicio = sala.fechaInicio;
          }
        }

        // Información sobre duración
        let duracionHtml = '';
        if (sala.duracionMaxima) {
          duracionHtml = `
          <div class="info-item">
            <i class="fas fa-hourglass-half"></i>
            <span>Duración: <span class="info-value">${sala.duracionMaxima} min</span></span>
          </div>`;
        }

        // Información sobre capacidad
        let capacidadHtml = '';
        if (sala.capacidadJugadores && sala.capacidadJugadores.limitada) {
          capacidadHtml = `
          <div class="info-item">
            <i class="fas fa-users"></i>
            <span>Límite: <span class="info-value">${sala.capacidadJugadores.limite || 0} jugadores</span></span>
          </div>`;
        }

        // Formatear información de recurrencia
        let recurrenciaHtml = '';
        if (sala.recurrencia && sala.recurrencia.activa) {
          let diasTexto = '';
          if (Array.isArray(sala.recurrencia.dias) && sala.recurrencia.dias.length > 0) {
            diasTexto = sala.recurrencia.dias.join(', ');
          } else {
            diasTexto = 'No especificados';
          }
          
          recurrenciaHtml = `
          <div class="recurrencia-info">
            <i class="fas fa-sync-alt"></i>
            <strong>Sala Recurrente:</strong><br>
            <small>Horario: ${sala.recurrencia.hora || 'No especificado'}</small><br>
            <small>Días: ${diasTexto}</small>
          </div>`;
        }
        
        // Generar HTML para modos de juego
        let modosHtml = '';
        if (Array.isArray(sala.modos) && sala.modos.length > 0) {
          modosHtml = `
          <div class="modos-container">
            <div class="info-item">
              <i class="fas fa-gamepad"></i>
              <span class="info-value">Modos de Juego (${sala.modos.length}):</span>
            </div>`;
          
          sala.modos.forEach(modo => {
            modosHtml += `<span class="modo-tag">${modo.nombre || 'Sin nombre'} - ${formatMoney(modo.precio || 0)}</span>`;
          });
          modosHtml += '</div>';
        } else {
          modosHtml = `
          <div class="info-item">
            <i class="fas fa-gamepad"></i>
            <span><span class="info-value">0</span> modos de juego</span>
          </div>`;
        }

        // Generar HTML para los combos
        let combosHtml = '';
        if (Array.isArray(sala.combos) && sala.combos.length > 0) {
          combosHtml = `
          <div class="combos-container">
            <div class="info-item">
              <i class="fas fa-tags"></i>
              <span class="info-value">Combos disponibles (${sala.combos.length}):</span>
            </div>
            <table class="combos-table">
              <thead>
                <tr>
                  <th>Combo</th>
                  <th>Cartones</th>
                  <th>Precio</th>
                </tr>
              </thead>
              <tbody>`;
          
          sala.combos.forEach(combo => {
            combosHtml += `
                <tr>
                  <td>${combo.nombre || 'Sin nombre'}</td>
                  <td>${combo.cantidad || 0}</td>
                  <td>${formatMoney(combo.precio || 0)}</td>
                </tr>`;
          });
          
          combosHtml += `
              </tbody>
            </table>
          </div>`;
        } else {
          combosHtml = `
          <div class="info-item">
            <i class="fas fa-tags"></i>
            <span><span class="info-value">0</span> combos disponibles</span>
          </div>`;
        }
        
        // Construir HTML completo para cada sala
        html += `
        <div class="card ${tipoClase}">
          <div class="card-header">
            <div class="d-flex align-items-center">
              <span class="sala-icon">${iconoSala}</span>
              <span>${sala.nombre}</span>
            </div>
            <span class="${estadoClase}">${estadoTexto}</span>
          </div>
          <img src="../../assets/img/img1.png" alt="${sala.nombre}" />
          <div class="card-body">
            <div class="info-item">
              <i class="fas fa-ticket-alt"></i>
              <span>Cartones: <span class="info-value">${sala.cantidadCartones || 0}</span></span>
            </div>
            <div class="info-item">
              <i class="fas fa-trophy"></i>
              <span>Premio: <span class="info-value">${formatMoney(sala.valorPremio || 0)}</span></span>
            </div>
            <div class="info-item">
              <i class="fas fa-calendar-alt"></i>
              <span>Inicio: <span class="info-value">${fechaInicio}</span></span>
            </div>
            ${duracionHtml}
            ${capacidadHtml}
            ${recurrenciaHtml}
            ${modosHtml}
            ${combosHtml}
          </div>
          <div class="card-footer">
            <button class="btn-sala" data-sala-id="${sala.id}" data-estado="${sala.estado}">
              ${sala.estado && sala.estado.toLowerCase() === 'activa' ? 'Comprar Cartones' : 'No Disponible'}
            </button>
          </div>
        </div>
        `;
      });
      
      container.innerHTML = html;
      
      // MODIFICACIÓN CRÍTICA: Verificar autenticación antes de ir a sala.php
      document.querySelectorAll('.btn-sala').forEach(boton => {
        boton.onclick = function() {
          const salaId = this.getAttribute('data-sala-id');
          const estado = this.getAttribute('data-estado');
          
          console.log('Sala ID:', salaId);
          console.log('Estado recibido:', `"${estado}"`);
          
          if (estado && (estado.toLowerCase() === 'activa' || estado.toLowerCase() === 'activo')) {
            // PRIMERO: Verificar si el usuario está autenticado
            verificarAutenticacion(salaId);
          } else {
            alert(`Sala no disponible. Estado actual: "${estado}"`);
          }
        };
      });
      
      console.log("Salas mostradas correctamente.");
    }

    // NUEVA FUNCIÓN: Verificar autenticación antes de acceder a la sala
function verificarAutenticacion(salaId) {
  // Obtener la ruta base del proyecto (hasta la carpeta del proyecto)
  // Asumiendo que la estructura es: http://localhost/bingo/public/salas/salas_client.php
  // Queremos obtener: /bingo/
  const pathArray = window.location.pathname.split('/');
  // Encuentra la parte de la ruta que corresponde al proyecto (depende de tu estructura)
  // Si tu proyecto está en la raíz, podría ser solo '/'
  // Si está en una carpeta, por ejemplo 'bingo', entonces la ruta base sería '/bingo/'
  
  // Una forma sencilla es asumir que la ruta base es todo hasta la carpeta 'public'
  const publicIndex = window.location.pathname.indexOf('/public/');
  let basePath = '/';
  if (publicIndex !== -1) {
    basePath = window.location.pathname.substring(0, publicIndex) + '/';
  }
  
  console.log('Base path:', basePath);
  
  // Ahora usa basePath para construir las URLs
  const authCheckUrl = basePath + 'includes/auth_check.php?check=1';
  console.log('URL de auth check:', authCheckUrl);
  
  fetch(authCheckUrl)
    .then(response => response.json())
    .then(data => {
      if (data.autenticado) {
        window.location.href = basePath + 'juego/sala.php?id=' + salaId;
      } else {
        sessionStorage.setItem('sala_pendiente', salaId);
        const loginUrl = basePath + 'auth/login.php?redirect=sala&sala_id=' + salaId;
        console.log('Redirigiendo a login:', loginUrl);
        window.location.href = loginUrl;
      }
    })
    .catch(error => {
      console.error('Error:', error);
      window.location.href = basePath + 'auth/login.php?redirect=sala&sala_id=' + salaId;
    });
}

    // Función auxiliar para formatear moneda
    function formatMoney(amount) {
      if (!amount || isNaN(amount)) return '$0';
      return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 0
      }).format(amount);
    }

    // Función para recargar salas
    function recargarSalas() {
      cargarSalas();
    }