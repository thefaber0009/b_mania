<?php
include("../includes/db.php");
session_start();

// NUEVO: Capturar parámetros de redirección desde URL
$redirect_type = isset($_GET['redirect']) ? $_GET['redirect'] : '';
$sala_id = isset($_GET['sala_id']) ? intval($_GET['sala_id']) : 0;

// Verificar si hay cartones pendientes en la sesión
$cartones_pendientes = isset($_GET['cartones_pendientes']) ? true : false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombres = $_POST['nombres'];
    $primer_apellido = $_POST['primer_apellido'];
    $tipo_documento = $_POST['tipo_documento'];
    $numero_documento = $_POST['numero_documento'];
    $telefono = $_POST['celular'];
    $correo = $_POST['correo'];
    $contrasena = password_hash($_POST['contrasena'], PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (nombres, primer_apellido, tipo_documento, numero_documento, telefono, correo, contrasena, rol) VALUES (?, ?, ?, ?, ?, ?, ?, 'usuario')");

    try {
        $stmt->execute([$nombres, $primer_apellido, $tipo_documento, $numero_documento, $telefono, $correo, $contrasena]);
        
        // Obtenemos el ID del usuario recién registrado
        $user_id = $pdo->lastInsertId();
        
        // Iniciamos la sesión para el nuevo usuario
        $_SESSION['user_id'] = $user_id;
        $_SESSION['nombre'] = $nombres . ' ' . $primer_apellido;
        $_SESSION['rol'] = 'usuario';
        $_SESSION['user'] = [
            'id' => $user_id,
            'nombre' => $nombres . ' ' . $primer_apellido,
            'role' => 'usuario'
        ];

        // Determinar redirección después del registro
        $redirect_url = '';
        
        // PRIORIDAD 1: Si viene desde una sala específica (NUEVO)
        if ($redirect_type === 'sala' && $sala_id > 0) {
            $redirect_url = "../juego/sala.php?id=" . $sala_id;
        }
        // PRIORIDAD 2: Si hay una URL de redirección guardada en la sesión
        elseif (isset($_SESSION['redirect_after_auth'])) {
            $redirect_url = $_SESSION['redirect_after_auth'];
            unset($_SESSION['redirect_after_auth']);
        }
        // PRIORIDAD 3: Redirección estándar
        else {
            $redirect_url = "../dashboard/panel_usuarios.php";
        }
        
        header("Location: $redirect_url");
        exit();
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $error = "Este correo ya está registrado. <a href='login.php"
                . ($redirect_type === 'sala' && $sala_id > 0 ? "?redirect=sala&sala_id=$sala_id" : "")
                . "'>Inicia sesión</a>";
        } else {
            $error = "Error al registrar: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro - Bingo Manía</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 1rem;
        }

        .register-container {
            background-color: #fff;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 420px;
        }

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .logo i {
            font-size: 2rem;
            color: #6366f1;
            margin-right: 10px;
        }

        .logo h2 {
            font-size: 1.5rem;
            color: #1f2937;
            font-weight: bold;
            margin: 0;
        }

        .form-control, .form-select {
            margin-bottom: 1rem;
            border-radius: 12px;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            border: none;
            width: 100%;
            padding: 12px;
            font-weight: 600;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
        }

        .redirect-link {
            text-align: center;
            margin-top: 1.5rem;
        }

        .redirect-link a {
            color: #6366f1;
            font-weight: 500;
            text-decoration: none;
        }

        .redirect-link a:hover {
            text-decoration: underline;
            color: #4f46e5;
        }

        .alert {
            border-radius: 12px;
            border: none;
            margin-bottom: 1rem;
        }

        /* NUEVO: Alerta para acceso a sala */
        .sala-alert {
            background: linear-gradient(45deg, #3b82f6, #2563eb);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            animation: slideIn 0.5s ease;
        }

        .sala-alert i {
            font-size: 1.2rem;
            margin-right: 8px;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .back-link {
            text-align: center;
            margin-top: 1rem;
        }

        .back-link a {
            color: #6b7280;
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s;
        }

        .back-link a:hover {
            color: #374151;
        }

        .back-link i {
            margin-right: 5px;
        }

        h4 {
            color: #1f2937;
            font-weight: 600;
        }

        @media (max-width: 576px) {
            .register-container {
                padding: 1.5rem;
            }

            .logo i {
                font-size: 1.8rem;
            }

            .logo h2 {
                font-size: 1.3rem;
            }

            .btn-primary {
                padding: 10px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>

<div class="register-container">
    <div class="logo">
        <i class="fas fa-dice"></i>
        <h2>Bingo Manía</h2>
    </div>

    <h4 class="text-center mb-3">Crear Cuenta</h4>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if ($redirect_type === 'sala' && $sala_id > 0): ?>
        <div class="sala-alert">
            <i class="fas fa-door-open"></i>
            <strong>¡Acceso a Sala de Bingo!</strong><br>
            Crea tu cuenta para acceder a la Sala #<?php echo $sala_id; ?> y comprar tus cartones.
        </div>
    <?php endif; ?>

    <?php if ($cartones_pendientes): ?>
        <div class="alert alert-info">
            <i class="fas fa-shopping-cart"></i>
            Tienes cartones seleccionados. Regístrate para continuar con tu compra.
        </div>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="nombres" class="form-control" placeholder="Nombres" required>
        <input type="text" name="primer_apellido" class="form-control" placeholder="Apellidos" required>

        <select name="tipo_documento" class="form-select" required>
            <option value="">Tipo de Documento</option>
            <option value="DNI">DNI</option>
            <option value="Cédula">Cédula</option>
            <option value="Pasaporte">Pasaporte</option>
        </select>

        <input type="text" name="numero_documento" class="form-control" placeholder="Número de Documento" required>
        <input type="tel" name="celular" class="form-control" placeholder="Número de Teléfono" required>
        <input type="email" name="correo" class="form-control" placeholder="Correo Electrónico" required>
        <input type="password" name="contrasena" class="form-control" placeholder="Contraseña (mínimo 6 caracteres)" required minlength="6">

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Registrarse
        </button>
    </form>

    <div class="redirect-link">
        ¿Ya tienes cuenta? 
        <a href="login.php<?php 
            $params = [];
            if ($redirect_type === 'sala' && $sala_id > 0) {
                $params[] = 'redirect=sala';
                $params[] = 'sala_id=' . $sala_id;
            }
            if ($cartones_pendientes) {
                $params[] = 'cartones_pendientes=1';
            }
            echo !empty($params) ? '?' . implode('&', $params) : '';
        ?>">
            <i class="fas fa-sign-in-alt"></i> Inicia sesión aquí
        </a>
    </div>

    <?php if ($redirect_type === 'sala'): ?>
    <div class="back-link">
        <a href="../salas/salas.php">
            <i class="fas fa-arrow-left"></i>Volver a las salas
        </a>
    </div>
    <?php endif; ?>
</div>

<script>
    // Validación básica del formulario
    document.querySelector('form').addEventListener('submit', function(e) {
        const password = document.querySelector('input[name="contrasena"]').value;
        
        if (password.length < 6) {
            e.preventDefault();
            alert('La contraseña debe tener al menos 6 caracteres');
        }
    });
</script>

</body>
</html>