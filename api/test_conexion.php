<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/azure_config.php';

try {
    // Probar conexión con configuración corregida
    $conn = sqlsrv_connect($serverName, $azureConfig);
    
    if ($conn === false) {
        $errors = sqlsrv_errors();
        echo json_encode([
            "success" => false,
            "message" => "❌ CONEXIÓN FALLIDA",
            "errors" => $errors,
            "config" => $debugInfo,
            "connection_params" => [
                "serverName" => $serverName,
                "config" => $azureConfig
            ]
        ]);
        exit;
    }
    
    // Probar consulta simple
    $sql = "SELECT COUNT(*) as total FROM [$schema].[$table]";
    $stmt = sqlsrv_query($conn, $sql);
    
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        echo json_encode([
            "success" => false,
            "message" => "❌ CONSULTA FALLIDA",
            "errors" => $errors,
            "query" => $sql
        ]);
        exit;
    }
    
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    $totalRegistros = $row['total'];
    
    sqlsrv_close($conn);
    
    echo json_encode([
        "success" => true,
        "message" => "✅ CONEXIÓN EXITOSA",
        "total_registros" => $totalRegistros,
        "config" => $debugInfo
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "❌ EXCEPCIÓN",
        "error" => $e->getMessage(),
        "config" => $debugInfo
    ]);
}
?>