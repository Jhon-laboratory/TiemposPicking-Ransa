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
    $password = $input['password'] ?? '';
    $almacen = substr(trim($input['almacen'] ?? ''), 0, 100);

    // Validaciones
    if (empty($nombre) || empty($alias) || empty($password) || empty($almacen)) {
        throw new Exception("Todos los campos son requeridos");
    }

    // Conexión
    $conn = new PDO("sqlsrv:Server=$host,$puerto;Database=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Verificar alias
    $check = $conn->prepare("SELECT COUNT(*) as count FROM [$schema].[$table] WHERE Alias = ?");
    $check->execute([$alias]);
    
    if ($check->fetchColumn() > 0) {
        throw new Exception("El alias ya está en uso");
    }

    // Hash como hexadecimal y convertir a varbinary en SQL
    $hashHex = hash('sha256', $password);
    
    $insertQuery = "
        INSERT INTO [$schema].[$table] 
        (NombreComplete, Contraseña, Sede, Alias) 
        VALUES (?, CONVERT(VARBINARY(64), 0x$hashHex), ?, ?)
    ";
    
    $insert = $conn->prepare($insertQuery);
    
    if ($insert->execute([$nombre, $almacen, $alias])) {
        echo json_encode([
            "success" => true, 
            "message" => "✅ Registro exitoso. Ahora puede iniciar sesión."
        ]);
    } else {
        throw new Exception("Error al guardar en la base de datos");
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