<?php
require_once '../config.php';
date_default_timezone_set('America/La_Paz');
session_start();

$mensaje = '';
$id = intval($_GET['id'] ?? 0);

if (!$id) {
    header("Location: reportes.php");
    exit;
}

// --- Obtener registro completo ---
$sql = "SELECT r.*, c.nombre, c.apellido, c.carnet_ci, c.lugar_emision, c.celular, c.correo,
        v.tipo_vehiculo, v.placa, v.color, v.tipo_pago,
        s.tipo_servicio, s.duracion,
        e.id AS espacio_id, e.codigo_espacio, p.id AS piso_id
        FROM registros r
        JOIN clientes c ON r.cliente_id=c.id
        JOIN vehiculos v ON r.vehiculo_id=v.id
        JOIN servicios s ON r.servicio_id=s.id
        JOIN espacios e ON r.espacio_id=e.id
        JOIN pisos p ON e.piso_id=p.id
        WHERE r.id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    header("Location: reportes.php");
    exit;
}

// --- Listas dinámicas ---
$pisos = $conn->query("SELECT * FROM pisos")->fetch_all(MYSQLI_ASSOC);
$espacios = $conn->query("SELECT * FROM espacios")->fetch_all(MYSQLI_ASSOC);
$precios = $conn->query("SELECT * FROM precios")->fetch_all(MYSQLI_ASSOC);

// --- Guardar cambios ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = strtoupper(trim($_POST['nombre']));
    $apellido = strtoupper(trim($_POST['apellido']));
    $ci = strtoupper(trim($_POST['ci']));
    $lugar = strtoupper(trim($_POST['lugar']));
    $celular = strtoupper(trim($_POST['celular']));
    $correo = trim($_POST['correo']);
    $tipo_vehiculo = strtoupper(trim($_POST['tipo_vehiculo']));
    $placa = strtoupper(trim($_POST['placa']));
    $color = strtoupper(trim($_POST['color']));
    $tipo_pago = strtoupper(trim($_POST['tipo_pago']));
    $tipo_servicio = strtoupper(trim($_POST['tipo_servicio']));
    $duracion = strtoupper(trim($_POST['duracion']));
    $espacio_id = intval($_POST['espacio']);
    $hora_salida = !empty($_POST['hora_salida']) ? date('Y-m-d') . ' ' . $_POST['hora_salida'] . ':00' : null;

    // Actualizar cliente
    $stmt = $conn->prepare("UPDATE clientes SET nombre=?, apellido=?, carnet_ci=?, lugar_emision=?, celular=?, correo=? WHERE id=?");
    $stmt->bind_param("ssssssi", $nombre, $apellido, $ci, $lugar, $celular, $correo, $row['cliente_id']);
    $stmt->execute();
    $stmt->close();

    // Actualizar vehículo
    $stmt = $conn->prepare("UPDATE vehiculos SET tipo_vehiculo=?, placa=?, color=?, tipo_pago=? WHERE id=?");
    $stmt->bind_param("ssssi", $tipo_vehiculo, $placa, $color, $tipo_pago, $row['vehiculo_id']);
    $stmt->execute();
    $stmt->close();

    // Actualizar servicio
    $stmt = $conn->prepare("UPDATE servicios SET tipo_servicio=?, duracion=? WHERE id=?");
    $stmt->bind_param("ssi", $tipo_servicio, $duracion, $row['servicio_id']);
    $stmt->execute();
    $stmt->close();

    // Actualizar registro
    $stmt = $conn->prepare("UPDATE registros SET espacio_id=?, hora_salida=? WHERE id=?");
    $stmt->bind_param("isi", $espacio_id, $hora_salida, $id);
    $stmt->execute();
    $stmt->close();

    $mensaje = "✅ Registro actualizado correctamente";
}

