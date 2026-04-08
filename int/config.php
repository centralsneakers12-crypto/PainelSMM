<?php
//SAM - EDITE SOMENTE ABAIXO
    $servidor = "localhost";
    $usuario = "u173201208_smm";
    $senha = "8B$0L8Y=Dcv";
    $dbname = "u173201208_smm";
    
  
    $dbHost = $servidor;
    $dbPort = null;
    $dbSocket = null;
    if (is_string($servidor) && strpos($servidor, ':') !== false && strpos($servidor, 'unix_socket=') === false) {
        $parts = explode(':', $servidor, 2);
        $maybeHost = trim($parts[0]);
        $maybePort = trim($parts[1]);
        if ($maybeHost !== '' && $maybePort !== '' && ctype_digit($maybePort)) {
            $dbHost = $maybeHost;
            $dbPort = (int) $maybePort;
        }
    }

    $conn1 = false;
    $mysqliError = null;
    try {
        mysqli_report(MYSQLI_REPORT_OFF);
        if ($dbPort) {
            $conn1 = mysqli_connect($dbHost, $usuario, $senha, $dbname, $dbPort);
        } else {
            $conn1 = mysqli_connect($dbHost, $usuario, $senha, $dbname);
        }
        if (!$conn1 && $dbHost === 'localhost') {
            if ($dbPort) {
                $conn1 = mysqli_connect('127.0.0.1', $usuario, $senha, $dbname, $dbPort);
            } else {
                $conn1 = mysqli_connect('127.0.0.1', $usuario, $senha, $dbname);
            }
            if ($conn1) {
                $dbHost = '127.0.0.1';
            }
        }
    } catch (mysqli_sql_exception $e) {
        $mysqliError = $e->getMessage();
        $conn1 = false;
    }
    
    if(!$conn1){
        $message = $mysqliError ?: mysqli_connect_error();
        $projectRoot = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
        ini_set('log_errors', '1');
        ini_set('error_log', $projectRoot . '/error_log');
        error_log('[DB] mysqli_connect failed: ' . $message);
    } else {
        
    }
//SAM - NAO PRECISA COLOCAR SEU DOMINIO 
    $projectRoot = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
    if (!defined('PATH')) define('PATH', $projectRoot);
    if (!defined('SUBFOLDER')) define('SUBFOLDER', false);
    $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null;
    $forwardedSsl = $_SERVER['HTTP_X_FORWARDED_SSL'] ?? null;
    $cloudfrontProto = $_SERVER['HTTP_CLOUDFRONT_FORWARDED_PROTO'] ?? null;
    $forwardedHeader = $_SERVER['HTTP_FORWARDED'] ?? null;
    $cfVisitor = $_SERVER['HTTP_CF_VISITOR'] ?? null;

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (is_string($forwardedProto) && strtolower($forwardedProto) === 'https')
        || (is_string($forwardedSsl) && strtolower($forwardedSsl) === 'on')
        || (is_string($cloudfrontProto) && strtolower($cloudfrontProto) === 'https');

    if (!$isHttps && is_string($forwardedHeader) && $forwardedHeader !== '') {
        $isHttps = stripos($forwardedHeader, 'proto=https') !== false;
    }

    if (!$isHttps && is_string($cfVisitor) && $cfVisitor !== '') {
        $decoded = json_decode($cfVisitor, true);
        if (is_array($decoded) && (($decoded['scheme'] ?? null) === 'https')) {
            $isHttps = true;
        }
    }
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $basePath = $basePath === '/' ? '' : $basePath;
    if (!defined('URL')) define('URL', $scheme . '://' . $host . $basePath);
    if (!defined('ADMIN_URL')) define('ADMIN_URL',  'admin');
    if (!defined('SCRIPTAPI')) define('SCRIPTAPI', $scheme . '://' . $host . $basePath);
    ini_set('log_errors', '1');
    ini_set('error_log', $projectRoot . '/error_log');
    if (PHP_SAPI === 'cli' || ($_SERVER['SERVER_NAME'] ?? null) === 'localhost') {
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
    } else {
        ini_set('display_errors', '0');
    }
    date_default_timezone_set('America/Sao_Paulo');

    return [
        'db' => [
            'name'    =>  $dbname,
            'host'    =>  $dbHost,
            'port'    =>  $dbPort,
            'socket'  =>  $dbSocket,
            'user'    =>  $usuario,
            'pass'    =>  $senha,
            'charset' =>  'utf8mb4' 
        ],
        'conn1' => $conn1
    ];
?>
