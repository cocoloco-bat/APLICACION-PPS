<?php
/*
Esto ya son acciones que debe realizar el servidor
Aqui pondremos formularios de logout , adiso vamos

Cierra la sesión. Responde en JSON: { ok: true }
*/
session_start();
header('Content-Type: application/json; charset=utf-8');

// 1. Vaciar los datos de la sesión
$_SESSION = [];

// 2. Borrar la cookie de sesión del navegador
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// 3. Destruir la sesión en el servidor
session_destroy();

echo json_encode(['ok' => true]);
?>
