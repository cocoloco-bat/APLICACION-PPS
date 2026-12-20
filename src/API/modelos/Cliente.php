<?php
/* 
Aqui vamos a poner los datos de los clientes (particulares, empresas y bares)

Tabla clientes:
    id, tipo_cliente (FISICO / EMPRESA / BAR), nif, nombre, apellidos,
    razon_social, direccion, telefono, email, fecha_registro

    FISICO  -> usa nombre y apellidos (razon_social a NULL)
    EMPRESA -> usa razon_social (nombre y apellidos a NULL)
    BAR     -> usa razon_social (nombre y apellidos a NULL)
*/
class Cliente
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Lista de todos los NIF (para el desplegable)
    public function listarNifs(): array
    {
        $consulta = $this->conexion->query("SELECT nif AS NIF FROM clientes ORDER BY nif");
        return $consulta->fetchAll(PDO::FETCH_COLUMN);
    }

    // Todos los clientes (los de tipo empresa/bar se ordenan por razón social)
    public function obtenerTodos(): array
    {
        $consulta = $this->conexion->query(
            "SELECT nif AS NIF, tipo_cliente AS TIPO_CLIENTE, nombre AS NOMBRE,
                    apellidos AS APELLIDOS, razon_social AS RAZON_SOCIAL,
                    direccion AS DIRECCION, telefono AS TELEFONO, email AS EMAIL
             FROM clientes
             ORDER BY COALESCE(razon_social, nombre)"
        );
        return $consulta->fetchAll();
    }

    // Un cliente por su NIF (devuelve null si no existe)
    public function buscarPorNif(string $nif): ?array
    {
        $consulta = $this->conexion->prepare(
            "SELECT id AS ID, nif AS NIF, tipo_cliente AS TIPO_CLIENTE, nombre AS NOMBRE,
                    apellidos AS APELLIDOS, razon_social AS RAZON_SOCIAL,
                    direccion AS DIRECCION, telefono AS TELEFONO, email AS EMAIL
             FROM clientes
             WHERE nif = ?"
        );
        $consulta->execute([$nif]);
        $cliente = $consulta->fetch();
        return $cliente === false ? null : $cliente;
    }

    // Lanza PDOException con código 1062 si el NIF ya existe (es UNIQUE)
    public function insertar(
        string $nif,
        string $tipo,
        ?string $nombre,
        ?string $apellidos,
        ?string $razonSocial,
        ?string $direccion,
        ?string $telefono,
        ?string $email
    ): void {
        $consulta = $this->conexion->prepare(
            "INSERT INTO clientes
                (nif, tipo_cliente, nombre, apellidos, razon_social, direccion, telefono, email)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $consulta->execute([$nif, $tipo, $nombre, $apellidos, $razonSocial, $direccion, $telefono, $email]);
    }

    // Devuelve false si no existe ningún cliente con ese NIF y true si lo ha actualizado
    public function actualizar(
        string $nif,
        string $tipo,
        ?string $nombre,
        ?string $apellidos,
        ?string $razonSocial,
        ?string $direccion,
        ?string $telefono,
        ?string $email
    ): bool {
        // Se comprueba antes con un SELECT porque rowCount() devuelve 0 también
        // cuando los datos nuevos son iguales a los que ya había
        $busqueda = $this->conexion->prepare("SELECT id FROM clientes WHERE nif = ?");
        $busqueda->execute([$nif]);
        if ($busqueda->fetchColumn() === false) {
            return false;
        }

        $consulta = $this->conexion->prepare(
            "UPDATE clientes
             SET tipo_cliente = ?, nombre = ?, apellidos = ?, razon_social = ?,
                 direccion = ?, telefono = ?, email = ?
             WHERE nif = ?"
        );
        $consulta->execute([$tipo, $nombre, $apellidos, $razonSocial, $direccion, $telefono, $email, $nif]);
        return true;
    }

    // Devuelve cuántos clientes se han borrado (0 si no existía)
    // Lanza PDOException con código 1451 si el cliente tiene pedidos
    public function borrar(string $nif): int
    {
        $this->conexion->beginTransaction();

        try {
            $busqueda = $this->conexion->prepare("SELECT id FROM clientes WHERE nif = ?");
            $busqueda->execute([$nif]);
            $id = $busqueda->fetchColumn();

            if ($id === false) {
                $this->conexion->rollBack();
                return 0;
            }

            // Promociones exclusivas del cliente: si no se borran, la FK
            // (ON DELETE SET NULL) las dejaría con cliente_id NULL, es decir,
            // convertidas en promociones para todo el mundo
            $consulta = $this->conexion->prepare("DELETE FROM promociones WHERE cliente_id = ?");
            $consulta->execute([$id]);

            // Cuentas de acceso del cliente: si no, quedarían activas y huérfanas
            $consulta = $this->conexion->prepare("DELETE FROM usuarios WHERE cliente_id = ?");
            $consulta->execute([$id]);

            // Si el cliente tiene pedidos, MySQL lanza el error 1451 (RESTRICT)
            // y el rollback deshace también los borrados anteriores.
            // Los carritos y las notas se borran solos (ON DELETE CASCADE)
            $consulta = $this->conexion->prepare("DELETE FROM clientes WHERE id = ?");
            $consulta->execute([$id]);

            $this->conexion->commit();
            return 1;
        } catch (PDOException $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }
}
?>