<?php
require 'config.php';
require 'enviar_correo.php'; // Contiene la función enviarCorreoRecuperacion()

$mensaje = '';
$correo_enviado = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo']);

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "⚠️ Por favor, introduce un correo válido.";
    } else {
        $stmt = $conn->prepare("SELECT id, nombre FROM usuarios WHERE correo = ?");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows === 1) {
            $usuario = $resultado->fetch_assoc();
            $token = bin2hex(random_bytes(32));

            $guardar = $conn->prepare("UPDATE usuarios SET token_verificacion = ? WHERE id = ?");
            $guardar->bind_param("si", $token, $usuario['id']);
            $guardar->execute();

            // ENVÍO del CORREO
            enviarCorreoRecuperacion($correo, $token, $usuario['nombre']);

            $mensaje = "📧 Revisa tu correo. Te enviamos un enlace para restablecer tu contraseña.";
            $correo_enviado = true;
        } else {
            $mensaje = "❌ Correo no encontrado.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Recuperar Contraseña - MiParqueo</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background: linear-gradient(to right, #2ecc71, #27ae60);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1rem;
      color: #222;
    }
    .box {
      background: white;
      padding: 2.5rem;
      border-radius: 15px;
      box-shadow: 0 15px 35px rgba(0,0,0,0.1);
      max-width: 400px;
      width: 100%;
    }
    h3 {
      color: #155724;
      text-align: center;
    }
    .volver-link {
      display: block;
      margin-top: 1rem;
      color: #155724;
      text-align: center;
      text-decoration: none;
    }
    .volver-link:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>

<div class="box">
  <h3>🔐 Recuperar Contraseña</h3>

  <?php if ($mensaje): ?>
    <div class="alert alert-info"><?= $mensaje ?></div>
  <?php endif; ?>

  <?php if (!$correo_enviado): ?>
  <form method="POST">
    <label for="correo" class="form-label">Correo electrónico</label>
    <input type="email" name="correo" id="correo" class="form-control mb-3" required placeholder="ejemplo@correo.com">
    <button type="submit" class="btn btn-success w-100 fw-bold">Enviar enlace</button>
  </form>
  <?php endif; ?>

  <a href="login.php" class="volver-link">← Volver al inicio de sesión</a>
</div>

</body>
</html>
