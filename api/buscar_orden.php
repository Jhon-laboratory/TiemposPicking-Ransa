<?php
header('Content-Type: application/json');
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Validar que se proporcionó un valor para buscar
if(!isset($_GET['valor']) || empty($_GET['valor'])){
    echo json_encode(["error" => "No se proporcionó número de orden"]);
    exit;
}

$valor = trim($_GET['valor']);

// Configuración de la base de datos Azure
$host = 'Jorgeserver.database.windows.net';
$dbname = 'DPL';
$username = 'Jmmc';
$password = 'ChaosSoldier01';
$puerto = 1433;
$schema = 'externos';
$table = 'guia_orden';

try {
    // Conexión a la base de datos Azure
    $conn = new PDO("sqlsrv:Server=$host,$puerto;Database=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Consulta para buscar por orden_infor
    $stmt = $conn->prepare("SELECT * FROM [$schema].[$table] WHERE orden_infor = :valor");
    $stmt->bindParam(':valor', $valor);
    $stmt->execute();

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if(!$row){
        echo json_encode(["error" => "No se encontró la orden en la base de datos"]);
        exit;
    }

    $ordenInfor = $row['orden_infor'];
    $guia = $row['guia'];

} catch(PDOException $e) {
    echo json_encode(["error" => "Error de conexión a Azure: " . $e->getMessage()]);
    exit;
}

// ---------- CONSULTA A API INFOR ----------
function formatearFechaInfor($fechaIso){
    if(!$fechaIso) return "";
    try {
        $fecha = DateTime::createFromFormat(DateTime::ISO8601, $fechaIso);
        
        if (!$fecha) {
            $fecha = new DateTime($fechaIso);
        }
        
        $meses = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];
        
        $dia = $fecha->format('d');
        $mes = $meses[(int)$fecha->format('m')];
        $anio = $fecha->format('Y');
        $hora = $fecha->format('H:i');
        
        return "$dia/$mes/$anio $hora";
        
    } catch (Exception $e) {
        return $fechaIso;
    }
}

// Array para almacenar resultados
$resultadoInfor = [];

// Solo consultar Infor si tenemos una orden válida
if (!empty($ordenInfor) && $ordenInfor !== "No disponible") {
    // Generar Token para Infor
    $urlToken = "https://mingle-sso.inforcloudsuite.com:443/RANSA_PRD/as/token.oauth2";
    $dataToken = [
        "grant_type" => "password",
        "username" => "RANSA_PRD#MOKINRdXbbD00lZK_lHS_yZbVA0LzN00UB4nSN5kWrsbQ-lohV8eqjuau329XpqRFWc7Njaro_GmYJg1Sv9eyQ",
        "password" => "xWU0qhiUWucTns-GQWPLAG9DGwIFpezHmEr1Opslt3FMZ6MZ39jkSjg_2JjRNVmgUkzLPbPvsyOSgGrJE1sAGg",
        "client_id" => "RANSA_PRD~pjoQpgw_5-hD4-u0xG3tlmUWyhrVnq7uwSuvbgo6dZg",
        "client_secret" => "fQSXR0FtOVgGBSBSj9CAcMrQonRZXOAb0sQQLncClxD2AKVnPMKqx2JnPkmRC6AF1nN-_ANZCokwAe6woFnxYQ"
    ];

    $chToken = curl_init($urlToken);
    curl_setopt($chToken, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($chToken, CURLOPT_POST, true);
    curl_setopt($chToken, CURLOPT_POSTFIELDS, http_build_query($dataToken));
    $responseToken = curl_exec($chToken);

    if ($responseToken === false) {
        $resultadoInfor = ["error" => "Error generando token: " . curl_error($chToken)];
    } else {
        $resultToken = json_decode($responseToken, true);
        
        if (isset($resultToken["access_token"])) {
            $token = $resultToken["access_token"];
            
            // Consultar la API de Infor
            $urlInfor = "https://mingle-ionapi.inforcloudsuite.com/RANSA_PRD/WM/wmwebservice_rest/RANSA_PRD_RANSA_PRD_SCE_PRD_0_wmwhse7/shipments/externorderkey/$ordenInfor";
            
            $chInfor = curl_init($urlInfor);
            curl_setopt($chInfor, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chInfor, CURLOPT_HTTPHEADER, [
                "Authorization: Bearer $token",
                "x-infor-tenantID: RANSA_PRD",
                "Accept: application/json"
            ]);
            
            $responseInfor = curl_exec($chInfor);
            $httpCodeInfor = curl_getinfo($chInfor, CURLINFO_HTTP_CODE);
            curl_close($chInfor);
            
            $resultInfor = json_decode($responseInfor, true);
            
            if($httpCodeInfor === 200 && $resultInfor && !isset($resultInfor['fault']['faultstring'])){
                $resultadoInfor = [
                    "success" => true,
                    "datos_azure" => [
                        "guia" => $guia,
                        "orden_infor" => $ordenInfor
                    ],
                    "datos_infor" => [
                        "adddate" => formatearFechaInfor($resultInfor['adddate'] ?? ''),
                        "editdate" => formatearFechaInfor($resultInfor['editdate'] ?? ''),
                        "actualshipdate" => formatearFechaInfor($resultInfor['actualshipdate'] ?? ''),
                        "ccompany" => $resultInfor['ccompany'] ?? '',
                        "orderkey" => $resultInfor['orderkey'] ?? '',
                        "ccity" => $resultInfor['ccity'] ?? '',
                        "type" => $resultInfor['type'] ?? '',
                        "status" => $resultInfor['status'] ?? '',
                        "direccion" => ($resultInfor['straddress1'] ?? '') . ' ' . ($resultInfor['straddress2'] ?? ''),
                        "suspdate" => formatearFechaInfor($resultInfor['suspdate'] ?? ''),
                        "totalcube" => $resultInfor['totalcube'] ?? '',
                        "totalgrosswgt" => $resultInfor['totalgrosswgt'] ?? '',
                        "totalpallet" => $resultInfor['totalpallet'] ?? ''
                    ]
                ];
            } else {
                $resultadoInfor = [
                    "error" => "No se encontraron datos en Infor para esta orden",
                    "http_code" => $httpCodeInfor
                ];
            }
        } else {
            $resultadoInfor = ["error" => "No se pudo generar token para Infor"];
        }
    }
    curl_close($chToken);
} else {
    $resultadoInfor = ["error" => "No hay orden válida para consultar Infor"];
}

// Devolver resultado
echo json_encode($resultadoInfor);
?>