<?php
/*
Esto ya son acciones que debe realizar el servidor
Aqui pondremos formularios de crear pedidos y demas

Solo para bares. Recibe por POST:
  cajas[ID_BEBIDA] = numero de cajas   (una por cada bebida del catálogo)
  NOTA             = aviso opcional para el pedido
*/
require_once __DIR__ . '/sesion.php';
soloBar();

require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Pedido.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

// El cliente sale SIEMPRE de la sesion, nunca del formulario
$clienteId = $_SESSION['CLIENTE_ID'] ?? null;
$usuarioId = $_SESSION['ID'] ?? null;

if ($clienteId === null) {
    echo json_encode(['ok' => false, 'error' => 'Tu usuario no está asociado a ningún cliente']);
    exit;
}

// 1. Cantidades: solo números enteros de 1 a 100. Las casillas vacías o a 0 se ignoran.
$cajas  = $_POST['cajas'] ?? [];
$lineas = [];

if (!is_array($cajas)) {
    echo json_encode(['ok' => false, 'error' => 'Datos del pedido no válidos']);
    exit;
}

foreach ($cajas as $idBebida => $cantidad) {
    $cantidad = is_string($cantidad) ? trim($cantidad) : '';

    if ($cantidad === '' || $cantidad === '0') {
        continue;
    }
    if (!ctype_digit((string) $idBebida) || !ctype_digit($cantidad)) {
        echo json_encode(['ok' => false, 'error' => 'Las cantidades tienen que ser números enteros']);
        exit;
    }
    if ((int) $cantidad > 100) {
        echo json_encode(['ok' => false, 'error' => 'Máximo 100 cajas de cada bebida por pedido']);
        exit;
    }

    $lineas[(int) $idBebida] = (int) $cantidad;
}

if (count($lineas) === 0) {
    echo json_encode(['ok' => false, 'error' => 'Elige al menos una bebida']);
    exit;
}

// 2. Nota: opcional, máximo 200 caracteres
$NOTA = trim($_POST['NOTA'] ?? '');

if (mb_strlen($NOTA) > 200) {
    echo json_encode(['ok' => false, 'error' => 'La nota no puede tener más de 200 caracteres']);
    exit;
}

// 3. Guardar el pedido (el modelo comprueba el stock)
$pedido = new Pedido(conectar());

try {
    $numero = $pedido->crear((int) $clienteId, $usuarioId === null ? null : (int) $usuarioId, $lineas, $NOTA);
    echo json_encode(['ok' => true, 'numero' => $numero]);
} catch (DomainException | InvalidArgumentException $e) {
    // Errores "normales" (sin stock, bebida que no existe): se le enseñan al usuario
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Error al guardar el pedido']);
}
