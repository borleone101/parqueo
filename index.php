<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>MiParqueo - Bienvenido</title>

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      height: 100vh;
      width: 100%;
      background: radial-gradient(circle, #0a1f44 0%, #000000 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-direction: column;
      font-family: 'Segoe UI', sans-serif;
      overflow: hidden;
    }

    h1 {
      color: #00d9ff;
      font-size: 3rem;
      text-align: center;
      text-shadow: 0 0 10px #00d9ff, 0 0 20px #00bcd4, 0 0 40px #0088cc;
      animation: zoomIn 2s ease-in-out;
      margin-bottom: 30px;
    }

    @keyframes zoomIn {
      0% {
        transform: scale(0.5);
        opacity: 0;
      }
      100% {
        transform: scale(1);
        opacity: 1;
      }
    }

    button {
      padding: 15px 30px;
      font-size: 1.1rem;
      font-weight: bold;
      color: white;
      background: #00d9ff;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      box-shadow: 0 0 10px #00d9ff;
      transition: all 0.3s ease;
    }

    button:hover {
      background: #009ec3;
      transform: scale(1.05);
      box-shadow: 0 0 15px #00d9ff;
    }

    /* Responsive */
    @media (max-width: 600px) {
      h1 {
        font-size: 2rem;
      }

      button {
        font-size: 1rem;
        padding: 12px 25px;
      }
    }
  </style>
</head>
<body>

  <!-- Logo animado -->
  <h1>Bienvenido a<br>MiParqueo</h1>

  <!-- Botón de entrada -->
  <button onclick="iniciar()">Entrar al sistema</button>

  <!-- Reproductor de audio -->
  <audio id="audioIntro">
    <source src="assets/bocina.mp3" type="audio/mpeg" />
    Tu navegador no soporta audio.
  </audio>

  <!-- Script para sonido + redirección -->
  <script>
    function iniciar() {
      const audio = document.getElementById('audioIntro');
      audio.play().catch(err => {
        console.warn("No se pudo reproducir automáticamente:", err);
      });

      // Redireccionar después de sonido (o en 3.5s aprox.)
      setTimeout(() => {
        window.location.href = "home.php";
      }, 3500);
    }
  </script>
</body>
</html>
