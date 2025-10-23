<?php
header('Content-Type: application/json');
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Configuración de la base de datos Azure
$host = 'Jorgeserver.database.windows.net';
$dbname = 'DPL';
$username = 'Jmmc';
$password = 'ChaosSoldier01';
$puerto = 1433;
$schema = 'externos';
$table = 'UsuariosTiempos';

// Habilitar CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Conexión a la base de datos Azure
    $conn = new PDO("sqlsrv:Server=$host,$puerto;Database=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::SQLSRV_ATTR_ENCODING, PDO::SQLSRV_ENCODING_UTF8);

    // Obtener datos del POST
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(["error" => "No se recibieron datos"]);
        exit;
    }

    $alias = $input['alias'] ?? '';
    $password = $input['password'] ?? '';

    if (empty($alias) || empty($password)) {
        echo json_encode(["error" => "Alias y contraseña son requeridos"]);
        exit;
    }

    // Buscar usuario por alias
    $stmt = $conn->prepare("SELECT * FROM [$schema].[$table] WHERE Alias = :alias");
    $stmt->bindParam(':alias', $alias);
    $stmt->execute();

    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        echo json_encode(["error" => "Usuario no encontrado"]);
        exit;
    }

    // Verificar contraseña (comparar hash SHA2_256)
    $hashIngresado = hash('sha256', $password);
    $hashAlmacenado = $usuario['Contraseña'];

    // Convertir varbinary a string hexadecimal para comparación
    if (is_resource($hashAlmacenado)) {
        // Si es un resource (stream), leerlo
        $hashAlmacenado = stream_get_contents($hashAlmacenado);
    }
    $hashAlmacenadoHex = bin2hex($hashAlmacenado);

    if ($hashIngresado !== $hashAlmacenadoHex) {
        echo json_encode(["error" => "Contraseña incorrecta"]);
        exit;
    }

    // Login exitoso
    echo json_encode([
        "success" => true,
        "usuario" => [
            "ID" => $usuario['ID'],
            "NombreCompleto" => $usuario['NombreCompleto'],
            "Alias" => $usuario['Alias'],
            "Sede" => $usuario['Sede'],
            "FechaCreacion" => $usuario['FechaCreacion']
        ]
    ]);

} catch(PDOException $e) {
    error_log("Error PDO Login: " . $e->getMessage());
    echo json_encode(["error" => "Error de conexión: " . $e->getMessage()]);
    exit;
}
?>