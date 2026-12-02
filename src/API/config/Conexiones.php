<?php
/* 
Aqui vamos a poner las conexiones a la base de daatos , Mysql es la mejoropcion creo jajaj
y para que lea usuarios y contraseñas que RECORDAR GUARDAREMOS EN EL .ENV , pero que no subieremos a github para que no se 
vea la informacion de la base de datos 

*/
function conectar(): PDO
{
    // Si ya nos conectamos antes en esta petición, reutilizamos la conexión
    static $conexion = null;
    if ($conexion !== null) {
        return $conexion;
    }

    $rutaEnv = __DIR__ . '/../../../.env';
    $env = file_exists($rutaEnv) ? parse_ini_file($rutaEnv, false, INI_SCANNER_RAW) : false;

    if ($env === false) {
        error_log('No se encuentra o no se puede leer el archivo .env');
        errorConexion();
    }

    $host   = $env['DB_HOST'] ?? 'localhost';
    $puerto = ($env['DB_PORT'] ?? '') !== '' ? $env['DB_PORT'] : '3306';
    $bd     = $env['DB_NAME'] ?? '';
    $user   = $env['DB_USER'] ?? '';
    $pass   = $env['DB_PASSWORD'] ?? '';

    try {
        $conexion = new PDO(
            "mysql:host=$host;port=$puerto;dbname=$bd;charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        // El detalle se guarda en el log del servidor, NO se le enseña al usuario
        error_log('Error de conexión a la BBDD: ' . $e->getMessage());
        errorConexion();
    }

    return $conexion;
}

// Respuesta genérica si no hay conexión (sin dar pistas a un atacante)
function errorConexion(): void
{
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'No se ha podido conectar con la base de datos']);
    exit;
}
?>