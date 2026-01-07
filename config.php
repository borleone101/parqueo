<?php
$host = "localhost:3307";
$user = "root";
$pass = "";
$db = "parqueo";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>
