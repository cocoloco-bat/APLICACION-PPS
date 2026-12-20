<?php
// Solo la empresa (distribuidora) puede crear clientes
require_once __DIR__ . '/sesion.php';
soloEmpresa();
require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Cliente.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

// Devuelve el valor recortado, o null si viene vacío (para guardar NULL en la BD)
function valorONull(string $clave): ?string
{
    $valor = trim($_POST[$clave] ?? '');
    return $valor === '' ? null : $valor;
}

$NIF          = strtoupper(trim($_POST['NIF'] ?? ''));
$TIPO_CLIENTE = strtoupper(trim($_POST['TIPO_CLIENTE'] ?? ''));
$NOMBRE       = valorONull('NOMBRE');
$APELLIDOS    = valorONull('APELLIDOS');
$RAZON_SOCIAL = valorONull('RAZON_SOCIAL');
$DIRECCION    = valorONull('DIRECCION');
$TELEFONO     = valorONull('TELEFONO');
$EMAIL        = valorONull('EMAIL');

// Validación en el servidor (la del HTML se puede saltar)
if ($NIF === '') {
    echo json_encode(['ok' => false, 'error' => 'El NIF es obligatorio']);
    exit;
}
if (strlen($NIF) > 9) {
    echo json_encode(['ok' => false, 'error' => 'El NIF no puede tener más de 9 caracteres']);
    exit;
}
if (!in_array($TIPO_CLIENTE, ['FISICO', 'EMPRESA', 'BAR'], true)) {
    echo json_encode(['ok' => false, 'error' => 'El tipo de cliente no es válido']);
    exit;
}

if ($TIPO_CLIENTE === 'FISICO') {
    // Particular: necesita nombre; no tiene razón social
    if ($NOMBRE === null) {
        echo json_encode(['ok' => false, 'error' => 'El nombre es obligatorio para un particular']);
        exit;
    }
    $RAZON_SOCIAL = null;
} else {
    // Empresa o bar: necesita razón social; no usa nombre ni apellidos
    if ($RAZON_SOCIAL === null) {
        echo json_encode(['ok' => false, 'error' => 'La razón social es obligatoria para empresas y bares']);
        exit;
    }
    $NOMBRE    = null;
    $APELLIDOS = null;
}

if ($EMAIL !== null && !filter_var($EMAIL, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'error' => 'El email no es válido']);
    exit;
}

// Longitudes máximas según la tabla clientes
$maximos = [
    'NOMBRE'       => [$NOMBRE, 100],
    'APELLIDOS'    => [$APELLIDOS, 150],
    'RAZON_SOCIAL' => [$RAZON_SOCIAL, 150],
    'DIRECCION'    => [$DIRECCION, 200],
    'TELEFONO'     => [$TELEFONO, 20],
    'EMAIL'        => [$EMAIL, 150],
];
foreach ($maximos as $campo => [$valor, $max]) {
    if ($valor !== null && mb_strlen($valor) > $max) {
        echo json_encode(['ok' => false, 'error' => "El campo $campo no puede superar $max caracteres"]);
        exit;
    }
}

$cliente = new Cliente(conectar());

try {
    $cliente->insertar(
        $NIF,
        $TIPO_CLIENTE,
        $NOMBRE,
        $APELLIDOS,
        $RAZON_SOCIAL,
        $DIRECCION,
        $TELEFONO,
        $EMAIL
    );
    echo json_encode(['ok' => true]);
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) == 1062) {
        echo json_encode(['ok' => false, 'error' => 'Ya existe un cliente con ese NIF']);
    } else {
        error_log($e->getMessage());
        echo json_encode(['ok' => false, 'error' => 'Error al guardar el cliente']);
    }
}
?>
