<?php  
require_once '../config.php';
date_default_timezone_set('America/La_Paz');
session_start();

// --- Filtrado y búsqueda ---
$filtroServicio = $_GET['filtro_servicio'] ?? '';
$filtroPago = $_GET['filtro_pagado'] ?? '';
$busqueda = $_GET['busqueda'] ?? '';

// --- Query base ---
$sql = "
SELECT r.id, c.id AS cliente_id, c.nombre, c.apellido, c.celular, c.correo, 
       v.tipo_vehiculo, v.placa, v.color,
       s.tipo_servicio, s.duracion, e.id AS espacio_id, e.codigo_espacio, e.ocupado, p.nombre AS piso,
       r.hora_ingreso, r.hora_salida, r.pagado, r.monto
FROM registros r
JOIN clientes c ON r.cliente_id = c.id
JOIN vehiculos v ON r.vehiculo_id = v.id
JOIN servicios s ON r.servicio_id = s.id
JOIN espacios e ON r.espacio_id = e.id
JOIN pisos p ON e.piso_id = p.id
WHERE 1=1
";

// --- Aplicar filtros ---
$params = [];
if ($filtroServicio && in_array($filtroServicio, ['Alojamiento', 'Temporal'])) {
    $sql .= " AND s.tipo_servicio = ?";
    $params[] = $filtroServicio;
}
if ($filtroPago !== '') {
    $sql .= $filtroPago == 'pagado' ? " AND r.pagado = 1" : " AND r.pagado = 0";
}
if ($busqueda) {
    $sql .= " AND (c.nombre LIKE ? OR c.apellido LIKE ? OR v.placa LIKE ?)";
    $like = "%$busqueda%";
    $params = array_merge($params, [$like, $like, $like]);
}
$sql .= " ORDER BY r.hora_ingreso DESC";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
$stmt->execute();
$result = $stmt->get_result();

// --- Estadísticas rápidas ---
$totalRegistros = $result->num_rows;
$totalPagado = $conn->query("SELECT COUNT(*) as c FROM registros WHERE pagado=1")->fetch_assoc()['c'];
$totalNoPagado = $conn->query("SELECT COUNT(*) as c FROM registros WHERE pagado=0")->fetch_assoc()['c'];

