<?php
require 'config.php';

$token = $_GET['token'] ?? '';
$mensaje = '';
$mostrar_formulario = false;

function limpiarToken($token) {
    // Solo permitimos caracteres hexadecimales para evitar inyección
    return preg_replace('/[^a-f0-9]/', '', $token);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = limpiarToken($_POST['token'] ?? '');
    $nueva_clave_raw = $_POST['nueva_clave'] ?? '';

    if (strlen($nueva_clave_raw) < 6) {
        $mensaje = "⚠️ La contraseña debe tener al menos 6 caracteres.";
        $mostrar_formulario = true;
    } else {
        $nueva_clave = password_hash($nueva_clave_raw, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE token_verificacion = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows === 1) {
            $usuario = $resultado->fetch_assoc();

            // Actualizar contraseña y limpiar token para evitar reutilización
            $stmt2 = $conn->prepare("UPDATE usuarios SET clave = ?, token_verificacion = NULL WHERE id = ?");
            $stmt2->bind_param("si", $nueva_clave, $usuario['id']);
            $stmt2->execute();

            // Aquí podrías registrar un log o enviar notificación al usuario

            $mensaje = "✅ Contraseña actualizada correctamente. <a href='login.php' class='link-success fw-bold'>Inicia sesión</a>";
            $mostrar_formulario = false;
        } else {
            $mensaje = "❌ Token inválido o expirado.";
        }
    }
} else if (!empty($token)) {
    $token = limpiarToken($token);

    // Validar que el token exista y es válido
    $stmt = $conn->prepare("SELECT id FROM usuarios WHERE token_verificacion = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 1) {
        $mostrar_formulario = true;
    } else {
        $mensaje = "❌ Token no válido o ya utilizado.";
    }
} else {
    $mensaje = "❌ Token no proporcionado.";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Restablecer Contraseña</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      background: linear-gradient(to right, #2ecc71, #27ae60);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #222;
      padding: 1rem;
    }
    .box {
      background: rgba(255,255,255,0.95);
      padding: 2.5rem 2rem;
      border-radius: 15px;
      box-shadow: 0 15px 35px rgba(0,0,0,0.1);
      max-width: 400px;
      width: 100%;
      animation: fadeIn 0.7s ease-in-out;
    }
    h3 {
      color: #155724;
      margin-bottom: 1.5rem;
      text-align: center;
    }
    .password-toggle {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      color: #aaa;
      user-select: none;
    }
    .position-relative {
      position: relative;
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
  </style>
</head>
<body>

<div class="box" role="main" aria-live="polite" aria-atomic="true">
  <h3>🔐 Nueva Contraseña</h3>

  <?php if ($mensaje): ?>
    <div class="alert alert-info"><?= $mensaje ?></div>
  <?php endif; ?>

  <?php if ($mostrar_formulario): ?>
  <form method="POST" novalidate>
    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>" />

    <div class="mb-3 position-relative">
      <input 
        type="password" 
        name="nueva_clave" 
        id="nueva_clave" 
        class="form-control" 
        placeholder="Nueva contraseña (mín. 6 caracteres)" 
        required 
        minlength="6" 
        aria-describedby="passwordHelp" />
      <i id="togglePassword" class="bi bi-eye-slash password-toggle" title="Mostrar / Ocultar contraseña" tabindex="0" role="button" aria-pressed="false"></i>
    </div>

    <button type="submit" class="btn btn-success w-100 fw-bold">Actualizar</button>
  </form>
  <?php else: ?>
    <div class="text-center mt-3">
      <a href="login.php" class="btn btn-outline-light">← Volver al inicio de sesión</a>
    </div>
  <?php endif; ?>
</div>

<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />

<script>
  const togglePassword = document.getElementById('togglePassword');
  const passwordInput = document.getElementById('nueva_clave');

  togglePassword.addEventListener('click', () => {
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);
    togglePassword.classList.toggle('bi-eye');
    togglePassword.classList.toggle('bi-eye-slash');

    // Update aria-pressed
    const pressed = togglePassword.getAttribute('aria-pressed') === 'true';
    togglePassword.setAttribute('aria-pressed', !pressed);
  });

  togglePassword.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      togglePassword.click();
    }
  });
</script>

</body>
</html>
