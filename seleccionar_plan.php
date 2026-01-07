<?php
session_start();
require 'db.php';
require 'enviar_correo.php'; // Asegúrate de incluir este archivo

if (!isset($_SESSION['usuario_temporal'])) {
    header('Location: login.php');
    exit;
}

$usuario_id = $_SESSION['usuario_temporal'];
$error = '';
$plan_seleccionado = null;
$monto = 0.00;

// Obtener los planes disponibles
$stmt = $conn->prepare("SELECT id, nombre, descripcion, precio FROM planes");
$stmt->execute();
$planes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plan_id = isset($_POST['plan_id']) ? (int)$_POST['plan_id'] : 0;
    $plan_seleccionado = $plan_id;

    // Verificar que el plan existe
    $stmt = $conn->prepare("SELECT id, nombre, descripcion, precio FROM planes WHERE id = ?");
    $stmt->bind_param('i', $plan_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $plan = $res->fetch_assoc();

        if ($plan['precio'] == 0) {
            // Plan Básico: redirigir a completar perfil
            $stmt = $conn->prepare("UPDATE usuarios SET id_plan = ?, activo = 1 WHERE id = ?");
            $stmt->bind_param('ii', $plan_id, $usuario_id);
            $stmt->execute();

            // Enviar correo de bienvenida
            enviarCorreoBienvenida($usuario['correo'], $usuario['nombre'], $plan);

            // Redirigir a completar perfil
            header('Location: completar_perfil.php');
            exit;
        } else {
            // Plan Pro o Premium: guardar en sesión para usar en JS PayPal
            $_SESSION['plan_id'] = $plan['id'];
            $_SESSION['monto'] = $plan['precio'];

            // No hacer redirección, simplemente continuar en la misma página
        }
    } else {
        $error = "Plan no válido seleccionado.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Seleccionar Plan</title>
<script src="https://www.paypal.com/sdk/js?client-id=AQ6yi5k4YOEsn5HfzACpdQ88SyrxaTpkTvUn2c3bB_3S67PZCkbb6fpmoNcKAx8OGy7jl8nh2Yo2ItAc&currency=USD"></script>
<style>
  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f7f9fc;
    margin: 0;
    padding: 2rem 1rem;
    color: #333;
  }

  .container {
    max-width: 1000px;
    margin: auto;
    background: #fff;
    padding: 2rem 3rem;
    border-radius: 15px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.12);
  }

  h2 {
    text-align: center;
    margin-bottom: 2rem;
    font-weight: 700;
    font-size: 2.2rem;
    color: #222;
  }

  form {
    display: flex;
    flex-direction: column;
    gap: 2rem;
  }

  .plans-wrapper {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
    margin-bottom: 2rem;
  }

  .plan-card {
    background: #fafafa;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    padding: 2rem 1.5rem 2.5rem;
    cursor: pointer;
    border: 3px solid transparent;
    transition: border-color 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
    position: relative;
    display: flex;
    flex-direction: column;
    user-select: none;
    min-width: 0;
  }

  .plan-card:hover {
    border-color: #667eea;
    box-shadow: 0 12px 30px rgba(102, 126, 234, 0.35);
    background: #f0f4ff;
  }

  .plan-name {
    font-size: 1.6rem;
    font-weight: 700;
    margin-bottom: 0.8rem;
  }

  .plan-price {
    font-size: 2rem;
    color: #444;
    font-weight: 800;
    margin-bottom: 1rem;
  }

  .plan-description {
    font-size: 1rem;
    color: #666;
    margin-bottom: 1.2rem;
    min-height: 70px;
    line-height: 1.3;
    flex-grow: 1;
  }

  .plan-features {
    list-style: none;
    padding: 0;
    color: #444;
    font-weight: 600;
    margin-bottom: 0;
  }

  .plan-features li {
    margin-bottom: 0.6rem;
    padding-left: 26px;
    position: relative;
    font-size: 0.95rem;
  }

  .plan-features li::before {
    content: "✔";
    position: absolute;
    left: 0;
    color: #4caf50;
    font-weight: bold;
  }

  .plan-basico {
    border-top: 5px solid #3498db;
  }

  .plan-pro {
    border-top: 5px solid #9b59b6;
  }

  .plan-premium {
    border-top: 5px solid #e67e22;
  }

  .btn-submit {
    padding: 1rem;
    background: #667eea;
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 1.2rem;
    font-weight: bold;
    cursor: pointer;
    transition: background 0.3s ease;
    box-shadow: 0 6px 15px rgba(102, 126, 234, 0.4);
    width: 100%;
  }

  .paypal-btn-container {
    margin-top: 2rem;
  }

  .btn-submit:hover {
    background: #556cd6;
  }

  @media (max-width: 768px) {
    .plans-wrapper {
      grid-template-columns: repeat(2, 1fr);
    }
  }

  @media (max-width: 480px) {
    .plans-wrapper {
      grid-template-columns: 1fr;
    }
  }
