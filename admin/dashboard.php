<?php
session_start();
require '../config.php';

// 🔐 Validación de sesión y rol
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// 📥 Obtener usuarios
$stmt = $conn->prepare("SELECT id, nombre, correo, rol, activo, verificado, creado_en FROM usuarios ORDER BY creado_en DESC");
$stmt->execute();
$result = $stmt->get_result();
$usuarios = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Panel de Administración - Parqueo</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body { background: #0b1c2c; color: #eee; font-family: 'Segoe UI', sans-serif; }
    .sidebar {
        width: 240px; background: #111f30; height: 100vh; position: fixed; top: 0; left: 0;
        padding-top: 70px; box-shadow: 2px 0 5px rgba(0,0,0,0.3);
    }
    .sidebar a {
        display: block; padding: 12px 20px; color: #ddd; text-decoration: none; transition: 0.3s;
    }
    .sidebar a:hover { background: #233445; color: #fff; }
    .content { margin-left: 240px; padding: 20px; }
    .navbar { background: #111f30; position: fixed; top: 0; width: 100%; z-index: 1000; }
    .navbar-brand { color: #ffd700; font-weight: bold; }
    .card { background: #1c2b3c; border: none; color: #eee; }
    .card-header { background: #233445; font-weight: bold; }
    .table { color: #eee; }
    .table thead { background: #233445; }
    .table-hover tbody tr:hover { background: #33455a; }
    .btn { font-weight: 600; }
    .btn-activar { background: #28a745; color: #fff; }
    .btn-desactivar { background: #dc3545; color: #fff; }
    .btn-editar { background: #ffd700; color: #000; }
  </style>
</head>
<body>

<!-- 🔝 Barra superior -->
<nav class="navbar navbar-expand-lg">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Panel Admin</a>
    <div class="d-flex">
      <span class="navbar-text me-3">👋 Hola, <?= htmlspecialchars($_SESSION['usuario']['nombre']) ?></span>
      <a href="../logout.php" class="btn btn-outline-warning">Cerrar sesión</a>
    </div>
  </div>
</nav>

<!-- 📌 Menú lateral -->
<div class="sidebar">
  <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
  <a href="usuarios.php"><i class="bi bi-people"></i> Usuarios</a>
  <a href="clientes.php"><i class="bi bi-person-bounding-box"></i> Clientes</a>
  <a href="vehiculos.php"><i class="bi bi-truck"></i> Vehículos</a>
  <a href="espacios.php"><i class="bi bi-grid-3x3-gap"></i> Espacios</a>
  <a href="servicios.php"><i class="bi bi-gear"></i> Servicios</a>
  <a href="reportes.php"><i class="bi bi-bar-chart"></i> Reportes</a>
</div>

<!-- 📋 Contenido -->
<div class="content">
  <div class="container-fluid">
    <h2 class="mb-4"><i class="bi bi-people"></i> Gestión de Usuarios</h2>

    <div class="card mb-4">
      <div class="card-header">Usuarios Registrados</div>
      <div class="card-body table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>ID</th>
              <th>Nombre</th>
              <th>Correo</th>
              <th>Rol</th>
              <th>Activo</th>
              <th>Verificado</th>
              <th>Creado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($usuarios as $u): ?>
            <tr>
              <td><?= $u['id'] ?></td>
              <td><?= htmlspecialchars($u['nombre']) ?></td>
              <td><?= htmlspecialchars($u['correo']) ?></td>
              <td><?= ucfirst($u['rol']) ?></td>
              <td><?= $u['activo'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-danger">No</span>' ?></td>
              <td><?= $u['verificado'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-warning">No</span>' ?></td>
              <td><?= $u['creado_en'] ?></td>
              <td>
                <?php if (!$u['activo']): ?>
                  <a href="acciones_usuario.php?id=<?= $u['id'] ?>&accion=activar" class="btn btn-activar btn-sm mb-1"><i class="bi bi-check-circle"></i></a>
                <?php else: ?>
                  <a href="acciones_usuario.php?id=<?= $u['id'] ?>&accion=desactivar" class="btn btn-desactivar btn-sm mb-1"><i class="bi bi-x-circle"></i></a>
                <?php endif; ?>
                <a href="editar_usuario.php?id=<?= $u['id'] ?>" class="btn btn-editar btn-sm mb-1"><i class="bi bi-pencil"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
