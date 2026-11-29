<?php
include_once "conexion.php";
header('Content-Type: application/json; charset=utf-8');

$NIF = trim($_GET['NIF'] ?? '');

if ($NIF === '') {
    $resultado = $con->query("SELECT NIF, NOMBRE, DIRECCION, TELEFONO, EMAIL FROM clientes ORDER BY NOMBRE");
    $clientes = $resultado->fetch_all(MYSQLI_ASSOC);
} else {
    $stmt = $con->prepare("SELECT NIF, NOMBRE, DIRECCION, TELEFONO, EMAIL FROM clientes WHERE NIF = ?");
    $stmt->bind_param('s', $NIF);
    $stmt->execute();
    $clientes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

echo json_encode($clientes);
?>