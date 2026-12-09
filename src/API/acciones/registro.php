<?php
/*
Esto ya son acciones que debe realizar el servidor
Aqui pondremos formularios de registrro vaya

Recibe por POST: usuario, password, password2, nif, tipo
Responde en JSON: { ok: true } o { ok: false, error: '...' }

SEGURIDAD: cualquiera puede registrarse como bar (si su NIF ya está dado de alta como cliente BAR),
pero solo el personal de la distribuidora (con sesión iniciada) puede crear cuentas de empresa (rol TRABAJADOR).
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
$usuario   = trim($_POST['usuario'] ?? '');
$password  = $_POST['password'] ?? '';
$password2 = $_POST['password2'] ?? '';
$nif       = trim($_POST['nif'] ?? '');
$tipo      = $_POST['tipo'] ?? 'bar';

if ($usuario === '' || $password === '' || $password2 === '') {
    echo json_encode(['ok' => false, 'error' => 'Rellena todos los campos obligatorios']);
    exit;
}

if ($password !== $password2) {
    echo json_encode(['ok' => false, 'error' => 'Las contraseñas no coinciden']);
    exit;
}

// 2. Solo la empresa puede crear otras cuentas de empresa
if ($tipo === 'empresa' && ($_SESSION['TIPO'] ?? '') !== 'empresa') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Solo la empresa puede crear cuentas de empresa']);
    exit;
}

// 3. Guardar el usuario (el modelo valida el resto y cifra la contraseña)
$usuarios = new Usuario(conectar());

try {
    // Si la cuenta la crea alguien de la distribuidora, guardamos quién fue (creado_por)
    $creadoPor = isset($_SESSION['ID']) ? (int) $_SESSION['ID'] : null;
    $usuarios->registrar($usuario, $password, $tipo, $nif, $creadoPor);
    echo json_encode(['ok' => true]);
} catch (DomainException | InvalidArgumentException $e) {
    // Errores "normales" (usuario repetido, NIF mal...): se le enseñan al usuario
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Error al crear la cuenta']);
}
?>
