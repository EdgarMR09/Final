<?php
$host = "127.0.0.1";
$usuario_db = "root";
$password_db = "";
$nombre_db = "encuesta";
$puerto_db = 3306;


mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


try {
    $conexion = new mysqli($host, $usuario_db, $password_db, $nombre_db, $puerto_db);
    $conexion->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}