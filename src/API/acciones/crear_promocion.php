<?php
/*
Esto ya son acciones que debe realizar el servidor.
Aquí pondremos formularios para crear promociones y demás.
*/
session_start();
require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Promocion.php';
header('Content-Type: application/json; charset=utf-8');

// EJEMPLO: hasta que esté el login, usamos un administrador de ejemplo.
// Cuando exista sesion.php, cambiar por lo que diga el compañero del login.
$NIF = $_SESSION['NIF'] ?? 'EJEMPLO';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$codigo = trim($_POST['codigo'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$tipoDescuento = $_POST['tipo_descuento'] ?? '';
$descuento = $_POST['descuento'] ?? '';
$alcanceBebidas = $_POST['alcance_bebidas'] ?? '';
$bebidaId = $_POST['bebida_id'] ?? '';
$clienteId = $_POST['cliente_id'] ?? '';
$fechaInicio = $_POST['fecha_inicio'] ?? '';
$fechaFin = $_POST['fecha_fin'] ?? '';

if ($codigo === '' || $descripcion === '') {
    echo json_encode(['ok' => false, 'error' => 'El código y la descripción son obligatorios']);
    exit;
}

if (!is_numeric($descuento) || $descuento <= 0) {
    echo json_encode(['ok' => false, 'error' => 'El descuento debe ser mayor que 0']);
    exit;
}

if ($tipoDescuento === 'PORCENTAJE' && $descuento > 100) {
    echo json_encode(['ok' => false, 'error' => 'El descuento porcentual no puede ser mayor que 100']);
    exit;
}

if ($alcanceBebidas === 'ESPECIFICA' && $bebidaId === '') {
    echo json_encode(['ok' => false, 'error' => 'Debes seleccionar una bebida específica']);
    exit;
}

if ($alcanceBebidas !== 'ESPECIFICA' && $bebidaId !== '') {
    echo json_encode(['ok' => false, 'error' => 'No puedes seleccionar una bebida si el alcance no es específica']);
    exit;
}

if ($fechaInicio === '' || $fechaFin === '') {
    echo json_encode(['ok' => false, 'error' => 'Las fechas son obligatorias']);
    exit;
}

if ($fechaFin < $fechaInicio) {
    echo json_encode(['ok' => false, 'error' => 'La fecha de fin debe ser posterior o igual a la de inicio']);
    exit;
}

$bebidaId = $bebidaId !== '' ? (int) $bebidaId : null;
$clienteId = $clienteId !== '' ? (int) $clienteId : null;
$descuento = (float) $descuento;

$promocion = new Promocion(conectar());

try {
    $id = $promocion->crear(
        $codigo,
        $descripcion,
        $tipoDescuento,
        $descuento,
        $alcanceBebidas,
        $bebidaId,
        $clienteId,
        $fechaInicio,
        $fechaFin
    );

    echo json_encode(['ok' => true, 'id' => $id]);
} catch (DomainException | InvalidArgumentException $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Error al guardar la promoción']);
}
?>