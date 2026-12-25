<?php
header('Content-Type: application/json; charset=utf-8');
if (!file_exists(__DIR__ . '/../config.php')) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'config.php belum ada']);
    exit;
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/api-iak.php';
require_once __DIR__ . '/api-tripay.php';
require_once __DIR__ . '/api-paypal.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'ok' => true,
        'endpoints' => [
            'order' => 'api/index.php (POST)',
            'iak' => 'api/api-iak.php',
            'tripay' => 'api/api-tripay.php',
            'paypal' => 'api/api-paypal.php',
        ],
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) $data = $_POST;

$code = trim($data['product_code'] ?? '');
$target = trim($data['target_number'] ?? '');
$address = trim($data['shipping_address'] ?? '');
$courierCode = strtoupper(trim($data['shipping_courier'] ?? 'REG'));
$payment = strtoupper(trim($data['payment_method'] ?? 'PAYPAL_USD'));

if (!$code || !$target) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Produk dan tujuan/penerima wajib diisi']);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE code = ? AND status = 1 LIMIT 1");
$stmt->execute([$code]);
$prod = $stmt->fetch();
if (!$prod) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Produk tidak ditemukan']);
    exit;
}

$isPhysical = (int)$prod['is_physical'] === 1;
if ($isPhysical && !$address) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Alamat pengiriman wajib diisi untuk produk fisik']);
    exit;
}

$settings = [];
try {
    foreach ($pdo->query("SELECT skey, svalue FROM site_settings")->fetchAll() as $r) {
        $settings[$r['skey']] = $r['svalue'];
    }
} catch (Throwable $e) {}

$defaultServices = [
    ['code' => 'REG', 'name' => 'Reguler (JNE/J&T)', 'rate_idr' => max(0, (int)($settings['shipping_rate_idr'] ?? 15000)), 'rate_usd' => max(0.0, (float)($settings['shipping_rate_usd'] ?? 1.00)), 'etd' => '2-4 hari'],
    ['code' => 'EXP', 'name' => 'Express / Kilat', 'rate_idr' => max(0, (int)($settings['shipping_rate_idr'] ?? 15000)) + 10000, 'rate_usd' => round(max(0.0, (float)($settings['shipping_rate_usd'] ?? 1.00)) + 0.65, 2), 'etd' => '1-2 hari'],
    ['code' => 'LOKAL', 'name' => 'Kurir Lokal', 'rate_idr' => 10000, 'rate_usd' => 0.65, 'etd' => 'Hari yang sama'],
];
$services = json_decode($settings['shipping_services'] ?? '', true);
if (!is_array($services) || count($services) === 0) $services = $defaultServices;

$selectedService = $services[0];
foreach ($services as $svc) {
    if (strtoupper(trim($svc['code'] ?? '')) === $courierCode) {
        $selectedService = $svc;
        break;
    }
}

$priceIdr = (int)$prod['price_idr'];
$priceUsd = (float)$prod['price_usd'];
$codEnabled = ($settings['cod_enabled'] ?? '1') === '1';
$codFeeIdr = max(0, (int)($settings['cod_fee_idr'] ?? 0));
$codFeeUsd = max(0.0, (float)($settings['cod_fee_usd'] ?? 0.00));
$codMinIdr = max(0, (int)($settings['cod_min_idr'] ?? 0));
$codMaxIdr = max(0, (int)($settings['cod_max_idr'] ?? 0));
$tripayEnabled = ($settings['tripay_enabled'] ?? '1') === '1';

$appliedCodFeeIdr = 0;
$appliedCodFeeUsd = 0.0;

if ($payment === 'COD') {
    if (!$isPhysical) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'COD hanya tersedia untuk produk fisik']);
        exit;
    }
    if (!$codEnabled) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Metode COD sedang dinonaktifkan']);
        exit;
    }
    if ($codMinIdr > 0 && $priceIdr < $codMinIdr) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Minimal transaksi COD adalah Rp ' . number_format($codMinIdr, 0, ',', '.')]);
        exit;
    }
    if ($codMaxIdr > 0 && $priceIdr > $codMaxIdr) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Maksimal transaksi COD adalah Rp ' . number_format($codMaxIdr, 0, ',', '.')]);
        exit;
    }
    $appliedCodFeeIdr = $codFeeIdr;
    $appliedCodFeeUsd = $codFeeUsd;
} elseif ($payment === 'TRIPAY_IDR') {
    if (!$tripayEnabled) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Pembayaran Tripay sedang dinonaktifkan']);
        exit;
    }
} else {
    $payment = 'PAYPAL_USD';
}

$freeShipMinIdr = max(0, (int)($settings['free_shipping_min_idr'] ?? 0));
$isFreeShip = $isPhysical && $freeShipMinIdr > 0 && $priceIdr >= $freeShipMinIdr;
$rateIdr = max(0, (int)($selectedService['rate_idr'] ?? ($settings['shipping_rate_idr'] ?? 15000)));
$rateUsd = max(0.0, (float)($selectedService['rate_usd'] ?? ($settings['shipping_rate_usd'] ?? 1.00)));
$weightKg = $isPhysical ? max(1, (int)ceil(((int)($prod['weight_gram'] ?? 0)) / 1000)) : 0;

