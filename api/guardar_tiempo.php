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

if (!$input) {
    echo json_encode([
        "success" => false, 
        "error" => "Datos JSON inválidos",
        "debug" => $debugInfo
    ]);
    exit;
}

$orderkey = $input['orderkey'] ?? '';
$ordenexterna = $input['ordenexterna'] ?? '';
$cliente = $input['cliente'] ?? '';
$inicio = $input['inicio'] ?? null;
$fin = $input['fin'] ?? null;
$usuarioid = $input['usuarioid'] ?? '';

// Validaciones
if (empty($orderkey) || empty($usuarioid)) {
    echo json_encode([
        "success" => false, 
        "error" => "OrderKey y UsuarioID son requeridos",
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
            "error" => "Error de conexión a Azure",
            "debug" => $debugInfo,
            "sqlsrv_errors" => $errors
        ]);
        exit;
    }

    // Verificar si ya existe un registro
    $sqlCheck = "SELECT ID FROM [$schema].[$table] WHERE OrderKey = ?";
    $paramsCheck = array($orderkey);
    $stmtCheck = sqlsrv_query($conn, $sqlCheck, $paramsCheck);
    
    if ($stmtCheck === false) {
        $errors = sqlsrv_errors();
        error_log("Error en consulta SELECT: " . print_r($errors, true));
        echo json_encode([
            "success" => false, 
            "error" => "Error al verificar registro existente",
            "debug" => [
                "query" => $sqlCheck,
                "params" => $paramsCheck
            ]
        ]);
        exit;
    }

    $existingRecord = sqlsrv_fetch_array($stmtCheck, SQLSRV_FETCH_ASSOC);
    
    if ($existingRecord) {
        // Actualizar registro existente
        if ($inicio) {
            $sqlUpdate = "UPDATE [$schema].[$table] SET Inicio = ? WHERE OrderKey = ?";
            $paramsUpdate = array($inicio, $orderkey);
        } else if ($fin) {
            $sqlUpdate = "UPDATE [$schema].[$table] SET Fin = ? WHERE OrderKey = ?";
            $paramsUpdate = array($fin, $orderkey);
        }
        
        $stmtUpdate = sqlsrv_query($conn, $sqlUpdate, $paramsUpdate);
        
        if ($stmtUpdate === false) {
            $errors = sqlsrv_errors();
            error_log("Error en UPDATE: " . print_r($errors, true));
            echo json_encode([
                "success" => false, 
                "error" => "Error al actualizar registro",
                "debug" => [
                    "query" => $sqlUpdate,
                    "params" => $paramsUpdate
                ]
            ]);
            exit;
        }
        
        echo json_encode([
            "success" => true, 
            "message" => "Registro actualizado correctamente",
            "action" => "update"
        ]);
        
    } else {
        // Insertar nuevo registro
        $sqlInsert = "INSERT INTO [$schema].[$table] 
                     (OrderKey, OrdenExterna, Cliente, Inicio, Fin, UsuarioID) 
                     VALUES (?, ?, ?, ?, ?, ?)";
        
        $paramsInsert = array($orderkey, $ordenexterna, $cliente, $inicio, $fin, $usuarioid);
        
        $stmtInsert = sqlsrv_query($conn, $sqlInsert, $paramsInsert);
        
        if ($stmtInsert === false) {
            $errors = sqlsrv_errors();
            error_log("Error en INSERT: " . print_r($errors, true));
            echo json_encode([
                "success" => false, 
                "error" => "Error al insertar registro",
                "debug" => [
                    "query" => $sqlInsert,
                    "params" => $paramsInsert
                ]
            ]);
            exit;
        }
        
        echo json_encode([
            "success" => true, 
            "message" => "Registro creado correctamente",
            "action" => "insert"
        ]);
    }
    
    sqlsrv_close($conn);
    
} catch (Exception $e) {
    error_log("Excepción en guardar_tiempo.php: " . $e->getMessage());
    echo json_encode([
        "success" => false, 
        "error" => "Excepción: " . $e->getMessage(),
        "debug" => $debugInfo
    ]);
}
?>