<?php
<?php
require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Cliente.php';
header('Content-Type: application/json; charset=utf-8');

$cliente = new Cliente(conectar());

echo json_encode($cliente->listarNifs());
?>