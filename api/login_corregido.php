<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configuración CORRECTA
$host = 'Jorgeserver.database.windows.net';
$dbname = 'DPL';
$username = 'Jmmc';
$password = 'ChaosSoldier01'; // SIN exclamación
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

    $alias = trim($input['alias'] ?? '');
    $userPassword = $input['password'] ?? ''; // Renombrado

    if (empty($alias) || empty($userPassword)) {
        throw new Exception("Alias y contraseña son requeridos");
    }

    // CONEXIÓN CORRECTA
    $connectionString = "sqlsrv:Server=$host,$puerto;Database=$dbname";
    $conn = new PDO($connectionString, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Buscar usuario
    $stmt = $conn->prepare("SELECT * FROM [$schema].[$table] WHERE Alias = ?");
    $stmt->execute([$alias]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        throw new Exception("Usuario no encontrado");
    }

    // Verificar contraseña
    $hashIngresado = hash('sha256', $userPassword);
    $hashAlmacenado = $usuario['Contraseña'];
    
    // Convertir varbinary a hexadecimal para comparación
    if (is_resource($hashAlmacenado)) {
        $hashAlmacenado = stream_get_contents($hashAlmacenado);
    }
    $hashAlmacenadoHex = bin2hex($hashAlmacenado);

    if ($hashIngresado !== $hashAlmacenadoHex) {
        throw new Exception("Contraseña incorrecta");
    }

    // Login exitoso
    echo json_encode([
        "success" => true,
        "usuario" => [
            "ID" => $usuario['ID'],
            "NombreCompleto" => $usuario['NombreCompleto'], // Nota: con 'e' al final
            "Alias" => $usuario['Alias'],
            "Sede" => $usuario['Sede'],
            "FechaCreacion" => $usuario['FechaCreacion']
        ]
    ]);

} catch(PDOException $e) {
    echo json_encode([
        "success" => false,
        "error" => "Error de conexión: " . $e->getMessage()
    ]);
} catch(Exception $e) {
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}
?>