<?php
if (!file_exists(__DIR__ . '/config.php')) {
header('Location: install.php');
exit;
}
require_once __DIR__ . '/config.php';
$settings = [];
try {
$pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
skey VARCHAR(64) PRIMARY KEY,
svalue TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
foreach ($pdo->query("SELECT skey, svalue FROM site_settings")->fetchAll() as $row) {
$settings[$row['skey']] = $row['svalue'];
}
} catch (Throwable $e) {}
if (!empty($settings['site_title'])) { $siteTitle = $settings['site_title']; }
if (!empty($settings['site_tagline'])) { $siteTagline = $settings['site_tagline']; }
if (!empty($settings['site_desc'])) { $siteDesc = $settings['site_desc']; }
$reqScheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) ? 'https' : 'http';
$reqHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$detectedSiteUrl = $reqScheme . '://' . $reqHost . ($scriptDir !== '' ? $scriptDir : '') . '/';
if (empty($canonicalUrl)) { $canonicalUrl = $detectedSiteUrl; }
if (!empty($settings['site_url'])) { $canonicalUrl = $settings['site_url']; }
if (!empty($settings['theme_color'])) { $themeColor = $settings['theme_color']; }
$tickerText = $settings['ticker_text'] ?? '24 Jam • Promo Pulsa & Game • COD & PayPal (USD) • ROYSTHEA77';
$cssUrl = $settings['css_url'] ?? 'https://cdn.jsdelivr.net/gh/roysthea/MobilePulsa@main/roysthea-skin.css?v=20261220-cms';
$apiBaseUrl = rtrim(trim($settings['api_base_url'] ?? ''), '/');
$shipRateIdr = (int)($settings['shipping_rate_idr'] ?? 15000);
$shipRateUsd = (float)($settings['shipping_rate_usd'] ?? 1.00);
$freeShipMinIdr = max(0, (int)($settings['free_shipping_min_idr'] ?? 0));
$shippingServices = json_decode($settings['shipping_services'] ?? '', true);
if (!is_array($shippingServices) || count($shippingServices) === 0) {
$shippingServices = [
['code' => 'REG', 'name' => 'Reguler (JNE/J&T)', 'rate_idr' => $shipRateIdr, 'rate_usd' => $shipRateUsd, 'etd' => '2-4 hari'],
['code' => 'EXP', 'name' => 'Express / Kilat', 'rate_idr' => $shipRateIdr + 10000, 'rate_usd' => round($shipRateUsd + 0.65, 2), 'etd' => '1-2 hari'],
['code' => 'LOKAL', 'name' => 'Kurir Lokal', 'rate_idr' => 10000, 'rate_usd' => 0.65, 'etd' => 'Hari yang sama'],
];
}
$tripayEnabled = ($settings['tripay_enabled'] ?? '1') === '1';
$codEnabled = ($settings['cod_enabled'] ?? '1') === '1';
$codFeeIdr = max(0, (int)($settings['cod_fee_idr'] ?? 0));
$codFeeUsd = max(0.0, (float)($settings['cod_fee_usd'] ?? 0.00));
$codNote = trim($settings['cod_note'] ?? '');
if (!function_exists('toko_url')) {
    function toko_url($cat = 'all') { return 'index.php?toko=' . urlencode((string)$cat); }
}
$toko = isset($_GET['toko']) ? strtolower(trim($_GET['toko'])) : '';
$page = isset($_GET['page']) ? strtolower(trim($_GET['page'])) : 'home';
if ($page === 'logout') {
session_destroy();
header('Location: index.php?page=home');
exit;
}
$stmtCat = $pdo->query("SELECT id, slug, name, is_physical, status, sort_order FROM categories WHERE status = 1 ORDER BY sort_order ASC, id ASC");
$categories = $stmtCat->fetchAll();
$stmt = $pdo->query("SELECT id, code, category, name, is_physical, weight_gram, stock, price_idr, price_usd, status FROM products WHERE status = 1 ORDER BY price_idr ASC");
$products = $stmt->fetchAll();
$recent_orders = [];
$user_paid_count = 0;
if (isset($_SESSION['user_id'])) {
$stmtTrx = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 5");
$stmtTrx->execute([$_SESSION['user_id']]);
$recent_orders = $stmtTrx->fetchAll();
$stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE user_id = ? AND payment_status IN ('PAID','COD_PENDING')");
$stmtCnt->execute([$_SESSION['user_id']]);
$user_paid_count = (int)$stmtCnt->fetchColumn();
}
$catIcons = [
'all' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M4 8h4V4H4v4zm6 12h4v-4h-4v4zm-6 0h4v-4H4v4zm0-6h4v-4H4v4zm6 0h4v-4h-4v4zm6-10v4h4V4h-4zm-6 4h4V4h-4v4zm6 6h4v-4h-4v4zm0 6h4v-4h-4v4z"/></svg>',
'pulsa' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14zm-4.2-5.78v1.75l3.2-2.99L12.8 9v1.7c-3.11.43-4.35 2.56-4.8 4.7 1.11-1.5 2.58-2.18 4.8-2.18z"/></svg>',
'data' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M1 9l2 2c4.97-4.97 13.03-4.97 18 0l2-2C16.93 2.93 7.08 2.93 1 9zm8 8l3 3 3-3c-1.65-1.66-4.34-1.66-6 0zm-4-4l2 2c2.76-2.76 7.24-2.76 10 0l2-2C15.14 9.14 8.87 9.14 5 13z"/></svg>',
'ewallet' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8zm4-2.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>',
'pln' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M11 21h-1l1-7H7.5c-.58 0-.57-.32-.38-.66.19-.34.05-.08.07-.12C8.48 10.94 10.42 7.54 13 3h1l-1 7h3.5c.49 0 .56.33.47.51l-.07.15C12.96 17.55 11 21 11 21z"/></svg>',
'game' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M21 6H3c-1.1 0-2 .9-2 2v8c0 1.1.9 2 2 2h18c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-10 7H8v3H6v-3H3v-2h3V8h2v3h3v2zm4.5 2c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm4-3c-.83 0-1.5-.67-1.5-1.5S18.67 9 19.5 9s1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>',
'aksesoris' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1c-4.97 0-9 4.03-9 9v7c0 1.66 1.34 3 3 3h3v-8H5v-2c0-3.87 3.13-7 7-7s7 3.13 7 7v2h-4v8h3c1.66 0 3-1.34 3-3v-7c0-4.97-4.03-9-9-9z"/></svg>',
'merchandise' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M18 6h-2c0-2.21-1.79-4-4-4S8 3.79 8 6H6c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-6-2c1.1 0 2 .9 2 2h-4c0-1.1.9-2 2-2zm6 16H6V8h2v2c0 .55.45 1 1 1s1-.45 1-1V8h4v2c0 .55.45 1 1 1s1-.45 1-1V8h2v12z"/></svg>'
];
include __DIR__ . '/inc/header.php';
include __DIR__ . '/inc/topbar.php';
include __DIR__ . '/inc/main.php';
include __DIR__ . '/inc/footer.php';
