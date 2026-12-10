<?php
require_once 'conexion.php';


if ($_SERVER["REQUEST_METHOD"] === "POST") {
    header('Content-Type: application/json');
    
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $edad   = intval($_POST['edad'] ?? 0);
    $horas  = trim($_POST['horas'] ?? '');
    
    $apps_prod   = $_POST['apps_productivas'] ?? [];
    $apps_noprod = $_POST['apps_no_productivas'] ?? [];

    try {
        $conexion->begin_transaction();


        $sqlEncuesta = "INSERT INTO encuestas (nombre_completo, correo_electronico, edad, horas_uso) VALUES (?, ?, ?, ?)";
        $stmt = $conexion->prepare($sqlEncuesta);
        $stmt->bind_param("ssis", $nombre, $correo, $edad, $horas);
        $stmt->execute();
        
        $id_encuesta = $conexion->insert_id;
        $stmt->close();


        if (!empty($apps_prod)) {
            $sqlProd = "INSERT INTO apps_productivas (id_encuesta, nombre_app) VALUES (?, ?)";
            $stmtProd = $conexion->prepare($sqlProd);
            foreach ($apps_prod as $app) {
                $stmtProd->bind_param("is", $id_encuesta, $app);
                $stmtProd->execute();
            }
            $stmtProd->close();
        }


        if (!empty($apps_noprod)) {
            $sqlNoProd = "INSERT INTO apps_no_productivas (id_encuesta, nombre_app) VALUES (?, ?)";
            $stmtNoProd = $conexion->prepare($sqlNoProd);
            foreach ($apps_noprod as $app) {
                $stmtNoProd->bind_param("is", $id_encuesta, $app);
                $stmtNoProd->execute();
            }
            $stmtNoProd->close();
        }

        $conexion->commit();
        echo json_encode(["exito" => true]);

    } catch (Exception $e) {
        $conexion->rollback();
        echo json_encode(["exito" => false, "error" => $e->getMessage()]);
    }
    
    $conexion->close();
    exit();
}


$horas = [
    "MENOS DE 1 HORA" => 0,
    "1 A 2 HORAS" => 0,
    "3 A 4 HORAS" => 0,
    "5 A 6 HORAS" => 0,
    "7 A 8 HORAS" => 0,
    "MAS DE 8 HORAS" => 0
];

$prod = [
    "GOOGLE CALENDAR" => 0,
    "NOTION" => 0,
    "DUOLINGO" => 0,
    "MICROSOFT OFFICE / GOOGLE DOCS" => 0,
    "TRELLO / ASANA" => 0,
    "NINGUNA" => 0
];

$noProd = [
    "TIKTOK" => 0,
    "INSTAGRAM" => 0,
    "FACEBOOK" => 0,
    "YOUTUBE" => 0,
    "VIDEOJUEGOS" => 0,
    "X (TWITTER)" => 0
];

$valorNumericoHoras = [
    "MENOS DE 1 HORA" => 0.5,
    "1 A 2 HORAS" => 1.5,
    "3 A 4 HORAS" => 3.5,
    "5 A 6 HORAS" => 5.5,
    "7 A 8 HORAS" => 7.5,
    "MAS DE 8 HORAS" => 9.0
];

$sumaHorasEdad = ["Menor de 18" => 0, "18 a 24" => 0, "25 a 34" => 0, "35 o más" => 0];
$conteoEdad    = ["Menor de 18" => 0, "18 a 24" => 0, "25 a 34" => 0, "35 o más" => 0];


$resEncuestas = $conexion->query("SELECT edad, horas_uso FROM encuestas");
$totalEncuestas = $resEncuestas->num_rows;

while ($fila = $resEncuestas->fetch_assoc()) {
    $h = strtoupper(trim($fila['horas_uso']));
    if (isset($horas[$h])) {
        $horas[$h]++;
    }

    $edad = intval($fila['edad']);
    $hrsNum = $valorNumericoHoras[$h] ?? 0;

    if ($edad < 18) {
        $grupo = "Menor de 18";
    } elseif ($edad <= 24) {
        $grupo = "18 a 24";
    } elseif ($edad <= 34) {
        $grupo = "25 a 34";
    } else {
        $grupo = "35 o más";
    }

    $sumaHorasEdad[$grupo] += $hrsNum;
    $conteoEdad[$grupo]++;
}

