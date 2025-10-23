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

if(!isset($_GET['tipo']) || empty($_GET['tipo'])){
    echo json_encode(["error" => "No se especificó el tipo de búsqueda"]);
    exit;
}

$valor = trim($_GET['valor']);
$tipo = trim($_GET['tipo']); // 'orderkey' o 'externorderkey'

// ---------- CONSULTA DIRECTA A API INFOR ----------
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
curl_setopt($chToken, CURLOPT_HTTPHEADER, [
    'Content-Type: application/x-www-form-urlencoded'
]);

$responseToken = curl_exec($chToken);
$httpCodeToken = curl_getinfo($chToken, CURLINFO_HTTP_CODE);
curl_close($chToken);

if($httpCodeToken !== 200){
    echo json_encode(["error" => "Error generando token: HTTP $httpCodeToken"]);
    exit;
}

$tokenData = json_decode($responseToken, true);

if (!isset($tokenData["access_token"])) {
    echo json_encode(["error" => "No se pudo generar token para Infor"]);
    exit;
}

$token = $tokenData["access_token"];

// Construir URL según el tipo de búsqueda
if ($tipo === 'orderkey') {
    // Búsqueda por número de orden (orderkey)
    $urlInfor = "https://mingle-ionapi.inforcloudsuite.com/RANSA_PRD/WM/wmwebservice_rest/RANSA_PRD_RANSA_PRD_SCE_PRD_0_wmwhse7/shipments/$valor";
} else {
    // Búsqueda por orden externa (externorderkey)
    $urlInfor = "https://mingle-ionapi.inforcloudsuite.com/RANSA_PRD/WM/wmwebservice_rest/RANSA_PRD_RANSA_PRD_SCE_PRD_0_wmwhse7/shipments/externorderkey/$valor";
}

// Consultar la API de Infor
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

// Procesar respuesta
if($httpCodeInfor === 200){
    $resultInfor = json_decode($responseInfor, true);
    
    if($resultInfor && !isset($resultInfor['fault']['faultstring'])){
        // Orden encontrada exitosamente
        echo json_encode([
            "success" => true,
            "tipo_busqueda" => $tipo,
            "valor_buscado" => $valor,
            "datos" => [
                "adddate" => formatearFechaInfor($resultInfor['adddate'] ?? ''),
                "editdate" => formatearFechaInfor($resultInfor['editdate'] ?? ''),
                "actualshipdate" => formatearFechaInfor($resultInfor['actualshipdate'] ?? ''),
                "schedshipdate" => formatearFechaInfor($resultInfor['schedshipdate'] ?? ''),
                "ccompany" => $resultInfor['ccompany'] ?? '',
                "orderkey" => $resultInfor['orderkey'] ?? '',
                "externorderkey" => $resultInfor['externorderkey'] ?? '',
                "ccity" => $resultInfor['ccity'] ?? '',
                "type" => $resultInfor['type'] ?? '',
                "status" => $resultInfor['status'] ?? '',
                "straddress1" => $resultInfor['straddress1'] ?? '',
                "straddress2" => $resultInfor['straddress2'] ?? '',
                "suspdate" => formatearFechaInfor($resultInfor['suspdate'] ?? ''),
                "totalcube" => $resultInfor['totalcube'] ?? '',
                "totalgrosswgt" => $resultInfor['totalgrosswgt'] ?? '',
                "totalpallet" => $resultInfor['totalpallet'] ?? '',
                "totalprice" => $resultInfor['totalprice'] ?? '',
                "whseid" => $resultInfor['whseid'] ?? '',
                "notes" => $resultInfor['notes'] ?? ''
            ]
        ]);
    } else {
        echo json_encode([
            "error" => "No se encontró la orden en Infor",
            "http_code" => $httpCodeInfor,
            "debug" => $resultInfor
        ]);
    }
} else if($httpCodeInfor === 404) {
    echo json_encode([
        "error" => "Orden no encontrada en Infor",
        "http_code" => $httpCodeInfor
    ]);
} else {
    echo json_encode([
        "error" => "Error en la consulta a Infor",
        "http_code" => $httpCodeInfor,
        "response" => $responseInfor
    ]);
}
?>