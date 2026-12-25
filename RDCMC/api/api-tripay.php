<?php
/**
 * Helper & Endpoint: Tripay Payment Gateway (IDR)
 * Mode sandbox    : https://tripay.co.id/api-sandbox
 * Mode production : https://tripay.co.id/api
 */

if (!function_exists('tripay_get_config')) {
    function tripay_get_config(array $settings = []): array {
        $mode = strtolower(trim($settings['tripay_mode'] ?? (defined('TRIPAY_MODE') ? TRIPAY_MODE : 'sandbox')));
        $apiKey = trim($settings['tripay_api_key'] ?? (defined('TRIPAY_API_KEY') ? TRIPAY_API_KEY : ''));
        $privateKey = trim($settings['tripay_private_key'] ?? (defined('TRIPAY_PRIVATE_KEY') ? TRIPAY_PRIVATE_KEY : ''));
        $merchant = trim($settings['tripay_merchant_code'] ?? (defined('TRIPAY_MERCHANT_CODE') ? TRIPAY_MERCHANT_CODE : ''));
        if (strpos($apiKey, 'ISI_') === 0) $apiKey = '';
        if (strpos($privateKey, 'ISI_') === 0) $privateKey = '';
        if (strpos($merchant, 'ISI_') === 0) $merchant = '';
        $baseUrl = ($mode === 'production') ? 'https://tripay.co.id/api' : 'https://tripay.co.id/api-sandbox';
        return [
            'mode' => $mode,
            'api_key' => $apiKey,
            'private_key' => $privateKey,
            'merchant_code' => $merchant,
            'base_url' => $baseUrl,
        ];
    }
}

if (!function_exists('tripay_create_transaction')) {
    function tripay_create_transaction(array $settings, array $order): array {
        $cfg = tripay_get_config($settings);
        if ($cfg['api_key'] === '' || $cfg['private_key'] === '' || $cfg['merchant_code'] === '') {
            return ['ok' => false, 'info' => 'Tripay kredensial belum diisi (config.php / Admin > Pengaturan)'];
        }
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'info' => 'Ekstensi PHP cURL belum aktif'];
        }
        $refId = $order['ref_id'];
        $amount = (int)$order['amount_idr'];
        $signature = hash_hmac('sha256', $cfg['merchant_code'] . $refId . $amount, $cfg['private_key']);
        $payload = json_encode([
            'method' => $order['method'] ?? 'QRIS',
            'merchant_ref' => $refId,
            'amount' => $amount,
            'customer_name' => $order['customer_name'] ?? 'Customer',
            'customer_email' => $order['customer_email'] ?? 'guest@roysthea77.local',
            'customer_phone' => preg_replace('/[^0-9]/', '', $order['customer_phone'] ?? '') ?: '081200000000',
            'order_items' => [[
                'sku' => $order['sku'] ?? 'ITEM',
                'name' => $order['product_name'] ?? 'Produk',
                'price' => $amount,
                'quantity' => 1,
            ]],
            'callback_url' => $order['callback_url'] ?? '',
            'return_url' => $order['return_url'] ?? '',
            'expired_time' => time() + (24 * 3600),
            'signature' => $signature,
        ]);
        $ch = curl_init($cfg['base_url'] . '/transaction/create');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $cfg['api_key'],
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 20,
        ]);
        $resp = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false) {
            return ['ok' => false, 'info' => $err ?: 'Gagal terhubung ke Tripay'];
        }
        $json = json_decode($resp, true);
        if ($http >= 200 && $http < 300 && !empty($json['data']['checkout_url'])) {
            return [
                'ok' => true,
                'checkout_url' => $json['data']['checkout_url'],
                'info' => 'Tripay (' . $cfg['mode'] . ')',
                'data' => $json['data'],
            ];
        }
        return [
            'ok' => false,
            'info' => $json['message'] ?? ('Tripay HTTP ' . $http),
        ];
    }
}

// Direct endpoint check
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    header('Content-Type: application/json; charset=utf-8');
    $cfgPath = __DIR__ . '/../config.php';
    if (file_exists($cfgPath)) require_once $cfgPath;
    $cfg = tripay_get_config();
    echo json_encode([
        'ok' => true,
        'service' => 'Tripay Payment Gateway (IDR)',
        'mode' => $cfg['mode'],
        'base_url' => $cfg['base_url'],
        'configured' => ($cfg['api_key'] !== '' && $cfg['private_key'] !== '' && $cfg['merchant_code'] !== ''),
    ]);
}
