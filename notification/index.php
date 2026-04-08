<?php
include("../int/config.php");
$sql = "SELECT method_extras FROM payment_methods WHERE id = 52";
$stmt = mysqli_query($conn1, $sql);
$row = mysqli_fetch_assoc($stmt);
$methodExtrasJSON = $row['method_extras'];
$methodExtras = json_decode($methodExtrasJSON, true);
$merchantWebsite = $methodExtras['merchant_website'];
header('Content-Type: text/plain; charset=utf-8');

$raw = file_get_contents('php://input');
$json_convertido = json_decode($raw, true);
if (!is_array($json_convertido)) { $json_convertido = []; }

$token = $json_convertido['token'] ?? $_POST['token'] ?? $_GET['token'] ?? null;
$invoice_id = $json_convertido['invoice_id'] ?? $_POST['invoice_id'] ?? $_GET['invoice_id'] ?? null;

if (!$token || !$invoice_id) {
    http_response_code(400);
    echo "MISSING";
    exit;
}

$post = [
    'merchant_key' => $merchantWebsite,
    'token' => $token,
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://expaybrasil.com/en/request/status');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
$statusRespRaw = curl_exec($ch);
$curlErr = curl_error($ch);
curl_close($ch);

if ($statusRespRaw === false) {
    http_response_code(502);
    echo "CURL";
    exit;
}

$statusResp = json_decode($statusRespRaw, true);
if (!is_array($statusResp)) {
    http_response_code(502);
    echo "BADJSON";
    exit;
}

$items = $statusResp['transaction_request'] ?? null;
$status = is_array($items) ? ($items['status'] ?? null) : null;
$invoice_id_resp = is_array($items) ? ($items['invoice_id'] ?? null) : null;
if ($invoice_id_resp) { $invoice_id = $invoice_id_resp; }

if ($curlErr) {
    error_log("[notification][expay] curl error: ".$curlErr);
}

if (!$status) {
    http_response_code(502);
    echo "NOSTATUS";
    exit;
}

if (strtolower((string)$status) !== 'paid') {
    echo "PENDING";
    exit;
}

$stmt = $conn1->prepare("SELECT payment_id, client_id, payment_amount, payment_status, payment_delivery FROM payments WHERE payment_extra = ? ORDER BY payment_id DESC LIMIT 1");
$stmt->bind_param("s", $invoice_id);
$stmt->execute();
$res = $stmt->get_result();
$payment = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$payment) {
    http_response_code(404);
    echo "NOTFOUND";
    exit;
}

if ((int)$payment['payment_status'] === 3 && (int)$payment['payment_delivery'] === 2) {
    echo "ALREADY";
    exit;
}

$amount = (float)$payment['payment_amount'];
if ($amount <= 0) {
    http_response_code(422);
    echo "BADAMOUNT";
    exit;
}

$conn1->begin_transaction();
try {
    $upd = $conn1->prepare("UPDATE payments SET payment_status = 3, payment_delivery = 2 WHERE payment_id = ?");
    $pid = (int)$payment['payment_id'];
    $upd->bind_param("i", $pid);
    $upd->execute();
    $upd->close();

    $upd2 = $conn1->prepare("UPDATE clients SET balance = balance + ? WHERE client_id = ?");
    $cid = (int)$payment['client_id'];
    $upd2->bind_param("di", $amount, $cid);
    $upd2->execute();
    $upd2->close();

    $conn1->commit();
} catch (Throwable $e) {
    $conn1->rollback();
    error_log("[notification][expay] db error: ".$e->getMessage());
    http_response_code(500);
    echo "DBERR";
    exit;
}

echo "PAID";
