<?php
if (isset($_GET['toko']) && strtolower(trim($_GET['toko'])) === 'pln') {
header('Location: https://rdcmc.my.id/toko/digital/pln.php', true, 302);
exit;
}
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
$reqHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
|| (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
|| (strpos((string)($_SERVER['HTTP_CF_VISITOR'] ?? ''), '"scheme":"https"') !== false)
|| (stripos($reqHost, 'rdcmc.my.id') !== false);
$reqScheme = $isHttps ? 'https' : 'http';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$detectedSiteUrl = $reqScheme . '://' . $reqHost . ($scriptDir !== '' ? $scriptDir : '') . '/';
if (empty($canonicalUrl)) { $canonicalUrl = $detectedSiteUrl; }
if (!empty($settings['site_url'])) { $canonicalUrl = $settings['site_url']; }
if (!empty($settings['theme_color'])) { $themeColor = $settings['theme_color']; }
$tickerText = $settings['ticker_text'] ?? '24 Jam • Promo Pulsa & Game • COD & PayPal (USD) • RDCMC';
$cssUrl = $settings['css_url'] ?? 'https://cdn.jsdelivr.net/gh/roysthea/RDCMC@main/assets/css/roysthea-skin.css?v=20261227-cms';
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
// Muat ikon kategori monokrom dari assets/iconsvg/*.svg
$catIcons = [];
foreach (glob(__DIR__ . '/assets/iconsvg/*.svg') ?: [] as $svgFile) {
    $slug = pathinfo($svgFile, PATHINFO_FILENAME);
    $catIcons[$slug] = trim((string)file_get_contents($svgFile));
}
include __DIR__ . '/inc/header.php';
include __DIR__ . '/inc/topbar.php';
include __DIR__ . '/inc/main.php';
include __DIR__ . '/inc/footer.php';
