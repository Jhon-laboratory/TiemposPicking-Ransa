<?php
require __DIR__ . '/../vendor/autoload.php';
use Google\Cloud\BigQuery\BigQueryClient;

header('Content-Type: application/json');

try {
    putenv('GOOGLE_APPLICATION_CREDENTIALS=' . __DIR__ . '/../credenciales.json');

    $projectId = 'pe-gromero-ransa-datalake';

    $bigQuery = new BigQueryClient([
        'projectId' => $projectId,
        'location' => 'US',
    ]);

    // Obtener datos del usuario desde la sesión (se enviarán desde el frontend)
    $input = json_decode(file_get_contents('php://input'), true);
    $whseid = $input['whseid'] ?? '';

    if (empty($whseid)) {
        echo json_encode(["error" => "No se proporcionó el almacén del usuario"]);
        exit;
    }

    // Mapeo inverso para obtener el número correcto
    $mapeoWhseid = [
        'Illimani' => 'wmwhse7',
        'Toborochi' => 'wmwhse6', 
        'Tunari' => 'wmwhse43'
    ];

    $whseidNumero = $mapeoWhseid[$whseid] ?? $whseid;

    // Consulta con filtro por almacén del usuario
    $query = "SELECT 
                orderkey,
                externorderkey,
                storerkey,
                status,
                totalqty,
                totalorderlines,
                whseid
              FROM `pe-gromero-ransa-datalake.INFOR.VW_DESPACHO_BOLIVIA` 
              WHERE storerkey = 'COLOMBINA' 
                AND whseid = '$whseidNumero'
                AND adddate > '2025-10-22'
              ORDER BY adddate DESC
              LIMIT 100";

    $queryJobConfig = $bigQuery->query($query);
    $queryResults = $bigQuery->runQuery($queryJobConfig);

    $resultados = [];
    
    if ($queryResults->isComplete()) {
        foreach ($queryResults as $row) {
            $resultados[] = [
                'orderkey' => $row['orderkey'] ?? '',
                'externorderkey' => $row['externorderkey'] ?? '',
                'storerkey' => $row['storerkey'] ?? '',
                'status' => $row['status'] ?? '',
                'totalqty' => $row['totalqty'] ?? 0,
                'totalorderlines' => $row['totalorderlines'] ?? 0,
                'whseid' => $row['whseid'] ?? ''
            ];
        }
        
        echo json_encode($resultados);
    } else {
        echo json_encode(["error" => "La consulta no se completó correctamente"]);
    }

} catch (Exception $e) {
    echo json_encode(["error" => "Error en la consulta: " . $e->getMessage()]);
}
?>