<?php
/*
Esto ya son acciones que debe realizar el servidor
Aqui pondremos formularios de loguin

Recibe por POST: usuario, password
Responde en JSON:
    { ok: true,  tipo: 'bar' | 'empresa', redirigir: 'bar/inicio.html' }
    { ok: false, error: '...' }
*/
session_start();
require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Usuario.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

// 1. Recoger los datos del formulario
$usuario  = trim($_POST['usuario'] ?? '');
$password = $_POST['password'] ?? '';

if ($usuario === '' || $password === '') {
    echo json_encode(['ok' => false, 'error' => 'Rellena el usuario y la contraseña']);
    exit;
}

// 2. Comprobar en la base de datos
$usuarios = new Usuario(conectar());

try {
    $datos = $usuarios->comprobarLogin($usuario, $password);
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Error al iniciar sesión']);
    exit;
}

if ($datos === null) {
    // Mismo mensaje si no existe o si la contraseña está mal
    echo json_encode(['ok' => false, 'error' => 'Usuario o contraseña incorrectos']);
    exit;
}

// 3. Login correcto: nuevo id de sesión (evita robo de sesión) y guardamos los datos
session_regenerate_id(true);
$_SESSION['ID']         = (int) $datos['id'];
$_SESSION['USUARIO']    = $datos['usuario'];
$_SESSION['ROL']        = $datos['rol'];          // ADMIN, TRABAJADOR, BAR, EMPRESA o CLIENTE
$_SESSION['TIPO']       = $datos['tipo'];         // 'empresa' (distribuidora) o 'bar' (clientes)
$_SESSION['CLIENTE_ID'] = $datos['cliente_id'] === null ? null : (int) $datos['cliente_id'];
$_SESSION['NIF']        = $datos['nif'];          // NIF del cliente (null para el personal)

echo json_encode([
    'ok'        => true,
    'tipo'      => $datos['tipo'],
    'redirigir' => $datos['tipo'] === 'empresa' ? 'empresa/inicio.html' : 'bar/inicio.html',
]);
?>