</style>
</head>
<body>

<div class="container">
  <h2>Selecciona tu plan</h2>

  <?php if ($error): ?>
    <div style="color: red; margin-bottom: 1rem; text-align: center; font-weight: bold;"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="">
    <div class="plans-wrapper">
      <!-- Plan Básico -->
      <div class="plan-card plan-basico">
        <div class="plan-name">Básico</div>
        <div class="plan-price">$0.00</div>
        <div class="plan-description">Acceso limitado a recursos gratuitos.</div>
        <ul class="plan-features">
          <li>Acceso limitado a recursos gratuitos</li>
          <li>Soporte básico</li>
          <li>Duración: 30 días</li>
        </ul>
        <button type="submit" name="plan_id" value="1" class="btn-submit">Seleccionar Plan Básico</button>
      </div>

      <!-- Plan Pro -->
      <div class="plan-card plan-pro">
        <div class="plan-name">Pro</div>
        <div class="plan-price">$9.99</div>
        <div class="plan-description">Acceso completo a cursos gratuitos y algunos pagos.</div>
        <ul class="plan-features">
          <li>Acceso completo a cursos gratuitos y algunos pagos</li>
          <li>Soporte prioritario</li>
          <li>Duración: 30 días</li>
        </ul>
        <button type="submit" name="plan_id" value="2" class="btn-submit">Seleccionar Plan Pro</button>
        <div id="paypal-button-container-pro" class="paypal-btn-container"></div>
      </div>

      <!-- Plan Premium -->
      <div class="plan-card plan-premium">
        <div class="plan-name">Premium</div>
        <div class="plan-price">$19.99</div>
        <div class="plan-description">Acceso ilimitado a todos los cursos.</div>
        <ul class="plan-features">
          <li>Acceso ilimitado a todos los cursos</li>
          <li>Soporte 24/7</li>
          <li>Duración: 30 días</li>
        </ul>
        <button type="submit" name="plan_id" value="3" class="btn-submit">Seleccionar Plan Premium</button>
        <div id="paypal-button-container-premium" class="paypal-btn-container"></div>
      </div>
    </div>
  </form>

  <script>
  // Mostrar los botones de PayPal solo si el plan seleccionado es Pro o Premium
  document.addEventListener('DOMContentLoaded', function () {
    const planId = <?php echo isset($_SESSION['plan_id']) ? $_SESSION['plan_id'] : 0; ?>;
    const monto = <?php echo isset($_SESSION['monto']) ? $_SESSION['monto'] : 0; ?>;
    
    // Botón de PayPal para el plan Pro
    if (planId === 2) { // Plan Pro
      paypal.Buttons({
        createOrder: function(data, actions) {
          return actions.order.create({
            purchase_units: [{
              amount: {
                value: monto.toString() // Monto cargado desde la sesión
              }
            }]
          });
        },
        onApprove: function(data, actions) {
          return actions.order.capture().then(function(details) {
            alert('Pago completado por ' + details.payer.name.given_name);

            // Enviar los datos del plan y el monto al servidor después del pago
            fetch('actualizar_plan.php', {
              method: 'POST',
              body: JSON.stringify({
                plan_id: planId,
                monto: monto
              }),
              headers: {
                'Content-Type': 'application/json'
              }
            })
            .then(response => response.json())
            .then(result => {
              if (result.success) {
                // Redirigir a completar perfil después de pago exitoso
                window.location.href = 'completar_perfil.php';
              } else {
                alert('Hubo un error al actualizar el plan');
              }
            })
            .catch(error => {
              alert('Error al procesar la solicitud');
              console.error('Error:', error);
            });
          });
        }
      }).render(planId === 2 ? '#paypal-button-container-pro' : '#paypal-button-container-premium');
    }
  });
</script>


</div>

</body>
</html>
