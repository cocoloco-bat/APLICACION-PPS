<?php
// Hay que haber iniciado sesión (lo usan los bares y la empresa)
require_once __DIR__ . '/sesion.php';
haySesion();

require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Bebida.php';
header('Content-Type: application/json; charset=utf-8');

$bebida = new Bebida(conectar());

echo json_encode($bebida->catalogo());

?>