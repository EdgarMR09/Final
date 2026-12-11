<?php
session_start();
require_once "conexion.php";




if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["usuario"] ?? "");
    $password = $_POST["password"] ?? "";




    $stmt = $conexion->prepare(
        "SELECT id, nombre, password, ROL FROM administradores WHERE nombre = ? AND activo = 1 LIMIT 1"
    );
    $stmt->bind_param("s", $nombre);
    $stmt->execute();
    $resultado = $stmt->get_result();




    if ($fila = $resultado->fetch_assoc()) {
        if (hash_equals($fila["password"], sha1($password))) {
            $_SESSION["admin_id"] = $fila["id"];
            $_SESSION["usuario"] = $fila["nombre"];
            $_SESSION["nombre"] = $fila["nombre"];
            $_SESSION["rol"] = $fila["ROL"];
            header("Location: menu.php");
            exit;
        }
    }




    header("Location: login.html?error=1");
    exit;
}




header("Location: login.html");
exit;