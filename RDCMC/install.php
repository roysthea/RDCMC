<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$reqScheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) ? 'https' : 'http';
$reqHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$detectedSiteUrl = $reqScheme . '://' . $reqHost . ($scriptDir !== '' ? $scriptDir : '') . '/';
$detectedSiteTitle = ucfirst(preg_replace('/\..*$/', '', preg_replace('/^www\./i', '', $reqHost))) ?: 'MyStore';
$configFile = __DIR__ . '/config.php';
$error = '';
$success = '';
if (file_exists($configFile) && !isset($_GET['reinstall'])) {
header('Location: index.php?page=home');
exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$db_host = trim($_POST['db_host'] ?? '');
$db_name = trim($_POST['db_name'] ?? '');
$db_user = trim($_POST['db_user'] ?? '');
$db_pass = $_POST['db_pass'] ?? '';
$site_title = trim($_POST['site_title'] ?? 'ROYSTHEA77');
$site_tagline = trim($_POST['site_tagline'] ?? 'Menembus Malam, Menjemput Siang');
$site_url = rtrim(trim($_POST['site_url'] ?? $detectedSiteUrl), '/') . '/';
$admin_name = trim($_POST['admin_name'] ?? 'Admin');
$admin_email = trim($_POST['admin_email'] ?? '');
$admin_pass = $_POST['admin_pass'] ?? '';
if (!$db_host || !$db_name || !$db_user || !$admin_email || !$admin_pass) {
$error = 'Host, Nama DB, User DB, Email Admin, dan Password Admin wajib diisi.';
} else {
try {
$pdo = new PDO(
"mysql:host={$db_host};dbname={$db_name};charset=utf8mb4",
$db_user,
$db_pass,
[
PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]
);
$pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
skey VARCHAR(64) PRIMARY KEY,
svalue TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS categories (
id INT AUTO_INCREMENT PRIMARY KEY,
slug VARCHAR(64) NOT NULL UNIQUE,
name VARCHAR(100) NOT NULL,
is_physical TINYINT(1) DEFAULT 0,
status TINYINT(1) DEFAULT 1,
sort_order INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS products (
id INT AUTO_INCREMENT PRIMARY KEY,
code VARCHAR(50) NOT NULL UNIQUE,
category VARCHAR(64) NOT NULL,
name VARCHAR(150) NOT NULL,
is_physical TINYINT(1) DEFAULT 0,
weight_gram INT DEFAULT 0,
stock INT DEFAULT 99,
price_idr INT DEFAULT 0,
price_usd DECIMAL(10,2) DEFAULT 0.00,
status TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
id INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(100) NOT NULL,
email VARCHAR(150) NOT NULL UNIQUE,
password VARCHAR(255) NOT NULL,
role VARCHAR(20) DEFAULT 'member',
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
id INT AUTO_INCREMENT PRIMARY KEY,
user_id INT NULL,
ref_id VARCHAR(80) NOT NULL,
product_name VARCHAR(150) NOT NULL,
target_number VARCHAR(150) NOT NULL,
shipping_address TEXT NULL,
is_physical TINYINT(1) DEFAULT 0,
shipping_fee_idr INT DEFAULT 0,
shipping_fee_usd DECIMAL(10,2) DEFAULT 0.00,
payment_method VARCHAR(50) DEFAULT 'QRIS',
amount_idr INT DEFAULT 0,
amount_usd DECIMAL(10,2) DEFAULT 0.00,
payment_status VARCHAR(30) DEFAULT 'UNPAID',
topup_status VARCHAR(30) DEFAULT 'PENDING',
sn_token VARCHAR(255) NULL,
checkout_url TEXT NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS posts (
id INT AUTO_INCREMENT PRIMARY KEY,
title VARCHAR(200) NOT NULL,
slug VARCHAR(200) NOT NULL UNIQUE,
content TEXT NOT NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$stmtSet = $pdo->prepare("INSERT IGNORE INTO site_settings (skey, svalue) VALUES (?, ?)");
foreach ([
['site_title', $site_title],
['site_tagline', $site_tagline],
['site_desc', 'TokoPulsa77 - Top-up Pulsa, Data, Game, Token PLN, E-Wallet & Produk Fisik via QRIS, DANA, OVO, GoPay, ShopeePay, LinkAja, PayPal & COD.'],
['site_url', $site_url],
['theme_color', '#f67938'],
['ticker_text', '24 Jam • Promo Pulsa & Game • QRIS Barcode • DANA, OVO, GoPay, ShopeePay, LinkAja • COD & PayPal • ROYSTHEA77'],
['css_url', 'https://cdn.jsdelivr.net/gh/roysthea/MobilePulsa@main/roysthea-skin.css?v=20261220-cms'],
['shipping_rate_idr', '15000'],
['shipping_rate_usd', '1.00'],
['cod_enabled', '1'],
['qris_enabled', '1'],
['qris_image_url', ''],
['ewallet_dana', ''],
['ewallet_ovo', ''],
['ewallet_gopay', ''],
['ewallet_shopeepay', ''],
['ewallet_linkaja', ''],
['paypal_email', ''],
['paypal_mode', 'sandbox'],
] as $kv) { $stmtSet->execute($kv); }
if ((int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn() === 0) {
$stmt = $pdo->prepare("INSERT INTO categories (slug, name, is_physical, sort_order) VALUES (?, ?, ?, ?)");
foreach ([
['pulsa', 'Pulsa', 0, 1],
['data', 'Paket Data', 0, 2],
['ewallet', 'E-Wallet', 0, 3],
['pln', 'Token PLN', 0, 4],
['game', 'Game', 0, 5],
['aksesoris', 'Aksesoris', 1, 6],
['merchandise', 'Merchandise', 1, 7],
] as $c) { $stmt->execute($c); }
}
if ((int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn() === 0) {
$stmt = $pdo->prepare("INSERT INTO products (code, category, name, is_physical, weight_gram, stock, price_idr, price_usd) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
foreach ([
['PLS10', 'pulsa', 'Pulsa 10.000', 0, 0, 999, 11500, 0.75],
['PLS25', 'pulsa', 'Pulsa 25.000', 0, 0, 999, 26500, 1.75],
['DATA5', 'data', 'Kuota 5 GB / 30 Hari', 0, 0, 999, 30000, 1.95],
['EWL20', 'ewallet', 'Saldo E-Wallet 20.000', 0, 0, 999, 22000, 1.45],
['PLN20', 'pln', 'Token PLN 20.000', 0, 0, 999, 22500, 1.50],
['DM100', 'game', 'Game Top-Up 100 Diamonds', 0, 0, 999, 25000, 1.65],
['AKS01', 'aksesoris', 'Kabel Data Fast Charging', 1, 100, 50, 35000, 2.30],
['MRC01', 'merchandise', 'Kaos ROYSTHEA77', 1, 250, 30, 85000, 5.50],
] as $p) { $stmt->execute($p); }
}
if ((int)$pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn() === 0) {
$pdo->prepare("INSERT INTO posts (title, slug, content) VALUES (?, ?, ?)")->execute([
'Selamat Datang di ROYSTHEA77',
'selamat-datang-di-roysthea77',
'TokoPulsa77 (ROYSTHEA77) melayani top-up digital & produk fisik dengan QRIS Barcode, DANA, OVO, GoPay, ShopeePay, LinkAja, PayPal (USD), dan COD.'
]);
}
$hash = password_hash($admin_pass, PASSWORD_DEFAULT);
$stmtUser = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmtUser->execute([$admin_email]);
if ($stmtUser->fetch()) {
$pdo->prepare("UPDATE users SET name = ?, password = ?, role = 'admin' WHERE email = ?")
->execute([$admin_name, $hash, $admin_email]);
} else {
$pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')")
->execute([$admin_name, $admin_email, $hash]);
}
$cfg = "<?php
"
. "if (session_status() === PHP_SESSION_NONE) { session_start(); }\n"
. "\$siteTitle = " . var_export($site_title, true) . ";
"
. "\$siteTagline = " . var_export($site_tagline, true) . ";
"
. "\$siteDesc = 'TokoPulsa77 - Top-up Pulsa, Data, Game, Token PLN, E-Wallet & Produk Fisik via QRIS, Dompet Digital, PayPal & COD.';
"
. "\$canonicalUrl = " . var_export($site_url, true) . ";
"
. "\$themeColor = '#f67938';
"
. "function page_url(\$page) { return 'index.php?page=' . urlencode(\$page); }\nif (!function_exists('toko_url')) { function toko_url(\$cat = 'all') { return 'index.php?toko=' . urlencode((string)\$cat); } }
"
. "\$pdo = new PDO('mysql:host=' . " . var_export($db_host, true) . " . ';dbname=' . " . var_export($db_name, true) . " . ';charset=utf8mb4', " . var_export($db_user, true) . ", " . var_export($db_pass, true) . ", [
"
. "  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
"
. "  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
"
. "]);
";
if (file_put_contents($configFile, $cfg) === false) {
$error = 'Gagal menulis config.php. Cek izin folder htdocs.';
} else {
$success = 'Instalasi berhasil! Hapus install.php setelah selesai.';
}
} catch (Throwable $e) {
$error = 'Error: ' . $e->getMessage();
}
}
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Install ROYSTHEA77</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/roysthea/MobilePulsa@main/roysthea-skin.css?v=20261220-cms"/>
<style>
body{font-family:system-ui,sans-serif;background:#ededed;color:#1f2937;margin:0;padding:16px}
.box{max-width:440px;margin:16px auto;background:#fff;border-radius:16px;padding:18px;box-shadow:0 2px 10px rgba(0,0,0,.08)}
h1{margin:0 0 4px;font-size:20px}
label{display:block;font-size:12px;font-weight:700;margin-top:10px}
input{width:100%;box-sizing:border-box;padding:9px 11px;margin-top:4px;border:1px solid #cbd5e1;border-radius:8px}
button,.btn{display:block;width:100%;box-sizing:border-box;text-align:center;text-decoration:none;margin-top:14px;padding:11px;border:0;border-radius:999px;background:#f67938;color:#fff;font-weight:800;cursor:pointer}
.err{background:#fee2e2;color:#991b1b;padding:10px;border-radius:8px;font-size:13px;margin-bottom:10px}
.ok{background:#dcfce7;color:#166534;padding:10px;border-radius:8px;font-size:13px;margin-bottom:10px}
</style>
</head>
<body>
<div class="box">
<h1>ROYSTHEA77 Installer</h1>
<div style="font-size:12px;color:#64748b;margin-bottom:10px">Setup MySQL &amp; akun Admin (v5 Dompet Digital &amp; QRIS)</div>
<?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?>
<div class="ok"><?= htmlspecialchars($success) ?></div>
<a class="btn" href="index.php?page=home">Buka Website</a>
<?php else: ?>
<form method="post">
<label>MySQL Host</label><input name="db_host" required placeholder="sql123.byethost4.com" value="<?= htmlspecialchars($_POST['db_host'] ?? '') ?>"/>
<label>Nama Database</label><input name="db_name" required placeholder="b4_xxxx_tp77" value="<?= htmlspecialchars($_POST['db_name'] ?? '') ?>"/>
<label>Username MySQL</label><input name="db_user" required placeholder="b4_xxxx" value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>"/>
<label>Password MySQL</label><input type="password" name="db_pass"/>
<label>Judul Situs</label><input name="site_title" value="<?= htmlspecialchars($_POST['site_title'] ?? $detectedSiteTitle) ?>"/>
<label>Tagline</label><input name="site_tagline" value="<?= htmlspecialchars($_POST['site_tagline'] ?? 'Menembus Malam, Menjemput Siang') ?>"/>
<label>URL Situs</label><input name="site_url" value="<?= htmlspecialchars($_POST['site_url'] ?? $detectedSiteUrl) ?>"/>
<label>Nama Admin</label><input name="admin_name" value="<?= htmlspecialchars($_POST['admin_name'] ?? 'Admin') ?>"/>
<label>Email Admin</label><input type="email" name="admin_email" required value="<?= htmlspecialchars($_POST['admin_email'] ?? '') ?>"/>
<label>Password Admin</label><input type="password" name="admin_pass" required/>
<button type="submit">Instal Sekarang</button>
</form>
<?php endif; ?>
</div>
</body>
</html>
