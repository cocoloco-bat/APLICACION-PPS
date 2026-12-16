<?php
/*
Aqui vamos a poner las funciones de crear pedidos , listarlos que ya estan y demas
OJO: este archivo lo compartimos. deCliente() y totalGastado() las usa la parte de empresa
(obtener_pedidos.php) y crear() y resumenGastos() la parte de bares. NO duplicar funciones.

Usa las tablas de src/BBDD/base-de-datos.sql:
  pedidos        (id, numero_pedido, cliente_id, usuario_id, promocion_id, fecha_pedido, estado, importe_total...)
  detalle_pedido (pedido_id, bebida_id, cantidad, precio_unitario, descuento)
  notas          (cliente_id, pedido_id, usuario_id, contenido)   <- aquí va la nota del pedido

Las consultas devuelven los nombres que ya usan los HTML:
  NUMERO_PEDIDO, FECHA, IMPORTE, ESTADO, NOTA
*/

require_once __DIR__ . '/Bebida.php';

class Pedido
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    /*
     * Crea un pedido para un cliente.
     *   $clienteId = id del cliente (tabla clientes) -> $_SESSION['CLIENTE_ID']
     *   $usuarioId = id del usuario que lo hace       -> $_SESSION['ID']
     *   $lineas    = [ID_BEBIDA => cajas, ...]   por ejemplo [3 => 5] = 5 cajas de la bebida 3
     * Devuelve el número del pedido (ej: PED-20261211-4F2A9C).
     * Si algo falla (no hay stock, bebida que no existe...) no se guarda NADA.
     */
    public function crear(int $clienteId, ?int $usuarioId, array $lineas, string $nota): string
    {
        if (count($lineas) === 0) {
            throw new InvalidArgumentException('El pedido está vacío');
        }

        $bebidas = new Bebida($this->conexion);

        // Transacción: o se guarda todo el pedido o no se guarda nada
        $this->conexion->beginTransaction();

        try {
            $importe = 0;
            $detalle = [];

            foreach ($lineas as $idBebida => $cajas) {
                $bebida = $bebidas->buscar($idBebida);

                if ($bebida === null || (int) $bebida['ACTIVA'] !== 1) {
                    throw new DomainException('Una de las bebidas no existe');
                }
                if (!$bebidas->descontarStock($idBebida, $cajas)) {
                    throw new DomainException('No hay stock suficiente de ' . $bebida['NOMBRE']);
                }

                $importe  += $bebida['PRECIO'] * $cajas;
                $detalle[] = [$idBebida, $cajas, $bebida['PRECIO']];
            }

            // Número de pedido único y difícil de adivinar
            $numero = 'PED-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $consulta = $this->conexion->prepare(
                "INSERT INTO pedidos (numero_pedido, cliente_id, usuario_id, importe_total) VALUES (?, ?, ?, ?)"
            );
            $consulta->execute([$numero, $clienteId, $usuarioId, round($importe, 2)]);
            $pedidoId = (int) $this->conexion->lastInsertId();

            $consulta = $this->conexion->prepare(
                "INSERT INTO detalle_pedido (pedido_id, bebida_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)"
            );
            foreach ($detalle as [$idBebida, $cajas, $precio]) {
                $consulta->execute([$pedidoId, $idBebida, $cajas, $precio]);
            }

            // La nota del pedido va en la tabla notas
            if ($nota !== '') {
                $consulta = $this->conexion->prepare(
                    "INSERT INTO notas (cliente_id, pedido_id, usuario_id, contenido) VALUES (?, ?, ?, ?)"
                );
                $consulta->execute([$clienteId, $pedidoId, $usuarioId, $nota]);
            }

            $this->conexion->commit();
            return $numero;
        } catch (Throwable $e) {
            $this->conexion->rollBack();   // deshace el stock restado
            throw $e;
        }
    }

    // Pedidos de un cliente (por su NIF), del más antiguo al más nuevo
    public function deCliente(string $nif): array
    {
        $consulta = $this->conexion->prepare(
            "SELECT p.numero_pedido AS NUMERO_PEDIDO,
                    p.fecha_pedido  AS FECHA,
                    p.importe_total AS IMPORTE,
                    p.estado        AS ESTADO,
                    (SELECT GROUP_CONCAT(n.contenido SEPARATOR ' | ')
                       FROM notas n WHERE n.pedido_id = p.id) AS NOTA
             FROM pedidos p
             JOIN clientes c ON c.id = p.cliente_id
             WHERE c.nif = ?
             ORDER BY p.fecha_pedido, p.id"
        );
        $consulta->execute([$nif]);
        return $consulta->fetchAll();
    }

    // Suma de los importes de una lista de pedidos (los cancelados no cuentan)
    public function totalGastado(array $pedidos): float
    {
        $total = 0;
        foreach ($pedidos as $pedido) {
            if (($pedido['ESTADO'] ?? '') !== 'CANCELADO') {
                $total += (float) $pedido['IMPORTE'];
            }
        }
        return round($total, 2);
    }

    // Lo que lleva gastado un cliente: total, número de pedidos y gasto de este mes
    public function resumenGastos(string $nif): array
    {
        $pedidos   = $this->deCliente($nif);
        $inicioMes = date('Y-m-01 00:00:00');

        $delMes = array_filter($pedidos, fn($p) => $p['FECHA'] >= $inicioMes);

        return [
            'total'       => $this->totalGastado($pedidos),
            'numPedidos'  => count($pedidos),
            'esteMes'     => $this->totalGastado($delMes),
        ];
    }
}
