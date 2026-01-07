<?php
require 'config.php';
require 'enviar_correo.php';

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $correo = trim($_POST['correo']);
    $clave_sin_encriptar = trim($_POST['clave']);
    $clave = password_hash($clave_sin_encriptar, PASSWORD_BCRYPT);
    $token = bin2hex(random_bytes(16));

    if (empty($nombre) || empty($correo) || empty($clave_sin_encriptar)) {
        $error = "❌ Todos los campos son obligatorios.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE correo = ?");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "❌ El correo ya está registrado.";
        } else {
            $stmt = $conn->prepare("INSERT INTO usuarios (nombre, correo, clave, rol, token_verificacion, activo, verificado) VALUES (?, ?, ?, 'usuario', ?, 0, 0)");
            $stmt->bind_param("ssss", $nombre, $correo, $clave, $token);

            if ($stmt->execute()) {
                enviarCorreoVerificacion($correo, $token, $nombre);
                $success = "✅ Registro exitoso. Revisa tu correo para activar tu cuenta.";
            } else {
                $error = "❌ Error al registrar usuario. Intenta nuevamente.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro - Parqueo</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(to right, #2ecc71, #27ae60);
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
        }
        .container {
            max-width: 500px;
            width: 100%;
            padding: 20px;
        }
        .card {
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 0 25px rgba(0,0,0,0.15);
            background: #fff;
        }
        .btn-custom {
            background-color: #2ecc71;
            color: white;
            font-weight: bold;
        }
        .btn-custom:hover {
            background-color: #27ae60;
        }
        .position-relative {
            position: relative;
        }
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #aaa;
        }
        .links {
            margin-top: 15px;
            font-size: 0.9rem;
            text-align: center;
        }
        .links a {
            color: #27ae60;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .links a:hover {
            color: #1e8449;
            text-decoration: underline;
        }
        .alert {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <h3 class="text-center mb-4">📝 Crear Cuenta</h3>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php elseif ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <div class="mb-3">
                <input type="text" name="nombre" class="form-control" placeholder="Nombre completo" required>
            </div>
            <div class="mb-3">
                <input type="email" name="correo" class="form-control" placeholder="Correo electrónico" required>
            </div>
            <div class="mb-3 position-relative">
                <input type="password" name="clave" id="clave" class="form-control" placeholder="Contraseña" required>
                <i class="bi bi-eye-slash password-toggle" id="toggleClave" title="Mostrar/Ocultar contraseña"></i>
            </div>
            <button type="submit" class="btn btn-custom w-100 mb-3">Registrarse</button>
        </form>
        <div class="links">
            <a href="login.php">← Ya tengo cuenta</a>
        </div>
    </div>
</div>

<script>
    const toggleClave = document.getElementById('toggleClave');
    const claveInput = document.getElementById('clave');

    toggleClave.addEventListener('click', () => {
        const tipo = claveInput.getAttribute('type') === 'password' ? 'text' : 'password';
        claveInput.setAttribute('type', tipo);
        toggleClave.classList.toggle('bi-eye');
        toggleClave.classList.toggle('bi-eye-slash');
    });
</script>

</body>
</html>
