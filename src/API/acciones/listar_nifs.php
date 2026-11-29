<?php
include_once "conexion.php";
header('Content-Type: application/json; charset=utf-8');

$resultado = $con->query("SELECT NIF FROM clientes ORDER BY NIF");
$nifs = array_column($resultado->fetch_all(MYSQLI_ASSOC), 'NIF');

echo json_encode($nifs);
?>