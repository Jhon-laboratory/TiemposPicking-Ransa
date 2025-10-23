<?php
// Configuración de Azure SQL Database - RANSA
$host = 'Jorgeserver.database.windows.net';
$dbname = 'DPL';
$username = 'Jmmc';
$password = 'ChaosSoldier01';
$port = 1433;
$schema = 'externos';
$table = 'RegistroTiempos';

// Configuración CORREGIDA de conexión para sqlsrv
$azureConfig = array(
    "Database" => $dbname,
    "Uid" => $username,
    "PWD" => $password,
    "Encrypt" => true,
    "TrustServerCertificate" => false,
    "LoginTimeout" => 30  // Solo LoginTimeout, no ConnectionTimeout
);

// Cadena de conexión para el servidor
$serverName = $host . "," . $port;

// Información de debug
$debugInfo = [
    "host" => $host,
    "database" => $dbname,
    "schema" => $schema,
    "table" => $table,
    "usuario" => $username,
    "serverName" => $serverName
];
?>