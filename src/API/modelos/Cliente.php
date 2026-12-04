<?php
/* 
Aqui vamos a poner los datos de los bares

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
        $consulta = $this->conexion->query("SELECT NIF FROM clientes ORDER BY NIF");
        return $consulta->fetchAll(PDO::FETCH_COLUMN);
    }

    // Todos los clientes
    public function obtenerTodos(): array
    {
        $consulta = $this->conexion->query(
            "SELECT NIF, NOMBRE, DIRECCION, TELEFONO, EMAIL FROM clientes ORDER BY NOMBRE"
        );
        return $consulta->fetchAll();
    }

    // Un cliente por su NIF (devuelve null si no existe)
    public function buscarPorNif(string $nif): ?array
    {
        $consulta = $this->conexion->prepare(
            "SELECT NIF, NOMBRE, DIRECCION, TELEFONO, EMAIL FROM clientes WHERE NIF = ?"
        );
        $consulta->execute([$nif]);
        $cliente = $consulta->fetch();
        return $cliente === false ? null : $cliente;
    }

    public function insertar(string $nif, string $nombre, string $direccion, string $telefono, string $email): void
    {
        $consulta = $this->conexion->prepare(
            "INSERT INTO clientes (NIF, NOMBRE, DIRECCION, TELEFONO, EMAIL) VALUES (?, ?, ?, ?, ?)"
        );
        $consulta->execute([$nif, $nombre, $direccion, $telefono, $email]);
    }

    public function actualizar(string $nif, string $nombre, string $direccion, string $telefono, string $email): void
    {
        $consulta = $this->conexion->prepare(
            "UPDATE clientes SET NOMBRE = ?, DIRECCION = ?, TELEFONO = ?, EMAIL = ? WHERE NIF = ?"
        );
        $consulta->execute([$nombre, $direccion, $telefono, $email, $nif]);
    }

    // Devuelve cuántos clientes se han borrado (0 si no existía)
    public function borrar(string $nif): int
    {
        $consulta = $this->conexion->prepare("DELETE FROM clientes WHERE NIF = ?");
        $consulta->execute([$nif]);
        return $consulta->rowCount();
    }
}
?>