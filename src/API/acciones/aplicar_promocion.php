<?php
/*
Esto ya son acciones que debe realizar el servidor.
Aquí pondremos formularios para aplicar promociones y demás.
*/
session_start();
require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Promocion.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$codigo = trim($_POST['codigo'] ?? '');

if ($codigo === '') {
    echo json_encode(['ok' => false, 'error' => 'Introduce el código de la promoción']);
    exit;
}

$promocion = new Promocion(conectar());

try {
    $resultado = $promocion->aplicar($codigo);

    echo json_encode([
        'ok' => true,
        'descripcion' => $resultado['descripcion'],
        'tipo_descuento' => $resultado['tipo_descuento'],
        'descuento' => $resultado['descuento'],
        'alcance_bebidas' => $resultado['alcance_bebidas'],
        'bebida_id' => $resultado['bebida_id'],
        'cliente_id' => $resultado['cliente_id']
    ]);
} catch (DomainException | InvalidArgumentException $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Error al aplicar la promoción']);
}
?>