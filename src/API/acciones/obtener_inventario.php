<?php
/*
INVENTARIO (solo para la empresa)
Devuelve las bebidas separadas en +18 (con alcohol) y -18 (sin alcohol) y las cajas de cada grupo.

Responde en JSON:
    { ok: true, alcoholicas: [...], sinAlcohol: [...], totales: { alcoholicas, sinAlcohol, total } }
*/
require_once __DIR__ . '/sesion.php';
soloEmpresa();

require_once __DIR__ . '/../config/Conexiones.php';
require_once __DIR__ . '/../modelos/Bebida.php';
header('Content-Type: application/json; charset=utf-8');

$bebida = new Bebida(conectar());

try {
    echo json_encode([
        'ok'          => true,
        'alcoholicas' => $bebida->catalogoAlcoholicas(),
        'sinAlcohol'  => $bebida->catalogoSinAlcohol(),
        'totales'     => [
            'alcoholicas' => $bebida->contarAlcoholicas(),
            'sinAlcohol'  => $bebida->contarSinAlcohol(),
            'total'       => $bebida->totalUnidades(),
        ],
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Error al cargar el inventario']);
}
?>
