<?php
require __DIR__ . '/vendor/autoload.php';
use Google\Cloud\BigQuery\BigQueryClient;

putenv('GOOGLE_APPLICATION_CREDENTIALS=' . __DIR__ . '/credenciales.json');

$projectId = 'pe-gromero-ransa-datalake';

$bigQuery = new BigQueryClient([
    'projectId' => $projectId,
    'location' => 'US', // cambia según la ubicación de tu dataset
]);

// Consulta adaptada de Power BI
$query = 'SELECT * FROM `pe-gromero-ransa-datalake.INFOR.VW_DESPACHO_BOLIVIA` 
          WHERE storerkey = "COLOMBINA" LIMIT 50';

$queryJobConfig = $bigQuery->query($query);
$queryResults = $bigQuery->runQuery($queryJobConfig);

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Consulta BigQuery - Prueba</title>
<style>
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #333; padding: 8px; text-align: left; }
    th { background-color: #eee; }
</style>
</head>
<body>
<h2>Resultados de la consulta</h2>

<?php
if ($queryResults->isComplete()) {
    echo "<table>";
    $first = true;
    foreach ($queryResults as $row) {
        if ($first) {
            echo "<tr>";
            foreach ($row as $col => $val) {
                echo "<th>{$col}</th>";
            }
            echo "</tr>";
            $first = false;
        }
        echo "<tr>";
        foreach ($row as $val) {
            echo "<td>{$val}</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>❌ Error: la consulta no se completó correctamente.</p>";
}
?>

</body>
</html>
