<?php
session_start();
require 'db.php';

if (!isset($_SESSION['usuario'], $_SESSION['session_id'], $_SESSION['perfil_seleccionado'])) {
    echo "0";
    exit;
}

$uid = $_SESSION['usuario']['id'];
$sid = $_SESSION['session_id'];
$perfil = $_SESSION['perfil_seleccionado'];

// Verifica sesión activa general
$stmt1 = $conn->prepare("SELECT id FROM sesiones_activas WHERE usuario_id = ? AND session_id = ?");
$stmt1->bind_param("is", $uid, $sid);
$stmt1->execute();
$stmt1->store_result();

// Verifica sesión activa de perfil
$stmt2 = $conn->prepare("SELECT id FROM sesiones_perfil WHERE usuario_id = ? AND session_id = ? AND perfil_numero = ?");
$stmt2->bind_param("isi", $uid, $sid, $perfil);
$stmt2->execute();
$stmt2->store_result();

if ($stmt1->num_rows > 0 && $stmt2->num_rows > 0) {
    echo "1";
} else {
    echo "0";
}

?>