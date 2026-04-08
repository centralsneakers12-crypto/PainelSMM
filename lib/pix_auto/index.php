<?php

header('Content-Type: text/plain; charset=utf-8');

$raw = file_get_contents('php://input');
$json = json_decode($raw, true);
if (!is_array($json)) { $json = []; }

$debug = (isset($_REQUEST['debug']) && $_REQUEST['debug'] === '1') || (isset($json['debug']) && $json['debug'] === true);

$id = $_REQUEST['collection_id'] ?? $_REQUEST['id'] ?? $_REQUEST['data_id'] ?? null;
if (!$id && isset($json['data']['id'])) { $id = $json['data']['id']; }
if (!$id && isset($json['id'])) { $id = $json['id']; }

$method_id = $_REQUEST['method_id'] ?? null;
if (!$method_id && isset($json['method_id'])) { $method_id = $json['method_id']; }
if (!$method_id) { $method_id = 19; }
$method_id = (int)$method_id;

if (!$id) {
  http_response_code(400);
  echo "MISSING_ID";
  exit;
}

$config = require_once '../../int/config.php';
try {
  $conn = new PDO(
    "mysql:host=".$config["db"]["host"].";dbname=".$config["db"]["name"].";charset=".$config["db"]["charset"].";",
    $config["db"]["user"],
    $config["db"]["pass"]
  );
  $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
  http_response_code(500);
  echo "DB_CONNECT";
  exit;
}

$payment = null;
$ref = null;
$mp_payment_id = null;
$paymentByCode = $conn->prepare("SELECT * FROM payments WHERE payment_privatecode=:pcode ORDER BY payment_id DESC LIMIT 1");
$paymentByCode->execute(["pcode" => (string)$id]);
$payment = $paymentByCode->fetch(PDO::FETCH_ASSOC) ?: null;
if ($payment) {
  $ref = $payment['payment_extra'] ?? null;
  $mp_payment_id = $payment['payment_privatecode'] ?? null;
  if (!empty($payment['payment_method'])) {
    $method_id = (int)$payment['payment_method'];
  }
}

$paymentByPid = null;
if (!$payment && is_numeric($id)) {
  $paymentByPid = $conn->prepare("SELECT * FROM payments WHERE payment_id=:pid ORDER BY payment_id DESC LIMIT 1");
  $paymentByPid->execute(["pid" => (int)$id]);
  $payment = $paymentByPid->fetch(PDO::FETCH_ASSOC) ?: null;
  if ($payment) {
    $ref = $payment['payment_extra'] ?? null;
    $mp_payment_id = $payment['payment_privatecode'] ?? null;
    if (!empty($payment['payment_method'])) {
      $method_id = (int)$payment['payment_method'];
    }
  }
}

if (!$payment) {
  $paymentByRef = $conn->prepare("SELECT * FROM payments WHERE payment_extra=:extra ORDER BY payment_id DESC LIMIT 1");
  $paymentByRef->execute(["extra" => (string)$id]);
  $payment = $paymentByRef->fetch(PDO::FETCH_ASSOC) ?: null;
  if ($payment) {
    $ref = $payment['payment_extra'] ?? null;
    $mp_payment_id = $payment['payment_privatecode'] ?? null;
    if (!empty($payment['payment_method'])) {
      $method_id = (int)$payment['payment_method'];
    }
  }
}

$method = $conn->prepare("SELECT * FROM payment_methods WHERE id=:id");
$method->execute(["id" => $method_id]);
$method = $method->fetch(PDO::FETCH_ASSOC);
if (!$method) {
  http_response_code(404);
  echo "NO_METHOD";
  exit;
}

$extra = json_decode($method["method_extras"] ?? "{}", true);
$access_token = trim((string)($extra['access_token'] ?? ''));
if ($access_token === '') {
  http_response_code(500);
  echo "NO_TOKEN";
  exit;
}

$search_external_reference = null;
if ($ref) {
  $search_external_reference = (string)$ref;
} elseif (preg_match('/^[a-f0-9]{32}$/i', (string)$id)) {
  $search_external_reference = (string)$id;
}

if (!$mp_payment_id && $search_external_reference) {
  $curl = curl_init();
  curl_setopt_array($curl, [
    CURLOPT_URL => 'https://api.mercadopago.com/v1/payments/search?sort=date_created&criteria=desc&external_reference='.urlencode($search_external_reference),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'GET',
    CURLOPT_HTTPHEADER => [
      'Authorization: Bearer '.$access_token
    ],
  ]);
  $sresp = curl_exec($curl);
  $shttp = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
  $scurlErr = curl_error($curl);
  curl_close($curl);

  if ($sresp === false) {
    error_log("[pix_auto] search curl error: ".$scurlErr);
  } else {
    $sinfo = json_decode($sresp, true);
    if (is_array($sinfo) && isset($sinfo['results'][0]['id'])) {
      $mp_payment_id = (string)$sinfo['results'][0]['id'];
    } elseif ($shttp >= 400) {
      $msg = is_array($sinfo) ? ($sinfo["message"] ?? ($sinfo["error"] ?? "http=".$shttp)) : ("http=".$shttp);
      error_log("[pix_auto] search mp error http=".$shttp." msg=".$msg);
    }
  }
}

