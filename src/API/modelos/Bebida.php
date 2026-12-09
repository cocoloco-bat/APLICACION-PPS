<?php
/*
Aqui vamos a poner el catalogo e inventario

Usa la tabla bebidas de src/BBDD/base-de-datos.sql:
  bebidas (id, nombre, alcoholica, cantidad, precio, descripcion, activa)
  alcoholica = 1 -> +18   |   alcoholica = 0 -> -18

OJO: las consultas devuelven los datos con los nombres que ya usa el resto del proyecto
(catalogo.html, Pedido.php, Promocion.php), así no hay que cambiar nada en sus archivos:
  ID_BEBIDA, NOMBRE, PRECIO, STOCK, ALCOHOLICA, ACTIVA
*/
class Bebida
{
    private PDO $conexion;

    // Columnas de la tabla con el nombre que usa el resto del proyecto
    private const CAMPOS = "id AS ID_BEBIDA, nombre AS NOMBRE, precio AS PRECIO,
                           cantidad AS STOCK, alcoholica AS ALCOHOLICA, activa AS ACTIVA";

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Bebidas a la venta (activas) con su precio por caja y las cajas que quedan
    public function catalogo(): array
    {
        $consulta = $this->conexion->query(
            "SELECT " . self::CAMPOS . " FROM bebidas WHERE activa = 1 ORDER BY nombre"
        );
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // INVENTARIO: bebidas +18 (con alcohol), también las desactivadas
    public function catalogoAlcoholicas(): array
    {
        $consulta = $this->conexion->query(
            "SELECT " . self::CAMPOS . " FROM bebidas WHERE alcoholica = 1 ORDER BY nombre"
        );
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // INVENTARIO: bebidas -18 (sin alcohol), también las desactivadas
    public function catalogoSinAlcohol(): array
    {
        $consulta = $this->conexion->query(
            "SELECT " . self::CAMPOS . " FROM bebidas WHERE alcoholica = 0 ORDER BY nombre"
        );
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una bebida por su id (null si no existe)
    public function buscar(int $id): ?array
    {
        $consulta = $this->conexion->prepare(
            "SELECT " . self::CAMPOS . " FROM bebidas WHERE id = ?"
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
        // Un texto mal codificado haría fallar el JSON de todo el catálogo
        if (!mb_check_encoding($nombre, 'UTF-8')) {
            throw new InvalidArgumentException("El nombre tiene caracteres no válidos");
        }
        if (mb_strlen($nombre) > 100) {
            throw new InvalidArgumentException("El nombre no puede tener más de 100 caracteres");
        }
        if ($stock < 0 || $precio < 0) {
            throw new InvalidArgumentException("El stock y el precio no pueden ser negativos");
        }

        $consulta = $this->conexion->prepare(
            "INSERT INTO bebidas (nombre, alcoholica, cantidad, precio, activa) VALUES (?, ?, ?, ?, 1)"
        );
        $consulta->execute([$nombre, $alcoholica ? 1 : 0, $stock, round($precio, 2)]);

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
            "UPDATE bebidas SET cantidad = cantidad + ? WHERE id = ?"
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
            "UPDATE bebidas SET cantidad = cantidad - ? WHERE id = ? AND cantidad >= ?"
        );
        $consulta->execute([$cajas, $id, $cajas]);
        return $consulta->rowCount() === 1;
    }

    // Total de cajas en el almacén
    public function totalUnidades(): int
    {
        return (int) $this->conexion->query("SELECT COALESCE(SUM(cantidad), 0) FROM bebidas")->fetchColumn();
    }

    // Total de cajas de bebidas +18
    public function contarAlcoholicas(): int
    {
        return (int) $this->conexion->query("SELECT COALESCE(SUM(cantidad), 0) FROM bebidas WHERE alcoholica = 1")->fetchColumn();
    }

    // Total de cajas de bebidas -18
    public function contarSinAlcohol(): int
    {
        return (int) $this->conexion->query("SELECT COALESCE(SUM(cantidad), 0) FROM bebidas WHERE alcoholica = 0")->fetchColumn();
    }

    // Los pedidos de los bares (descontar stock + guardar el pedido) los hace Pedido::crear()
}
?>
