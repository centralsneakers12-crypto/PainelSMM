<?php

$sessionSavePath = realpath(dirname(__DIR__) . '/core/temp');
if ($sessionSavePath) {
    ini_set('session.save_path', $sessionSavePath);
}
session_start();
ob_start();
 

foreach ( glob(__DIR__.'/include/*.php') as $include ) {
  require $include;
}
 
$config = require __DIR__.'/config.php';

try {
    $db = $config["db"] ?? [];
    $dsn = "mysql:host=" . ($db["host"] ?? "localhost") . ";";
    if (!empty($db["port"])) {
        $dsn .= "port=" . $db["port"] . ";";
    }
    if (!empty($db["socket"])) {
        $dsn .= "unix_socket=" . $db["socket"] . ";";
    }
    $dsn .= "dbname=" . ($db["name"] ?? "") . ";charset=" . ($db["charset"] ?? "utf8mb4") . ";";
    $conn = new PDO($dsn, $db["user"] ?? "", $db["pass"] ?? "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}
catch(PDOException $e) {
    error_log('[DB] PDO connection failed: ' . $e->getMessage());
    $isLocal = PHP_SAPI === 'cli' || ($_SERVER['SERVER_NAME'] ?? null) === 'localhost';
    http_response_code(500);
    echo $isLocal ? $e->getMessage() : 'Falha na conexao com o banco de dados.';
    exit;
}

ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__) . '/error_log');
  
if (!empty($_COOKIE['u_id']) && !empty($_COOKIE['u_login']) && !empty($_COOKIE['u_password'])):

  $row      = $conn->prepare('SELECT * FROM clients WHERE client_id=:id');
  $row      ->execute(array('id'=>$_COOKIE['u_id'] ));
  $row      = $row->fetch(PDO::FETCH_ASSOC);
  if (!$row) {
    setcookie('u_id', '', time()-(60*60*24*7), '/', null, null, true );
    setcookie('u_password', '', time()-(60*60*24*7), '/', null, null, true );
    setcookie('u_login', '', time()-(60*60*24*7), '/', null, null, true );
  } else {
    $access   = json_decode($row['access'] ?? '[]', true);
    $access   = is_array($access) ? $access : [];
    $password = $row['password'] ?? null;

    if( @$_COOKIE['u_password'] == $password ):
      $_SESSION['neira_userlogin']      = 1;
      $_SESSION['neira_userid']         = $row['client_id'] ?? null;
      $_SESSION['neira_userpass']       = $row['password'] ?? null;
        if( ($access['admin_access'] ?? 0) ):
          $_SESSION['neira_adminlogin'] = 1;
        endif;
    else:
      unset($_SESSION['neira_userlogin']);
      unset($_SESSION['neira_userid']);
      unset($_SESSION['neira_userpass']);
      unset($_SESSION['neira_adminlogin']);
      unset($_SESSION);
      setcookie('u_id', $row['client_id'] ?? '', time()-(60*60*24*7), '/', null, null, true );
      setcookie('u_password', $row['password'] ?? '', time()-(60*60*24*7), '/', null, null, true );
      setcookie('u_login', 'ok', time()-(60*60*24*7), '/', null, null, true );
      session_destroy();
    endif;
  }

endif;

$isLocal = PHP_SAPI === 'cli' || ($_SERVER['SERVER_NAME'] ?? null) === 'localhost';
try {
    $settingsStmt = $conn->prepare('SELECT * FROM settings WHERE id=:id');
    $settingsStmt->execute(array('id' => 1));
    $settings = $settingsStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    echo $isLocal ? $e->getMessage() : 'Erro ao carregar configuracoes do banco de dados.';
    exit;
}
if (!$settings) {
    http_response_code(500);
    echo 'Configuracoes nao encontradas no banco de dados.';
    exit;
}




try {
    $decorationStmt = $conn->prepare('SELECT * FROM decoration WHERE id=:id');
    $decorationStmt->execute(array('id' => 1));
    $decoration = $decorationStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $decoration = null;
}


if(isset($_SESSION['theme'])):
   $settings['site_theme'] = $_SESSION['theme'];
endif;

define('THEME', $settings['site_theme']);

$loader   = new Twig_Loader_Filesystem('core/temp/client/'.THEME, dirname(__DIR__));
$twig     = new Twig_Environment($loader, ['autoescape' => false]);



$user = $conn->prepare('SELECT * FROM clients WHERE client_id=:id');
$user->execute(array('id'=>$_SESSION['neira_userid'] ?? null));
$user = $user->fetch(PDO::FETCH_ASSOC);
$user = $user ?: [];
$user['auth'] = (int) ($_SESSION['neira_userlogin'] ?? 0);
$user['access'] = json_decode($user['access'] ?? '[]', true);
$user['u_balance'] = $user['balance'] ?? null;
$user['balance'] = ($user['balance'] ?? '').'';


$currency = [];
    
    
   
    $define = $_SESSION['curid'] ?? null;

    
    if($define){
        $currency = $conn->prepare("SELECT * FROM currency WHERE id=:id");
    $currency->execute(array("id"=>$_SESSION["curid"]));
    $currency = $currency->fetch(PDO::FETCH_ASSOC);
  
    }else{
      $currency = $conn->prepare("SELECT * FROM currency WHERE id=:id");
    $currency->execute(array("id"=>$settings['site_currency']));
    $currency = $currency->fetch(PDO::FETCH_ASSOC);
     
    }
     
     
    
     