$query_id = $mp_payment_id ? (string)$mp_payment_id : (string)$id;

$curl = curl_init();
curl_setopt_array($curl, [
  CURLOPT_URL => 'https://api.mercadopago.com/v1/payments/'.urlencode($query_id),
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
  CURLOPT_CUSTOMREQUEST => 'GET',
  CURLOPT_HTTPHEADER => [
    'Authorization: Bearer '.$access_token
  ],
]);
$resp = curl_exec($curl);
$http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
$curlErr = curl_error($curl);
curl_close($curl);

if ($resp === false) {
  error_log("[pix_auto] curl error: ".$curlErr);
  http_response_code(502);
  echo "CURL";
  exit;
}

$payments_info = json_decode($resp, true);
if (!is_array($payments_info)) {
  http_response_code(502);
  echo "BADJSON";
  exit;
}

$mp_status = $payments_info["status"] ?? null;
$mp_ref = $payments_info["external_reference"] ?? null;
if ($http >= 400) {
  $msg = $payments_info["message"] ?? ($payments_info["error"] ?? "http=".$http);
  error_log("[pix_auto] mp error http=".$http." msg=".$msg);
  http_response_code(502);
  if ($debug) {
    echo "MPERR http=".$http." msg=".$msg;
  } else {
    echo "MPERR";
  }
  exit;
}
if (!$mp_status) {
  http_response_code(502);
  echo "MISSING_FIELDS";
  exit;
}
if (!$ref && $mp_ref) { $ref = $mp_ref; }

if ($payment && !$payment['payment_privatecode'] && $query_id) {
  try {
    $upd = $conn->prepare("UPDATE payments SET payment_privatecode=:pcode WHERE payment_id=:pid");
    $upd->execute(["pcode" => (string)$query_id, "pid" => (int)$payment['payment_id']]);
  } catch (Throwable $e) {
    error_log("[pix_auto] update pcode error: ".$e->getMessage());
  }
}

if (!$payment && $ref) {
  $payments = $conn->prepare("SELECT * FROM payments WHERE payment_extra=:extra ORDER BY payment_id DESC LIMIT 1");
  $payments->execute(["extra" => $ref]);
  $payment = $payments->fetch(PDO::FETCH_ASSOC) ?: null;
}

if (!$payment) {
  http_response_code(404);
  echo "NOTFOUND";
  exit;
}


if ((int)($payment['payment_status'] ?? 0) === 3 && (int)($payment['payment_delivery'] ?? 0) === 2) {
  echo "ALREADY";
  exit;
}

if ($mp_status !== 'approved') {
  echo "PENDING";
  exit;
}

try {
  $conn->beginTransaction();

  $userStmt = $conn->prepare("SELECT balance FROM clients WHERE client_id=:id FOR UPDATE");
  $userStmt->execute(["id" => $payment['client_id']]);
  $user = $userStmt->fetch(PDO::FETCH_ASSOC);
  
  if (!$user) {
    $conn->rollBack();
    http_response_code(404);
    echo "NO_USER";
    exit;
  }

  // Verifica novamente o status do pagamento DENTRO da transação com trava
  $checkPay = $conn->prepare("SELECT payment_status, payment_delivery FROM payments WHERE payment_id=:pid FOR UPDATE");
  $checkPay->execute(["pid" => $payment['payment_id']]);
  $pStatus = $checkPay->fetch(PDO::FETCH_ASSOC);
  
  if ((int)($pStatus['payment_status'] ?? 0) === 3 && (int)($pStatus['payment_delivery'] ?? 0) === 2) {
    $conn->rollBack();
    echo "ALREADY";
    exit;
  }

  $amount = (float)($payment['payment_amount'] ?? 0);
  if ($amount <= 0) {
    $conn->rollBack();
    http_response_code(422);
    echo "BADAMOUNT";
    exit;
  }

  $newBalance = (float)($user['balance'] ?? 0) + $amount;

  // Atualiza o pagamento primeiro
  $updatePay = $conn->prepare("UPDATE payments SET client_balance=:cb, payment_status=:st, payment_delivery=:dlv, payment_update_date=:ud WHERE payment_id=:pid");
  $updatePay->execute([
    "cb" => $newBalance,
    "st" => 3,
    "dlv" => 2,
    "ud" => date("Y.m.d H:i:s"),
    "pid" => $payment['payment_id'],
  ]);

  // Atualiza o saldo do cliente
  $updateUser = $conn->prepare("UPDATE clients SET balance=:b WHERE client_id=:cid");
  $updateUser->execute([
    "b" => $newBalance,
    "cid" => $payment['client_id'],
  ]);

  $conn->commit();
  echo "PAID";

} catch (Throwable $e) {
  if ($conn->inTransaction()) { $conn->rollBack(); }
  error_log("[pix_auto] db error: ".$e->getMessage());
  http_response_code(500);
  echo "DBERR";
  exit;
}
exit;
