<?php
/*
Esto ya son acciones que debe realizar el servidor
Aqui pondremos formularios de  comprobar que hay sesion y el tipo de usuario , bar o empresa

COMO USARLO EN OTRAS ACCIONES:
    require_once __DIR__ . '/sesion.php';
    soloBar();        // si la acción es solo para bares
    soloEmpresa();    // si la acción es solo para la empresa
    haySesion();      // si vale para los dos, pero hay que haber hecho login

    Después tenéis los datos del usuario en:
    $_SESSION['ID'], $_SESSION['USUARIO'], $_SESSION['ROL'], $_SESSION['TIPO'],
    $_SESSION['CLIENTE_ID'] y $_SESSION['NIF'] (estos dos son null para el personal)

    TIPO 'empresa' = ADMIN y TRABAJADOR (la distribuidora)
    TIPO 'bar'     = BAR, EMPRESA y CLIENTE (los que compran)

SI SE LLAMA DIRECTAMENTE desde el FRONT (fetch a sesion.php)
devuelve en JSON si hay sesión y de qué tipo es el usuario.
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Responde con un error en JSON y corta la ejecución
function errorSesion(int $codigo, string $mensaje): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => $mensaje]);
    exit;
}

// Hay que haber iniciado sesión
function haySesion(): void
{
    if (!isset($_SESSION['USUARIO'])) {
        errorSesion(401, 'Tienes que iniciar sesión');
    }
}

// Solo usuarios de tipo bar
function soloBar(): void
{
    haySesion();
    if ($_SESSION['TIPO'] !== 'bar') {
        errorSesion(403, 'Esta opción es solo para bares');
    }
}

// Solo usuarios de tipo empresa
function soloEmpresa(): void
{
    haySesion();
    if ($_SESSION['TIPO'] !== 'empresa') {
        errorSesion(403, 'Esta opción es solo para la empresa');
    }
}

// Si el FRONT llama a este archivo directamente, le decimos quién está conectado
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    header('Content-Type: application/json; charset=utf-8');

    if (!isset($_SESSION['USUARIO'])) {
        echo json_encode(['ok' => false, 'sesion' => false]);
    } else {
        echo json_encode([
            'ok'      => true,
            'sesion'  => true,
            'usuario' => $_SESSION['USUARIO'],
            'rol'     => $_SESSION['ROL'],
            'tipo'    => $_SESSION['TIPO'],
            'nif'     => $_SESSION['NIF'],
        ]);
    }
}
?>
