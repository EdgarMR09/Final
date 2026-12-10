<?php
require 'conexion.php';


$db = $pdo ?? $conn ?? $conexion ?? null;


if (!$db) {
    die("Error: No se encontró la variable de conexión en conexion.php.");
}


if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    if ($db instanceof PDO) {
        $db->prepare("DELETE FROM apps_productivas WHERE id_encuesta = :id")->execute(['id' => $id]);
        $db->prepare("DELETE FROM apps_no_productivas WHERE id_encuesta = :id")->execute(['id' => $id]);
        $stmt = $db->prepare("DELETE FROM encuestas WHERE id_encuesta = :id");
        $stmt->execute(['id' => $id]);
    } else {
        $stmt1 = $db->prepare("DELETE FROM apps_productivas WHERE id_encuesta = ?");
        $stmt1->bind_param("i", $id);
        $stmt1->execute();


        $stmt2 = $db->prepare("DELETE FROM apps_no_productivas WHERE id_encuesta = ?");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();


        $stmt = $db->prepare("DELETE FROM encuestas WHERE id_encuesta = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    header("Location: crud.php");
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre_completo'];
    $correo = $_POST['correo_electronico'];
    $edad = intval($_POST['edad']);
    $horas = $_POST['horas_uso'];
    $id = $_POST['id_encuesta'] ?? '';


    if ($id) {
        if ($db instanceof PDO) {
            $sql = "UPDATE encuestas SET nombre_completo = :nombre, correo_electronico = :correo, edad = :edad, horas_uso = :horas WHERE id_encuesta = :id";
            $stmt = $db->prepare($sql);
            $stmt->execute(['nombre' => $nombre, 'correo' => $correo, 'edad' => $edad, 'horas' => $horas, 'id' => $id]);
        } else {
            $sql = "UPDATE encuestas SET nombre_completo = ?, correo_electronico = ?, edad = ?, horas_uso = ? WHERE id_encuesta = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("ssisi", $nombre, $correo, $edad, $horas, $id);
            $stmt->execute();
        }
    } else {
        if ($db instanceof PDO) {
            $sql = "INSERT INTO encuestas (nombre_completo, correo_electronico, edad, horas_uso) VALUES (:nombre, :correo, :edad, :horas)";
            $stmt = $db->prepare($sql);
            $stmt->execute(['nombre' => $nombre, 'correo' => $correo, 'edad' => $edad, 'horas' => $horas]);
        } else {
            $sql = "INSERT INTO encuestas (nombre_completo, correo_electronico, edad, horas_uso) VALUES (?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("ssis", $nombre, $correo, $edad, $horas);
            $stmt->execute();
        }
    }
    header("Location: crud.php");
    exit;
}


$encuestaEditar = null;
if (isset($_GET['editar'])) {
    $id = intval($_GET['editar']);
    if ($db instanceof PDO) {
        $stmt = $db->prepare("SELECT * FROM encuestas WHERE id_encuesta = :id");
        $stmt->execute(['id' => $id]);
        $encuestaEditar = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $stmt = $db->prepare("SELECT * FROM encuestas WHERE id_encuesta = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $encuestaEditar = $stmt->get_result()->fetch_assoc();
    }
}


$encuestas = [];
if ($db instanceof PDO) {
    $stmt = $db->query("SELECT * FROM encuestas ORDER BY id_encuesta DESC");
    $encuestas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $resultado = $db->query("SELECT * FROM encuestas ORDER BY id_encuesta DESC");
    if ($resultado) {
        $encuestas = $resultado->fetch_all(MYSQLI_ASSOC);
    }
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>CRUD - Gestión de Encuestas</title>
    <style>
{
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            background: linear-gradient(135deg, #5c7cfa, #7048e8);
            min-height: 100vh;
            padding: 40px 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .contenedor {
            width: 100%;
            max-width: 1050px;
            display: flex;
            flex-direction: column;
            gap: 25px;
        }
        .tarjeta {
            background: #ffffff;
            padding: 25px 30px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        .header-tarjeta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #f1f3f5;
            padding-bottom: 12px;
        }
        .header-tarjeta h2 {
            color: #2b2d42;
            font-size: 1.4rem;
        }
        .btn-volver {
            background: #edf2ff;
            color: #4263eb;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: background 0.2s;
        }
        .btn-volver:hover {
            background: #dbe4ff;
        }
        form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: center;
        }
        input {
            padding: 12px 14px;
            border: 1px solid #ced4da;
            border-radius: 8px;
            font-size: 0.95rem;
            width: 100%;
            transition: border-color 0.2s;
        }
        input:focus {
            outline: none;
            border-color: #5c7cfa;
        }
        .botones-form {
            display: flex;
            gap: 10px;
        }
        button {
            padding: 12px 20px;
            background: #2b8a3e;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            flex: 1;
            transition: background 0.2s;
        }
        button:hover {
            background: #237032;
        }
        button.actualizar {
            background: #1c7ed6;
        }
        button.actualizar:hover {
            background: #1864ab;
        }
        .btn-cancelar {
            padding: 12px 16px;
            background: #e9ecef;
            color: #495057;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            text-align: center;
        }
        .tabla-responsive {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        th {
            background-color: #f8f9fa;
            color: #495057;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
        }
        tr:hover {
            background-color: #f8f9fa;
        }
        .acciones {
            display: flex;
            gap: 8px;
        }
        .btn-editar {
            background: #e7f5ff;
            color: #1971c2;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .btn-editar:hover {
            background: #d0ebff;
        }
        .btn-eliminar {
            background: #fff5f5;
            color: #e03131;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .btn-eliminar:hover {
            background: #ffe3e3;
        }
    </style>
</head>
<body>


    <div class="contenedor">
        <div class="tarjeta">
            <div class="header-tarjeta">
                <h2><?= $encuestaEditar ? 'Editar Encuesta' : 'Agregar Nueva Encuesta' ?></h2>
                <a href="menu.php" class="btn-volver">← Volver al Menú</a>
            </div>
            
            <form method="POST" action="crud.php">
                <input type="hidden" name="id_encuesta" value="<?= $encuestaEditar['id_encuesta'] ?? '' ?>">
                <input type="text" name="nombre_completo" placeholder="Nombre completo" value="<?= htmlspecialchars($encuestaEditar['nombre_completo'] ?? '') ?>" required>
                <input type="email" name="correo_electronico" placeholder="Correo electrónico" value="<?= htmlspecialchars($encuestaEditar['correo_electronico'] ?? '') ?>" required>
                <input type="number" name="edad" placeholder="Edad" value="<?= htmlspecialchars($encuestaEditar['edad'] ?? '') ?>" required>
                <input type="text" name="horas_uso" placeholder="Horas de uso (ej. 4 horas)" value="<?= htmlspecialchars($encuestaEditar['horas_uso'] ?? '') ?>" required>
                
                <div class="botones-form">
                    <button type="submit" class="<?= $encuestaEditar ? 'actualizar' : '' ?>">
                        <?= $encuestaEditar ? 'Actualizar' : 'Guardar' ?>
                    </button>


                    <?php if ($encuestaEditar): ?>
                        <a href="crud.php" class="btn-cancelar">Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>


        <div class="tarjeta">
            <div class="header-tarjeta">
                <h2>Registros de Encuestas</h2>
            </div>


            <div class="tabla-responsive">
                <table>
                    <thead>