$shipIdr = $isFreeShip ? 0 : ($weightKg * $rateIdr);
$shipUsd = $isFreeShip ? 0.00 : round($weightKg * $rateUsd, 2);
$courierLabel = $isPhysical ? trim(($selectedService['name'] ?? $courierCode)) . ($isFreeShip ? ' (Gratis Ongkir)' : '') : null;

$amountIdr = $priceIdr + $shipIdr + $appliedCodFeeIdr;
$amountUsd = round($priceUsd + $shipUsd + $appliedCodFeeUsd, 2);

$userId = $_SESSION['user_id'] ?? null;
$refId = 'R77-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
$payStatus = ($payment === 'COD') ? 'COD_PENDING' : 'UNPAID';

foreach ([
    "ALTER TABLE transactions ADD COLUMN shipping_fee_idr INT DEFAULT 0",
    "ALTER TABLE transactions ADD COLUMN shipping_fee_usd DECIMAL(10,2) DEFAULT 0.00",
    "ALTER TABLE transactions ADD COLUMN shipping_courier VARCHAR(120) NULL",
    "ALTER TABLE transactions ADD COLUMN cod_fee_idr INT DEFAULT 0",
    "ALTER TABLE transactions ADD COLUMN cod_fee_usd DECIMAL(10,2) DEFAULT 0.00",
] as $alterSql) {
    try { $pdo->exec($alterSql); } catch (Throwable $e) {}
}

$pdo->prepare("INSERT INTO transactions
    (user_id, ref_id, product_name, target_number, shipping_address, is_physical, shipping_courier, shipping_fee_idr, shipping_fee_usd, cod_fee_idr, cod_fee_usd, payment_method, amount_idr, amount_usd, payment_status, topup_status)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'PENDING')")
    ->execute([
        $userId, $refId, $prod['name'], $target, $address ?: null,
        $isPhysical ? 1 : 0, $courierLabel, $shipIdr, $shipUsd,
        $appliedCodFeeIdr, $appliedCodFeeUsd, $payment,
        $amountIdr, $amountUsd, $payStatus
    ]);
$trxId = (int)$pdo->lastInsertId();

$baseUrl = rtrim(trim($settings['site_url'] ?? '') ?: ($canonicalUrl ?? 'http://localhost/'), '/') . '/';
$returnUrl = trim($settings['paypal_return_url'] ?? '') ?: ($baseUrl . 'index.php?page=dashboard&ref=' . urlencode($refId));
$cancelUrl = trim($settings['paypal_cancel_url'] ?? '') ?: ($baseUrl . 'index.php?page=home&cancel=1');
$notifyUrl = trim($settings['paypal_notify_url'] ?? '');

$checkoutUrl = '';
$gatewayInfo = '';

if ($payment === 'PAYPAL_USD') {
    $res = paypal_create_order($settings, [
        'ref_id' => $refId,
        'product_name' => $prod['name'],
        'amount_usd' => $amountUsd,
        'return_url' => $returnUrl,
        'cancel_url' => $cancelUrl,
        'notify_url' => $notifyUrl,
    ]);
    $checkoutUrl = $res['checkout_url'] ?? '';
    $gatewayInfo = $res['info'] ?? '';
} elseif ($payment === 'TRIPAY_IDR') {
    $res = tripay_create_transaction($settings, [
        'ref_id' => $refId,
        'sku' => $prod['code'],
        'product_name' => $prod['name'],
        'amount_idr' => $amountIdr,
        'customer_name' => $target,
        'customer_email' => $_SESSION['user_email'] ?? 'guest@roysthea77.local',
        'customer_phone' => $target,
        'callback_url' => $notifyUrl ?: ($baseUrl . 'api/api-tripay.php'),
        'return_url' => $returnUrl,
        'method' => trim($data['tripay_channel'] ?? 'QRIS'),
    ]);
    $checkoutUrl = $res['checkout_url'] ?? '';
    $gatewayInfo = $res['info'] ?? '';
}

if ($checkoutUrl !== '') {
    $pdo->prepare("UPDATE transactions SET checkout_url = ? WHERE id = ?")->execute([$checkoutUrl, $trxId]);
}

echo json_encode([
    'ok' => true,
    'trx_id' => $trxId,
    'ref_id' => $refId,
    'payment_method' => $payment,
    'gateway_info' => $gatewayInfo,
    'product_name' => $prod['name'],
    'shipping_courier' => $courierLabel,
    'shipping_fee_idr' => $shipIdr,
    'shipping_fee_usd' => number_format($shipUsd, 2, '.', ''),
    'free_shipping' => $isFreeShip,
    'cod_fee_idr' => $appliedCodFeeIdr,
    'cod_fee_usd' => number_format($appliedCodFeeUsd, 2, '.', ''),
    'amount_idr' => $amountIdr,
    'amount_usd' => number_format($amountUsd, 2, '.', ''),
    'checkout_url' => $checkoutUrl,
]);
