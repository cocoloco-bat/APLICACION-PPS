<?php
/*
Aqui vamos a poner los loguin , para buscar los usuarios , comproabar contraseñas y demas

Usa las tablas de src/BBDD/base-de-datos.sql:
  usuarios (id, usuario, password_hash, rol, cliente_id, creado_por, activo)
  clientes (id, tipo_cliente, nif, ...)

ROLES Y TIPO:
  ADMIN, TRABAJADOR      -> personal de la distribuidora -> TIPO 'empresa' (zona FRONT/empresa)
  BAR, EMPRESA, CLIENTE  -> clientes que compran         -> TIPO 'bar'     (zona FRONT/bar)
  (ojo: el rol EMPRESA es una empresa CLIENTE que compra, no la distribuidora)
*/
class Usuario
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Convierte el rol de la base de datos en el tipo que usa la web ('empresa' o 'bar')
    public static function tipoDeRol(string $rol): string
    {
        return in_array($rol, ['ADMIN', 'TRABAJADOR'], true) ? 'empresa' : 'bar';
    }

    // Un usuario por su nombre, con el NIF de su cliente (null si no existe)
    public function buscar(string $usuario): ?array
    {
        $consulta = $this->conexion->prepare(
            "SELECT u.id, u.usuario, u.password_hash, u.rol, u.cliente_id, u.activo, c.nif
             FROM usuarios u
             LEFT JOIN clientes c ON c.id = u.cliente_id
             WHERE u.usuario = ?"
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
     * Devuelve los datos del usuario (SIN la contraseña y con su 'tipo') si son correctos, o null si no.
     * Devuelve null si no existe, si la contraseña está mal o si el usuario está desactivado,
     * así no damos pistas de qué usuarios están registrados.
     */
    public function comprobarLogin(string $usuario, string $password): ?array
    {
        $usuario = trim($usuario);

        if ($usuario === '' || $password === '') {
            return null;
        }

        $fila = $this->buscar($usuario);

        if ($fila === null || !password_verify($password, $fila['password_hash'])) {
            return null;
        }

        if ((int) $fila['activo'] !== 1) {
            return null;
        }

        unset($fila['password_hash']);
        $fila['tipo'] = self::tipoDeRol($fila['rol']);
        return $fila;
    }

    /*
     * Crea una cuenta y devuelve su id.
     *   'bar'     -> rol BAR. Hace falta el NIF de un cliente de tipo BAR que ya exista
     *               (lo da de alta la distribuidora en clientes) y que no tenga cuenta todavía.
     *   'empresa' -> rol TRABAJADOR, sin cliente. Solo lo puede crear alguien de la distribuidora
     *               ($creadoPor = su id).
     * Lanza InvalidArgumentException si algún dato no es válido
     * y DomainException si el usuario ya existe o el NIF no sirve.
     */
    public function registrar(string $usuario, string $password, string $tipo, ?string $nif = null, ?int $creadoPor = null): int
    {
        $usuario = trim($usuario);
        $nif = $nif === null ? '' : strtoupper(trim($nif));

        if (!mb_check_encoding($usuario, 'UTF-8')) {
            throw new InvalidArgumentException('El usuario tiene caracteres no válidos');
        }
        if (mb_strlen($usuario) < 3 || mb_strlen($usuario) > 50) {
            throw new InvalidArgumentException('El usuario debe tener entre 3 y 50 caracteres');
        }
        if (strlen($password) < 6) {
            throw new InvalidArgumentException('La contraseña debe tener al menos 6 caracteres');
        }
        if ($tipo !== 'bar' && $tipo !== 'empresa') {
            throw new InvalidArgumentException('El tipo de usuario no es válido');
        }
        if ($this->existe($usuario)) {
            throw new DomainException('Ese nombre de usuario ya está registrado');
        }

        $clienteId = null;

        if ($tipo === 'bar') {
            if ($nif === '') {
                throw new InvalidArgumentException('Los bares tienen que indicar su NIF');
            }

            // El bar tiene que estar dado de alta como cliente
            $consulta = $this->conexion->prepare(
                "SELECT id FROM clientes WHERE nif = ? AND tipo_cliente = 'BAR'"
            );
            $consulta->execute([$nif]);
            $clienteId = $consulta->fetchColumn();

            if ($clienteId === false) {
                throw new DomainException('Ese NIF no corresponde a ningún bar dado de alta. Contacta con la distribuidora');
            }

            // Y no puede tener ya una cuenta
            $consulta = $this->conexion->prepare("SELECT id FROM usuarios WHERE cliente_id = ?");
            $consulta->execute([$clienteId]);
            if ($consulta->fetchColumn() !== false) {
                throw new DomainException('Ese bar ya tiene una cuenta creada');
            }
        }

        $consulta = $this->conexion->prepare(
            "INSERT INTO usuarios (usuario, password_hash, rol, cliente_id, creado_por, activo)
             VALUES (?, ?, ?, ?, ?, 1)"
        );
        $consulta->execute([
            $usuario,
            password_hash($password, PASSWORD_DEFAULT),
            $tipo === 'bar' ? 'BAR' : 'TRABAJADOR',
            $clienteId === null ? null : (int) $clienteId,
            $creadoPor,
        ]);

        return (int) $this->conexion->lastInsertId();
    }
}
?>
