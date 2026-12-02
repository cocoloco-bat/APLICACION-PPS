<?php
/* 
Aqui vamos a poner el catalogo e inventario 

*/
class Bebida
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Todas las bebidas con su precio por caja y las cajas que quedan
    public function catalogo(): array
    {
        $consulta = $this->conexion->query(
            "SELECT ID_BEBIDA, NOMBRE, PRECIO, STOCK FROM bebidas ORDER BY NOMBRE"
        );
        return $consulta->fetchAll();
    }

    // Una bebida por su id (null si no existe)
    public function buscar(int $id): ?array
    {
        $consulta = $this->conexion->prepare(
            "SELECT ID_BEBIDA, NOMBRE, PRECIO, STOCK FROM bebidas WHERE ID_BEBIDA = ?"
        );
        $consulta->execute([$id]);
        $bebida = $consulta->fetch();
        return $bebida === false ? null : $bebida;
    }

    // ¿Quedan al menos $cajas cajas de esta bebida?
    public function hayStock(int $id, int $cajas): bool
    {
        $bebida = $this->buscar($id);
        return $bebida !== null && (int) $bebida['STOCK'] >= $cajas;
    }

    // Resta cajas del stock SOLO si hay suficientes.
    // Devuelve false si no había (por ejemplo, porque otro bar se las ha llevado justo antes).
    public function descontarStock(int $id, int $cajas): bool
    {
        $consulta = $this->conexion->prepare(
            "UPDATE bebidas SET STOCK = STOCK - ? WHERE ID_BEBIDA = ? AND STOCK >= ?"
        );
        $consulta->execute([$cajas, $id, $cajas]);
        return $consulta->rowCount() === 1;
    }
}
?>