$currencies = $conn->prepare('SELECT * FROM currency WHERE status=:status ORDER BY CASE WHEN id="'.$settings['site_currency'].'" THEN 0 ELSE 1 END, name ASC');
$currencies->execute(array(
    'status' => 1
));
$currencies = $currencies->fetchAll(PDO::FETCH_ASSOC);

foreach ( glob(__DIR__.'/scriptFunc/*.php') as $helper ) {
  require $helper;
}

foreach ( glob(__DIR__.'/classes/*.php') as $class ) {
  require $class;
}

 
$timezones  = [
  ['label'=>'(UTC -12:00) Baker/Howland Island','timezone'=>'-54000'],
  ['label'=>'(UTC -11:00) Niue','timezone'=>'-50400'],
  ['label'=>'(UTC -10:00) Hawaii-Aleutian Standard Time, Cook Islands, Tahiti','timezone'=>'-46800'],
  ['label'=>'(UTC -9:30) Marquesas Islands','timezone'=>'-45000'],
  ['label'=>'(UTC -9:00) Alaska Standard Time, Gambier Islands','timezone'=>'-43200'],
  ['label'=>'(UTC -8:00) Pacific Standard Time, Clipperton Island','timezone'=>'-39600'],
  ['label'=>'(UTC -7:00) Mountain Standard Time','timezone'=>'-36000'],
  ['label'=>'(UTC -6:00) Central Standard Time','timezone'=>'-32400'],
  ['label'=>'(UTC -5:00) Eastern Standard Time, Western Caribbean Standard Time','timezone'=>'-28800'],
  ['label'=>'(UTC -4:30) Venezuelan Standard Time','timezone'=>'-27000'],
  ['label'=>'(UTC -4:00) Atlantic Standard Time, Eastern Caribbean Standard Time','timezone'=>'-25200'],
  ['label'=>'(UTC -3:30) Newfoundland Standard Time','timezone'=>'-23400'],
  ['label'=>'(UTC -3:00) Argentina, Brazil, French Guiana, Uruguay','timezone'=>'-21600'],
  ['label'=>'(UTC -2:00) South Georgia/South Sandwich Islands','timezone'=>'-18000'],
  ['label'=>'(UTC -1:00) Azores, Cape Verde Islands','timezone'=>'-14400'],
  ['label'=>'(UTC) Greenwich Mean Time, Western European Time','timezone'=>'-10800'],
  ['label'=>'(UTC +1:00) Central European Time, West Africa Time','timezone'=>'-7200'],
  ['label'=>'(UTC +2:00) Central Africa Time, Eastern European Time, Kaliningrad Time','timezone'=>'-3600'],
  ['label'=>'(UTC +3:00) Moscow Time, East Africa Time, Arabia Standard Time','timezone'=>'0'],
  ['label'=>'(UTC +3:30) Iran Standard Time','timezone'=>'1800'],
  ['label'=>'(UTC +4:00) Azerbaijan Standard Time, Samara Time','timezone'=>'3600'],
  ['label'=>'(UTC +4:30) Afghanistan','timezone'=>'5400'],
  ['label'=>'(UTC +5:00) Pakistan Standard Time, Yekaterinburg Time','timezone'=>'7200'],
  ['label'=>'(UTC +5:30) Indian Standard Time, Sri Lanka Time','timezone'=>'9000'],
  ['label'=>'(UTC +5:45) Nepal Time','timezone'=>'9900'],
  ['label'=>'(UTC +6:00) Bangladesh Standard Time, Bhutan Time, Omsk Time','timezone'=>'10800'],
  ['label'=>'(UTC +6:30) Cocos Islands, Myanmar','timezone'=>'12600'],
  ['label'=>'(UTC +7:00) Krasnoyarsk Time, Cambodia, Laos, Thailand, Vietnam','timezone'=>'14400'],
  ['label'=>'(UTC +8:00) Australian Western Standard Time, Beijing Time, Irkutsk Time','timezone'=>'18000'],
  ['label'=>'(UTC +8:45) Australian Central Western Standard Time','timezone'=>'20700'],
  ['label'=>'(UTC +9:00) Japan Standard Time, Korea Standard Time, Yakutsk Time','timezone'=>'21600'],
  ['label'=>'(UTC +9:30) Australian Central Standard Time','timezone'=>'23400'],
  ['label'=>'(UTC +10:00) Australian Eastern Standard Time, Vladivostok Time','timezone'=>'25200'],
  ['label'=>'(UTC +10:30) Lord Howe Island','timezone'=>'27000'],
  ['label'=>'(UTC +11:00) Srednekolymsk Time, Solomon Islands, Vanuatu','timezone'=>'28800'],
  ['label'=>'(UTC +11:30) Norfolk Island','timezone'=>'30600'],
  ['label'=>'(UTC +12:00) Fiji, Gilbert Islands, Kamchatka Time, New Zealand Standard Time','timezone'=>'32400'],
  ['label'=>'(UTC +12:45) Chatham Islands Standard Time','timezone'=>'35100'],
  ['label'=>'(UTC +13:00) Samoa Time Zone, Phoenix Islands Time, Tonga','timezone'=>'36000'],
  ['label'=>'(UTC +14:00) Line Islands','timezone'=>'39600']
];
