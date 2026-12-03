<?php
/*
Aqui vamos a poner los loguin , para buscar los usuarios , comproabar contraseñas y demas

Tabla:
  usuarios (ID, USUARIO, PASSWORD, NIF, TIPO)
  PASSWORD -> cifrada con password_hash, nunca en texto plano
  TIPO     -> 'bar' o 'empresa'
  NIF      -> enlaza con clientes (NIF). Los bares lo necesitan para hacer pedidos.
*/
class Usuario
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Un usuario por su nombre (null si no existe)
    public function buscar(string $usuario): ?array
    {
        $consulta = $this->conexion->prepare(
            "SELECT ID, USUARIO, PASSWORD, NIF, TIPO FROM usuarios WHERE USUARIO = ?"
        );
        $consulta->execute([$usuario]);
        $fila = $consulta->fetch(PDO::FETCH_ASSOC);
        return $fila === false ? null : $fila;
    }

    // ¿Existe ya ese nombre de usuario?
    public function existe(string $usuario): bool
    {
        return $this->buscar($usuario) !== null;
    }

    /*
     * Comprueba usuario y contraseña.
     * Devuelve los datos del usuario (SIN la contraseña) si son correctos, o null si no.
     * Devuelve null tanto si el usuario no existe como si la contraseña está mal,
     * así no damos pistas de qué usuarios están registrados.
     */
    public function comprobarLogin(string $usuario, string $password): ?array
    {
        $usuario = trim($usuario);

        if ($usuario === '' || $password === '') {
            return null;
        }

        $fila = $this->buscar($usuario);

        if ($fila === null || !password_verify($password, $fila['PASSWORD'])) {
            return null;
        }

        unset($fila['PASSWORD']);
        return $fila;
    }

    /*
     * Crea un usuario nuevo y devuelve su ID.
     * Lanza InvalidArgumentException si algún dato no es válido
     * y DomainException si el usuario ya existe.
     */
    public function registrar(string $usuario, string $password, string $tipo, ?string $nif = null): int
    {
        $usuario = trim($usuario);
        $nif = $nif === null ? '' : strtoupper(trim($nif));

        if (mb_strlen($usuario) < 3 || mb_strlen($usuario) > 50) {
            throw new InvalidArgumentException('El usuario debe tener entre 3 y 50 caracteres');
        }
        if (strlen($password) < 6) {
            throw new InvalidArgumentException('La contraseña debe tener al menos 6 caracteres');
        }
        if ($tipo !== 'bar' && $tipo !== 'empresa') {
            throw new InvalidArgumentException('El tipo de usuario no es válido');
        }
        if ($nif !== '' && !preg_match('/^[0-9A-Z][0-9]{7}[0-9A-Z]$/', $nif)) {
            throw new InvalidArgumentException('El NIF no tiene un formato válido (ej: 12345678A o B12345678)');
        }
        if ($tipo === 'bar' && $nif === '') {
            throw new InvalidArgumentException('Los bares tienen que indicar su NIF');
        }
        if ($this->existe($usuario)) {
            throw new DomainException('Ese nombre de usuario ya está registrado');
        }

        $consulta = $this->conexion->prepare(
            "INSERT INTO usuarios (USUARIO, PASSWORD, NIF, TIPO) VALUES (?, ?, ?, ?)"
        );
        $consulta->execute([
            $usuario,
            password_hash($password, PASSWORD_DEFAULT),
            $nif === '' ? null : $nif,
            $tipo,
        ]);

        return (int) $this->conexion->lastInsertId();
    }
}
?>
