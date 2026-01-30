<?php
session_start();
include("../includes/db.php");
include("../includes/cartones_persistence.php");

// NUEVO: Capturar parámetros de redirección desde URL
$redirect_type = isset($_GET['redirect']) ? $_GET['redirect'] : '';
$sala_id = isset($_GET['sala_id']) ? intval($_GET['sala_id']) : 0;

// Verificar si hay cartones pendientes en la sesión
$cartones_pendientes = isset($_GET['cartones_pendientes']) ? true : false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $correo = $_POST['correo'];
    $contrasena = $_POST['contrasena'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE correo = ?");
    $stmt->execute([$correo]);
    $user = $stmt->fetch();

    if ($user && password_verify($contrasena, $user['contrasena'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nombre'] = $user['nombres'] . ' ' . $user['primer_apellido'];
        $_SESSION['rol'] = $user['rol'];
        $_SESSION['user'] = [
            'id' => $user['id'],
            'nombre' => $user['nombres'] . ' ' . $user['primer_apellido'],
            'role' => $user['rol']
        ];

        // *** FUNCIONALIDAD EXISTENTE: Transferir cartones temporales ***
        try {
            $persistence = obtenerInstanciaPersistencia();
            $cartones_transferidos = $persistence->transferirCartonesAUsuario($user['id'], session_id());
            
            if ($cartones_transferidos && count($cartones_transferidos) > 0) {
                $_SESSION['cartones_transferidos'] = count($cartones_transferidos);
                $_SESSION['mensaje_cartones'] = "Se han transferido " . count($cartones_transferidos) . " cartones a tu cuenta.";
            }
        } catch (Exception $e) {
            error_log("Error transfiriendo cartones en login: " . $e->getMessage());
        }

        // Determinar redirección
        $redirect_url = '';
        
        // PRIORIDAD 1: Si viene desde una sala específica (NUEVO)
        if ($redirect_type === 'sala' && $sala_id > 0) {
            $redirect_url = "../juego/sala.php?id=" . $sala_id;
        }
        // PRIORIDAD 2: Si hay una URL de redirección específica guardada
        elseif (isset($_SESSION['redirect_after_auth'])) {
            $redirect_url = $_SESSION['redirect_after_auth'];
            unset($_SESSION['redirect_after_auth']);
        }
        // PRIORIDAD 3: Si hay cartones pendientes, ir al panel de usuario para mostrarlos
        elseif ($cartones_pendientes || (isset($_SESSION['cartones_transferidos']) && $_SESSION['cartones_transferidos'] > 0)) {
            $redirect_url = "../dashboard/panel_usuarios.php?seccion=cartones";
        }
        // PRIORIDAD 4: Redirección estándar por rol
        else {
            if ($user['rol'] === 'admin') {
                $redirect_url = "../dashboard/dashboard.php";
            } else {
                $redirect_url = "../dashboard/panel_usuarios.php";
            }
        }
        
        header("Location: $redirect_url");
        exit;
    } else {
        $error = "Correo o contraseña incorrectos.";
    }
}

// Verificar si hay cartones temporales en esta sesión
$cartones_en_sesion = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM cartones_temporales WHERE session_id = ? AND expira_en > NOW()");
    $stmt->execute([session_id()]);
    $resultado = $stmt->fetch();
    $cartones_en_sesion = $resultado['total'] ?? 0;
} catch (Exception $e) {
    error_log("Error verificando cartones en sesión: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - Bingo Manía</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
body {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
    padding: 20px;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    box-sizing: border-box;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.login-container {
    background-color: #fff;
    padding: 2.5rem;
    border-radius: 16px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
    width: 100%;
    max-width: 420px;
    backdrop-filter: blur(10px);
    animation: fadeInUp 0.5s ease;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.logo {
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 10px;
}

.logo i {
    font-size: 2.5rem;
    color: #6366f1;
    margin-right: 10px;
}

.logo h2 {
    font-weight: 700;
    color: #1f2937;
    margin: 0;
    font-size: 1.8rem;
}

.form-label {
    font-weight: 500;
    color: #374151;
    margin-bottom: 8px;
    font-size: 0.95rem;
}

.form-control {
    border-radius: 12px;
    padding: 12px 16px;
    border: 2px solid #e5e7eb;
    transition: all 0.3s ease;
    font-size: 1rem;
}

.form-control:focus {
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    outline: none;
}

.btn-primary {
    background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
    border: none;
    border-radius: 12px;
    padding: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
    font-size: 1rem;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
}

.btn-primary:active {
    transform: translateY(0);
}

.cartones-alert {
    background: linear-gradient(45deg, #10b981, #059669);
    color: white;
    border: none;
    border-radius: 12px;
    padding: 1rem;
    margin-bottom: 1.5rem;
    animation: pulse 2s infinite;
}

.cartones-alert i {
    font-size: 1.2rem;
    margin-right: 8px;
}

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

.link {
    color: #6366f1;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.3s;
}

.link:hover {
    text-decoration: underline;
    color: #4f46e5;
}

.alert {
    border-radius: 12px;
    border: none;
}

.form-check-input:checked {
    background-color: #6366f1;
    border-color: #6366f1;
}

.text-center {
    margin-top: 1.5rem;
}

@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(16, 185, 129, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
    }
}

.countdown-timer {
    font-size: 0.85rem;
    color: rgba(255, 255, 255, 0.9);
    text-align: center;
    margin-top: 0.5rem;
}

.timer-expired {
    color: #fee2e2;
    font-weight: 600;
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
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.back-link a:hover {
    color: #374151;
}

.back-link i {
    margin-right: 5px;
}

/* RESPONSIVE STYLES */
@media (max-width: 576px) {
    body {
        padding: 15px;
    }

    .login-container {
        padding: 1.5rem;
        border-radius: 12px;
    }

    .logo {
        margin-bottom: 1.5rem;
    }

    .logo i {
        font-size: 2rem;
    }

    .logo h2 {
        font-size: 1.4rem;
    }

    .form-control {
        padding: 10px 14px;
        font-size: 0.95rem;
    }

    .btn-primary {
        padding: 10px;
        font-size: 0.95rem;
    }

    .form-label {
        font-size: 0.9rem;
    }

    .cartones-alert,
    .sala-alert {
        padding: 0.8rem;
        font-size: 0.9rem;
    }

    .cartones-alert i,
    .sala-alert i {
        font-size: 1rem;
    }

    .text-center {
        font-size: 0.9rem;
        margin-top: 1rem;
    }

    .back-link a {
        font-size: 0.85rem;
    }

    .alert {
        font-size: 0.9rem;
    }
}

@media (max-width: 400px) {
    body {
        padding: 10px;
    }

    .login-container {
        padding: 1.25rem;
    }

    .logo i {
        font-size: 1.8rem;
    }

    .logo h2 {
        font-size: 1.2rem;
    }

    .form-control {
        padding: 9px 12px;
        font-size: 0.9rem;
    }

    .btn-primary {
        padding: 9px;
        font-size: 0.9rem;
    }

    .form-label {
        font-size: 0.85rem;
    }

    .cartones-alert,
    .sala-alert {
        padding: 0.7rem;
        font-size: 0.85rem;
    }

    .countdown-timer {
        font-size: 0.8rem;
    }

    .text-center {
        font-size: 0.85rem;
    }
}

@media (min-width: 577px) and (max-width: 768px) {
    .login-container {
        max-width: 450px;
        padding: 2rem;
    }
}

@media (max-height: 700px) {
    body {
        padding: 10px;
    }

    .login-container {
        margin: 10px 0;
    }

    .logo {
        margin-bottom: 1rem;
    }

    .logo i {
        font-size: 2rem;
    }

    .logo h2 {
        font-size: 1.5rem;
    }

    .form-control {
        padding: 10px 14px;
    }

    .mb-3 {
        margin-bottom: 0.75rem !important;
    }

    .btn-primary {
        padding: 10px;
    }

    .cartones-alert,
    .sala-alert {
        padding: 0.7rem;
        margin-bottom: 1rem;
    }
}

@media (max-height: 500px) and (orientation: landscape) {
    body {
        padding: 5px;
    }

    .login-container {
        padding: 1rem;
        max-width: 600px;
    }

    .logo {
        margin-bottom: 0.5rem;
    }

    .logo i {
        font-size: 1.5rem;
    }

    .logo h2 {
        font-size: 1.2rem;
    }

    .form-control,
    .btn-primary {
        padding: 8px 12px;
        font-size: 0.9rem;
    }

    .mb-3 {
        margin-bottom: 0.5rem !important;
    }

    .cartones-alert,
    .sala-alert {
        padding: 0.6rem;
        font-size: 0.85rem;
        margin-bottom: 0.75rem;
    }

    .text-center {
        margin-top: 0.75rem;
        font-size: 0.85rem;
    }

    .form-label {
        font-size: 0.85rem;
        margin-bottom: 4px;
    }
}
        
    </style>
</head>
<body>

    <div class="login-container">
        <div class="logo">
            <i class="fas fa-dice"></i>
            <h2>Bingo Manía</h2>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['registro'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                ¡Registro exitoso! Inicia sesión.
            </div>
        <?php endif; ?>

        <?php if ($redirect_type === 'sala' && $sala_id > 0): ?>
            <div class="sala-alert">
                <i class="fas fa-door-open"></i>
                <strong>¡Acceso a Sala de Bingo!</strong><br>
                Inicia sesión para acceder a la Sala #<?php echo $sala_id; ?> y comprar tus cartones.
            </div>
        <?php endif; ?>

        <?php if ($cartones_pendientes || $cartones_en_sesion > 0): ?>
            <div class="cartones-alert">
                <i class="fas fa-shopping-cart"></i>
                <strong>¡Cartones Guardados!</strong><br>
                Tienes <?php echo $cartones_en_sesion; ?> cartones seleccionados esperándote.
                <div class="countdown-timer">
                    Expiran en: <span id="countdown">--:--</span>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label for="correo" class="form-label">
                    <i class="fas fa-envelope"></i> Correo Electrónico
                </label>
                <input type="email" name="correo" class="form-control" id="correo" 
                       placeholder="Ingresa tu correo" required autofocus>
            </div>

            <div class="mb-3">
                <label for="contrasena" class="form-label">
                    <i class="fas fa-lock"></i> Contraseña
                </label>
                <input type="password" name="contrasena" class="form-control" id="contrasena" 
                       placeholder="Ingresa tu contraseña" required>
            </div>

            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="recordarme">
                <label class="form-check-label" for="recordarme">
                    Recordarme
                </label>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                <i class="fas fa-sign-in-alt"></i> Ingresar
            </button>

             <div class="text-center">
                Recuperar
                <a href="recuperar_password.php<?php 
                    $params = [];
                    if ($redirect_type === 'sala' && $sala_id > 0) {
                        $params[] = 'redirect=sala';
                        $params[] = 'sala_id=' . $sala_id;
                    }
                    if ($cartones_pendientes || $cartones_en_sesion > 0) {
                        $params[] = 'cartones_pendientes=1';
                    }
                    echo !empty($params) ? '?' . implode('&', $params) : '';
                ?>" class="link">
                    <i class="fas fa-key"></i> Contraseña
                </a>
            </div>

            <div class="text-center">
                ¿No tienes cuenta? 
                <a href="register.php<?php 
                    $params = [];
                    if ($redirect_type === 'sala' && $sala_id > 0) {
                        $params[] = 'redirect=sala';
                        $params[] = 'sala_id=' . $sala_id;
                    }
                    if ($cartones_pendientes || $cartones_en_sesion > 0) {
                        $params[] = 'cartones_pendientes=1';
                    }
                    echo !empty($params) ? '?' . implode('&', $params) : '';
                ?>" class="link">
                    <i class="fas fa-user-plus"></i> Registrarse
                </a>
            </div>

            <?php if ($cartones_en_sesion > 0): ?>
            <div class="text-center mt-2">
                <small class="text-muted">
                    Al iniciar sesión, tus cartones se transferirán automáticamente a tu cuenta.
                </small>
            </div>
            <?php endif; ?>

            <?php if ($redirect_type === 'sala'): ?>
            <div class="back-link">
                <a href="../salas/salas.php">
                    <i class="fas fa-arrow-left"></i>Volver a las salas
                </a>
            </div>
            <?php endif; ?>
        </form>
    </div>

    <script>
        // Countdown timer para cartones temporales
        <?php if ($cartones_en_sesion > 0): ?>
        function updateCountdown() {
            fetch('../api/check_temp_cartones.php')
                .then(response => response.json())
                .then(data => {
                    if (data.tiempo_restante) {
                        const minutos = Math.floor(data.tiempo_restante / 60);
                        const segundos = data.tiempo_restante % 60;
                        document.getElementById('countdown').textContent = 
                            `${minutos.toString().padStart(2, '0')}:${segundos.toString().padStart(2, '0')}`;
                        
                        if (data.tiempo_restante <= 60) {
                            document.getElementById('countdown').classList.add('timer-expired');
                        }
                    } else {
                        document.getElementById('countdown').textContent = 'Expirado';
                        document.getElementById('countdown').classList.add('timer-expired');
                    }
                })
                .catch(error => {
                    console.log('Error checking cartones:', error);
                });
        }

        // Actualizar cada 30 segundos
        updateCountdown();
        setInterval(updateCountdown, 30000);
        <?php endif; ?>

        // Auto-focus en el campo de correo si está vacío
        document.addEventListener('DOMContentLoaded', function() {
            const correoInput = document.getElementById('correo');
            if (correoInput.value === '') {
                correoInput.focus();
            }
        });
    </script>

</body>
</html>