<?php
/**
 * Helper & Endpoint: PayPal REST API v2 (USD)
 * Mode sandbox : https://api-m.sandbox.paypal.com
 * Mode live    : https://api-m.paypal.com
 */

if (!function_exists('paypal_get_config')) {
    function paypal_get_config(array $settings = []): array {
        $mode = strtolower(trim($settings['paypal_mode'] ?? (defined('PAYPAL_MODE') ? PAYPAL_MODE : 'sandbox')));
        $clientId = trim($settings['paypal_client_id'] ?? (defined('PAYPAL_CLIENT_ID') ? PAYPAL_CLIENT_ID : ''));
        $secret = trim($settings['paypal_secret'] ?? (defined('PAYPAL_SECRET') ? PAYPAL_SECRET : ''));
        if (strpos($clientId, 'ISI_') === 0) $clientId = '';
        if (strpos($secret, 'ISI_') === 0) $secret = '';
        $baseUrl = ($mode === 'live') ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
        return [
            'mode' => $mode,
            'client_id' => $clientId,
            'secret' => $secret,
            'email' => trim($settings['paypal_email'] ?? ''),
            'base_url' => $baseUrl,
        ];
    }
}

if (!function_exists('paypal_create_order')) {
    function paypal_create_order(array $settings, array $order): array {
        $cfg = paypal_get_config($settings);
        $refId = $order['ref_id'];
        $amountUsd = number_format((float)$order['amount_usd'], 2, '.', '');
        $returnUrl = $order['return_url'] ?? '';
        $cancelUrl = $order['cancel_url'] ?? '';
        $notifyUrl = $order['notify_url'] ?? '';

        if ($cfg['client_id'] !== '' && $cfg['secret'] !== '') {
            if (!function_exists('curl_init')) {
                return ['ok' => false, 'info' => 'Ekstensi PHP cURL belum aktif'];
            }
            // Step 1: OAuth2 access token
            $ch = curl_init($cfg['base_url'] . '/v1/oauth2/token');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Basic ' . base64_encode($cfg['client_id'] . ':' . $cfg['secret']),
                    'Content-Type: application/x-www-form-urlencoded',
                ],
                CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
                CURLOPT_TIMEOUT => 20,
            ]);
            $tokResp = curl_exec($ch);
            $tokHttp = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $tokJson = json_decode($tokResp ?: '', true);
            if ($tokHttp < 200 || $tokHttp >= 300 || empty($tokJson['access_token'])) {
                return ['ok' => false, 'info' => 'PayPal OAuth2 gagal (HTTP ' . $tokHttp . ')'];
            }

            // Step 2: Create Order
            $payload = json_encode([
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $refId,
                    'description' => $order['product_name'] ?? 'Produk',
                    'amount' => [
                        'currency_code' => 'USD',
                        'value' => $amountUsd,
                    ],
                ]],
                'application_context' => [
                    'return_url' => $returnUrl,
                    'cancel_url' => $cancelUrl,
                ],
            ]);
            $ch = curl_init($cfg['base_url'] . '/v2/checkout/orders');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $tokJson['access_token'],
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_TIMEOUT => 20,
            ]);
            $ordResp = curl_exec($ch);
            $ordHttp = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $ordJson = json_decode($ordResp ?: '', true);
            if ($ordHttp >= 200 && $ordHttp < 300 && !empty($ordJson['links'])) {
                foreach ($ordJson['links'] as $lnk) {
                    if (($lnk['rel'] ?? '') === 'approve' && !empty($lnk['href'])) {
                        return [
                            'ok' => true,
                            'checkout_url' => $lnk['href'],
                            'info' => 'PayPal REST (' . $cfg['mode'] . ')',
                        ];
                    }
                }
            }
            return ['ok' => false, 'info' => 'PayPal REST gagal membuat order (HTTP ' . $ordHttp . ')'];
        }

        // Fallback: _xclick jika email PayPal diisi
        if ($cfg['email'] !== '') {
            $base = ($cfg['mode'] === 'live')
                ? 'https://www.paypal.com/cgi-bin/webscr'
                : 'https://www.sandbox.paypal.com/cgi-bin/webscr';
            $params = [
                'cmd' => '_xclick',
                'business' => $cfg['email'],
                'item_name' => ($order['product_name'] ?? 'Produk') . ' (' . $refId . ')',
                'invoice' => $refId,
                'amount' => $amountUsd,
                'currency_code' => 'USD',
                'return' => $returnUrl,
                'cancel_return' => $cancelUrl,
            ];
            if ($notifyUrl !== '') $params['notify_url'] = $notifyUrl;
            return [
                'ok' => true,
                'checkout_url' => $base . '?' . http_build_query($params),
                'info' => 'PayPal _xclick (' . $cfg['mode'] . ')',
            ];
        }

        return ['ok' => false, 'info' => 'Kredensial PayPal belum diisi (config.php / Admin > Pengaturan)'];
    }
}

// Direct endpoint check
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    header('Content-Type: application/json; charset=utf-8');
    $cfgPath = __DIR__ . '/../config.php';
    if (file_exists($cfgPath)) require_once $cfgPath;
    $cfg = paypal_get_config();
    echo json_encode([
        'ok' => true,
        'service' => 'PayPal REST API (USD)',
        'mode' => $cfg['mode'],
        'base_url' => $cfg['base_url'],
        'configured' => ($cfg['client_id'] !== '' && $cfg['secret'] !== ''),
    ]);
}
