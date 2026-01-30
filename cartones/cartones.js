// Espera el clic en el botón para reiniciar los cartones
document.getElementById('reiniciarCartonesBtn').addEventListener('click', function() {
    // Realizamos la petición AJAX para reiniciar los cartones
    $.ajax({
        url: '../reset_cartones/ajax_reset_cartones.php',  // El archivo PHP que maneja el reinicio de cartones
        method: 'POST',
        dataType: 'json',
        success: function(response) {
            // Si la respuesta es exitosa, actualizamos los cartones
            if (response.success) {
                // Actualizar los cartones sin recargar la página
                updateCartones(response.cartones);
                alert(response.message);  // Muestra el mensaje de éxito
            } else {
                // Si hubo un error, mostrar el mensaje de error
                alert('Error al reiniciar los cartones: ' + response.error);
            }
        },
        error: function(xhr, status, error) {
            // En caso de error en la petición AJAX
            alert('Error en la petición AJAX.');
        }
    });
});

// Función para actualizar los cartones en el DOM
function updateCartones(cartones) {
    // Obtiene el contenedor donde se mostrarán los cartones
    let cartonesContainer = document.getElementById('cartonesContainer');
    
    // Limpiar el contenedor actual para mostrar los nuevos cartones
    cartonesContainer.innerHTML = ''; 

    // Iterar sobre el array de cartones y agregar cada uno al contenedor
    cartones.forEach(function(carton) {
        let div = document.createElement('div');
        div.innerHTML = `Cartón: ${carton.numero}`;  // Ajusta esto según la estructura de tu cartón
        cartonesContainer.appendChild(div);
    });
}
