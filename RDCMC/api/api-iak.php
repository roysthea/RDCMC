<?php
/**
 * Helper & Endpoint: IAK Prepaid API
 * Mode sandbox    : https://prepaid.iak.dev
 * Mode production : https://prepaid.iak.id
 */

if (!function_exists('iak_get_config')) {
    function iak_get_config(array $settings = []): array {
        $mode = strtolower(trim($settings['iak_mode'] ?? (defined('IAK_MODE') ? IAK_MODE : 'sandbox')));
        $username = trim($settings['iak_username'] ?? (defined('IAK_USERNAME') ? IAK_USERNAME : ''));
        $apiKey = trim($settings['iak_api_key'] ?? (defined('IAK_API_KEY') ? IAK_API_KEY : ''));
        if (strpos($apiKey, 'ISI_') === 0) $apiKey = '';
        $baseUrl = ($mode === 'production') ? 'https://prepaid.iak.id' : 'https://prepaid.iak.dev';
        return [
            'mode' => $mode,
            'username' => $username,
            'api_key' => $apiKey,
            'base_url' => $baseUrl,
        ];
    }
}

if (!function_exists('iak_topup')) {
    function iak_topup(array $settings, string $refId, string $customerId, string $productCode): array {
        $cfg = iak_get_config($settings);
        if ($cfg['username'] === '' || $cfg['api_key'] === '') {
            return ['ok' => false, 'error' => 'Kredensial IAK belum diisi (config.php / Admin > Pengaturan)'];
        }
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'Ekstensi PHP cURL belum aktif'];
        }
        $sign = md5($cfg['username'] . $cfg['api_key'] . $refId);
        $payload = json_encode([
            'username' => $cfg['username'],
            'ref_id' => $refId,
            'customer_id' => $customerId,
            'product_code' => $productCode,
            'sign' => $sign,
        ]);
        $ch = curl_init($cfg['base_url'] . '/api/top-up');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 20,
        ]);
        $resp = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false) {
            return ['ok' => false, 'http' => $http, 'error' => $err ?: 'Gagal terhubung ke IAK'];
        }
        $json = json_decode($resp, true);
        return ['ok' => ($http >= 200 && $http < 300), 'http' => $http, 'data' => $json];
    }
}

// Direct endpoint check (status konfigurasi saja — aman tanpa membocorkan API key)
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    header('Content-Type: application/json; charset=utf-8');
    $cfgPath = __DIR__ . '/../config.php';
    if (file_exists($cfgPath)) require_once $cfgPath;
    $cfg = iak_get_config();
    echo json_encode([
        'ok' => true,
        'service' => 'IAK Prepaid API',
        'mode' => $cfg['mode'],
        'base_url' => $cfg['base_url'],
        'configured' => ($cfg['username'] !== '' && $cfg['api_key'] !== ''),
    ]);
}
