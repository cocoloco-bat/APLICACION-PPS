<?php
/* 
Aqui vamos a poner las funciones de crear pedidos , listarlos que ya estan y demas

*/
class Pedido
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Pedidos de un cliente, ordenados por número
    public function deCliente(string $nif): array
    {
        $consulta = $this->conexion->prepare(
            "SELECT NUMERO_PEDIDO, IMPORTE FROM pedidos WHERE NIF = ? ORDER BY NUMERO_PEDIDO"
        );
        $consulta->execute([$nif]);
        return $consulta->fetchAll();
    }

    // Suma de los importes de una lista de pedidos
    public function totalGastado(array $pedidos): float
    {
        $total = 0;
        foreach ($pedidos as $pedido) {
            $total += (float) $pedido['IMPORTE'];
        }
        return round($total, 2);
    }
    
    // esta parte es de aitor , trabajamos en el mismo archivo pero son funciones distintas para cosas distintas
    require_once __DIR__ . '/Bebida.php'; 
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    /*
     * Crea un pedido para el bar con ese NIF.
     *   $lineas = [ID_BEBIDA => cajas, ...]   por ejemplo [3 => 5] = 5 cajas de la bebida 3
     * Devuelve el numero del pedido.
     * Si algo falla (no hay stock, bebida que no existe...) no se guarda NADA.
     */
    public function crear(string $nif, array $lineas, string $nota): int
    {
        if (count($lineas) === 0) {
            throw new InvalidArgumentException('El pedido está vacío');
        }

        $bebidas = new Bebida($this->conexion);

        // Transaccion: o se guarda todo el pedido o no se guarda nada
        $this->conexion->beginTransaction();

        try {
            $importe = 0;
            $detalle = [];

            foreach ($lineas as $idBebida => $cajas) {
                $bebida = $bebidas->buscar($idBebida);

                if ($bebida === null) {
                    throw new DomainException('Una de las bebidas no existe');
                }
                if (!$bebidas->descontarStock($idBebida, $cajas)) {
                    throw new DomainException('No hay stock suficiente de ' . $bebida['NOMBRE']);
                }

                $importe  += $bebida['PRECIO'] * $cajas;
                $detalle[] = [$idBebida, $cajas, $bebida['PRECIO']];
            }

            $consulta = $this->conexion->prepare(
                "INSERT INTO pedidos (NIF, FECHA, IMPORTE, NOTA) VALUES (?, ?, ?, ?)"
            );
            $consulta->execute([$nif, date('Y-m-d H:i:s'), round($importe, 2), $nota]);
            $numero = (int) $this->conexion->lastInsertId();

            $consulta = $this->conexion->prepare(
                "INSERT INTO lineas_pedido (NUMERO_PEDIDO, ID_BEBIDA, CAJAS, PRECIO) VALUES (?, ?, ?, ?)"
            );
            foreach ($detalle as [$idBebida, $cajas, $precio]) {
                $consulta->execute([$numero, $idBebida, $cajas, $precio]);
            }

            $this->conexion->commit();
            return $numero;
        } catch (Throwable $e) {
            $this->conexion->rollBack();   // deshace el stock restado
            throw $e;
        }
    }

    // Pedidos de un cliente, ordenados por numero
    public function deCliente(string $nif): array
    {
        $consulta = $this->conexion->prepare(
            "SELECT NUMERO_PEDIDO, FECHA, IMPORTE, NOTA FROM pedidos WHERE NIF = ? ORDER BY NUMERO_PEDIDO"
        );
        $consulta->execute([$nif]);
        return $consulta->fetchAll();
    }

    // Suma de los importes de una lista de pedidos
    public function totalGastado(array $pedidos): float
    {
        $total = 0;
        foreach ($pedidos as $pedido) {
            $total += (float) $pedido['IMPORTE'];
        }
        return round($total, 2);
    }

    // Lo que lleva gastado un cliente: total, numero de pedidos y gasto de este mes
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
?>