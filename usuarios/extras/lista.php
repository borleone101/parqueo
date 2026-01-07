<?php
require_once '../config.php';
date_default_timezone_set('America/La_Paz');
session_start();

// Filtrado y búsqueda
$filtroServicio = $_GET['filtro_servicio'] ?? '';
$filtroPago = $_GET['filtro_pagado'] ?? '';
$filtroVehiculo = $_GET['filtro_vehiculo'] ?? '';
$filtroPiso = $_GET['filtro_piso'] ?? '';
$busqueda = $_GET['busqueda'] ?? '';
$fechaInicio = $_GET['fecha_inicio'] ?? '';
$fechaFin = $_GET['fecha_fin'] ?? '';

// Paginación
$registrosPorPagina = 15;
$paginaActual = $_GET['pagina'] ?? 1;
$offset = ($paginaActual - 1) * $registrosPorPagina;

// Construir query base con joins
$sql = "
SELECT r.id, c.nombre, c.apellido, c.carnet_ci, c.celular, 
       v.tipo_vehiculo, v.placa, v.color, v.tipo_pago,
       s.tipo_servicio, s.duracion, e.codigo_espacio, p.nombre AS piso,
       r.hora_ingreso, r.hora_salida, r.pagado, r.monto
FROM registros r
JOIN clientes c ON r.cliente_id = c.id
JOIN vehiculos v ON r.vehiculo_id = v.id
JOIN servicios s ON r.servicio_id = s.id
JOIN espacios e ON r.espacio_id = e.id
JOIN pisos p ON e.piso_id = p.id
WHERE 1=1
";

// Query para contar total de registros
$sqlCount = "
SELECT COUNT(*) as total
FROM registros r
JOIN clientes c ON r.cliente_id = c.id
JOIN vehiculos v ON r.vehiculo_id = v.id
JOIN servicios s ON r.servicio_id = s.id
JOIN espacios e ON r.espacio_id = e.id
JOIN pisos p ON e.piso_id = p.id
WHERE 1=1
";

// Aplicar filtros
$params = [];
$filtros = "";

if ($filtroServicio && in_array($filtroServicio, ['Alojamiento', 'Temporal'])) {
    $filtros .= " AND s.tipo_servicio = ?";
    $params[] = $filtroServicio;
}

if ($filtroVehiculo && in_array($filtroVehiculo, ['Auto', 'Moto'])) {
    $filtros .= " AND v.tipo_vehiculo = ?";
    $params[] = $filtroVehiculo;
}

if ($filtroPiso) {
    $filtros .= " AND p.id = ?";
    $params[] = $filtroPiso;
}

if ($filtroPago !== '') {
    if ($filtroPago == 'pagado') {
        $filtros .= " AND r.pagado = 1";
    } elseif ($filtroPago == 'nopagado') {
        $filtros .= " AND r.pagado = 0";
    }
}

if ($fechaInicio) {
    $filtros .= " AND DATE(r.hora_ingreso) >= ?";
    $params[] = $fechaInicio;
}

if ($fechaFin) {
    $filtros .= " AND DATE(r.hora_ingreso) <= ?";
    $params[] = $fechaFin;
}

if ($busqueda) {
    $filtros .= " AND (c.nombre LIKE ? OR c.apellido LIKE ? OR v.placa LIKE ? OR c.carnet_ci LIKE ?)";
    $likeBusqueda = "%$busqueda%";
    $params[] = $likeBusqueda;
    $params[] = $likeBusqueda;
    $params[] = $likeBusqueda;
    $params[] = $likeBusqueda;
}

// Aplicar filtros a ambas queries
$sql .= $filtros;
$sqlCount .= $filtros;

// Obtener total de registros
$stmtCount = $conn->prepare($sqlCount);
if ($params) {
    $types = str_repeat('s', count($params));
    $stmtCount->bind_param($types, ...$params);
}
$stmtCount->execute();
$totalRegistros = $stmtCount->get_result()->fetch_assoc()['total'];
$totalPaginas = ceil($totalRegistros / $registrosPorPagina);

// Agregar ordenamiento y límite
$sql .= " ORDER BY r.hora_ingreso DESC LIMIT ? OFFSET ?";
$params[] = $registrosPorPagina;
$params[] = $offset;

