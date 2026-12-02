<?php

session_start();
require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Pedido.php';
header('Content-Type: application/json; charset=utf-8');

$NIF = $_SESSION['NIF'] ?? 'EJEMPLO';

$pedido = new Pedido(conectar());

echo json_encode([
    'ok'      => true,
    'pedidos' => $pedido->deCliente($NIF),
    'gastos'  => $pedido->resumenGastos($NIF),
]);
?>