<?php 
session_start();
require 'config.php';

$message = "";
$redirect = false;

// Verificar que se reciba el token por GET
if (!isset($_GET['token'])) {
    $message = "❌ Token no proporcionado.";
} else {
    // Limpiar token recibido
    $token = $conn->real_escape_string($_GET['token']);

    // Buscar usuario con token de verificación válido y que no esté activo
    $sql = "SELECT id, activo FROM usuarios WHERE token_verificacion = '$token' LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $result->num_rows == 1) {
        $row = $result->fetch_assoc();

        if ($row['activo'] == 0) {
            $usuario_id = $row['id'];

            // Actualizar usuario: activo y verificado, limpiar token
            $sqlUpdate = "UPDATE usuarios SET activo = 1, verificado = 1, token_verificacion = NULL WHERE id = $usuario_id";

            if ($conn->query($sqlUpdate) === TRUE) {
                $message = "✅ ¡Cuenta verificada con éxito! Serás redirigido al inicio de sesión.";
                $redirect = true;
            } else {
                $message = "❌ Ocurrió un error al activar la cuenta. Intenta más tarde.";
            }
        } else {
            $message = "⚠️ Esta cuenta ya fue verificada anteriormente. Serás redirigido.";
            $redirect = true;
        }
    } else {
        $message = "❌ Token inválido o expirado. Solicita uno nuevo.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Verificación de Cuenta</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(to right, #00b894, #55efc4);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #222;
        }
        .container {
            background: rgba(255, 255, 255, 0.95);
            padding: 2.5rem 2rem;
            border-radius: 20px;
            text-align: center;
            width: 90%;
            max-width: 420px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            animation: fadeIn 0.7s ease-in-out;
            user-select: none;
        }
        .container h1 {
            font-size: 1.8rem;
            margin-bottom: 1rem;
            color: #006644;
        }
        .container p {
            font-size: 1.05rem;
            line-height: 1.5;
            margin-bottom: 2rem;
        }
        .btn-link {
            display: inline-block;
            padding: 0.5rem 1.5rem;
            font-weight: 600;
            color: #00b894;
            border: 2px solid #00b894;
            border-radius: 8px;
            text-decoration: none;
            transition: background-color 0.3s, color 0.3s;
            cursor: pointer;
        }
        .btn-link:hover,
        .btn-link:focus {
            background-color: #00b894;
            color: white;
            outline: none;
        }
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @media (max-width: 500px) {
            .container {
                padding: 2rem 1.5rem;
            }
            .container h1 {
                font-size: 1.5rem;
            }
            .container p {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <main class="container" role="main" aria-live="polite" aria-atomic="true">
        <h1>🔐 Verificación de Cuenta</h1>
        <p><?php echo htmlspecialchars($message); ?></p>
        <a href="login.php" class="btn-link" tabindex="0" aria-label="Volver al inicio de sesión">← Volver al inicio de sesión</a>
    </main>

    <?php if ($redirect): ?>
    <script>
        setTimeout(() => {
            window.location.href = "login.php";
        }, 4000);
    </script>
    <?php endif; ?>
</body>
</html>