// --- Funciones auxiliares para JS ---
$espaciosJson = json_encode($espacios);
$preciosJson = json_encode($precios);

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Editar Registro - Parqueo</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background:#0d1b2a; color:#fff; font-family:'Segoe UI', sans-serif; }
h2 { color:#00d9ff; font-weight:bold; text-align:center; margin-bottom:20px; }
.card { background:#1b263b; border-radius:10px; padding:12px; margin-bottom:15px; box-shadow:0 3px 6px rgba(0,0,0,0.4); }
label { min-width:110px; font-weight:bold; }
.form-control, .form-select { background:#16213e; color:#fff; border:1px solid #415a77; border-radius:6px; }
.form-control:focus, .form-select:focus { border-color:#00d9ff; box-shadow:0 0 4px #00d9ff; }
.btn-success { background:#2a9d8f; border:none; }
.btn-info { background:#00d9ff; border:none; }
.btn-warning { background:#e9c46a; color:#000; border:none; }
.btn:hover { opacity:0.9; }
</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container py-3">
<h2><i class="bi bi-pencil-square"></i> Editar Registro</h2>

<?php if($mensaje): ?>
<div class="alert alert-success text-center"><?=$mensaje?></div>
<?php endif; ?>

<form method="POST" id="formEditar">
<!-- CLIENTE -->
<div class="card">
<h5 class="text-info mb-2"><i class="bi bi-person-fill"></i> Cliente</h5>
<div class="row g-2 mb-2">
<div class="col-md-6"><label>Nombre:</label><input name="nombre" class="form-control" value="<?=htmlspecialchars($row['nombre'])?>" required></div>
<div class="col-md-6"><label>Apellido:</label><input name="apellido" class="form-control" value="<?=htmlspecialchars($row['apellido'])?>" required></div>
<div class="col-md-6"><label>CI:</label><input name="ci" class="form-control" value="<?=htmlspecialchars($row['carnet_ci'])?>" required></div>
<div class="col-md-6"><label>Lugar:</label><input name="lugar" class="form-control" value="<?=htmlspecialchars($row['lugar_emision'])?>" required></div>
<div class="col-md-6"><label>Celular:</label><input name="celular" class="form-control" value="<?=htmlspecialchars($row['celular'])?>"></div>
<div class="col-md-6"><label>Correo:</label><input name="correo" type="email" class="form-control" value="<?=htmlspecialchars($row['correo'])?>"></div>
</div>
</div>

<!-- VEHÍCULO -->
<div class="card">
<h5 class="text-info mb-2"><i class="bi bi-truck"></i> Vehículo</h5>
<div class="row g-2 mb-2">
<div class="col-md-6"><label>Tipo Vehículo:</label>
<select name="tipo_vehiculo" id="tipo_vehiculo" class="form-select" onchange="actualizarDuracion()" required>
<option value="Auto" <?=$row['tipo_vehiculo']=='Auto'?'selected':''?>>AUTO</option>
<option value="Moto" <?=$row['tipo_vehiculo']=='Moto'?'selected':''?>>MOTO</option>
</select>
</div>
<div class="col-md-6"><label>Placa:</label><input name="placa" class="form-control" value="<?=htmlspecialchars($row['placa'])?>" required></div>
<div class="col-md-6"><label>Color:</label><input name="color" class="form-control" value="<?=htmlspecialchars($row['color'])?>"></div>
<div class="col-md-6"><label>Tipo Pago:</label>
<select name="tipo_pago" class="form-select" required>
<option value="Efectivo" <?=$row['tipo_pago']=='Efectivo'?'selected':''?>>EFECTIVO</option>
<option value="QR" <?=$row['tipo_pago']=='QR'?'selected':''?>>QR</option>
</select>
</div>
</div>
</div>

<!-- SERVICIO -->
<div class="card">
<h5 class="text-info mb-2"><i class="bi bi-gear-fill"></i> Servicio</h5>
<div class="row g-2 mb-2">
<div class="col-md-6"><label>Tipo Servicio:</label>
<select name="tipo_servicio" id="tipo_servicio" class="form-select" onchange="actualizarDuracion()" required>
<option value="Alojamiento" <?=$row['tipo_servicio']=='Alojamiento'?'selected':''?>>ALOJAMIENTO</option>
<option value="Temporal" <?=$row['tipo_servicio']=='Temporal'?'selected':''?>>TEMPORAL</option>
</select>
</div>
<div class="col-md-6"><label>Duración:</label>
<select name="duracion" id="duracion" class="form-select" onchange="mostrarPrecio()" required></select>
</div>
<div class="col-md-6"><label>Piso:</label>
<select id="piso" class="form-select" onchange="filtrarEspacios()" required>
<option value="">PISO</option>
<?php foreach($pisos as $p): ?>
<option value="<?=$p['id']?>" <?=$p['id']==$row['piso_id']?'selected':''?>><?=strtoupper($p['nombre'])?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-md-6"><label>Espacio:</label>
<select name="espacio" id="espacio" class="form-select" required>
<option value="">ESPACIO</option>
</select>
</div>
<div class="col-md-6"><label>Hora Salida:</label><input type="time" name="hora_salida" class="form-control" value="<?= $row['hora_salida'] ? date('H:i', strtotime($row['hora_salida'])) : '' ?>"></div>
<div class="col-md-6"><label>Precio:</label><input type="text" id="precio" class="form-control" readonly></div>
</div>
</div>

<div class="text-center mb-3">
<button type="submit" class="btn btn-success btn-lg"><i class="bi bi-check-circle"></i> Guardar Cambios</button>
<button type="button" class="btn btn-warning btn-lg" onclick="history.back();"><i class="bi bi-arrow-left-circle"></i> Volver</button>
</div>
</form>
</div>

<script>
const espacios = <?= $espaciosJson ?>;
const precios = <?= $preciosJson ?>;
const espacioSelect = document.getElementById('espacio');

function filtrarEspacios() {
    const pisoId = document.getElementById('piso').value;
    espacioSelect.innerHTML = '<option value="">ESPACIO</option>';
    espacios.forEach(e => {
        if (e.piso_id == pisoId) {
            const opt = document.createElement('option');
            opt.value = e.id;
            opt.textContent = e.codigo_espacio;
            if (e.id == <?= $row['espacio_id'] ?>) opt.selected = true;
            espacioSelect.appendChild(opt);
        }
    });
}

function actualizarDuracion() {
    const tipoVehiculo = document.getElementById('tipo_vehiculo').value;
    const tipoServicio = document.getElementById('tipo_servicio').value;
    const duracionSelect = document.getElementById('duracion');
    duracionSelect.innerHTML = '';
    const opciones = precios.filter(p => p.tipo_vehiculo === tipoVehiculo && p.tipo_servicio === tipoServicio);
    opciones.forEach(p => {
        const opt = document.createElement('option');
        opt.value = p.duracion;
        opt.textContent = p.duracion;
        if (p.duracion == "<?= $row['duracion'] ?>") opt.selected = true;
        duracionSelect.appendChild(opt);
    });
    mostrarPrecio();
}

function mostrarPrecio() {
    const tipoVehiculo = document.getElementById('tipo_vehiculo').value;
    const tipoServicio = document.getElementById('tipo_servicio').value;
    const duracion = document.getElementById('duracion').value;
    const precioInput = document.getElementById('precio');
    const seleccionado = precios.find(p => p.tipo_vehiculo === tipoVehiculo && p.tipo_servicio === tipoServicio && p.duracion === duracion);
    precioInput.value = seleccionado ? seleccionado.precio + ' BS' : '';
}

// Inicializar al cargar
document.addEventListener('DOMContentLoaded', () => {
    filtrarEspacios();
    actualizarDuracion();
});
</script>

</body>
</html>