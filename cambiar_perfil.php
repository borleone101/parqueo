<?php
session_start();
require 'db.php';

if (!isset($_SESSION['usuario']['id'], $_SESSION['session_id'], $_SESSION['perfil_seleccionado'])) {
    header("Location: index.php");
    exit;
}

$uid = $_SESSION['usuario']['id'];
$sid = $_SESSION['session_id'];
$perfil = $_SESSION['perfil_seleccionado'];

// Eliminar solo la sesión del perfil actual
$stmt = $conn->prepare("DELETE FROM sesiones_perfil WHERE usuario_id = ? AND perfil_numero = ? AND session_id = ?");
$stmt->bind_param("iis", $uid, $perfil, $sid);
$stmt->execute();

// Limpiar solo el perfil de la sesión (no la sesión completa del usuario)
unset($_SESSION['perfil_seleccionado']);

// Redirigir a completar_perfil.php para elegir otro
header("Location: completar_perfil.php");
exit;
?>
