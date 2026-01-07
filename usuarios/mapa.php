<?php
session_start();
require '../config.php';

// Obtener pisos
$pisos_q = $conn->query("SELECT * FROM pisos ORDER BY id ASC");
$pisos = $pisos_q->fetch_all(MYSQLI_ASSOC);

// Traer espacios con su estado y cliente si está ocupado
$sql = "
SELECT e.*, p.nombre AS piso_nombre, r.id AS registro_id, r.hora_ingreso,
       c.nombre AS cliente_nombre, c.celular, c.correo
FROM espacios e
JOIN pisos p ON e.piso_id = p.id
LEFT JOIN registros r ON r.espacio_id = e.id AND r.hora_salida IS NULL
LEFT JOIN clientes c ON c.id = r.cliente_id
ORDER BY 
  e.piso_id ASC,
  CAST(SUBSTRING_INDEX(e.codigo_espacio, '-', -1) AS UNSIGNED) ASC
";
$res = $conn->query($sql);
$espacios = $res->fetch_all(MYSQLI_ASSOC);

// Organizar espacios por piso
$por_piso = [];
foreach ($espacios as $e) {
    $por_piso[$e['piso_id']][] = $e;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Mapa de Espacios - Parqueo</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
  .mapa-body { 
    background: #0b1c2c; 
    color: #eee; 
    font-family: 'Segoe UI', sans-serif; 
    min-height: 100vh; 
    padding-top: 20px; 
  }

  .mapa-container { 
    max-width: 1100px; 
    margin: 0 auto 50px auto; 
  }

  .mapa-title { 
    text-align: center; 
    font-size: 1.8rem; 
    margin-bottom: 25px; 
    color: #00d9ff; 
    font-weight: bold; 
  }

  .mapa-leyenda { 
    text-align: center; 
    margin-bottom: 30px; 
    font-size: 1rem; 
  }

  .mapa-leyenda span { 
    margin-right: 20px; 
    display: inline-flex; 
    align-items: center; 
    gap: 5px; 
  }

  .mapa-leyenda i { 
    font-size: 18px; 
    vertical-align: middle; 
  }

  .mapa-piso-title { 
    color: #ffd700; 
    margin-top: 30px; 
    margin-bottom: 8px; 
    font-size: 1.3rem; 
    font-weight: 600; 
  }

  .mapa-stats { 
    margin-bottom: 15px; 
    font-size: 0.95rem; 
    color: #ccc; 
  }

  .mapa-espacio-row { 
    display: flex; 
    gap: 12px; 
    margin-bottom: 12px; 
    flex-wrap: nowrap; 
    justify-content: flex-start; 
  }

  .mapa-espacio { 
    border-radius: 8px; 
    padding: 12px 3px; 
    text-align: center; 
    cursor: pointer; 
    transition: transform 0.2s, box-shadow 0.2s; 
    border: 2px solid #555; 
    font-weight: 600; 
    font-size: 0.9rem; 
    flex: 1 1 70px; /* ancho mínimo mayor para que "Mantenimiento" quepa */
    min-width: 70px; 
    user-select: none; 
  }

  .mapa-espacio small { 
    display: block; 
    white-space: nowrap; /* evita que se rompa la palabra */
    font-size: 0.8rem; 
  }

  .mapa-espacio:hover { 
    transform: scale(1.1); 
    box-shadow: 0 4px 12px rgba(0,0,0,0.4); 
  }

  /* Estados */
  .mapa-libre { 
    background: #1e3d2f; 
    border-color: #28a745; 
    color: #28a745; 
  }

  .mapa-ocupado { 
    background: #5a1e1e; 
    border-color: #dc3545; 
    color: #dc3545; 
  }

  .mapa-mantenimiento { 
    background: #4b3b0f; 
    border-color: #ffc107; 
    color: #ffc107; 
  }

  .mapa-modal .modal-content { 
    background: #233445; 
    color: #fff; 
    border-radius: 8px; 
  }

  .mapa-modal .modal-header { 
    border-bottom: 1px solid #555; 
  }

  .mapa-modal .btn-close { 
    filter: invert(1); 
  }

</style>
</head>
<body class="mapa-body">
<?php include 'navbar.php'; ?>

<div class="mapa-container">
  <h1 class="mapa-title">📍 Mapa de Espacios - Parqueo</h1>

  <div class="mapa-leyenda">
    <span><i class="bi bi-square-fill text-success"></i> Libre</span>
    <span><i class="bi bi-square-fill text-danger"></i> Ocupado</span>
    <span><i class="bi bi-square-fill text-warning"></i> Mantenimiento</span>
  </div>

  <?php foreach ($pisos as $piso): 
    $espacios_piso = $por_piso[$piso['id']] ?? [];
    $total = count($espacios_piso);
    $ocupados = count(array_filter($espacios_piso, fn($e) => $e['ocupado'] == 1));
    $mantenimiento = count(array_filter($espacios_piso, fn($e) => $e['ocupado'] == 2));
    $libres = $total - $ocupados - $mantenimiento;
    $porcentaje = $total ? round(($ocupados / $total) * 100, 1) : 0;

    $filas = array_chunk($espacios_piso, 10);
  ?>
    <h4 class="mapa-piso-title"><?= htmlspecialchars($piso['nombre']) ?></h4>
    <p class="mapa-stats">
      <strong>Ocupados:</strong> <?= $ocupados ?> |
      <strong>Mantenimiento:</strong> <?= $mantenimiento ?> |
      <strong>Disponibles:</strong> <?= $libres ?> |
      <strong>Total:</strong> <?= $total ?> |
      <strong>Ocupación:</strong> <?= $porcentaje ?>%
    </p>

    <?php foreach ($filas as $fila): ?>
      <div class="mapa-espacio-row">
        <?php foreach ($fila as $espacio):
          switch($espacio['ocupado']){
            case 0: $estado='mapa-libre'; $texto='Libre'; break;
            case 1: $estado='mapa-ocupado'; $texto='Ocupado'; break;
            case 2: $estado='mapa-mantenimiento'; $texto='Mantenimiento'; break;
            default: $estado='mapa-libre'; $texto='Desconocido';
          }
        ?>
          <div class="mapa-espacio <?= $estado ?>"
            data-numero="<?= htmlspecialchars($espacio['codigo_espacio']) ?>"
            data-estado="<?= $estado ?>"
            data-id="<?= $espacio['id'] ?>"
            data-cliente="<?= htmlspecialchars($espacio['cliente_nombre'] ?? '') ?>"
            data-celular="<?= htmlspecialchars($espacio['celular'] ?? '') ?>"
            data-correo="<?= htmlspecialchars($espacio['correo'] ?? '') ?>"
            data-ingreso="<?= htmlspecialchars($espacio['hora_ingreso'] ?? '') ?>"
          >
            <?= htmlspecialchars($espacio['codigo_espacio']) ?><br>
            <small><?= $texto ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  <?php endforeach; ?>
</div>

<!-- Modal -->
<div class="modal fade mapa-modal" id="infoModal" tabindex="-1" aria-labelledby="infoModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content p-3">
      <div class="modal-header">
        <h5 class="modal-title">Información del Cliente</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <p><strong>Espacio:</strong> <span id="modalEspacio"></span></p>
        <p><strong>Cliente:</strong> <span id="modalCliente"></span></p>
        <p><strong>Celular:</strong> <span id="modalCelular"></span></p>
        <p><strong>Correo:</strong> <span id="modalCorreo"></span></p>
        <p><strong>Hora de Ingreso:</strong> <span id="modalIngreso"></span></p>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.mapa-espacio').forEach(elem => {
  elem.addEventListener('click', () => {
    const estado = elem.dataset.estado;
    const id = elem.dataset.id;

    if (estado === 'mapa-ocupado') {
      document.getElementById('modalEspacio').textContent = elem.dataset.numero;
      document.getElementById('modalCliente').textContent = elem.dataset.cliente || 'No disponible';
      document.getElementById('modalCelular').textContent = elem.dataset.celular || 'No disponible';
      document.getElementById('modalCorreo').textContent = elem.dataset.correo || 'No disponible';
      document.getElementById('modalIngreso').textContent = elem.dataset.ingreso || 'No disponible';
      new bootstrap.Modal(document.getElementById('infoModal')).show();
    } else {
      window.location.href = `dashboard.php?espacio_id=${id}`;
    }
  });
});
</script>
</body>
</html>
