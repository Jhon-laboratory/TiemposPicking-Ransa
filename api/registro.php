<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configuración de la base de datos Azure
$host = 'Jorgeserver.database.windows.net';
$dbname = 'DPL';
$username = 'Jmmc';
$password = 'ChaosSoldier01';
$puerto = 1433;
$schema = 'externos';
$table = 'UsuariosTiempos';

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

try {
    // Obtener datos del POST
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception("No se recibieron datos JSON válidos");
    }

    $nombre = trim($input['nombre'] ?? '');
    $alias = trim($input['alias'] ?? '');
    $password = $input['password'] ?? '';
    $almacen = $input['almacen'] ?? '';

    // Validaciones con longitudes máximas
    if (empty($nombre) || empty($alias) || empty($password) || empty($almacen)) {
        throw new Exception("Todos los campos son requeridos");
    }

    if (strlen($nombre) > 150) {
        throw new Exception("El nombre completo no puede exceder 150 caracteres");
    }

    if (strlen($alias) > 100) {
        throw new Exception("El alias no puede exceder 100 caracteres");
    }

    if (strlen($almacen) > 100) {
        throw new Exception("El almacén no puede exceder 100 caracteres");
    }

    if (strlen($password) < 4) {
        throw new Exception("La contraseña debe tener al menos 4 caracteres");
    }

    // Conexión a la base de datos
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

    // Crear hash de la contraseña como VARBINARY(64)
    $hashPassword = hash('sha256', $password, true);

    // INSERT CORREGIDO - usando el nombre correcto de la columna y parámetros posicionales
    $insertQuery = "INSERT INTO [$schema].[$table] (NombreComplete, Contraseña, Sede, Alias) VALUES (?, ?, ?, ?)";
    
    $insertStmt = $conn->prepare($insertQuery);
    
    // Ejecutar con parámetros posicionales (más confiable)
    $success = $insertStmt->execute([
        $nombre,
        $hashPassword, // Se enviará como VARBINARY
        $almacen,
        $alias
    ]);
    
    if ($success && $insertStmt->rowCount() > 0) {
        echo json_encode([
            "success" => true, 
            "message" => "Usuario registrado exitosamente. Ahora puede iniciar sesión."
        ]);
    } else {
        throw new Exception("No se pudo insertar el usuario en la base de datos");
    }

} catch(PDOException $e) {
    // Error más específico de PDO
    $errorInfo = $e->errorInfo ?? [];
    echo json_encode([
        "success" => false,
        "error" => "Error de base de datos: " . $e->getMessage(),
        "details" => $errorInfo
    ]);
} catch(Exception $e) {
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}
?>