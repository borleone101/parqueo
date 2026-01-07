<?php
require_once 'config.php';
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $clave = $_POST['clave'] ?? '';

    if (empty($correo) || empty($clave)) {
        $error = "⚠️ Ingresa ambos campos.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "⚠️ Correo inválido.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE correo = ? LIMIT 1");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $usuario = $resultado->fetch_assoc();

        if ($usuario) {
            if (!$usuario['verificado']) {
                $error = "⛔ Tu cuenta aún no ha sido verificada por correo.";
            } elseif (!$usuario['activo']) {
                $error = "⚠️ Tu cuenta está inactiva. Contacta al soporte.";
            } elseif (password_verify($clave, $usuario['clave'])) {
                // Guardar sesión
                $_SESSION['usuario'] = [
                    'id' => $usuario['id'],
                    'nombre' => $usuario['nombre'],
                    'correo' => $usuario['correo'],
                    'rol' => $usuario['rol']
                ];

                // Redireccionar según rol
                if ($usuario['rol'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: usuarios/dashboard.php");
                }
                exit;
            } else {
                $error = "❌ Contraseña incorrecta.";
            }
        } else {
            $error = "❌ Correo no registrado.";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Iniciar Sesión - Parqueo</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  
  <!-- Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      background: linear-gradient(to right, #00b894, #55efc4);
      font-family: 'Segoe UI', sans-serif;
      margin: 0;
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .container {
      max-width: 500px;
      width: 100%;
      padding: 20px;
    }

    .card {
      padding: 30px;
      border-radius: 12px;
      background: #fff;
      box-shadow: 0 0 20px rgba(0,0,0,0.1);
    }

    .btn-custom {
      background-color: #00b894;
      color: white;
      font-weight: bold;
    }

    .btn-custom:hover {
      background-color: #019875;
    }

    .position-relative {
      position: relative;
    }

    .password-toggle {
      position: absolute;
      top: 50%;
      right: 15px;
      transform: translateY(-50%);
      cursor: pointer;
      color: #aaa;
    }

    .links {
      display: flex;
      justify-content: space-between;
      margin-top: 15px;
      font-size: 0.9rem;
    }

    .links a {
      color: #019875;
      text-decoration: none;
      transition: color 0.3s ease;
    }

    .links a:hover {
      color: #017a58;
      text-decoration: underline;
    }
  </style>
</head>
<body>

<div class="container">
  <div class="card">
    <h3 class="text-center mb-4">🔐 Iniciar Sesión</h3>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger text-center"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <div class="mb-3">
        <input type="email" name="correo" class="form-control" placeholder="Correo electrónico" required>
      </div>

      <div class="mb-3 position-relative">
        <input type="password" name="clave" id="clave" class="form-control" placeholder="Contraseña" required>
        <i class="bi bi-eye-slash password-toggle" id="toggleClave" title="Mostrar/Ocultar contraseña"></i>
      </div>
      

      <button type="submit" class="btn btn-custom w-100 mb-3">Entrar</button>

      <div class="links">
        <a href="recuperar.php">¿Olvidaste tu contraseña?</a>
        <a href="registro.php">Registrarse</a>
      </div>
    </form>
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
