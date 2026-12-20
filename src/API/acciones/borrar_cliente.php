<?php
// Solo la empresa (distribuidora) puede borrar clientes
require_once __DIR__ . '/sesion.php';
soloEmpresa();
require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Cliente.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$NIF = trim($_POST['NIF'] ?? '');

if ($NIF === '') {
    echo json_encode(['ok' => false, 'error' => 'Falta el NIF']);
    exit;
}
if (mb_strlen($NIF) > 20) {
    echo json_encode(['ok' => false, 'error' => 'El NIF no puede superar 20 caracteres']);
    exit;
}

$cliente = new Cliente(conectar());

try {
    // borrar() devuelve 0 si no existe el NIF y 1 si lo ha borrado
    if ($cliente->borrar($NIF) === 0) {
        echo json_encode(['ok' => false, 'error' => 'No existe ningún cliente con ese NIF']);
    } else {
        echo json_encode(['ok' => true]);
    }
} catch (PDOException $e) {
    // 1451 = clave foránea con ON DELETE RESTRICT (pedidos.cliente_id)
    if (($e->errorInfo[1] ?? 0) == 1451) {
        echo json_encode(['ok' => false, 'error' => 'No se puede borrar: el cliente tiene pedidos']);
    } else {
        error_log($e->getMessage());
        echo json_encode(['ok' => false, 'error' => 'Error al borrar el cliente']);
    }
}
?>
