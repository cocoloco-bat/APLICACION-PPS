<?php
/* 
Esto ya son acciones que debe realizar el servidor 
Aqui pondremos formularios para actualizar el stock de los bares y demas

Solo para la empresa. Suma o resta cajas de una bebida del almacén.
Recibe por POST: id (de la bebida), cajas, accion ('sumar' o 'restar')
Responde en JSON: { ok: true, stock: <cajas que quedan> } o { ok: false, error: '...' }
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

$id     = $_POST['id'] ?? '';
$cajas  = $_POST['cajas'] ?? '';
$accion = $_POST['accion'] ?? '';

// Solo números enteros positivos, como en crear_pedido.php
if (!ctype_digit((string) $id) || !ctype_digit((string) $cajas) || (int) $cajas === 0) {
    echo json_encode(['ok' => false, 'error' => 'Las cajas tienen que ser un número entero mayor que 0']);
    exit;
}
if ((int) $cajas > 10000) {
    echo json_encode(['ok' => false, 'error' => 'Máximo 10000 cajas de una vez']);
    exit;
}
if ($accion !== 'sumar' && $accion !== 'restar') {
    echo json_encode(['ok' => false, 'error' => 'Acción no válida']);
    exit;
}

$bebidas = new Bebida(conectar());

try {
    $bebida = $bebidas->buscar((int) $id);

    if ($bebida === null) {
        echo json_encode(['ok' => false, 'error' => 'La bebida no existe']);
        exit;
    }

    if ($accion === 'sumar') {
        $bebidas->anadirStock((int) $id, (int) $cajas);
    } elseif (!$bebidas->descontarStock((int) $id, (int) $cajas)) {
        echo json_encode([
            'ok'    => false,
            'error' => 'No hay stock suficiente de ' . $bebida['NOMBRE'] . ' (quedan ' . $bebida['STOCK'] . ' cajas)',
        ]);
        exit;
    }

    echo json_encode(['ok' => true, 'stock' => (int) $bebidas->buscar((int) $id)['STOCK']]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Error al actualizar el stock']);
}
?>
