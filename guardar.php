<?php
header('Content-Type: application/json; charset=utf-8');
require_once "conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["exito" => false, "mensaje" => "Método no permitido."]);
    exit;
}

$nombre = trim($_POST["nombre"] ?? "");
$correo = trim($_POST["correo"] ?? "");
$edad = intval($_POST["edad"] ?? 0);
$horas = trim($_POST["horas"] ?? "");
$apps_productivas = $_POST["apps_productivas"] ?? [];
$apps_no_productivas = $_POST["apps_no_productivas"] ?? [];

if (empty($nombre) || empty($correo) || $edad < 1 || empty($horas)) {
    echo json_encode(["exito" => false, "mensaje" => "Faltan datos obligatorios."]);
    exit;
}

$conexion->begin_transaction();

try {
    $stmt = $conexion->prepare(
        "INSERT INTO encuestas (nombre_completo, correo_electronico, edad, horas_uso, fecha_registro) 
         VALUES (?, ?, ?, ?, NOW())"
    );
    $stmt->bind_param("ssis", $nombre, $correo, $edad, $horas);
    $stmt->execute();

    $id_encuesta = $conexion->insert_id;
    $stmt->close();

    if (!empty($apps_productivas) && is_array($apps_productivas)) {
        $stmtProd = $conexion->prepare(
            "INSERT INTO apps_productivas (id_encuesta, nombre_app) VALUES (?, ?)"
        );
        foreach ($apps_productivas as $app) {
            $stmtProd->bind_param("is", $id_encuesta, $app);
            $stmtProd->execute();
        }
        $stmtProd->close();
    }

    if (!empty($apps_no_productivas) && is_array($apps_no_productivas)) {
        $stmtNoProd = $conexion->prepare(
            "INSERT INTO apps_no_productivas (id_encuesta, nombre_app) VALUES (?, ?)"
        );
        foreach ($apps_no_productivas as $app) {
            $stmtNoProd->bind_param("is", $id_encuesta, $app);
            $stmtNoProd->execute();
        }
        $stmtNoProd->close();
    }

    $conexion->commit();
    echo json_encode(["exito" => true, "mensaje" => "Encuesta guardada correctamente."]);

} catch (Exception $e) {
    $conexion->rollback();
    echo json_encode(["exito" => false, "mensaje" => "Error al guardar en la base de datos: " . $e->getMessage()]);
}

$conexion->close();
?>
