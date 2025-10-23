<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Incluir configuración CORREGIDA
require_once '../config/azure_config.php';

// Manejar preflight request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Obtener datos del POST
$input = json_decode(file_get_contents('php://input'), true);

if (!$input && isset($_GET['usuarioid'])) {
    $input = [
        'usuarioid' => $_GET['usuarioid'],
        'almacen' => $_GET['almacen'] ?? 'default'
    ];
}

if (!$input) {
    echo json_encode([
        "success" => false, 
        "error" => "No se recibieron datos",
        "debug" => $debugInfo
    ]);
    exit;
}

$usuarioid = $input['usuarioid'] ?? '';

// Validar datos requeridos
if (empty($usuarioid)) {
    echo json_encode([
        "success" => false, 
        "error" => "usuarioid es requerido",
        "debug" => $input
    ]);
    exit;
}

try {
    // Conectar a Azure SQL con configuración corregida
    $conn = sqlsrv_connect($serverName, $azureConfig);
    
    if ($conn === false) {
        $errors = sqlsrv_errors();
        $errorMessage = "Error de conexión a Azure SQL: ";
        foreach ($errors as $error) {
            $errorMessage .= "[" . $error['SQLSTATE'] . "] " . $error['message'] . "; ";
        }
        
        error_log($errorMessage);
        
        echo json_encode([
            "success" => false, 
            "error" => "No se pudo conectar a la base de datos Azure",
            "debug" => $debugInfo,
            "sqlsrv_errors" => $errors
        ]);
        exit;
    }

    // Consulta para obtener registros
    $sql = "SELECT 
                ID,
                OrderKey, 
                OrdenExterna, 
                Cliente, 
                Inicio, 
                Fin, 
                UsuarioID
            FROM [$schema].[$table] 
            WHERE UsuarioID = ? 
            ORDER BY ID DESC";
    
    $params = array($usuarioid);
    $stmt = sqlsrv_query($conn, $sql, $params);
    
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        error_log("Error en consulta SELECT: " . print_r($errors, true));
        
        echo json_encode([
            "success" => false, 
            "error" => "Error al ejecutar consulta en Azure",
            "debug" => [
                "query" => $sql,
                "params" => $params,
                "schema" => $schema,
                "table" => $table
            ],
            "sqlsrv_errors" => $errors
        ]);
        exit;
    }

    $registros = array();
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        // Convertir fechas a string para JSON
        if (isset($row['Inicio']) && $row['Inicio'] instanceof DateTime) {
            $row['Inicio'] = $row['Inicio']->format('Y-m-d\TH:i:s\Z');
        }
        if (isset($row['Fin']) && $row['Fin'] instanceof DateTime) {
            $row['Fin'] = $row['Fin']->format('Y-m-d\TH:i:s\Z');
        }
        
        // Mapear nombres de columnas
        $registroMapeado = [
            'id' => $row['ID'],
            'orderkey' => $row['OrderKey'],
            'ordenexterna' => $row['OrdenExterna'],
            'cliente' => $row['Cliente'],
            'inicio' => $row['Inicio'],
            'fin' => $row['Fin'],
            'usuarioid' => $row['UsuarioID']
        ];
        
        $registros[] = $registroMapeado;
    }
    
    sqlsrv_close($conn);
    
    echo json_encode([
        "success" => true, 
        "registros" => $registros,
        "total" => count($registros),
        "debug" => [
            "query" => $sql,
            "params" => $params,
            "usuario" => $usuarioid
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Excepción en obtener_registros_tiempos.php: " . $e->getMessage());
    echo json_encode([
        "success" => false, 
        "error" => "Excepción: " . $e->getMessage(),
        "debug" => $debugInfo
    ]);
}
?>