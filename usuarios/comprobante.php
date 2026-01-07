<?php 
require '../config.php';
require 'libs/fpdf.php'; // Asegurate de tener fpdf.php en la carpeta correcta

if (!isset($_GET['registro_id'])) {
    die("Error: no se proporciono registro valido.");
}

$registro_id = intval($_GET['registro_id']);

// Obtener datos del registro
$sql = "SELECT r.id, c.nombre, c.apellido, c.carnet_ci, c.celular, c.correo,
               v.tipo_vehiculo, v.placa, v.color,
               s.tipo_servicio, s.duracion,
               e.codigo_espacio, p.nombre AS piso,
               r.hora_ingreso, r.hora_salida, r.monto, r.pagado
        FROM registros r
        JOIN clientes c ON r.cliente_id = c.id
        JOIN vehiculos v ON r.vehiculo_id = v.id
        JOIN servicios s ON r.servicio_id = s.id
        JOIN espacios e ON r.espacio_id = e.id
        JOIN pisos p ON e.piso_id = p.id
        WHERE r.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $registro_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Registro no encontrado.");
}

$data = $result->fetch_assoc();

// Crear PDF tamaño carta
$pdf = new FPDF('P','mm','A4'); // 210x297 mm
$pdf->AddPage();

// Fondo azul oscuro
$pdf->SetFillColor(10,28,44);
$pdf->Rect(0,0,210,297,'F');

// Encabezado
$pdf->SetFont('Arial','B',16);
$pdf->SetTextColor(255,215,0); // dorado
$pdf->Cell(0,10,'BANCO DE PARQUEO',0,1,'C');

// Separador dorado
$pdf->SetDrawColor(255,215,0);
$pdf->SetLineWidth(0.8);
$pdf->Line(20,20,190,20);

// Datos del cliente
$pdf->Ln(10);
$pdf->SetTextColor(255,255,255); // blanco
$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Cliente:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$data['nombre'].' '.$data['apellido'],0,1);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'CI:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$data['carnet_ci'],0,1);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Celular:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$data['celular'],0,1);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Correo:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$data['correo'],0,1);

// Datos del vehiculo
$pdf->Ln(5);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Vehiculo:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$data['tipo_vehiculo'].' - '.$data['color'],0,1);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Placa:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$data['placa'],0,1);

// Servicio y espacio
$pdf->Ln(5);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Servicio:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$data['tipo_servicio'].' ('.$data['duracion'].')',0,1);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Piso/Espacio:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$data['piso'].' - '.$data['codigo_espacio'],0,1);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Ingreso:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,date('d/m/Y H:i', strtotime($data['hora_ingreso'])),0,1);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Salida:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$data['hora_salida'] ? date('d/m/Y H:i', strtotime($data['hora_salida'])) : 'Pendiente',0,1);

// Pagado
$pdf->Ln(5);
$pdf->SetFont('Arial','B',12);
if ($data['pagado']) {
    $pdf->SetTextColor(0,128,0); // verde
} else {
    $pdf->SetTextColor(255,0,0); // rojo
}
$pdf->Cell(50,8,'Pagado:',0,0);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,8,$data['pagado'] ? 'SI' : 'NO',0,1);

// Monto
$pdf->SetTextColor(255,255,255);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Monto:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,number_format($data['monto'],2).' Bs',0,1);

// Nota al pie
$pdf->Ln(10);
$pdf->SetFont('Arial','I',10);
$pdf->SetTextColor(200);
$pdf->MultiCell(0,6,'Este comprobante es generado automaticamente por el sistema.',0,'C');

// Salida
$pdf->Output('I','comprobante_'.$data['nombre'].'.pdf');
