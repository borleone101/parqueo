<?php
if (!isset($_SESSION['usuario'])) {
    $usuario = ['nombre' => 'Invitado', 'rol' => ''];
} else {
    $usuario = $_SESSION['usuario'];
}
?>
<button class="menu-toggle-park" aria-label="Abrir menú">&#9776;</button>

<nav class="sidebar-park" aria-label="Menú de navegación">
  <h2>Parqueo</h2>
  <p>Hola, <strong><?= htmlspecialchars($usuario['nombre']) ?></strong> <?= $usuario['rol'] ? '(' . htmlspecialchars($usuario['rol']) . ')' : '' ?></p>
  <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
  <a href="lista.php"><i class="bi bi-people-fill"></i> Lista Cliente</a>
  <a href="mapa.php"><i class="bi bi-map-fill"></i> Mapa de Ocupación</a>
  <a href="reportes.php"><i class="bi bi-bar-chart-fill"></i> Reportes</a>
  <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</a>
</nav>

<style>
/* Encapsulado solo para navbar-park */
.menu-toggle-park {
  display: none;
  position: fixed;
  top: 15px;
  left: 15px;
  background: transparent;
  border: none;
  font-size: 2rem;
  color: #ffd700;
  cursor: pointer;
  z-index: 1100;
  transition: color 0.3s ease;
}
.menu-toggle-park:hover {
  color: #ffc107;
}

.sidebar-park {
  position: fixed;
  top: 0;
  left: 0;
  height: 100vh;
  width: 250px;
  background: #162447;
  color: #eee;
  padding: 2rem 1.5rem;
  box-sizing: border-box;
  overflow-y: auto;
  box-shadow: 3px 0 10px rgba(0,0,0,0.3);
  transition: transform 0.3s ease, background 0.3s ease;
  z-index: 1000;
  border-right: 1px solid #1f3050;
}

.sidebar-park h2 {
  font-weight: 700;
  margin-bottom: 1.5rem;
  font-size: 1.6rem;
  color: #ffd700;
}

.sidebar-park p {
  margin-bottom: 2rem;
  font-size: 1.05rem;
}

.sidebar-park a {
  color: #ddd;
  text-decoration: none;
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 1rem;
  font-weight: 500;
  font-size: 1rem;
  border-radius: 6px;
  padding: 0.5rem 0.8rem;
  transition: background-color 0.3s ease, color 0.3s ease;
}

.sidebar-park a i {
  font-size: 1.2rem;
}

.sidebar-park a:hover,
.sidebar-park a:focus {
  background-color: #1f3050;
  color: #ffd700;
  outline: none;
}

@media (max-width: 768px) {
  .menu-toggle-park {
    display: block;
  }

  .sidebar-park {
    width: 220px;
    padding: 1.5rem 1rem;
    transform: translateX(-100%);
    height: 100%;
  }

  .sidebar-park.active {
    transform: translateX(0);
  }
}
</style>

<script>
const menuTogglePark = document.querySelector('.menu-toggle-park');
const sidebarPark = document.querySelector('.sidebar-park');

menuTogglePark.addEventListener('click', () => {
  sidebarPark.classList.toggle('active');
});

window.addEventListener('click', e => {
  if (!sidebarPark.contains(e.target) && !menuTogglePark.contains(e.target)) {
    sidebarPark.classList.remove('active');
  }
});
</script>
