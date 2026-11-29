<?php
include_once "conexion.php";
header('Content-Type: application/json; charset=utf-8');

$NIF = trim($_GET['NIF'] ?? '');

if ($NIF === '') {
    echo json_encode(['ok' => false, 'error' => 'Falta el NIF']);
    exit;
}

// Comprobar que el cliente existe y obtener su nombre
$stmt = $con->prepare("SELECT NOMBRE FROM clientes WHERE NIF = ?");
$stmt->bind_param('s', $NIF);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cliente) {
    echo json_encode(['ok' => false, 'error' => 'No existe ningún cliente con ese NIF']);
    exit;
}

// Pedidos del cliente
$stmt = $con->prepare("SELECT NUMERO_PEDIDO, IMPORTE FROM pedidos WHERE NIF = ? ORDER BY NUMERO_PEDIDO");
$stmt->bind_param('s', $NIF);
$stmt->execute();
$pedidos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$total = 0;
foreach ($pedidos as $p) {
    $total += (float)$p['IMPORTE'];
}

echo json_encode([
    'ok'      => true,
    'cliente' => $cliente['NOMBRE'],
    'pedidos' => $pedidos,
    'total'   => round($total, 2)
]);
?>