$stmt = $conn->prepare($sql);
if ($params) {
    $types = str_repeat('s', count($params) - 2) . 'ii'; // últimos dos son integers
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Obtener pisos para filtro
$pisos = $conn->query("SELECT * FROM pisos ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);

// Estadísticas rápidas
$statsQuery = "
SELECT 
    COUNT(*) as total_registros,
    SUM(CASE WHEN pagado = 1 THEN 1 ELSE 0 END) as pagados,
    SUM(CASE WHEN pagado = 0 THEN 1 ELSE 0 END) as no_pagados,
    SUM(CASE WHEN pagado = 1 THEN monto ELSE 0 END) as total_ingresos,
    COUNT(CASE WHEN hora_salida IS NULL THEN 1 END) as vehiculos_dentro
FROM registros r
WHERE DATE(r.hora_ingreso) = CURDATE()
";
$stats = $conn->query($statsQuery)->fetch_assoc();

// Acciones masivas
if (isset($_POST['accion']) && isset($_POST['registro_id'])) {
    $accion = $_POST['accion'];
    $id = intval($_POST['registro_id']);

    if ($accion === 'pagar') {
        $conn->query("UPDATE registros SET pagado = 1 WHERE id = $id");
        $mensaje = "Registro marcado como pagado.";
    } elseif ($accion === 'salida') {
        $horaSalida = date('Y-m-d H:i:s');
        // Liberar espacio
        $conn->query("UPDATE espacios SET ocupado = 0 WHERE id = (SELECT espacio_id FROM registros WHERE id = $id)");
        $conn->query("UPDATE registros SET hora_salida = '$horaSalida' WHERE id = $id");
        $mensaje = "Salida registrada y espacio liberado.";
    } elseif ($accion === 'eliminar') {
        // Liberar espacio si no hay salida registrada
        $registro = $conn->query("SELECT espacio_id, hora_salida FROM registros WHERE id = $id")->fetch_assoc();
        if (!$registro['hora_salida']) {
            $conn->query("UPDATE espacios SET ocupado = 0 WHERE id = " . $registro['espacio_id']);
        }
        $conn->query("DELETE FROM registros WHERE id = $id");
        $mensaje = "Registro eliminado.";
    }
    
    // Mantener filtros en redirect
    $queryString = http_build_query($_GET);
    header("Location: dashboard.php?" . $queryString);
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>📊 Dashboard Parqueo</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
    body {
        background: linear-gradient(135deg, #0d1b2a 0%, #1b263b 100%);
        color: #fff;
        font-family: 'Segoe UI', sans-serif;
        min-height: 100vh;
    }
    
    .dashboard-header {
        background: linear-gradient(135deg, #00d9ff 0%, #0077b6 100%);
        padding: 20px 0;
        margin-bottom: 30px;
        box-shadow: 0 4px 20px rgba(0, 217, 255, 0.3);
    }
    
    .dashboard-title {
        text-align: center;
        font-weight: bold;
        color: #000;
        margin: 0;
        font-size: 2rem;
    }
    
    .stats-card {
        background: rgba(27, 38, 59, 0.8);
        border: 1px solid #00d9ff;
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
        backdrop-filter: blur(10px);
        transition: transform 0.3s ease;
    }
    
    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 217, 255, 0.2);
    }
    
    .stat-number {
        font-size: 2rem;
        font-weight: bold;
        color: #00d9ff;
    }
    
    .stat-label {
        font-size: 0.9rem;
        color: #a8b2d1;
        margin-top: 5px;
    }
    
    .filters-section {
        background: rgba(27, 38, 59, 0.9);
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
        border: 1px solid #415a77;
    }
    
    .table-container {
        background: rgba(27, 38, 59, 0.95);
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        margin-bottom: 20px;
    }
    
    .table {
        background-color: transparent;
        margin-bottom: 0;
    }
    
    .table thead {
        background: linear-gradient(135deg, #00d9ff 0%, #0077b6 100%);
        color: #000;
    }
    
    .table thead th {
        border: none;
        font-weight: 600;
        padding: 15px 10px;
        text-align: center;
        vertical-align: middle;
    }
    
    .table tbody tr {
        border-bottom: 1px solid #415a77;
        transition: all 0.3s ease;
    }
    
    .table tbody tr:hover {
        background-color: rgba(0, 217, 255, 0.1);
    }
    
    .table tbody tr.selected {
        background: linear-gradient(135deg, rgba(0, 217, 255, 0.2) 0%, rgba(0, 119, 182, 0.2) 100%);
        border-left: 4px solid #00d9ff;
    }
    
    .table tbody td {
        border: none;
        padding: 12px 8px;
        vertical-align: middle;
        font-size: 0.9rem;
    }
    
    .badge {
        font-size: 0.8em;
        padding: 6px 10px;
        border-radius: 20px;
    }
    
    .btn-sm { 
        padding: 6px 12px; 
        font-size: 0.85rem;
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .btn-success { 
        background: linear-gradient(135deg, #2a9d8f 0%, #238174 100%);
        border: none;
        box-shadow: 0 4px 15px rgba(42, 157, 143, 0.3);
    }
    
    .btn-warning { 
        background: linear-gradient(135deg, #e9c46a 0%, #d4ac0d 100%);
        color: #000;
        border: none;
        box-shadow: 0 4px 15px rgba(233, 196, 106, 0.3);
    }
    
    .btn-danger { 
        background: linear-gradient(135deg, #e76f51 0%, #c0392b 100%);
        border: none;
        box-shadow: 0 4px 15px rgba(231, 111, 81, 0.3);
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #00d9ff 0%, #0077b6 100%);
        border: none;
        color: #000;
        font-weight: 600;
    }
    
    .btn-secondary { 
        background: linear-gradient(135deg, #415a77 0%, #264653 100%);
        border: none;
    }
    
    .btn:hover { 
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
    }
    
    .form-control, .form-select {
        background-color: rgba(27, 38, 59, 0.8);
        border: 1px solid #415a77;
        color: #fff;
        border-radius: 8px;
    }
    
    .form-control:focus, .form-select:focus {
        background-color: rgba(27, 38, 59, 0.9);
        border-color: #00d9ff;
        box-shadow: 0 0 0 0.2rem rgba(0, 217, 255, 0.25);
        color: #fff;
    }
    
    .form-control::placeholder {
        color: #a8b2d1;
    }
    
    .pagination {
        justify-content: center;
        margin-top: 20px;
    }
    
    .page-link {
        background-color: rgba(27, 38, 59, 0.8);
        border: 1px solid #415a77;
        color: #00d9ff;
    }
    
    .page-link:hover {
        background-color: rgba(0, 217, 255, 0.1);
        border-color: #00d9ff;
        color: #00d9ff;
    }
    
    .page-item.active .page-link {
        background: linear-gradient(135deg, #00d9ff 0%, #0077b6 100%);
        border-color: #00d9ff;
        color: #000;
    }
    
    .actions-panel {
        background: rgba(27, 38, 59, 0.9);
        border-radius: 15px;
        padding: 20px;
        border: 1px solid #415a77;
        text-align: center;
    }
    
    .status-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.8rem;
        font-weight: 600;
    }
    
    .status-active {
        background: rgba(42, 157, 143, 0.2);
        color: #2a9d8f;
        border: 1px solid #2a9d8f;
    }
    
    .status-pending {
        background: rgba(233, 196, 106, 0.2);
        color: #e9c46a;
        border: 1px solid #e9c46a;
    }
    
    .alert-custom {
        background: rgba(42, 157, 143, 0.2);
        border: 1px solid #2a9d8f;
        color: #2a9d8f;
        border-radius: 10px;
    }
</style>
</head>
<body>

<div class="dashboard-header">
    <div class="container">
        <h1 class="dashboard-title">
            <i class="bi bi-speedometer2 me-3"></i>DASHBOARD CONTROL PARQUEO
        </h1>
    </div>
</div>

<div class="container-fluid px-4">
    
    <!-- Estadísticas diarias -->
    <div class="row mb-4">
        <div class="col-md-2">
            <div class="stats-card">
                <div class="stat-number"><?= $stats['total_registros'] ?></div>
                <div class="stat-label"><i class="bi bi-calendar-day"></i> Hoy</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stats-card">
                <div class="stat-number"><?= $stats['vehiculos_dentro'] ?></div>
                <div class="stat-label"><i class="bi bi-car-front"></i> Dentro</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stats-card">
                <div class="stat-number"><?= $stats['pagados'] ?></div>
                <div class="stat-label"><i class="bi bi-check-circle"></i> Pagados</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stats-card">
                <div class="stat-number"><?= $stats['no_pagados'] ?></div>
                <div class="stat-label"><i class="bi bi-x-circle"></i> Pendientes</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stats-card">
                <div class="stat-number"><?= number_format($stats['total_ingresos'], 2) ?> Bs</div>
                <div class="stat-label"><i class="bi bi-currency-dollar"></i> Ingresos del Día</div>
            </div>
        </div>
    </div>

    <!-- Filtros y búsqueda -->
    <div class="filters-section">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">🔍 Buscar</label>
                <input type="text" name="busqueda" placeholder="Cliente, placa o CI" class="form-control" value="<?= htmlspecialchars($busqueda) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">📅 Desde</label>
                <input type="date" name="fecha_inicio" class="form-control" value="<?= htmlspecialchars($fechaInicio) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">📅 Hasta</label>
                <input type="date" name="fecha_fin" class="form-control" value="<?= htmlspecialchars($fechaFin) ?>">
            </div>
            <div class="col-md-1">
                <label class="form-label">🏢 Servicio</label>
                <select name="filtro_servicio" class="form-select">
                    <option value="">Todos</option>
                    <option value="Alojamiento" <?= $filtroServicio === 'Alojamiento' ? 'selected' : '' ?>>Alojamiento</option>
                    <option value="Temporal" <?= $filtroServicio === 'Temporal' ? 'selected' : '' ?>>Temporal</option>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label">🚗 Vehículo</label>
                <select name="filtro_vehiculo" class="form-select">
                    <option value="">Todos</option>
                    <option value="Auto" <?= $filtroVehiculo === 'Auto' ? 'selected' : '' ?>>Auto</option>
                    <option value="Moto" <?= $filtroVehiculo === 'Moto' ? 'selected' : '' ?>>Moto</option>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label">🏗️ Piso</label>
                <select name="filtro_piso" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach ($pisos as $piso): ?>
                        <option value="<?= $piso['id'] ?>" <?= $filtroPiso == $piso['id'] ? 'selected' : '' ?>><?= $piso['nombre'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label">💰 Pago</label>
                <select name="filtro_pagado" class="form-select">
                    <option value="">Todos</option>
                    <option value="pagado" <?= $filtroPago === 'pagado' ? 'selected' : '' ?>>Pagados</option>
                    <option value="nopagado" <?= $filtroPago === 'nopagado' ? 'selected' : '' ?>>No pagados</option>
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-funnel"></i> Filtrar
                </button>
            </div>
        </form>
        
        <div class="row mt-3">
            <div class="col-12 d-flex justify-content-between align-items-center">
                <div>
                    <button type="button" onclick="location.reload()" class="btn btn-secondary">
                        <i class="bi bi-arrow-clockwise"></i> Actualizar
                    </button>
                    <a href="dashboard.php" class="btn btn-outline-light ms-2">
                        <i class="bi bi-arrow-counterclockwise"></i> Limpiar Filtros
                    </a>
                </div>
                <div class="text-light">
                    <small>Mostrando <?= min($registrosPorPagina, $totalRegistros) ?> de <?= $totalRegistros ?> registros</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de registros -->
    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle text-center">
                <thead>
                    <tr>
                        <th width="5%">#</th>
                        <th width="15%">Cliente</th>
                        <th width="10%">CI</th>
                        <th width="8%">Teléfono</th>
                        <th width="12%">Vehículo</th>
                        <th width="8%">Placa</th>
                        <th width="8%">Servicio</th>
                        <th width="6%">Piso</th>
                        <th width="6%">Espacio</th>
                        <th width="10%">Ingreso</th>
                        <th width="8%">Estado</th>
                        <th width="6%">Monto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr data-id="<?= $row['id'] ?>" onclick="seleccionarFila(this)" style="cursor:pointer;">
                                <td><span class="badge bg-secondary"><?= $row['id'] ?></span></td>
                                <td class="text-start">
                                    <strong><?= htmlspecialchars($row['nombre'] . ' ' . $row['apellido']) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($row['carnet_ci']) ?></td>
                                <td><?= htmlspecialchars($row['celular']) ?></td>
                                <td>
                                    <span class="badge <?= $row['tipo_vehiculo'] == 'Auto' ? 'bg-info' : 'bg-warning' ?>">
                                        <?= $row['tipo_vehiculo'] == 'Auto' ? '🚗' : '🏍️' ?> <?= htmlspecialchars($row['tipo_vehiculo']) ?>
                                    </span>
                                    <br><small class="text-muted"><?= htmlspecialchars($row['color']) ?></small>
                                </td>
                                <td><strong><?= htmlspecialchars($row['placa']) ?></strong></td>
                                <td>
                                    <span class="badge <?= $row['tipo_servicio'] == 'Alojamiento' ? 'bg-success' : 'bg-primary' ?>">
                                        <?= htmlspecialchars($row['tipo_servicio']) ?>
                                    </span>
                                    <br><small><?= htmlspecialchars($row['duracion']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($row['piso']) ?></td>
                                <td><span class="badge bg-dark"><?= htmlspecialchars($row['codigo_espacio']) ?></span></td>
                                <td>
                                    <small><?= date('d/m/Y', strtotime($row['hora_ingreso'])) ?></small>
                                    <br><strong><?= date('H:i', strtotime($row['hora_ingreso'])) ?></strong>
                                </td>
                                <td>
                                    <?php if ($row['hora_salida']): ?>
                                        <span class="status-badge status-pending">🚪 Salió</span>
                                        <br><small><?= date('H:i', strtotime($row['hora_salida'])) ?></small>
                                    <?php else: ?>
                                        <span class="status-badge status-active">🚗 Dentro</span>
                                    <?php endif; ?>
                                    <br>
                                    <?php if ($row['pagado']): ?>
                                        <span class="badge bg-success">✅ Pagado</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">❌ Pendiente</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= number_format($row['monto'], 2) ?> Bs</strong></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="12" class="text-center text-muted py-4">
                            <i class="bi bi-inbox display-4 d-block mb-3"></i>
                            No hay registros que mostrar
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Paginación -->
    <?php if ($totalPaginas > 1): ?>
    <nav aria-label="Paginación">
        <ul class="pagination">
            <?php if ($paginaActual > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $paginaActual - 1])) ?>">Anterior</a>
                </li>
            <?php endif; ?>
            
            <?php for ($i = max(1, $paginaActual - 2); $i <= min($totalPaginas, $paginaActual + 2); $i++): ?>
                <li class="page-item <?= $i == $paginaActual ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $i])) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            
            <?php if ($paginaActual < $totalPaginas): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $paginaActual + 1])) ?>">Siguiente</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
    <?php endif; ?>

    <!-- Panel de acciones -->
    <div class="actions-panel">
        <h5 class="mb-3"><i class="bi bi-tools"></i> ACCIONES RÁPIDAS</h5>
        <p class="text-muted mb-3">Selecciona un registro de la tabla para habilitar las acciones</p>
        
        <form id="formAcciones" method="POST" class="d-flex justify-content-center gap-3 flex-wrap">
            <input type="hidden" name="registro_id" id="registro_id" value="">
            <input type="hidden" name="accion" id="accion" value="">
            
            <button type="button" class="btn btn-success btn-accion" onclick="confirmarAccion('pagar')" disabled>
                <i class="bi bi-credit-card"></i> Marcar Pagado
            </button>
            <button type="button" class="btn btn-warning btn-accion" onclick="confirmarAccion('salida')" disabled>
                <i class="bi bi-box-arrow-right"></i> Registrar Salida
            </button>
            <button type="button" class="btn btn-danger btn-accion" onclick="confirmarAccion('eliminar')" disabled>
                <i class="bi bi-trash"></i> Eliminar Registro
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Permite seleccionar una fila
    function seleccionarFila(tr) {
        // Deseleccionar todas
        document.querySelectorAll('tbody tr').forEach(row => row.classList.remove('selected'));
        // Seleccionar la clickeada
        tr.classList.add('selected');
        // Guardar id en input oculto
        document.getElementById('registro_id').value = tr.dataset.id;
        // Activar botones
        document.querySelectorAll('.btn-accion').forEach(btn => btn.disabled = false);
        
        // Actualizar texto de confirmación con datos del registro
        const clienteNombre = tr.cells[1].textContent.trim();
        const placa = tr.cells[5].textContent.trim();
        window.selectedRecord = { nombre: clienteNombre, placa: placa };
    }

    // Confirmar acción antes de enviar
    function confirmarAccion(accion) {
        const registroId = document.getElementById('registro_id').value;
        if (!registroId) {
            alert('⚠️ Por favor selecciona un registro primero.');
            return false;
        }
        
        let mensaje = '';
        let icono = '';
        const record = window.selectedRecord || {};
        
        if (accion === 'eliminar') {
            mensaje = `🗑️ ¿Eliminar el registro de ${record.nombre} (${record.placa})?`;
            icono = '⚠️';
        } else if (accion === 'pagar') {
            mensaje = `💳 ¿Marcar como PAGADO el registro de ${record.nombre} (${record.placa})?`;
            icono = '✅';
        } else if (accion === 'salida') {
            mensaje = `🚪 ¿Registrar SALIDA para ${record.nombre} (${record.placa})?\n\nEsto liberará el espacio de parqueo.`;
            icono = '🚗';
        }
        
        if (confirm(icono + ' ' + mensaje)) {
            document.getElementById('accion').value = accion;
            document.getElementById('formAcciones').submit();
        }
    }

    // Funciones de utilidad
    function exportarDatos() {
        const params = new URLSearchParams(window.location.search);
        params.set('exportar', 'excel');
        window.open('?' + params.toString(), '_blank');
    }

    function imprimirReporte() {
        window.print();
    }

    // Auto-refresh cada 5 minutos para mantener datos actualizados
    setInterval(function() {
        // Solo refrescar si no hay registro seleccionado
        if (!document.getElementById('registro_id').value) {
            location.reload();
        }
    }, 300000); // 5 minutos

    // Mostrar notificaciones de acciones completadas
    <?php if (isset($mensaje)): ?>
        // Mostrar notificación temporal
        const notification = document.createElement('div');
        notification.className = 'alert alert-custom alert-dismissible fade show position-fixed';
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        notification.innerHTML = `
            <i class="bi bi-check-circle-fill me-2"></i><?= $mensaje ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(notification);
        
        // Auto-remover después de 5 segundos
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    <?php endif; ?>

    // Atajos de teclado
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey) {
            switch(e.key) {
                case 'f':
                case 'F':
                    e.preventDefault();
                    document.querySelector('input[name="busqueda"]').focus();
                    break;
                case 'r':
                case 'R':
                    e.preventDefault();
                    location.reload();
                    break;
            }
        }
    });

    // Highlight de búsqueda
    function highlightSearchTerm() {
        const searchTerm = '<?= htmlspecialchars($busqueda) ?>';
        if (searchTerm.length > 0) {
            const cells = document.querySelectorAll('tbody td');
            cells.forEach(cell => {
                const text = cell.innerHTML;
                const highlightedText = text.replace(
                    new RegExp(`(${searchTerm})`, 'gi'),
                    '<mark style="background: rgba(255, 255, 0, 0.3); color: inherit;">$1</mark>'
                );
                cell.innerHTML = highlightedText;
            });
        }
    }

    // Ejecutar al cargar la página
    document.addEventListener('DOMContentLoaded', function() {
        highlightSearchTerm();
        
        // Tooltip para botones deshabilitados
        document.querySelectorAll('.btn-accion[disabled]').forEach(btn => {
            btn.title = 'Selecciona un registro de la tabla para habilitar esta acción';
        });
    });

    // Función para limpiar selección
    function limpiarSeleccion() {
        document.querySelectorAll('tbody tr').forEach(row => row.classList.remove('selected'));
        document.getElementById('registro_id').value = '';
        document.querySelectorAll('.btn-accion').forEach(btn => btn.disabled = true);
        window.selectedRecord = null;
    }
</script>

<!-- Estilos adicionales para impresión -->
<style media="print">
    .filters-section, .actions-panel, .btn, .pagination { display: none !important; }
    .stats-card { page-break-inside: avoid; }
    .table-container { box-shadow: none; border: 1px solid #000; }
    body { background: white !important; color: black !important; }
    .table, .table th, .table td { border: 1px solid #000 !important; }
    .dashboard-header { background: #f8f9fa !important; color: black !important; }
</style>

</body>
</html>