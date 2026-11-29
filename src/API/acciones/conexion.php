<?php
$servidor = "localhost";
$usuario  = "root";
$password = "";
$bd       = "distribuidora";

$con = new mysqli($servidor, $usuario, $password, $bd);

if ($con->connect_errno) {
    die("Error de conexión: " . $con->connect_error);
}

$con->set_charset("utf8mb4");
?>