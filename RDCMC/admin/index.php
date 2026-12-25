<?php
// Cegah error 500 jika diakses langsung via /admin/ atau /admin/index.php
if (!function_exists('page_url') || !isset($pdo)) {
header('Location: ../index.php?page=admin');
exit;
}
$verFile = dirname(__DIR__) . '/version.php';
if (file_exists($verFile)) { @include_once $verFile; }
$appVersion = defined('APP_VERSION') ? APP_VERSION : '1.0.0';
$tab = $_GET['tab'] ?? 'orders';
$msg = '';
$err = '';
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
echo '<section class="mp-app-card"><h2 style="margin:0 0 8px;">Admin Panel</h2><p style="font-size:13px;">Akses khusus Admin. Silakan <a href="' . page_url('login') . '">login dengan akun Admin</a>.</p></section>';
return;
}
if (!function_exists('make_slug')) {
function make_slug($str) {
$s = strtolower(trim((string)$str));
$s = preg_replace('/[^a-z0-9]+/', '-', $s);
return trim($s, '-') ?: 'item-' . time();
}
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$act = $_POST['act'] ?? '';
try {
if ($act === 'save_settings') {
$pairs = [
'site_title' => trim($_POST['site_title'] ?? 'ROYSTHEA77'),
'site_tagline' => trim($_POST['site_tagline'] ?? ''),
'site_desc' => trim($_POST['site_desc'] ?? ''),
'site_url' => rtrim(trim($_POST['site_url'] ?? ''), '/') . '/',
'theme_color' => trim($_POST['theme_color'] ?? '#f67938'),
'ticker_text' => trim($_POST['ticker_text'] ?? ''),
'css_url' => trim($_POST['css_url'] ?? ''),
'api_base_url' => rtrim(trim($_POST['api_base_url'] ?? ''), '/'),
'shipping_rate_idr' => (string)max(0, (int)($_POST['shipping_rate_idr'] ?? 15000)),
'shipping_rate_usd' => (string)max(0, (float)($_POST['shipping_rate_usd'] ?? 1.00)),
'free_shipping_min_idr' => (string)max(0, (int)($_POST['free_shipping_min_idr'] ?? 0)),
'shipping_services' => trim($_POST['shipping_services'] ?? ''),
'cod_enabled' => isset($_POST['cod_enabled']) ? '1' : '0',
'cod_fee_idr' => (string)max(0, (int)($_POST['cod_fee_idr'] ?? 0)),
'cod_fee_usd' => (string)max(0, (float)($_POST['cod_fee_usd'] ?? 0.00)),
'cod_min_idr' => (string)max(0, (int)($_POST['cod_min_idr'] ?? 0)),
'cod_max_idr' => (string)max(0, (int)($_POST['cod_max_idr'] ?? 0)),
'cod_note' => trim($_POST['cod_note'] ?? ''),
'iak_username' => trim($_POST['iak_username'] ?? ''),
'iak_api_key' => trim($_POST['iak_api_key'] ?? ''),
'iak_mode' => trim($_POST['iak_mode'] ?? 'sandbox'),
'tripay_enabled' => isset($_POST['tripay_enabled']) ? '1' : '0',
'tripay_api_key' => trim($_POST['tripay_api_key'] ?? ''),
'tripay_private_key' => trim($_POST['tripay_private_key'] ?? ''),
'tripay_merchant_code' => trim($_POST['tripay_merchant_code'] ?? ''),
'tripay_mode' => trim($_POST['tripay_mode'] ?? 'sandbox'),
'paypal_client_id' => trim($_POST['paypal_client_id'] ?? ''),
'paypal_secret' => trim($_POST['paypal_secret'] ?? ''),
'paypal_email' => trim($_POST['paypal_email'] ?? ''),
'paypal_mode' => trim($_POST['paypal_mode'] ?? 'sandbox'),
'paypal_return_url' => trim($_POST['paypal_return_url'] ?? ''),
'paypal_cancel_url' => trim($_POST['paypal_cancel_url'] ?? ''),
'paypal_notify_url' => trim($_POST['paypal_notify_url'] ?? ''),
];
$stmt = $pdo->prepare("REPLACE INTO site_settings (skey, svalue) VALUES (?, ?)");
foreach ($pairs as $k => $v) { $stmt->execute([$k, $v]); }
$msg = 'Pengaturan toko, ongkir, COD & PayPal berhasil disimpan.';
$tab = 'settings';
} elseif ($act === 'update_trx') {
$id = (int)($_POST['id'] ?? 0);
$pStatus = trim($_POST['payment_status'] ?? 'UNPAID');
$tStatus = trim($_POST['topup_status'] ?? 'PENDING');
$sn = trim($_POST['sn_token'] ?? '');
$pdo->prepare("UPDATE transactions SET payment_status=?, topup_status=?, sn_token=? WHERE id=?")
->execute([$pStatus, $tStatus, $sn ?: null, $id]);
$msg = 'Status transaksi & SN/Resi diperbarui.';
$tab = 'orders';
} elseif ($act === 'save_category') {
$id = (int)($_POST['id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$slug = make_slug($_POST['slug'] ?: $name);
$is_physical = isset($_POST['is_physical']) ? 1 : 0;
$sort_order = (int)($_POST['sort_order'] ?? 0);
if ($id > 0) {
$pdo->prepare("UPDATE categories SET name=?, slug=?, is_physical=?, sort_order=? WHERE id=?")
->execute([$name, $slug, $is_physical, $sort_order, $id]);
$msg = 'Kategori diperbarui.';
} else {
$pdo->prepare("INSERT INTO categories (name, slug, is_physical, sort_order, status) VALUES (?,?,?,?,1)")
->execute([$name, $slug, $is_physical, $sort_order]);
$msg = 'Kategori ditambahkan.';
}
$tab = 'categories';
} elseif ($act === 'del_category') {
$pdo->prepare("DELETE FROM categories WHERE id=?")->execute([(int)($_POST['id'] ?? 0)]);
$msg = 'Kategori dihapus.';
$tab = 'categories';
} elseif ($act === 'save_product') {
$id = (int)($_POST['id'] ?? 0);
$code = strtoupper(trim($_POST['code'] ?? ''));
$category = trim($_POST['category'] ?? 'pulsa');
$name = trim($_POST['name'] ?? '');
$is_physical = isset($_POST['is_physical']) ? 1 : 0;
$weight_gram = (int)($_POST['weight_gram'] ?? 0);
$stock = (int)($_POST['stock'] ?? 99);
$price_idr = (int)($_POST['price_idr'] ?? 0);
$price_usd = (float)($_POST['price_usd'] ?? 0);
if ($id > 0) {
$pdo->prepare("UPDATE products SET code=?, category=?, name=?, is_physical=?, weight_gram=?, stock=?, price_idr=?, price_usd=? WHERE id=?")
->execute([$code, $category, $name, $is_physical, $weight_gram, $stock, $price_idr, $price_usd, $id]);
$msg = 'Produk diperbarui.';
} else {
$pdo->prepare("INSERT INTO products (code, category, name, is_physical, weight_gram, stock, price_idr, price_usd, status) VALUES (?,?,?,?,?,?,?,?,1)")
->execute([$code, $category, $name, $is_physical, $weight_gram, $stock, $price_idr, $price_usd]);
$msg = 'Produk ditambahkan.';
}
$tab = 'products';
} elseif ($act === 'del_product') {
$pdo->prepare("DELETE FROM products WHERE id=?")->execute([(int)($_POST['id'] ?? 0)]);
$msg = 'Produk dihapus.';
$tab = 'products';
} elseif ($act === 'save_post') {
$id = (int)($_POST['id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$slug = make_slug($_POST['slug'] ?: $title);
$content = trim($_POST['content'] ?? '');
if ($id > 0) {
$pdo->prepare("UPDATE posts SET title=?, slug=?, content=? WHERE id=?")
->execute([$title, $slug, $content, $id]);
$msg = 'Artikel blog diperbarui.';
} else {
$pdo->prepare("INSERT INTO posts (title, slug, content) VALUES (?,?,?)")
->execute([$title, $slug, $content]);
$msg = 'Artikel blog diterbitkan.';
}
$tab = 'blog';
} elseif ($act === 'del_post') {
$pdo->prepare("DELETE FROM posts WHERE id=?")->execute([(int)($_POST['id'] ?? 0)]);
$msg = 'Artikel dihapus.';
$tab = 'blog';
} elseif ($act === 'toggle_role') {
$uid = (int)($_POST['user_id'] ?? 0);
$role = ($_POST['role'] ?? 'member') === 'admin' ? 'admin' : 'member';
$pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$role, $uid]);
$msg = 'Role member diperbarui.';
$tab = 'users';
} elseif ($act === 'update_balance') {
$uid = (int)($_POST['user_id'] ?? 0);
$bal = max(0, (int)($_POST['balance_idr'] ?? 0));
$pdo->prepare("UPDATE users SET balance_idr=? WHERE id=?")->execute([$bal, $uid]);
$msg = 'Saldo member berhasil diperbarui.';
$tab = 'users';
}
} catch (Throwable $e) {
$err = $e->getMessage();
}
}
$dbWarns = [];
$curSettings = [];
try {
foreach ($pdo->query("SELECT skey, svalue FROM site_settings")->fetchAll() as $r) {
$curSettings[$r['skey']] = $r['svalue'];
}
} catch (Throwable $e) { $dbWarns[] = 'site_settings: ' . $e->getMessage(); }
$allCats = [];
try {
$allCats = $pdo->query("SELECT * FROM categories ORDER BY sort_order ASC, id ASC")->fetchAll();
} catch (Throwable $e) {
try { $allCats = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll(); }
catch (Throwable $e2) { $dbWarns[] = 'categories: ' . $e2->getMessage(); }
}
$allProds = [];
try { $allProds = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll(); }
catch (Throwable $e) { $dbWarns[] = 'products: ' . $e->getMessage(); }
$allPosts = [];
try { $allPosts = $pdo->query("SELECT * FROM posts ORDER BY id DESC")->fetchAll(); }
catch (Throwable $e) { $dbWarns[] = 'posts: ' . $e->getMessage(); }
$allTrx = [];
try { $allTrx = $pdo->query("SELECT * FROM transactions ORDER BY id DESC LIMIT 50")->fetchAll(); }
catch (Throwable $e) { $dbWarns[] = 'transactions: ' . $e->getMessage(); }
$allUsers = [];
try {
$allUsers = $pdo->query("SELECT id, name, email, role, balance_idr, created_at FROM users ORDER BY id DESC LIMIT 50")->fetchAll();
} catch (Throwable $e) {
try { $allUsers = $pdo->query("SELECT id, name, email, role, balance_idr FROM users ORDER BY id DESC LIMIT 50")->fetchAll(); }
catch (Throwable $e2) {
try { $allUsers = $pdo->query("SELECT id, name, email, role FROM users ORDER BY id DESC LIMIT 50")->fetchAll(); }
catch (Throwable $e3) { $dbWarns[] = 'users: ' . $e3->getMessage(); }
}
}
if (!empty($dbWarns)) {
$err = trim($err . ' | DB: ' . implode('; ', $dbWarns), ' |');
}
$paidSum = 0.0;
foreach ($allTrx as $t) {
if (in_array($t['payment_status'] ?? '', ['PAID','COD_PENDING'], true)) $paidSum += (float)($t['amount_usd'] ?? 0);
}
$editPost = null;
if ($tab === 'blog' && isset($_GET['edit'])) {
$st = $pdo->prepare("SELECT * FROM posts WHERE id=?");
$st->execute([(int)$_GET['edit']]);
$editPost = $st->fetch();
}
$editProd = null;
if ($tab === 'products' && isset($_GET['edit'])) {
$st = $pdo->prepare("SELECT * FROM products WHERE id=?");
$st->execute([(int)$_GET['edit']]);
$editProd = $st->fetch();
}
?>
<section class="mp-app-card">
<h2 style="margin:0 0 4px; font-size:18px;">Admin Panel <?= htmlspecialchars($siteTitle ?? 'Toko') ?></h2>
  <div id="rdUpdateBanner" style="display:none;margin:10px 0;padding:10px 12px;border-radius:12px;background:rgba(246,121,56,.12);border:1px solid rgba(246,121,56,.45);font-size:12px;line-height:1.45;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
      <strong id="rdUpdateTitle" style="color:#ea580c;">Pembaruan tersedia</strong>
      <a id="rdUpdateLink" href="#" target="_blank" rel="noopener" style="padding:5px 11px;border-radius:999px;background:#f67938;color:#fff;font-weight:700;text-decoration:none;font-size:11.5px;">Download ZIP</a>
    </div>
    <ul id="rdUpdateList" style="margin:6px 0 0 16px;padding:0;"></ul>
    <div style="margin-top:4px;opacity:.75;font-size:11px;">Ekstrak tanpa menimpa <code>config.php</code>.</div>
  </div>
  <div style="font-size:11.5px;opacity:.65;margin-bottom:4px;">Versi lokal: <strong id="rdLocalVer">v<?= htmlspecialchars($appVersion, ENT_QUOTES, 'UTF-8') ?></strong> &bull; <span id="rdUpdateStatus">Mengecek pembaruan...</span></div>
<div style="font-size:12px; opacity:0.75;">Total Aktif: <strong>$<?= number_format($paidSum, 2) ?> USD</strong> &bull; Order: <strong><?= count($allTrx) ?></strong> &bull; Produk: <strong><?= count($allProds) ?></strong> &bull; Artikel: <strong><?= count($allPosts) ?></strong></div>
<div class="adm-tabs">
<a class="adm-tab <?= $tab==='orders'?'active':'' ?>" href="index.php?page=admin&tab=orders">Order (<?= count($allTrx) ?>)</a>
<a class="adm-tab <?= $tab==='products'?'active':'' ?>" href="index.php?page=admin&tab=products">Produk (<?= count($allProds) ?>)</a>
<a class="adm-tab <?= $tab==='categories'?'active':'' ?>" href="index.php?page=admin&tab=categories">Kategori (<?= count($allCats) ?>)</a>
<a class="adm-tab <?= $tab==='blog'?'active':'' ?>" href="index.php?page=admin&tab=blog">Tulis Blog (<?= count($allPosts) ?>)</a>
<a class="adm-tab <?= $tab==='users'?'active':'' ?>" href="index.php?page=admin&tab=users">Member (<?= count($allUsers) ?>)</a>
<a class="adm-tab <?= $tab==='settings'?'active':'' ?>" href="index.php?page=admin&tab=settings">Pengaturan</a>
</div>
<?php if ($msg): ?><div class="adm-msg"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="adm-msg" style="background:#fee2e2;color:#991b1b;"><?= htmlspecialchars($err) ?></div><?php endif; ?>
<?php if ($tab === 'orders'): ?>
<?php if (empty($allTrx)): ?>
<p style="font-size:13px;">Belum ada transaksi masuk.</p>
<?php else: ?>
<?php foreach ($allTrx as $t): ?>
<form method="post" style="border:1px solid #e4e4e7; border-radius:12px; padding:10px; margin-bottom:10px; font-size:12px;">
<input type="hidden" name="act" value="update_trx"/>
<input type="hidden" name="id" value="<?= (int)$t['id'] ?>"/>
<div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
<strong><?= htmlspecialchars((string)($t['ref_id'] ?? '-')) ?> (<?= htmlspecialchars((string)($t['payment_method'] ?? '-')) ?>)</strong>
<strong>Rp <?= number_format((int)($t['amount_idr'] ?? 0), 0, ',', '.') ?> / $<?= number_format((float)($t['amount_usd'] ?? 0), 2) ?></strong>
</div>
<div style="margin:4px 0;"><?= htmlspecialchars((string)($t['product_name'] ?? '-')) ?> &rarr; <strong><?= htmlspecialchars((string)($t['target_number'] ?? '-')) ?></strong></div>
<?php if (!empty($t['shipping_courier']) || (int)($t['shipping_fee_idr'] ?? 0) > 0): ?>
<div style="opacity:0.8;margin-bottom:4px;">Kurir: <?= htmlspecialchars($t['shipping_courier'] ?? '-') ?> &bull; Ongkir: Rp <?= number_format((int)($t['shipping_fee_idr'] ?? 0), 0, ',', '.') ?> ($<?= number_format((float)($t['shipping_fee_usd'] ?? 0), 2) ?>)</div>
<?php endif; ?>
<?php if ((int)($t['cod_fee_idr'] ?? 0) > 0): ?>
<div style="opacity:0.8;margin-bottom:4px;">Biaya COD: Rp <?= number_format((int)$t['cod_fee_idr'], 0, ',', '.') ?> ($<?= number_format((float)($t['cod_fee_usd'] ?? 0), 2) ?>)</div>
<?php endif; ?>
<?php if (!empty($t['shipping_address'])): ?>
<div style="opacity:0.8;margin-bottom:6px;">Alamat: <?= htmlspecialchars((string)($t['shipping_address'] ?? '')) ?></div>
<?php endif; ?>
<div class="adm-grid-2">
<select class="mp-select" name="payment_status">
<?php foreach (['UNPAID','COD_PENDING','PAID','CANCELLED'] as $st): ?>
<option value="<?= $st ?>" <?= ($t['payment_status']??'')===$st?'selected':'' ?>>Bayar: <?= $st ?></option>
<?php endforeach; ?>
</select>
<select class="mp-select" name="topup_status">
<?php foreach (['PENDING','PROCESSING','SUCCESS','FAILED'] as $st): ?>
<option value="<?= $st ?>" <?= ($t['topup_status']??'')===$st?'selected':'' ?>>Proses: <?= $st ?></option>
<?php endforeach; ?>
</select>
</div>
<input class="mp-input" name="sn_token" placeholder="SN Token PLN / Voucher / Nomor Resi" value="<?= htmlspecialchars((string)($t['sn_token'] ?? '')) ?>"/>
<button class="adm-btn-sm" style="margin-top:8px;" type="submit">Simpan Status</button>
</form>
<?php endforeach; ?>
<?php endif; ?>
<?php elseif ($tab === 'settings'): ?>
<form method="post" action="index.php?page=admin&tab=settings">
<input type="hidden" name="act" value="save_settings"/>
<label style="font-size:12px;font-weight:700;">Judul Website</label>
<input class="mp-input" name="site_title" value="<?= htmlspecialchars($curSettings['site_title'] ?? $siteTitle) ?>"/>
<label style="font-size:12px;font-weight:700;">Tagline</label>
<input class="mp-input" name="site_tagline" value="<?= htmlspecialchars($curSettings['site_tagline'] ?? $siteTagline) ?>"/>
<label style="font-size:12px;font-weight:700;">URL Website</label>
<input class="mp-input" name="site_url" value="<?= htmlspecialchars($curSettings['site_url'] ?? $canonicalUrl) ?>"/>
<label style="font-size:12px;font-weight:700;display:block;margin-top:10px;">Base URL Endpoint API Lokal (opsional)</label>
<input class="mp-input" name="api_base_url" placeholder="contoh: http://localhost/tp77-cms (kosong = otomatis domain aktif)" value="<?= htmlspecialchars($curSettings['api_base_url'] ?? '') ?>"/>
<div style="font-size:12px;font-weight:800;color:#f67938;margin-top:14px;text-transform:uppercase;">Pengaturan Ongkir</div>
<div class="adm-grid-2">
<div>
<label style="font-size:12px;font-weight:700;">Ongkir / kg (IDR)</label>
<input class="mp-input" type="number" name="shipping_rate_idr" value="<?= htmlspecialchars($curSettings['shipping_rate_idr'] ?? (string)$shipRateIdr) ?>"/>
</div>
<div>
<label style="font-size:12px;font-weight:700;">Ongkir / kg (USD)</label>
<input class="mp-input" type="number" step="0.01" name="shipping_rate_usd" value="<?= htmlspecialchars($curSettings['shipping_rate_usd'] ?? (string)$shipRateUsd) ?>"/>
</div>
</div>
<label style="font-size:12px;font-weight:700;display:block;margin-top:8px;">Gratis Ongkir Minimal Belanja (IDR, 0 = nonaktif)</label>
<input class="mp-input" type="number" name="free_shipping_min_idr" value="<?= htmlspecialchars($curSettings['free_shipping_min_idr'] ?? '0') ?>"/>
<label style="font-size:12px;font-weight:700;display:block;margin-top:8px;">Daftar Layanan Kurir (JSON, opsional)</label>
<textarea class="mp-textarea" name="shipping_services" rows="4" placeholder='[{"code":"REG","name":"Reguler (JNE/J&T)","rate_idr":15000,"rate_usd":1.00,"etd":"2-4 hari"}]'><?= htmlspecialchars($curSettings['shipping_services'] ?? '') ?></textarea>
<div style="font-size:12px;font-weight:800;color:#f67938;margin-top:14px;text-transform:uppercase;">Pengaturan COD (Bayar di Tempat)</div>
<label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;margin-top:6px;">
<input type="checkbox" name="cod_enabled" <?= (($curSettings['cod_enabled'] ?? '1') === '1')?'checked':'' ?>/> Aktifkan COD untuk Produk Fisik
</label>
<div class="adm-grid-2">
<div>
<label style="font-size:12px;font-weight:700;">Biaya Layanan COD (IDR)</label>
<input class="mp-input" type="number" name="cod_fee_idr" value="<?= htmlspecialchars($curSettings['cod_fee_idr'] ?? '0') ?>"/>
</div>
<div>
<label style="font-size:12px;font-weight:700;">Biaya Layanan COD (USD)</label>
<input class="mp-input" type="number" step="0.01" name="cod_fee_usd" value="<?= htmlspecialchars($curSettings['cod_fee_usd'] ?? '0.00') ?>"/>
</div>
<div>
<label style="font-size:12px;font-weight:700;">Min. Transaksi COD (IDR, 0 = bebas)</label>
<input class="mp-input" type="number" name="cod_min_idr" value="<?= htmlspecialchars($curSettings['cod_min_idr'] ?? '0') ?>"/>
</div>
<div>
<label style="font-size:12px;font-weight:700;">Maks. Transaksi COD (IDR, 0 = bebas)</label>
<input class="mp-input" type="number" name="cod_max_idr" value="<?= htmlspecialchars($curSettings['cod_max_idr'] ?? '0') ?>"/>
</div>
</div>
<label style="font-size:12px;font-weight:700;display:block;margin-top:8px;">Catatan / Syarat COD di Checkout</label>
<input class="mp-input" name="cod_note" placeholder="cth: Siapkan uang pas saat kurir tiba." value="<?= htmlspecialchars($curSettings['cod_note'] ?? '') ?>"/>
<div style="font-size:12px;font-weight:800;color:#f67938;margin-top:14px;text-transform:uppercase;">4. IAK Prepaid API</div>
<div class="adm-grid-2">
<div>
<label style="font-size:12px;font-weight:700;">IAK Username (No HP)</label>
<input class="mp-input" name="iak_username" placeholder="0812XXXXXXXX" value="<?= htmlspecialchars($curSettings['iak_username'] ?? '') ?>"/>
</div>
<div>
<label style="font-size:12px;font-weight:700;">IAK Mode</label>
<select class="mp-select" name="iak_mode">
<option value="sandbox" <?= (($curSettings['iak_mode'] ?? 'sandbox') === 'sandbox')?'selected':'' ?>>Sandbox (prepaid.iak.dev)</option>
<option value="production" <?= (($curSettings['iak_mode'] ?? '') === 'production')?'selected':'' ?>>Production (prepaid.iak.id)</option>
</select>
</div>
</div>
<label style="font-size:12px;font-weight:700;display:block;margin-top:6px;">IAK API Key</label>
<input class="mp-input" name="iak_api_key" placeholder="Kosong = pakai IAK_API_KEY di config.php" value="<?= htmlspecialchars($curSettings['iak_api_key'] ?? '') ?>"/>
<div style="font-size:12px;font-weight:800;color:#f67938;margin-top:14px;text-transform:uppercase;">5. Tripay Payment Gateway (IDR)</div>
<label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;margin-top:6px;">
<input type="checkbox" name="tripay_enabled" <?= (($curSettings['tripay_enabled'] ?? '1') === '1')?'checked':'' ?>/> Aktifkan Pembayaran Tripay (IDR)
</label>
<div class="adm-grid-2">
<div>
<label style="font-size:12px;font-weight:700;">Merchant Code</label>
<input class="mp-input" name="tripay_merchant_code" placeholder="Kosong = config.php" value="<?= htmlspecialchars($curSettings['tripay_merchant_code'] ?? '') ?>"/>
</div>
<div>
<label style="font-size:12px;font-weight:700;">Tripay Mode</label>
<select class="mp-select" name="tripay_mode">
<option value="sandbox" <?= (($curSettings['tripay_mode'] ?? 'sandbox') === 'sandbox')?'selected':'' ?>>Sandbox (tripay.co.id/api-sandbox)</option>
<option value="production" <?= (($curSettings['tripay_mode'] ?? '') === 'production')?'selected':'' ?>>Production (tripay.co.id/api)</option>
</select>
</div>
</div>
<label style="font-size:12px;font-weight:700;display:block;margin-top:6px;">Tripay API Key</label>
<input class="mp-input" name="tripay_api_key" placeholder="Kosong = pakai TRIPAY_API_KEY di config.php" value="<?= htmlspecialchars($curSettings['tripay_api_key'] ?? '') ?>"/>
<label style="font-size:12px;font-weight:700;display:block;margin-top:6px;">Tripay Private Key</label>
<input class="mp-input" name="tripay_private_key" placeholder="Kosong = pakai TRIPAY_PRIVATE_KEY di config.php" value="<?= htmlspecialchars($curSettings['tripay_private_key'] ?? '') ?>"/>
<div style="font-size:12px;font-weight:800;color:#f67938;margin-top:14px;text-transform:uppercase;">6. PayPal REST API (USD) &amp; Callback</div>
<div class="adm-grid-2">
<div>
<label style="font-size:12px;font-weight:700;">PayPal Client ID</label>
<input class="mp-input" name="paypal_client_id" placeholder="Kosong = PAYPAL_CLIENT_ID di config.php" value="<?= htmlspecialchars($curSettings['paypal_client_id'] ?? '') ?>"/>
</div>
<div>
<label style="font-size:12px;font-weight:700;">PayPal Secret</label>
<input class="mp-input" name="paypal_secret" placeholder="Kosong = PAYPAL_SECRET di config.php" value="<?= htmlspecialchars($curSettings['paypal_secret'] ?? '') ?>"/>
</div>
</div>
<div class="adm-grid-2">
<div>
<label style="font-size:12px;font-weight:700;">Email PayPal Fallback (_xclick)</label>
<input class="mp-input" name="paypal_email" placeholder="opsional jika REST belum diisi" value="<?= htmlspecialchars($curSettings['paypal_email'] ?? '') ?>"/>
</div>
<div>
<label style="font-size:12px;font-weight:700;">Mode PayPal</label>
<select class="mp-select" name="paypal_mode">
<option value="sandbox" <?= (($curSettings['paypal_mode'] ?? 'sandbox') === 'sandbox')?'selected':'' ?>>Sandbox (api-m.sandbox.paypal.com)</option>
<option value="live" <?= (($curSettings['paypal_mode'] ?? '') === 'live')?'selected':'' ?>>Live (api-m.paypal.com)</option>
</select>
</div>
</div>
<label style="font-size:12px;font-weight:700;display:block;margin-top:8px;">Return URL PayPal (opsional)</label>
<input class="mp-input" name="paypal_return_url" placeholder="kosong = otomatis ke dashboard" value="<?= htmlspecialchars($curSettings['paypal_return_url'] ?? '') ?>"/>
<label style="font-size:12px;font-weight:700;display:block;margin-top:8px;">Cancel URL PayPal (opsional)</label>
<input class="mp-input" name="paypal_cancel_url" placeholder="kosong = otomatis ke home" value="<?= htmlspecialchars($curSettings['paypal_cancel_url'] ?? '') ?>"/>
<label style="font-size:12px;font-weight:700;display:block;margin-top:8px;">Notify / IPN Webhook URL (opsional)</label>
<input class="mp-input" name="paypal_notify_url" placeholder="contoh: https://xxxx.ngrok-free.app/api/paypal-ipn.php" value="<?= htmlspecialchars($curSettings['paypal_notify_url'] ?? '') ?>"/>
<label style="font-size:12px;font-weight:700;">Teks Ticker Promo</label>
<input class="mp-input" name="ticker_text" value="<?= htmlspecialchars($curSettings['ticker_text'] ?? $tickerText) ?>"/>
<label style="font-size:12px;font-weight:700;">URL CSS GitHub CDN</label>
<input class="mp-input" name="css_url" value="<?= htmlspecialchars($curSettings['css_url'] ?? $cssUrl) ?>"/>
<label style="font-size:12px;font-weight:700;">Meta Deskripsi</label>
<textarea class="mp-textarea" name="site_desc" rows="2"><?= htmlspecialchars($curSettings['site_desc'] ?? $siteDesc) ?></textarea>
<button class="mp-dock-btn" style="margin-top:12px;" type="submit">Simpan Pengaturan</button>
</form>
<?php elseif ($tab === 'products'): ?>
<form method="post" action="index.php?page=admin&tab=products" style="margin-bottom:14px;">
<input type="hidden" name="act" value="save_product"/>
<input type="hidden" name="id" value="<?= (int)($editProd['id'] ?? 0) ?>"/>
<div class="adm-grid-2">
<input class="mp-input" name="code" placeholder="Kode (cth: PLS50)" required value="<?= htmlspecialchars($editProd['code'] ?? '') ?>"/>
<select class="mp-select" name="category">
<?php foreach ($allCats as $c): ?>
<option value="<?= htmlspecialchars((string)($c['slug'] ?? '')) ?>" <?= (($editProd['category'] ?? '') === $c['slug'])?'selected':'' ?>><?= htmlspecialchars((string)($c['name'] ?? '')) ?></option>
<?php endforeach; ?>
</select>
<input class="mp-input" name="name" placeholder="Nama Produk" required value="<?= htmlspecialchars($editProd['name'] ?? '') ?>"/>
<input class="mp-input" type="number" name="price_idr" placeholder="Harga IDR" value="<?= (int)($editProd['price_idr'] ?? 0) ?>"/>
<input class="mp-input" type="number" step="0.01" name="price_usd" placeholder="Harga USD" value="<?= htmlspecialchars($editProd['price_usd'] ?? '0.00') ?>"/>
<input class="mp-input" type="number" name="weight_gram" placeholder="Berat (gram)" value="<?= (int)($editProd['weight_gram'] ?? 0) ?>"/>
<input class="mp-input" type="number" name="stock" placeholder="Stok" value="<?= (int)($editProd['stock'] ?? 99) ?>"/>
</div>
<label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;margin-top:8px;">
<input type="checkbox" name="is_physical" <?= !empty($editProd['is_physical'])?'checked':'' ?>/> Produk Fisik (ongkir &amp; COD aktif)
</label>
<button class="mp-dock-btn" style="margin-top:10px;" type="submit"><?= $editProd ? 'Update Produk' : 'Tambah Produk' ?></button>
</form>
<table class="adm-table">
<thead><tr><th>Kode</th><th>Produk</th><th>Berat</th><th>USD</th><th>Aksi</th></tr></thead>
<tbody>
<?php foreach ($allProds as $p): ?>
<tr>
<td><?= htmlspecialchars((string)($p['code'] ?? '')) ?></td>
<td><strong><?= htmlspecialchars((string)($p['name'] ?? '')) ?></strong><br/><span style="opacity:0.7;"><?= htmlspecialchars((string)($p['category'] ?? '')) ?></span></td>
<td><?= (int)$p['weight_gram'] ?>g</td>
<td>$<?= number_format((float)$p['price_usd'], 2) ?></td>
<td style="white-space:nowrap;">
<a class="adm-btn-sm" href="index.php?page=admin&tab=products&edit=<?= (int)$p['id'] ?>">Edit</a>
<form method="post" style="display:inline;" onsubmit="return confirm('Hapus produk?')">
<input type="hidden" name="act" value="del_product"/><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"/>
<button class="adm-btn-sm adm-btn-del" type="submit">Hapus</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php elseif ($tab === 'categories'): ?>
<form method="post" action="index.php?page=admin&tab=categories" style="margin-bottom:14px;">
<input type="hidden" name="act" value="save_category"/>
<div class="adm-grid-2">
<input class="mp-input" name="name" placeholder="Nama Kategori" required/>
<input class="mp-input" name="slug" placeholder="Slug (opsional)"/>
<input class="mp-input" type="number" name="sort_order" placeholder="Urutan" value="10"/>
<label style="display:flex;align-items:center;gap:6px;font-size:12px;margin-top:8px;"><input type="checkbox" name="is_physical"/> Kategori Fisik</label>
</div>
<button class="mp-dock-btn" style="margin-top:10px;" type="submit">Tambah Kategori</button>
</form>
<table class="adm-table">
<thead><tr><th>Slug</th><th>Nama</th><th>Tipe</th><th>Aksi</th></tr></thead>
<tbody>
<?php foreach ($allCats as $c): ?>
<tr>
<td><?= htmlspecialchars((string)($c['slug'] ?? '')) ?></td>
<td><?= htmlspecialchars((string)($c['name'] ?? '')) ?></td>
<td><?= $c['is_physical'] ? 'Fisik' : 'Digital' ?></td>
<td>
<form method="post" style="display:inline;" onsubmit="return confirm('Hapus kategori?')">
<input type="hidden" name="act" value="del_category"/><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"/>
<button class="adm-btn-sm adm-btn-del" type="submit">Hapus</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php elseif ($tab === 'blog'): ?>
<form method="post" action="index.php?page=admin&tab=blog" style="margin-bottom:14px;">
<input type="hidden" name="act" value="save_post"/>
<input type="hidden" name="id" value="<?= (int)($editPost['id'] ?? 0) ?>"/>
<label style="font-size:12px;font-weight:700;">Judul Artikel</label>
<input class="mp-input" name="title" required placeholder="Judul artikel blog..." value="<?= htmlspecialchars($editPost['title'] ?? '') ?>"/>
<label style="font-size:12px;font-weight:700;">Slug (opsional)</label>
<input class="mp-input" name="slug" placeholder="otomatis-dari-judul" value="<?= htmlspecialchars($editPost['slug'] ?? '') ?>"/>
<label style="font-size:12px;font-weight:700;">Isi Artikel</label>
<textarea class="mp-textarea" name="content" rows="6" required placeholder="Tulis artikel di sini..."><?= htmlspecialchars($editPost['content'] ?? '') ?></textarea>
<button class="mp-dock-btn" style="margin-top:10px;" type="submit"><?= $editPost ? 'Update Artikel' : 'Terbitkan Artikel' ?></button>
</form>
<table class="adm-table">
<thead><tr><th>Judul</th><th>Tanggal</th><th>Aksi</th></tr></thead>
<tbody>
<?php foreach ($allPosts as $post): ?>
<tr>
<td><a href="index.php?page=blog&post=<?= urlencode((string)($post['slug'] ?? '')) ?>" style="font-weight:700;color:inherit;"><?= htmlspecialchars((string)($post['title'] ?? '')) ?></a></td>
<td><?= htmlspecialchars((string)($post['created_at'] ?? '-')) ?></td>
<td style="white-space:nowrap;">
<a class="adm-btn-sm" href="index.php?page=admin&tab=blog&edit=<?= (int)$post['id'] ?>">Edit</a>
<form method="post" style="display:inline;" onsubmit="return confirm('Hapus artikel?')">
<input type="hidden" name="act" value="del_post"/><input type="hidden" name="id" value="<?= (int)$post['id'] ?>"/>
<button class="adm-btn-sm adm-btn-del" type="submit">Hapus</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php elseif ($tab === 'users'): ?>
<table class="adm-table">
<thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Saldo (Rp)</th><th>Aksi</th></tr></thead>
<tbody>
<?php foreach ($allUsers as $u): ?>
<tr>
<td><?= htmlspecialchars((string)($u['name'] ?? '')) ?></td>
<td><?= htmlspecialchars((string)($u['email'] ?? '')) ?></td>
<td><?= htmlspecialchars((string)($u['role'] ?? '')) ?></td>
<td>
<form method="post" style="display:flex;gap:4px;align-items:center;">
<input type="hidden" name="act" value="update_balance"/>
<input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"/>
<input type="number" name="balance_idr" min="0" step="100" value="<?= (int)($u['balance_idr'] ?? 0) ?>" style="width:95px;padding:4px 6px;font-size:12px;"/>
<button class="adm-btn-sm" type="submit">Simpan</button>
</form>
</td>
<td>
<form method="post" style="display:inline;">
<input type="hidden" name="act" value="toggle_role"/>
<input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"/>
<input type="hidden" name="role" value="<?= $u['role']==='admin'?'member':'admin' ?>"/>
<button class="adm-btn-sm" type="submit"><?= $u['role']==='admin'?'Jadikan Member':'Jadikan Admin' ?></button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
</section>

<script>
(function(){
  var localVer = <?= json_encode($appVersion) ?>;
  var url = 'https://raw.githubusercontent.com/roysthea/RDCMC/main/version.json?t=' + Date.now();
  function cmpVer(a, b){
    var pa = String(a || '0').replace(/^v/i,'').split('.').map(Number);
    var pb = String(b || '0').replace(/^v/i,'').split('.').map(Number);
    for (var i = 0; i < Math.max(pa.length, pb.length); i++) {
      var x = pa[i] || 0, y = pb[i] || 0;
      if (x > y) return 1;
      if (x < y) return -1;
    }
    return 0;
  }
  fetch(url, { cache: 'no-store' })
    .then(function(r){ if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
    .then(function(d){
      var st = document.getElementById('rdUpdateStatus');
      var bn = document.getElementById('rdUpdateBanner');
      if (!d || !d.version) { if (st) st.textContent = 'Format version.json belum valid.'; return; }
      if (cmpVer(d.version, localVer) > 0) {
        if (st) st.innerHTML = '<strong style="color:#ea580c;">Update v' + d.version + ' tersedia!</strong>';
        if (bn) {
          document.getElementById('rdUpdateTitle').textContent = 'Tersedia Versi v' + d.version + (d.released ? ' (' + d.released + ')' : '');
          var lnk = document.getElementById('rdUpdateLink');
          lnk.href = d.download_url || 'https://github.com/roysthea/RDCMC';
          var ul = document.getElementById('rdUpdateList');
          ul.innerHTML = '';
          (Array.isArray(d.changelog) ? d.changelog : []).forEach(function(item){
            var li = document.createElement('li');
            li.textContent = String(item);
            ul.appendChild(li);
          });
          bn.style.display = 'block';
        }
      } else {
        if (st) st.textContent = 'Sudah versi terbaru.';
      }
    })
    .catch(function(){
      var st = document.getElementById('rdUpdateStatus');
      if (st) st.textContent = 'Belum bisa membaca version.json di GitHub.';
    });
})();
</script>