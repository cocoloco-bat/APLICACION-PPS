<?php
require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Cliente.php';
require_once __DIR__ . '/../modelos/Pedido.php';
header('Content-Type: application/json; charset=utf-8');

$NIF = trim($_GET['NIF'] ?? '');

if ($NIF === '') {
    echo json_encode(['ok' => false, 'error' => 'Falta el NIF']);
    exit;
}

$conexion = conectar();
$cliente  = (new Cliente($conexion))->buscarPorNif($NIF);

if ($cliente === null) {
    echo json_encode(['ok' => false, 'error' => 'No existe ningún cliente con ese NIF']);
    exit;
}

$pedido  = new Pedido($conexion);
$pedidos = $pedido->deCliente($NIF);

echo json_encode([
    'ok'      => true,
    'cliente' => $cliente['NOMBRE'],
    'pedidos' => $pedidos,
    'total'   => $pedido->totalGastado($pedidos)
]);
?>