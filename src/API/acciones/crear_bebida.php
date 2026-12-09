<?php
/*
Solo para la empresa. Da de alta una bebida nueva en el inventario.
Recibe por POST: nombre, precio, stock, alcoholica (si viene marcada es +18)
Responde en JSON: { ok: true, id: <id de la bebida> } o { ok: false, error: '...' }
*/
require_once __DIR__ . '/sesion.php';
soloEmpresa();

require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Bebida.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$nombre     = $_POST['nombre'] ?? '';
$precio     = str_replace(',', '.', trim($_POST['precio'] ?? ''));
$stock      = trim($_POST['stock'] ?? '0');
$alcoholica = isset($_POST['alcoholica']);

if (!is_numeric($precio)) {
    echo json_encode(['ok' => false, 'error' => 'El precio tiene que ser un número']);
    exit;
}
if (!ctype_digit($stock)) {
    echo json_encode(['ok' => false, 'error' => 'Las cajas tienen que ser un número entero']);
    exit;
}

$bebidas = new Bebida(conectar());

try {
    $id = $bebidas->registrar($nombre, $alcoholica, (int) $stock, (float) $precio);
    echo json_encode(['ok' => true, 'id' => $id]);
} catch (InvalidArgumentException $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Error al guardar la bebida']);
}
?>
