<?php
/*
Devuelve los pedidos y los gastos del bar que ha iniciado sesión.
Lo usa FRONT/bar/mis_pedidos.html

OJO: el NIF se coge de la sesión, NUNCA de la URL. Si se cogiera de la URL,
un bar podría ver los pedidos de otro solo cambiando el NIF.
*/
require_once __DIR__ . '/sesion.php';
soloBar();

require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Pedido.php';
header('Content-Type: application/json; charset=utf-8');

$NIF = $_SESSION['NIF'] ?? '';

$pedido = new Pedido(conectar());

try {
    echo json_encode([
        'ok'      => true,
        'pedidos' => $pedido->deCliente($NIF),
        'gastos'  => $pedido->resumenGastos($NIF),
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Error al cargar los pedidos']);
}
