<?php

function admin_controller($controllerName){
  $controllerName = strtolower($controllerName);
  return PATH.'/core/module/admin/'.$controllerName.'.php';
}

function admin_view($viewName){
  $viewName = strtolower($viewName);
  return PATH.'/core/temp/admin/'.$viewName.'.php';
}
function controller($controllerName){
  $controllerName = strtolower($controllerName);
  return PATH.'/core/module/client/'.$controllerName.'.php';
}

function view($viewName){
  $viewName = strtolower($viewName);
  return PATH.'/core/temp/client/'.$viewName;
}

function route($index){
  global $route;
  if( isset($route[$index]) ){
    return $route[$index];
  }else{
    return false;
  }
}

function site_url($url = false) {
  $base = rtrim(URL, '/');

  if ($url === false || $url === null || $url === '') {
    return $base . '/';
  }

  $path = ltrim((string) $url, '/');

  if ($path === 'admin') {
    $path = ADMIN_URL;
  } elseif (strpos($path, 'admin/') === 0) {
    $path = ADMIN_URL . '/' . substr($path, 6);
  }

  return $base . '/' . $path;
}
function GetIP(){
  if (getenv("HTTP_CLIENT_IP") && strcasecmp(getenv("HTTP_CLIENT_IP"), "unknown"))
  $ip = getenv("HTTP_CLIENT_IP");
  else if (getenv("HTTP_X_FORWARDED_FOR") && strcasecmp(getenv("HTTP_X_FORWARDED_FOR"), "unknown"))
  $ip = getenv("HTTP_X_FORWARDED_FOR");
  else if (getenv("REMOTE_ADDR") && strcasecmp(getenv("REMOTE_ADDR"), "unknown"))
  $ip = getenv("REMOTE_ADDR");
  else if (isset($_SERVER['REMOTE_ADDR']) && $_SERVER['REMOTE_ADDR'] && strcasecmp($_SERVER['REMOTE_ADDR'], "unknown"))
  $ip = $_SERVER['REMOTE_ADDR'];
  else
  $ip = "unknown";
  return($ip);
}


function themeExtras($which){
  global $conn;
  $theme =  $conn->prepare("SELECT * FROM themes WHERE theme_dirname=:dir ");
  $theme-> execute(array('dir'=>THEME));
  $theme =  $theme->fetch(PDO::FETCH_ASSOC);

  return json_decode($theme["theme_extras"],true);

}

$stylesheet = themeExtras('stylesheets');

function servicePackageType($type){
  switch ($type) {
    case '1':
      return "Default";
      break;
    case '2':
      return "Package";
      break;
    case '3':
      return "Special comments";
      break;
    case '4':
      return "Package comments";
      break;
    default:
      return "Subscriptions";
      break;
  }
}
