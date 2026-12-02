<?php
require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Cliente.php';
header('Content-Type: application/json; charset=utf-8');

$NIF = trim($_GET['NIF'] ?? '');

$cliente = new Cliente(conectar());

if ($NIF === '') {
    $clientes = $cliente->obtenerTodos();
} else {
    $encontrado = $cliente->buscarPorNif($NIF);
    $clientes = $encontrado === null ? [] : [$encontrado];
}

echo json_encode($clientes);
?>