$promediosEdad = [];
foreach ($sumaHorasEdad as $grupo => $suma) {
    $promediosEdad[] = $conteoEdad[$grupo] > 0 ? round($suma / $conteoEdad[$grupo], 1) : 0;
}


$resProd = $conexion->query("SELECT nombre_app, COUNT(*) as total FROM apps_productivas GROUP BY nombre_app");
while ($fila = $resProd->fetch_assoc()) {
    $app = strtoupper(trim($fila['nombre_app']));
    if (isset($prod[$app])) {
        $prod[$app] = intval($fila['total']);
    }
}


$resNoProd = $conexion->query("SELECT nombre_app, COUNT(*) as total FROM apps_no_productivas GROUP BY nombre_app");
while ($fila = $resNoProd->fetch_assoc()) {
    $app = strtoupper(trim($fila['nombre_app']));
    if (isset($noProd[$app])) {
        $noProd[$app] = intval($fila['total']);
    }
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de Uso del Teléfono</title>
    <link rel="stylesheet" href="estilo_reportes.css">
    <script src="https://jsdelivr.net"></script>
</head>
<body>

<div class="contenedor">
    <h1>Reportes de Uso del Teléfono</h1>
    <p class="subtitulo">Total de encuestas registradas en MySQL: <?php echo $totalEncuestas; ?></p>
    <div class="acciones">
        <a href="encuesta.html">← Volver a la Encuesta</a>
    </div>

    <div class="grid-reportes">
        <div class="tarjeta">
            <h2>1. Horas de uso por aplicaciones en general</h2>
            <canvas id="graficoGeneral"></canvas>
        </div>

        <div class="tarjeta">
            <h2>2. Uso en apps productivas</h2>
            <canvas id="graficoProductivas"></canvas>
        </div>

        <div class="tarjeta">
            <h2>3. Uso en apps no productivas</h2>
            <canvas id="graficoNoProductivas"></canvas>
        </div>

        <div class="tarjeta">
            <h2>4. Promedio de horas en el móvil por grupo de edades</h2>
            <canvas id="graficoEdades"></canvas>
        </div>
    </div>
</div>

<script>

    new Chart(document.getElementById('graficoGeneral'), {
        type: 'bar',
        data: {
            labels: ['< 1h', '1 a 2h', '3 a 4h', '5 a 6h', '7 a 8h', '> 8h'],
            datasets: [{
                label: 'Cantidad de usuarios',
                data: <?php echo json_encode(array_values($horas)); ?>,
                backgroundColor: '#00838f',
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });


    new Chart(document.getElementById('graficoProductivas'), {
        type: 'doughnut',
        data: {
            labels: ['Google Calendar', 'Notion', 'Duolingo', 'Office / Docs', 'Trello / Asana', 'Ninguna'],
            datasets: [{
                data: <?php echo json_encode(array_values($prod)); ?>,
                backgroundColor: ['#26a69a', '#66bb6a', '#9ccc65', '#29b6f6', '#5c6bc0', '#bdbdbd']
            }]
        },
        options: { responsive: true }
    });


    new Chart(document.getElementById('graficoNoProductivas'), {
        type: 'pie',
        data: {
            labels: ['TikTok', 'Instagram', 'Facebook', 'YouTube', 'Videojuegos', 'X (Twitter)'],
            datasets: [{
                data: <?php echo json_encode(array_values($noProd)); ?>,
                backgroundColor: ['#ef5350', '#ec407a', '#42a5f5', '#ff7043', '#ab47bc', '#263238']
            }]
        },
        options: { responsive: true }
    });


    new Chart(document.getElementById('graficoEdades'), {
        type: 'bar',
        data: {
            labels: ['Menor de 18', '18 a 24 años', '25 a 34 años', '35 o más'],
            datasets: [{
                label: 'Promedio de horas al día',
                data: <?php echo json_encode($promediosEdad); ?>,
                backgroundColor: '#00acc1',
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true } }
        }
    });
</script>

</body>
</html>
