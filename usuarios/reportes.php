<?php 
session_start();
require '../config.php';

// Obtener pisos
$pisos_q = $conn->query("SELECT * FROM pisos ORDER BY id ASC");
$pisos = $pisos_q->fetch_all(MYSQLI_ASSOC);

// Obtener espacios con su estado y cliente si está ocupado
$sql = "
SELECT e.*, p.nombre AS piso_nombre,
       r.id AS registro_id, r.hora_ingreso,
       c.nombre AS cliente_nombre, c.apellido AS cliente_apellido,
       c.celular, c.correo
FROM espacios e
JOIN pisos p ON e.piso_id = p.id
LEFT JOIN registros r ON r.espacio_id = e.id AND r.hora_salida IS NULL
LEFT JOIN clientes c ON c.id = r.cliente_id
ORDER BY e.piso_id ASC, CAST(SUBSTRING_INDEX(e.codigo_espacio, '-', -1) AS UNSIGNED) ASC
";
$res = $conn->query($sql);
$espacios = $res->fetch_all(MYSQLI_ASSOC);

// Organizar espacios por piso
$por_piso = [];
foreach ($espacios as $e) {
    $por_piso[$e['piso_id']][] = $e;
}

// Función para contar ocupados/libres/mantenimiento
function contar_espacios($espacios) {
    $ocupados = count(array_filter($espacios, fn($e) => $e['ocupado'] == 1));
    $mantenimiento = count(array_filter($espacios, fn($e) => $e['ocupado'] == 2));
    $total = count($espacios);
    $libres = $total - $ocupados - $mantenimiento;
    $porcentaje = $total ? round(($ocupados / $total) * 100, 1) : 0;
    return [$total, $ocupados, $libres, $mantenimiento, $porcentaje];
}

// Obtener precios
$precios_q = $conn->query("SELECT * FROM precios ORDER BY tipo_vehiculo, tipo_servicio, duracion");
$precios = $precios_q->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reportes - Parqueo</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background: #0b1c2c; color: #eee; font-family: 'Segoe UI', sans-serif; }
.container { max-width: 1200px; margin: 30px auto; }
h1 { color: #00d9ff; margin-bottom: 30px; text-align: center; font-weight: bold; }
.card { background: #1a2738; border: 1px solid #444; border-radius: 8px; }
.card-header { background: #223447; color: #ffd700; font-weight: bold; }
.table { color: #eee; }
.table th, .table td { vertical-align: middle; text-align: center; }
.table thead { background: #00d9ff; color: #000; }
.text-success { color: #28a745 !important; font-weight: bold; }
.text-danger { color: #dc3545 !important; font-weight: bold; }
.text-warning { color: #ffc107 !important; font-weight: bold; }
.text-info { color: #00d9ff !important; font-weight: bold; }
.tooltip-inner { background-color: #223447 !important; color: #fff; border: 1px solid #444; font-size: 0.85rem; }
</style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container">
  <h1>📊 Reportes del Parqueo</h1>

  <?php foreach ($pisos as $piso): 
    $espacios_piso = $por_piso[$piso['id']] ?? [];
    [$total, $ocupados, $libres, $mantenimiento, $porcentaje] = contar_espacios($espacios_piso);
  ?>
    <div class="card mb-4">
      <div class="card-header">
        <?= htmlspecialchars($piso['nombre']) ?> - Ocupación: <?= $porcentaje ?>%
      </div>
      <div class="card-body">
        <p>
          <strong>Total espacios:</strong> <?= $total ?> | 
          <span class="text-success"><strong>Libres:</strong> <?= $libres ?></span> | 
          <span class="text-danger"><strong>Ocupados:</strong> <?= $ocupados ?></span> | 
          <span class="text-warning"><strong>Mantenimiento:</strong> <?= $mantenimiento ?></span>
        </p>

        <table class="table table-dark table-hover table-striped">
          <thead>
            <tr>
              <th>#</th>
              <th>Espacio</th>
              <th>Estado</th>
              <th>Cliente</th>
              <th>Celular</th>
              <th>Correo</th>
              <th>Ingreso</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($espacios_piso as $espacio): 
              switch($espacio['ocupado']){
                case 0: $estado='Libre'; $clase_estado='text-success'; break;
                case 1: $estado='Ocupado'; $clase_estado='text-danger'; break;
                case 2: $estado='Mantenimiento'; $clase_estado='text-warning'; break;
                default: $estado='Desconocido'; $clase_estado='text-info';
              }
              $nombre_completo = trim(($espacio['cliente_nombre'] ?? '') . ' ' . ($espacio['cliente_apellido'] ?? ''));
            ?>
              <tr>
                <td><?= $espacio['id'] ?></td>
                <td><?= htmlspecialchars($espacio['codigo_espacio']) ?></td>
                <td class="<?= $clase_estado ?>"><?= $estado ?></td>
                <td><?= $nombre_completo ?: '-' ?></td>
                <td><?= htmlspecialchars($espacio['celular'] ?? '-') ?></td>
                <td><?= htmlspecialchars($espacio['correo'] ?? '-') ?></td>
                <td><?= htmlspecialchars($espacio['hora_ingreso'] ?? '-') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endforeach; ?>

  <!-- 📌 Tabla de precios -->
  <div class="card mb-4">
    <div class="card-header">💵 Lista de precios</div>
    <div class="card-body">
      <table class="table table-dark table-hover table-bordered">
        <thead>
          <tr>
            <th>#</th>
            <th>Vehículo</th>
            <th>Servicio</th>
            <th>Duración</th>
            <th>Precio (Bs)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($precios as $p): ?>
          <tr>
            <td><?= $p['id'] ?></td>
            <td><?= htmlspecialchars($p['tipo_vehiculo']) ?></td>
            <td><?= htmlspecialchars($p['tipo_servicio']) ?></td>
            <td><?= htmlspecialchars($p['duracion']) ?></td>
            <td class="text-info"><strong><?= number_format($p['precio'],2) ?></strong></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Inicializar tooltips
const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'))
tooltipTriggerList.map(el => new bootstrap.Tooltip(el))
</script>
</body>
</html>
