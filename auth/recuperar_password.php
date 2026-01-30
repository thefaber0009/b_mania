<?php
session_start();
include("../includes/db.php");

$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $correo = filter_var($_POST['correo'], FILTER_SANITIZE_EMAIL);
    
    // Validar que el correo existe
    $stmt = $pdo->prepare("SELECT id, nombres, primer_apellido FROM users WHERE correo = ?");
    $stmt->execute([$correo]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Generar token único
        $token = bin2hex(random_bytes(32));
        $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Guardar token en la base de datos
        $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token, expira_en, creado_en) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$user['id'], $token, $expira]);
        
        // Crear el enlace de recuperación
        $enlace = "http://" . $_SERVER['HTTP_HOST'] . "/auth/resetear_password.php?token=" . $token;
        
        // Configurar el correo
        $asunto = "Recuperación de Contraseña - Bingo en Línea";
        $nombre_completo = $user['nombres'] . ' ' . $user['primer_apellido'];
        
        $mensaje_correo = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f4f4f4; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: white; padding: 30px; border-radius: 0 0 10px 10px; }
                .button { display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🎲 Bingo en Línea</h1>
                </div>
                <div class='content'>
                    <h2>Hola, {$nombre_completo}</h2>
                    <p>Recibimos una solicitud para restablecer la contraseña de tu cuenta.</p>
                    <p>Haz clic en el siguiente botón para crear una nueva contraseña:</p>
                    <p style='text-align: center;'>
                        <a href='{$enlace}' class='button'>Restablecer Contraseña</a>
                    </p>
                    <p>O copia y pega este enlace en tu navegador:</p>
                    <p style='word-break: break-all; background: #f4f4f4; padding: 10px; border-radius: 5px;'>{$enlace}</p>
                    <p><strong>Este enlace expirará en 1 hora.</strong></p>
                    <p>Si no solicitaste restablecer tu contraseña, puedes ignorar este correo.</p>
                </div>
                <div class='footer'>
                    <p>© 2025 Bingo en Línea. Todos los derechos reservados.</p>
                    <p>Este es un correo automático, por favor no respondas a este mensaje.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        // Headers para correo HTML
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: Bingo en Línea <noreply@bingoenlinea.com>" . "\r\n";
        
        // Enviar el correo
        if (mail($correo, $asunto, $mensaje_correo, $headers)) {
            $mensaje = "¡Correo enviado! Revisa tu bandeja de entrada y sigue las instrucciones.";
            $tipo_mensaje = 'success';
        } else {
            $mensaje = "Error al enviar el correo. Por favor, intenta nuevamente.";
            $tipo_mensaje = 'danger';
        }
    } else {
        // Por seguridad, no revelamos si el correo existe o no
        $mensaje = "Si el correo existe en nuestra base de datos, recibirás un enlace de recuperación.";
        $tipo_mensaje = 'info';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - Bingo en Línea</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .recovery-container {
            background-color: #fff;
            padding: 2.5rem;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 500px;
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
        }

        .logo h2 {
            font-weight: 700;
            color: #1f2937;
            margin: 0;
            font-size: 1.8rem;
        }

        .info-box {
            background: linear-gradient(135deg, #e0e7ff 0%, #ddd6fe 100%);
            border-left: 4px solid #6366f1;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .info-box i {
            color: #6366f1;
            margin-right: 10px;
            font-size: 1.2rem;
        }

        .info-box p {
            margin: 0;
            color: #4b5563;
            font-size: 0.95rem;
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
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .alert {
            border-radius: 12px;
            border: none;
            margin-bottom: 20px;
        }

        .back-links {
            text-align: center;
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .back-links a {
            color: #6366f1;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .back-links a:hover {
            color: #4f46e5;
            text-decoration: underline;
        }

        h4 {
            color: #1f2937;
            font-weight: 600;
            text-align: center;
            margin-bottom: 1.5rem;
        }

        /* RESPONSIVE */
        @media (max-width: 576px) {
            body {
                padding: 15px;
            }

            .recovery-container {
                padding: 1.5rem;
            }

            .logo i {
                font-size: 2rem;
            }

            .logo h2 {
                font-size: 1.4rem;
            }

            h4 {
                font-size: 1.2rem;
            }

            .form-control,
            .btn-primary {
                padding: 10px 14px;
                font-size: 0.95rem;
            }

            .info-box {
                padding: 12px;
                font-size: 0.9rem;
            }

            .info-box i {
                font-size: 1rem;
            }
        }

        @media (max-width: 400px) {
            .recovery-container {
                padding: 1.25rem;
            }

            .logo i {
                font-size: 1.8rem;
            }

            .logo h2 {
                font-size: 1.2rem;
            }

            h4 {
                font-size: 1.1rem;
            }

            .form-control,
            .btn-primary {
                padding: 9px 12px;
                font-size: 0.9rem;
            }
        }

        @media (max-height: 700px) {
            body {
                padding: 10px;
            }

            .recovery-container {
                margin: 10px 0;
                padding: 1.5rem;
            }

            .logo {
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body>

<div class="recovery-container">
    <div class="logo">
        <i class="fas fa-key"></i>
        <h2>Recuperar Contraseña</h2>
    </div>

    <h4>¿Olvidaste tu contraseña?</h4>

    <?php if (!empty($mensaje)): ?>
        <div class="alert alert-<?php echo $tipo_mensaje; ?>">
            <i class="fas fa-<?php echo $tipo_mensaje === 'success' ? 'check-circle' : ($tipo_mensaje === 'danger' ? 'exclamation-triangle' : 'info-circle'); ?>"></i>
            <?php echo $mensaje; ?>
        </div>
    <?php endif; ?>

    <?php if ($tipo_mensaje !== 'success'): ?>
    <div class="info-box">
        <i class="fas fa-info-circle"></i>
        <p>Ingresa tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña.</p>
    </div>

    <form method="POST">
        <div class="mb-3">
            <label for="correo" class="form-label">
                <i class="fas fa-envelope"></i> Correo Electrónico
            </label>
            <input type="email" name="correo" class="form-control" id="correo" 
                   placeholder="correo@ejemplo.com" required autofocus>
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-paper-plane"></i> Enviar Enlace de Recuperación
        </button>
    </form>
    <?php endif; ?>

    <div class="back-links">
        <a href="login.php">
            <i class="fas fa-arrow-left"></i> Volver al Login
        </a>
        <?php if ($tipo_mensaje === 'success'): ?>
        <small class="text-muted">
            ¿No recibiste el correo? Revisa tu carpeta de spam o 
            <a href="recuperar_password.php">intenta nuevamente</a>
        </small>
        <?php endif; ?>
    </div>
</div>

</body>
</html>