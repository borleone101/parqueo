<?php  
require_once '../config.php';
date_default_timezone_set('America/La_Paz'); // Bolivia
session_start();

$mensaje = '';

// Datos dinámicos
$pisos = $conn->query("SELECT * FROM pisos")->fetch_all(MYSQLI_ASSOC);
$espacios = $conn->query("SELECT * FROM espacios WHERE ocupado = 0")->fetch_all(MYSQLI_ASSOC);
$precios = $conn->query("SELECT * FROM precios")->fetch_all(MYSQLI_ASSOC);

// Registro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Capturar datos y normalizar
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
    $hora_ingreso = date('Y-m-d H:i:s');
    $hora_salida = !empty($_POST['hora_salida']) ? date('Y-m-d') . ' ' . $_POST['hora_salida'] . ':00' : null;

    // Obtener precio
    $stmtPrecio = $conn->prepare("SELECT precio FROM precios WHERE tipo_vehiculo = ? AND tipo_servicio = ? AND duracion = ?");
    $stmtPrecio->bind_param("sss", $tipo_vehiculo, $tipo_servicio, $duracion);
    $stmtPrecio->execute();
    $resultado = $stmtPrecio->get_result();
    $precio = $resultado->fetch_assoc()['precio'] ?? 0;
    $stmtPrecio->close();

    // Insertar servicio
    $stmt = $conn->prepare("INSERT INTO servicios (tipo_servicio, duracion) VALUES (?, ?)");
    $stmt->bind_param("ss", $tipo_servicio, $duracion);
    $stmt->execute();
    $servicio_id = $stmt->insert_id;
    $stmt->close();

    // Insertar cliente
    $stmt = $conn->prepare("INSERT INTO clientes (nombre, apellido, carnet_ci, lugar_emision, celular, correo) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $nombre, $apellido, $ci, $lugar, $celular, $correo);
    $stmt->execute();
    $cliente_id = $stmt->insert_id;
    $stmt->close();

    // Insertar vehículo
    $stmt = $conn->prepare("INSERT INTO vehiculos (cliente_id, tipo_vehiculo, placa, color, tipo_pago) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $cliente_id, $tipo_vehiculo, $placa, $color, $tipo_pago);
    $stmt->execute();
    $vehiculo_id = $stmt->insert_id;
    $stmt->close();

    // Insertar registro
    $pagado = 0;
    $stmt = $conn->prepare("INSERT INTO registros (cliente_id, vehiculo_id, servicio_id, espacio_id, hora_ingreso, hora_salida, monto, pagado) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiissdi", $cliente_id, $vehiculo_id, $servicio_id, $espacio_id, $hora_ingreso, $hora_salida, $precio, $pagado);
    $stmt->execute();
    $stmt->close();

    // Marcar espacio como ocupado
    $conn->query("UPDATE espacios SET ocupado = 1 WHERE id = $espacio_id");

    $mensaje = "✅ Registro exitoso. Se registró un monto de Bs. $precio";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Registrar Cliente - Parqueo</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
    body { background-color: #101820; color: #f5f5f5; font-family: 'Segoe UI', sans-serif; }
    h2 { font-weight: bold; color: #00d9ff; font-size: 1.5rem; text-align: center; margin-bottom: 20px; }
    .card { background: #1a2634; border: none; border-radius: 12px; padding: 12px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.4); }
    .row.g-2.mb-2 > .col-md-6 { display: flex; align-items: center; gap: 10px; }
    label { color: white; font-weight: bold; min-width: 110px; text-align: left; }
    .form-control, .form-select { flex: 1; background: #0d1b2a; color: #fff; border: 1px solid #415a77; border-radius: 6px; font-size: 0.85rem; height: 36px; }
    .form-control:focus, .form-select:focus { border-color: #00d9ff; box-shadow: 0 0 4px #00d9ff; }
    .btn-lg { font-size: 0.9rem; padding: 6px 16px; border-radius: 8px; }
    .btn-success { background: #2ecc71; border: none; } .btn-info { background: #3498db; border: none; }
    .btn-warning { background: #f1c40f; border: none; color: #000; } .btn:hover { opacity: 0.9; }
    .help-box { background: #0d1b2a; padding: 15px; border-radius: 10px; border: 1px solid #415a77; }
    .help-box h5 { color: #00d9ff; }
    .help-box ul { font-size: 0.85rem; padding-left: 20px; }
    .help-box li { margin-bottom: 6px; }
</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<?php include 'navbar.php'; ?>
<div class="container py-3">
    <h2><i class="bi bi-car-front-fill"></i> Registro de Ingreso</h2>
    <div class="row">
        <!-- FORMULARIO -->
        <div class="col-lg-8">
            <form method="POST" id="formParqueo">
                <!-- CLIENTE -->
                <div class="card">
                    <h5 class="text-info mb-2"><i class="bi bi-person-fill"></i> Cliente</h5>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6"><label>Nombre:</label><input name="nombre" class="form-control text-uppercase" required></div>
                        <div class="col-md-6"><label>Apellido:</label><input name="apellido" class="form-control text-uppercase" required></div>
                        <div class="col-md-6"><label>CI:</label><input name="ci" class="form-control text-uppercase" required></div>
                        <div class="col-md-6"><label>Lugar:</label><input name="lugar" class="form-control text-uppercase" required></div>
                        <div class="col-md-6"><label>Celular:</label><input name="celular" class="form-control text-uppercase"></div>
                        <div class="col-md-6"><label>Correo:</label><input name="correo" type="email" class="form-control"></div>
                    </div>
                </div>
                <!-- VEHÍCULO -->
                <div class="card">
                    <h5 class="text-info mb-2"><i class="bi bi-truck"></i> Vehículo</h5>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6"><label>Tipo Vehículo:</label>
                            <select name="tipo_vehiculo" id="tipo_vehiculo" class="form-select text-uppercase" onchange="actualizarDuracion()" required>
                                <option value="Auto">AUTO</option><option value="Moto">MOTO</option>
                            </select>
                        </div>
                        <div class="col-md-6"><label>Placa:</label><input name="placa" class="form-control text-uppercase" required></div>
                        <div class="col-md-6"><label>Color:</label><input name="color" class="form-control text-uppercase"></div>
                        <div class="col-md-6"><label>Tipo Pago:</label>
                            <select name="tipo_pago" class="form-select text-uppercase" required>
                                <option value="Efectivo">EFECTIVO</option><option value="QR">QR</option>
                            </select>
                        </div>
                    </div>
                </div>
                <!-- SERVICIO -->
                <div class="card">
                    <h5 class="text-info mb-2"><i class="bi bi-gear-fill"></i> Servicio</h5>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6"><label>Tipo Servicio:</label>
                            <select name="tipo_servicio" id="tipo_servicio" class="form-select text-uppercase" onchange="actualizarDuracion()" required>
                                <option value="Alojamiento">ALOJAMIENTO</option><option value="Temporal">TEMPORAL</option>
                            </select>
                        </div>
                        <div class="col-md-6"><label>Duración:</label>
                            <select name="duracion" id="duracion" class="form-select text-uppercase" onchange="mostrarPrecio()" required></select>
                        </div>
                        <div class="col-md-6"><label>Piso:</label>
                            <select id="piso" class="form-select text-uppercase" onchange="filtrarEspacios()" required>
                                <option value="">PISO</option>
                                <?php foreach ($pisos as $p): ?><option value="<?= $p['id'] ?>"><?= strtoupper($p['nombre']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6"><label>Espacio:</label>
                            <select name="espacio" id="espacio" class="form-select text-uppercase" required>
                                <option value="">ESPACIO</option>
                            </select>
                        </div>
                        <div class="col-md-6"><label>Hora Ingreso:</label><input class="form-control" value="<?= date('Y-m-d H:i:s') ?>" readonly></div>
                        <div class="col-md-6"><label>Hora Salida:</label><input type="time" name="hora_salida" class="form-control"></div>
                        <div class="col-md-6"><label>Precio:</label><input type="text" id="precio" class="form-control text-uppercase" readonly></div>
                    </div>
                </div>
                <!-- BOTONES -->
                <div class="text-center mb-3 d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#qrModal"><i class="bi bi-qr-code"></i> QR</button>
                    <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-check-circle"></i> Registrar</button>
                    <button type="button" class="btn btn-warning btn-lg" onclick="document.getElementById('formParqueo').reset();"><i class="bi bi-x-circle"></i> Limpiar</button>
                </div>
            </form>
        </div>

        <!-- INSTRUCCIONES -->
        <div class="col-lg-4">
            <div class="help-box">
                <h5><i class="bi bi-info-circle-fill"></i> Instrucciones</h5>
                <ul>
                    <li><i class="bi bi-person-fill"></i> Nombre y Apellido en MAYÚSCULAS.</li>
                    <li><i class="bi bi-card-heading"></i> CI: Solo números y letras.</li>
                    <li><i class="bi bi-geo-alt-fill"></i> Lugar: Departamento o Ciudad.</li>
                    <li><i class="bi bi-telephone-fill"></i> Celular: Solo números (opcional).</li>
                    <li><i class="bi bi-envelope-fill"></i> Correo: Formato válido (ej. ejemplo@correo.com).</li>
                    <li><i class="bi bi-car-front-fill"></i> Placa: Obligatoria y sin espacios raros.</li>
                    <li><i class="bi bi-palette-fill"></i> Color: Opcional.</li>
                    <li><i class="bi bi-cash-coin"></i> Tipo de pago: Efectivo o QR.</li>
                    <li><i class="bi bi-building"></i> Seleccione Piso y Espacio disponible.</li>
                    <li><i class="bi bi-clock-fill"></i> Hora Salida: Opcional, solo si es temporal.</li>
                </ul>
            </div>
        </div>

    </div>
</div>

<!-- MODAL QR -->
<div class="modal fade" id="qrModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content bg-dark text-white">
      <div class="modal-header bg-primary">
        <h5 class="modal-title">Código QR</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <img src="../assets/qr.png" class="img-fluid rounded" alt="QR">
      </div>
    </div>
  </div>
</div>

<script>
const espacios = <?= json_encode($espacios) ?>;
const precios = <?= json_encode($precios) ?>;

function filtrarEspacios() {
    const pisoId = document.getElementById('piso').value;
    const espacioSelect = document.getElementById('espacio');
    espacioSelect.innerHTML = '<option value="">ESPACIO</option>';
    espacios.forEach(e => {
        if (e.piso_id == pisoId && e.ocupado == 0) {
            const option = document.createElement('option');
            option.value = e.id;
            option.textContent = e.codigo_espacio;
            espacioSelect.appendChild(option);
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

document.addEventListener('DOMContentLoaded', actualizarDuracion);
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
