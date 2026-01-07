<?php
// desactivar_cliente.php
session_start();
require_once '../config.php'; // Asegúrate de que aquí está tu conexión a la base de datos

// Verificar que el usuario esté logueado (opcional)
if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

// Validar si llega el ID
if (!isset($_GET['id'])) {
    echo "Error: No se proporcionó un ID válido.";
    exit();
}

$cliente_id = intval($_GET['id']);

// Preparar la consulta para desactivar
$sql = "UPDATE clientes SET estado = 'inactivo' WHERE id = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    echo "Error en la preparación: " . $conn->error;
    exit();
}

$stmt->bind_param("i", $cliente_id);

if ($stmt->execute()) {
    // Redirigir a la lista de clientes con mensaje
    header("Location: clientes.php?msg=Cliente desactivado correctamente");
    exit();
} else {
    echo "Error al desactivar cliente: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
