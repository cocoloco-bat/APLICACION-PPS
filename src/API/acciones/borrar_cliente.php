<?php
include_once "conexion.php";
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

try {
    $stmt = $con->prepare("DELETE FROM clientes WHERE NIF = ?");
    $stmt->bind_param('s', $NIF);
    $stmt->execute();
    $borrados = $stmt->affected_rows;
    $stmt->close();

    if ($borrados === 0) {
        echo json_encode(['ok' => false, 'error' => 'No existe ningún cliente con ese NIF']);
    } else {
        echo json_encode(['ok' => true]);
    }
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() == 1451) {
        echo json_encode(['ok' => false, 'error' => 'No se puede borrar: el cliente tiene pedidos']);
    } else {
        echo json_encode(['ok' => false, 'error' => 'Error al borrar el cliente']);
    }
}

$con->close();
?>