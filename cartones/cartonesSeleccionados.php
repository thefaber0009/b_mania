<?php
// Este archivo manejará la selección de cartones antes del login

session_start();
include("../includes/db.php");

// Si no existe la variable de sesión para cartones, la inicializamos
if(!isset($_SESSION['cartones_temp'])) {
    $_SESSION['cartones_temp'] = [];
}

// Cuando el usuario selecciona un cartón
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'seleccionar') {
    $id_carton = $_POST['id_carton'];
    $id_sala = $_POST['id_sala'];
    
    // Comprobamos que no esté ya en la selección
    if (!in_array($id_carton, array_column($_SESSION['cartones_temp'], 'id_carton'))) {
        // Obtenemos datos del cartón de la base de datos
        $stmt = $pdo->prepare("SELECT * FROM cartones WHERE id = ?");
        $stmt->execute([$id_carton]);
        $carton = $stmt->fetch();
        
        if ($carton) {
            // Agregamos a la selección temporal
            $_SESSION['cartones_temp'][] = [
                'id_carton' => $id_carton,
                'id_sala' => $id_sala,
                'numero' => $carton['numero'],
                'precio' => $carton['precio']
            ];
        }
    }
    
    // Redirigimos de vuelta a la página de selección
    header("Location: seleccionar.php?sala=" . $id_sala);
    exit();
}

// Cuando el usuario quita un cartón
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'quitar') {
    $id_carton = $_POST['id_carton'];
    
    // Buscamos el cartón en la selección temporal
    foreach ($_SESSION['cartones_temp'] as $key => $carton) {
        if ($carton['id_carton'] == $id_carton) {
            // Lo eliminamos de la selección
            unset($_SESSION['cartones_temp'][$key]);
            break;
        }
    }
    
    // Reindexamos el array
    $_SESSION['cartones_temp'] = array_values($_SESSION['cartones_temp']);
    
    // Redirigimos de vuelta
    header("Location: seleccionar.php?sala=" . $_POST['id_sala']);
    exit();
}

// Cuando el usuario confirma la selección y pasa a login/registro
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'confirmar') {
    // Guardamos la URL de retorno para después del login/registro
    $_SESSION['redirect_after_auth'] = '../dashboard/panel_usuarios.php';
    
    // Si el usuario no está logueado, lo enviamos a la página de login
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php?cartones_pendientes=1");
    } else {
        // Si ya está logueado, lo enviamos directamente al panel de usuario
        // La transferencia de cartones temporales se hará en el panel
        header("Location: ../dashboard/panel_usuarios.php");
    }
    exit();
}
?>