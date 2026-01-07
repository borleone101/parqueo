<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Inicio - Parqueo</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Estilos personalizados -->
  <style>
    body {
      background: linear-gradient(to right, #74b9ff, #0984e3);
      font-family: 'Segoe UI', sans-serif;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
      color: #fff;
    }

    .card {
      background: rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(12px);
      padding: 2.5rem;
      border-radius: 20px;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
      text-align: center;
      animation: fadeIn 0.6s ease-in-out;
    }

    .card h1 {
      font-size: 2rem;
      margin-bottom: 2rem;
    }

    .btn-custom {
      background-color: #fff;
      color: #0984e3;
      font-weight: 600;
      padding: 0.75rem;
      margin-bottom: 1rem;
      border-radius: 10px;
      transition: all 0.3s ease;
    }

    .btn-custom:hover {
      background-color: #dfe6e9;
      color: #0984e3;
    }

    .btn-outline-light {
      color: #fff;
      border-color: #fff;
      font-weight: 600;
      padding: 0.75rem;
      border-radius: 10px;
    }

    .btn-outline-light:hover {
      background-color: #fff;
      color: #0984e3;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
  </style>
</head>
<body>

  <div class="card">
    <h1>🚗 Sistema de Parqueo</h1>
    <a href="login.php" class="btn btn-custom w-100">Iniciar Sesión</a>
    <a href="registro.php" class="btn btn-outline-light w-100">Registrarse</a>
  </div>

</body>
</html>