// --- Acciones masivas ---
if (isset($_POST['accion']) && isset($_POST['registro_id'])){
    $accion = $_POST['accion'];
    $id = intval($_POST['registro_id']);

    // Obtener datos del registro (cliente y espacio)
    $datos = $conn->query("SELECT cliente_id, espacio_id FROM registros WHERE id=$id")->fetch_assoc();
    $clienteId = $datos['cliente_id'] ?? null;
    $espacioId = $datos['espacio_id'] ?? null;

    if($accion==='pagar'){ 
        $conn->query("UPDATE registros SET pagado=1 WHERE id=$id");
    }
    elseif($accion==='ingresar'){ 
        if($espacioId) $conn->query("UPDATE espacios SET ocupado=1 WHERE id=$espacioId");
    }
    elseif($accion==='salida'){ 
        $conn->query("UPDATE registros SET hora_salida='".date('Y-m-d H:i:s')."' WHERE id=$id");
        if($espacioId) $conn->query("UPDATE espacios SET ocupado=0 WHERE id=$espacioId");
    }
    elseif($accion==='mantenimiento'){ 
        if($espacioId) $conn->query("UPDATE espacios SET ocupado=2 WHERE id=$espacioId");
    }
    elseif($accion==='eliminar'){ 
        if($clienteId){
            if($espacioId) $conn->query("UPDATE espacios SET ocupado=0 WHERE id=$espacioId");
            $conn->query("DELETE FROM clientes WHERE id=$clienteId");
        }
    }
    header("Location: lista.php"); exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>📊 Dashboard Profesional Parqueo</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#0d1b2a; color:#fff; font-family:'Segoe UI', sans-serif; }
h2 { text-align:center; color:#00d9ff; margin-bottom:20px; font-weight:bold; }
.stats { display:flex; gap:15px; justify-content:center; margin-bottom:15px; flex-wrap:wrap; }
.stat-card { background:#1b263b; padding:10px 15px; border-radius:8px; min-width:120px; text-align:center; box-shadow:0 3px 6px rgba(0,0,0,0.3); }
.stat-card h3 { margin:0; font-size:18px; color:#00d9ff; }
.stat-card p { margin:0; font-size:12px; color:#fff; }
.table-container { overflow-y:auto; max-height:450px; }
.table { background:#16213e; color:#fff; border-radius:8px; width:100%; table-layout:fixed; font-size:12px; }
.table th, .table td { padding:6px 8px; text-align:center; word-wrap:break-word; }
.table thead { background:#00d9ff; color:#000; font-weight:bold; position: sticky; top:0; z-index:10; }
.table-hover tbody tr:hover { background:#264653; cursor:pointer; transition:0.2s; }
tr.selected { background-color:#3a506b !important; }

.badge { font-weight:bold; padding:3px 6px; border-radius:5px; font-size:11px; white-space:nowrap; }
.badge-libre { background:#28a745; color:#fff; }
.badge-ocupado { background:#dc3545; color:#fff; }
.badge-mantenimiento { background:#ffc107; color:#000; }

.filters { gap:8px; margin-bottom:12px; display:flex; flex-wrap:wrap; align-items:center; }
.filters input, .filters select { background:#1b263b; color:#fff; border:1px solid #264653; border-radius:5px; font-size:12px; }
.filters input::placeholder { color:#ccc; }
.filters button { font-size:12px; padding:5px 10px; }
.action-buttons { margin-top:15px; display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
.btn-success { background:#2a9d8f; border:none; font-weight:bold; font-size:12px; padding:5px 10px; }
.btn-warning { background:#e9c46a; color:#000; border:none; font-weight:bold; font-size:12px; padding:5px 10px; }
.btn-danger { background:#e76f51; border:none; font-weight:bold; font-size:12px; padding:5px 10px; }
.btn-secondary { background:#264653; border:none; font-weight:bold; font-size:12px; padding:5px 10px; }
.btn-info { background:#00d9ff; color:#000; border:none; font-weight:bold; font-size:12px; padding:5px 10px; }
.btn-primary { background:#3a86ff; border:none; font-weight:bold; font-size:12px; padding:5px 10px; }
.btn:hover { opacity:0.9; transition:0.2s; }
.nav-tabs .nav-link.active { background:#00d9ff !important; color:#000 !important; font-weight:bold; font-size:13px; }
.nav-tabs .nav-link { color:#fff !important; font-weight:bold; font-size:13px; }
</style>
<script>
function seleccionarFila(tr){
    document.querySelectorAll('tbody tr').forEach(r=>r.classList.remove('selected'));
    tr.classList.add('selected');
    document.getElementById('registro_id').value = tr.dataset.id;
    document.querySelectorAll('.btn-accion').forEach(btn=>btn.disabled=false);
}
function confirmarAccion(accion){
    const id = document.getElementById('registro_id').value;
    if(!id){ alert('Selecciona un registro primero'); return; }
    if(accion==='comprobante'){ window.open('comprobante.php?registro_id='+id,'_blank'); return; }
    let msg='';
    if(accion==='eliminar') msg='¿Eliminar este registro?';
    else if(accion==='pagar') msg='¿Marcar como PAGADO?';
    else if(accion==='salida') msg='¿Registrar salida?';
    else if(accion==='ingresar') msg='¿Registrar ingreso y ocupar espacio?';
    else if(accion==='mantenimiento') msg='¿Marcar espacio en Mantenimiento?';
    if(confirm(msg)){
        document.getElementById('accion').value=accion;
        document.getElementById('formAcciones').submit();
    }
}
function actualizar(){ location.reload(); }
function exportPDF(){ alert('Funcionalidad de PDF activada'); }
function exportCSV(){ alert('Funcionalidad de CSV activada'); }
function imprimirTabla(){ window.print(); }
</script>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container my-4">
<h2>📊 Panel de Registros Profesional</h2>

<div class="stats">
<div class="stat-card"><h3><?=$totalRegistros?></h3><p>Total registros</p></div>
<div class="stat-card"><h3><?=$totalPagado?></h3><p>Pagado</p></div>
<div class="stat-card"><h3><?=$totalNoPagado?></h3><p>No pagado</p></div>
</div>

<ul class="nav nav-tabs mb-3">
<li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#registros">Registros</a></li>
<li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#exportar">Exportar / Funciones</a></li>
</ul>

<div class="tab-content">
<div class="tab-pane fade show active" id="registros">
<form method="GET" class="filters">
<div class="d-flex flex-wrap gap-2 align-items-center">
<input type="text" name="busqueda" placeholder="Buscar cliente o placa" class="form-control form-control-sm" style="max-width:180px" value="<?=htmlspecialchars($busqueda)?>">
<select name="filtro_servicio" class="form-select form-select-sm" style="max-width:140px">
<option value="">Todos los servicios</option>
<option value="Alojamiento" <?=$filtroServicio==='Alojamiento'?'selected':''?>>Alojamiento</option>
<option value="Temporal" <?=$filtroServicio==='Temporal'?'selected':''?>>Temporal</option>
</select>
<select name="filtro_pagado" class="form-select form-select-sm" style="max-width:120px">
<option value="">Todos</option>
<option value="pagado" <?=$filtroPago==='pagado'?'selected':''?>>Pagados</option>
<option value="nopagado" <?=$filtroPago==='nopagado'?'selected':''?>>No pagados</option>
</select>
<button type="submit" class="btn btn-info btn-sm">Filtrar</button>
<button type="button" onclick="actualizar()" class="btn btn-secondary btn-sm">Actualizar</button>
</div>
</form>

<div class="table-container" style="max-height:450px; overflow-y:auto; margin-top:10px;">
<table class="table table-hover table-striped align-middle text-center">
<thead>
<tr>
<th>#</th><th>Cliente</th><th>Celular</th><th>Correo</th><th>Vehículo</th>
<th>Placa</th><th>Color</th><th>Servicio</th><th>Duración</th><th>Piso</th>
<th>Espacio</th><th>Ingreso</th><th>Salida</th><th>Monto</th><th>Pagado</th>
</tr>
</thead>
<tbody>
<?php if($result->num_rows>0): while($row=$result->fetch_assoc()): ?>
<tr data-id="<?=$row['id']?>" onclick="seleccionarFila(this)">
<td><?=$row['id']?></td>
<td><?=htmlspecialchars($row['nombre'].' '.$row['apellido'])?></td>
<td><?=htmlspecialchars($row['celular'])?></td>
<td><?=htmlspecialchars($row['correo'])?></td>
<td><?=htmlspecialchars($row['tipo_vehiculo'])?></td>
<td><?=htmlspecialchars($row['placa'])?></td>
<td><?=htmlspecialchars($row['color'])?></td>
<td><?=htmlspecialchars($row['tipo_servicio'])?></td>
<td><?=htmlspecialchars($row['duracion'])?></td>
<td><?=htmlspecialchars($row['piso'])?></td>
<td>
<?=htmlspecialchars($row['codigo_espacio'])?>
<?php 
if($row['ocupado']==0) echo '<span class="badge badge-libre">⚪ Libre</span>';
elseif($row['ocupado']==1) echo '<span class="badge badge-ocupado">🟢 Ocupado</span>';
elseif($row['ocupado']==2) echo '<span class="badge badge-mantenimiento">🟡 Mantenimiento</span>';
else echo '<span class="badge bg-secondary">Desconocido</span>';
?>
</td>
<td><?=date('d/m/Y H:i',strtotime($row['hora_ingreso']))?></td>
<td><?= $row['hora_salida']?date('d/m/Y H:i',strtotime($row['hora_salida'])):'⏳ Pendiente'?></td>
<td><?=number_format($row['monto'],2)?></td>
<td><?= $row['pagado']?'<span class="badge bg-success">✔ PAGADO</span>':'<span class="badge bg-danger">✖ No</span>'?></td>
<td>
<button type="button" class="btn btn-info btn-sm" 
onclick="window.location.href='editar_registro.php?id=<?=$row['id']?>'; event.stopPropagation();">
✏️ Editar
</button>
</td>
</tr>
<?php endwhile; else: ?>
<tr><td colspan="15">No hay registros</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

<div style="margin-top:15px; text-align:center;">
<h5 style="color:#00d9ff; margin-bottom:10px;">Acciones</h5>
<form id="formAcciones" method="POST">
<input type="hidden" name="registro_id" id="registro_id">
<input type="hidden" name="accion" id="accion">
<button type="button" class="btn btn-primary btn-accion" onclick="confirmarAccion('ingresar')" disabled>🚗 INGRESAR</button>
<button type="button" class="btn btn-success btn-accion" onclick="confirmarAccion('pagar')" disabled>💵 PAGAR</button>
<button type="button" class="btn btn-warning btn-accion" onclick="confirmarAccion('salida')" disabled>🚪 SALIDA</button>
<button type="button" class="btn btn-danger btn-accion" onclick="confirmarAccion('eliminar')" disabled>🗑 ELIMINAR</button>
<button type="button" class="btn btn-info btn-accion" onclick="confirmarAccion('comprobante')" disabled>📄 COMPROBANTE</button>
<button type="button" class="btn btn-warning btn-accion" onclick="confirmarAccion('mantenimiento')" disabled>🛠 EN MANTENIMIENTO</button>
</form>
</div>
</div>

<!-- Exportar / funciones -->
<div class="tab-pane fade" id="exportar">
<div class="d-flex flex-wrap gap-3 mt-3 mb-2">
<button class="btn btn-success" onclick="alert('Exportando a Excel')">📥 Excel</button>
<button class="btn btn-info" onclick="exportPDF()">📄 PDF</button>
<button class="btn btn-warning" onclick="exportCSV()">🗂 CSV</button>
<button class="btn btn-secondary" onclick="imprimirTabla()">🖨 Imprimir</button>
</div>
<p class="mt-2 text-muted">Vista previa de los registros filtrados:</p>
<div class="table-container" style="max-height:300px;">
<table class="table table-hover table-striped align-middle text-center">
<thead>
<tr>
<th>#</th><th>Cliente</th><th>Vehículo</th><th>Placa</th><th>Servicio</th><th>Ingreso</th><th>Salida</th><th>Pagado</th>
</tr>
</thead>
<tbody>
<?php 
$stmt2 = $conn->prepare($sql);
if ($params) $stmt2->bind_param(str_repeat('s', count($params)), ...$params);
$stmt2->execute();
$resExport = $stmt2->get_result();
if($resExport->num_rows>0): while($row=$resExport->fetch_assoc()): ?>
<tr>
<td><?=$row['id']?></td>
<td><?=htmlspecialchars($row['nombre'].' '.$row['apellido'])?></td>
<td><?=htmlspecialchars($row['tipo_vehiculo'])?></td>
<td><?=htmlspecialchars($row['placa'])?></td>
<td><?=htmlspecialchars($row['tipo_servicio'])?></td>
<td><?=date('d/m/Y H:i',strtotime($row['hora_ingreso']))?></td>
<td><?= $row['hora_salida']?date('d/m/Y H:i',strtotime($row['hora_salida'])):'⏳ Pendiente'?></td>
<td><?= $row['pagado']?'<span class="badge bg-success">✔</span>':'<span class="badge bg-danger">✖</span>'?></td>
</tr>
<?php endwhile; else: ?>
<tr><td colspan="8">No hay registros filtrados</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
