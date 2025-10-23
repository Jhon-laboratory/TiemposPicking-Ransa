<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configuración CORRECTA
$host = 'Jorgeserver.database.windows.net';
$dbname = 'DPL';
$username = 'Jmmc';
$password = 'ChaosSoldier01';
$puerto = 1433;
$schema = 'externos';
$table = 'UsuariosTiempos';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception("No se recibieron datos");
    }

    $nombre = substr(trim($input['nombre'] ?? ''), 0, 150);
    $alias = substr(trim($input['alias'] ?? ''), 0, 100);
    $userPassword = $input['password'] ?? '';
    $almacen = substr(trim($input['almacen'] ?? ''), 0, 100);

    if (empty($nombre) || empty($alias) || empty($userPassword) || empty($almacen)) {
        throw new Exception("Todos los campos son requeridos");
    }

    if (strlen($userPassword) < 4) {
        throw new Exception("La contraseña debe tener al menos 4 caracteres");
    }

    // CONEXIÓN CORRECTA
    $connectionString = "sqlsrv:Server=$host,$puerto;Database=$dbname";
    $conn = new PDO($connectionString, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Verificar si el alias ya existe
    $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM [$schema].[$table] WHERE Alias = ?");
    $checkStmt->execute([$alias]);
    $result = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if ($result['count'] > 0) {
        throw new Exception("El alias '$alias' ya está en uso. Por favor elija otro.");
    }

    // Crear hash de la contraseña del usuario
    $hashHex = hash('sha256', $userPassword);
    
    // INSERT usando conversión hexadecimal a varbinary
    $insertQuery = "
        INSERT INTO [$schema].[$table] 
        (NombreCompleto, Contraseña, Sede, Alias) 
        VALUES (?, CONVERT(VARBINARY(64), 0x$hashHex), ?, ?)
    ";
    
    $insertStmt = $conn->prepare($insertQuery);
    $success = $insertStmt->execute([$nombre, $almacen, $alias]);
    
    if ($success) {
        echo json_encode([
            "success" => true, 
            "message" => "✅ Usuario registrado exitosamente. Ahora puede iniciar sesión."
        ]);
    } else {
        $errorInfo = $insertStmt->errorInfo();
        throw new Exception("Error al insertar: " . ($errorInfo[2] ?? 'Error desconocido'));
    }

} catch(PDOException $e) {
    echo json_encode([
        "success" => false,
        "error" => "Error de base de datos: " . $e->getMessage()
    ]);
} catch(Exception $e) {
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}
?>