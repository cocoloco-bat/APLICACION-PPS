<?php
// Solo la empresa (distribuidora) puede modificar clientes
require_once __DIR__ . '/sesion.php';
soloEmpresa();
require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Cliente.php';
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

$cliente = new Cliente(conectar());

try {
    $cliente->actualizar($NIF, $NOMBRE, $DIRECCION, $TELEFONO, $EMAIL);
    echo json_encode(['ok' => true]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Error al actualizar el cliente']);
}
?>