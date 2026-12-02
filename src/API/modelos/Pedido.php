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
}
?>