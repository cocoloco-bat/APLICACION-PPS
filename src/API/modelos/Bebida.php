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
            "SELECT ID_BEBIDA, NOMBRE, PRECIO, STOCK, ALCOHOLICA FROM bebidas ORDER BY NOMBRE"
        );
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // Solo las bebidas +18 (con alcohol)
    public function catalogoAlcoholicas(): array
    {
        $consulta = $this->conexion->query(
            "SELECT ID_BEBIDA, NOMBRE, PRECIO, STOCK, ALCOHOLICA FROM bebidas WHERE ALCOHOLICA = 1 ORDER BY NOMBRE"
        );
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // Solo las bebidas -18 (sin alcohol)
    public function catalogoSinAlcohol(): array
    {
        $consulta = $this->conexion->query(
            "SELECT ID_BEBIDA, NOMBRE, PRECIO, STOCK, ALCOHOLICA FROM bebidas WHERE ALCOHOLICA = 0 ORDER BY NOMBRE"
        );
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una bebida por su id (null si no existe)
    public function buscar(int $id): ?array
    {
        $consulta = $this->conexion->prepare(
            "SELECT ID_BEBIDA, NOMBRE, PRECIO, STOCK, ALCOHOLICA FROM bebidas WHERE ID_BEBIDA = ?"
        );
        $consulta->execute([$id]);
        $bebida = $consulta->fetch(PDO::FETCH_ASSOC);
        return $bebida === false ? null : $bebida;
    }

    // Da de alta una bebida nueva y devuelve su id
    public function registrar(string $nombre, bool $alcoholica, int $stock, float $precio = 0): int
    {
        $nombre = trim($nombre);

        if ($nombre === '') {
            throw new InvalidArgumentException("El nombre de la bebida no puede estar vacío");
        }
        if ($stock < 0 || $precio < 0) {
            throw new InvalidArgumentException("El stock y el precio no pueden ser negativos");
        }

        $consulta = $this->conexion->prepare(
            "INSERT INTO bebidas (NOMBRE, PRECIO, STOCK, ALCOHOLICA) VALUES (?, ?, ?, ?)"
        );
        $consulta->execute([$nombre, $precio, $stock, $alcoholica ? 1 : 0]);

        return (int) $this->conexion->lastInsertId();
    }

    // ¿Quedan al menos $cajas cajas de esta bebida?
    public function hayStock(int $id, int $cajas): bool
    {
        $bebida = $this->buscar($id);
        return $bebida !== null && (int) $bebida['STOCK'] >= $cajas;
    }

    // Suma cajas al stock (cuando llega mercancía al almacén)
    public function anadirStock(int $id, int $cajas): bool
    {
        if ($cajas <= 0) {
            throw new InvalidArgumentException("Las cajas a añadir deben ser más de 0");
        }

        $consulta = $this->conexion->prepare(
            "UPDATE bebidas SET STOCK = STOCK + ? WHERE ID_BEBIDA = ?"
        );
        $consulta->execute([$cajas, $id]);
        return $consulta->rowCount() === 1;
    }

    // Resta cajas del stock SOLO si hay suficientes.
    // Devuelve false si no había (por ejemplo, porque otro bar se las ha llevado justo antes).
    public function descontarStock(int $id, int $cajas): bool
    {
        if ($cajas <= 0) {
            throw new InvalidArgumentException("Las cajas a descontar deben ser más de 0");
        }

        $consulta = $this->conexion->prepare(
            "UPDATE bebidas SET STOCK = STOCK - ? WHERE ID_BEBIDA = ? AND STOCK >= ?"
        );
        $consulta->execute([$cajas, $id, $cajas]);
        return $consulta->rowCount() === 1;
    }

    // Total de cajas en el almacén
    public function totalUnidades(): int
    {
        return (int) $this->conexion->query("SELECT COALESCE(SUM(STOCK), 0) FROM bebidas")->fetchColumn();
    }

    // Total de cajas de bebidas +18
    public function contarAlcoholicas(): int
    {
        return (int) $this->conexion->query("SELECT COALESCE(SUM(STOCK), 0) FROM bebidas WHERE ALCOHOLICA = 1")->fetchColumn();
    }

    // Total de cajas de bebidas -18
    public function contarSinAlcohol(): int
    {
        return (int) $this->conexion->query("SELECT COALESCE(SUM(STOCK), 0) FROM bebidas WHERE ALCOHOLICA = 0")->fetchColumn();
    }

    // Los pedidos de los bares (descontar stock + guardar el pedido) los hace Pedido::crear()
}
?>