<?php
include_once "conexion.php";
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$NIF       = trim($_POST['NIF'] ?? '');
$NOMBRE    = trim($_POST['NOMBRE'] ?? '');
$DIRECCION = trim($_POST['DIRECCION'] ?? '');
$TELEFONO  = trim($_POST['TELEFONO'] ?? '');
$EMAIL     = trim($_POST['EMAIL'] ?? '');

if ($NIF === '' || $NOMBRE === '') {
    echo json_encode(['ok' => false, 'error' => 'El NIF y el nombre son obligatorios']);
    exit;
}
if ($EMAIL !== '' && !filter_var($EMAIL, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'error' => 'El email no es válido']);
    exit;
}

try {
    $stmt = $con->prepare("UPDATE clientes SET NOMBRE=?, DIRECCION=?, TELEFONO=?, EMAIL=? WHERE NIF=?");
    $stmt->bind_param('sssss', $NOMBRE, $DIRECCION, $TELEFONO, $EMAIL, $NIF);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['ok' => true]);
} catch (mysqli_sql_exception $e) {
    echo json_encode(['ok' => false, 'error' => 'Error al actualizar el cliente']);
}

$con->close();
?>