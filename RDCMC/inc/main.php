<?php
$hdrLoggedIn = !empty($_SESSION['user_id']);
$hdrUserName = $hdrLoggedIn ? trim((string)($_SESSION['user_name'] ?? 'Member')) : 'Pengunjung';
$hdrUserRole = $hdrLoggedIn ? ucfirst((string)($_SESSION['user_role'] ?? 'Member')) : '';
$hdrSaldoIdr = 0;
if ($hdrLoggedIn && isset($pdo)) {
try {
$stSaldo = $pdo->prepare("SELECT balance_idr FROM users WHERE id = ? LIMIT 1");
$stSaldo->execute([(int)$_SESSION['user_id']]);
$rowSaldo = $stSaldo->fetch();
if ($rowSaldo && isset($rowSaldo['balance_idr'])) {
$hdrSaldoIdr = max(0, (int)$rowSaldo['balance_idr']);
}
} catch (Throwable $e) {
$hdrSaldoIdr = 0;
}
}
$hdrSaldoFmt = 'Rp ' . number_format($hdrSaldoIdr, 0, ',', '.');
?>
<header class="header-navigation" id="header">
<div class="rd-hdr-inner">
<div class="rd-hdr-top">
<a class="rd-hdr-logo" href="<?= page_url('home') ?>" title="<?= htmlspecialchars($siteTitle ?? 'RDCMC', ENT_QUOTES, 'UTF-8') ?>">
<img src="/assets/icons/rd.png" alt="RD" width="22" height="22" style="width:22px;height:22px;object-fit:contain;border-radius:999px;display:block;"/>
<span class="rd-hdr-brand"><b>CMC</b></span>
</a>
<a class="rd-hdr-scan" href="<?= function_exists('toko_url') ? toko_url('all') : page_url('home') ?>" aria-label="Scan QR" title="Scan QR" style="background:transparent !important;border:none !important;box-shadow:none !important;backdrop-filter:none !important;-webkit-backdrop-filter:none !important;padding:4px 6px !important;">
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/>
<rect x="7" y="7" width="4" height="4" rx="0.5"/>
<rect x="13" y="7" width="4" height="4" rx="0.5"/>
<rect x="7" y="13" width="4" height="4" rx="0.5"/>
<path d="M13 13h4v4h-4"/>
</svg>
<span>Scan</span>
</a>
</div>
<div class="rd-hdr-member">
<?php if ($hdrLoggedIn): ?>
<div class="rd-hdr-user">
<span aria-hidden="true">👤</span>
<span><?= htmlspecialchars($hdrUserRole . ' • ' . $hdrUserName, ENT_QUOTES, 'UTF-8') ?></span>
</div>
<div class="rd-hdr-balance">
<strong id="rdSaldoVal" data-raw="<?= htmlspecialchars($hdrSaldoFmt, ENT_QUOTES, 'UTF-8') ?>" data-hidden="0"><?= htmlspecialchars($hdrSaldoFmt, ENT_QUOTES, 'UTF-8') ?></strong>
<button type="button" class="rd-hdr-eye" aria-label="Sembunyikan/tampilkan saldo" onclick="var el=document.getElementById('rdSaldoVal');var h=el.dataset.hidden==='1';el.textContent=h?el.dataset.raw:'Rp ••••••';el.dataset.hidden=h?'0':'1';">
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
<circle cx="12" cy="12" r="3"/>
</svg>
</button>
</div>
<?php else: ?>
<div class="rd-hdr-user">Halo, Pengunjung</div>
<div class="rd-hdr-auth">
<a href="<?= page_url('login') ?>">Masuk</a> &middot; <a href="<?= page_url('reg') ?>">Daftar</a>
</div>
<?php endif; ?>
</div>
</div>
</header>
<?php
// Pesan pita ungu (header-dasi) — teks selaras dengan aura brand RDCMC (tanpa random blog)
$dasiItems = [
[
'icon'    => '⚡',
'title'   => 'Selamat Datang di RDCMC',
'excerpt' => 'Layanan pulsa, paket data, token PLN, e-wallet & PPOB dalam satu tempat.',
'url'     => function_exists('toko_url') ? toko_url('all') : page_url('home'),
],
[
'icon'    => '🛡️',
'title'   => 'Praktis, Ringkas & Aman',
'excerpt' => 'Cek kategori digital hingga perlengkapan smartphone dengan navigasi bersih.',
'url'     => function_exists('toko_url') ? toko_url('digital') : page_url('home'),
],
[
'icon'    => '💡',
'title'   => 'Panduan & Tips Digital',
'excerpt' => 'Kumpulan artikel evergreen seputar kuota, PPOB, dan efisiensi digital.',
'url'     => page_url('blog'),
],
];
$rdIsDirPage = in_array($toko, ['all', 'digital', 'fisik'], true) && empty($_GET['id']) && empty($_GET['kat']);
if ($rdIsDirPage) {
    if ($toko === 'digital') {
        $dasiItems = [[
            'icon'    => '⚡',
            'title'   => 'Produk Digital (Non-Fisik)',
            'excerpt' => 'Pulsa, paket data, e-wallet, token PLN, game, voucher & streaming.',
            'url'     => toko_url('digital'),
        ]];
    } elseif ($toko === 'fisik') {
        $dasiItems = [[
            'icon'    => '📦',
            'title'   => 'Produk Fisik & Perlengkapan HP',
            'excerpt' => 'Charger, kabel data, headset, TWS, softcase, TG & lainnya.',
            'url'     => toko_url('fisik'),
        ]];
    } else {
        $dasiItems = [[
            'icon'    => '📂',
            'title'   => 'Semua Kategori & Layanan',
            'excerpt' => '28 kategori lengkap: digital, PPOB & perlengkapan smartphone.',
            'url'     => toko_url('all'),
        ]];
    }
}
$firstDasi = $dasiItems[0];
?>
<div class="header-dasi rd-dasi-bar">
<a id="rdDasiTicker"
class="rd-dasi-rand"
data-duration="5500"
href="<?= htmlspecialchars($firstDasi['url'], ENT_QUOTES, 'UTF-8') ?>"
title="<?= htmlspecialchars($firstDasi['title'], ENT_QUOTES, 'UTF-8') ?>">
<span class="rd-dasi-head">
<span id="rdDasiIcon" class="rd-dasi-icon" aria-hidden="true"><?= $firstDasi['icon'] ?></span>
<span id="rdDasiTitle" class="rd-dasi-title"><?= htmlspecialchars($firstDasi['title'], ENT_QUOTES, 'UTF-8') ?></span>
</span>
<span id="rdDasiExcerpt" class="rd-dasi-excerpt"><?= htmlspecialchars($firstDasi['excerpt'], ENT_QUOTES, 'UTF-8') ?></span>
</a>
</div>
<div class="header-jass"></div>
<main class="mp-container rd-home-main">
<?php
if ($toko !== '') {
if (!defined('RD_IN_INDEX')) define('RD_IN_INDEX', true);
if ($toko === 'pulsa') { include __DIR__ . '/../toko/digital/pulsa.php'; }
elseif ($toko === 'data') { include __DIR__ . '/../toko/digital/data.php'; }
elseif ($toko === 'fisik' && (!empty($_GET['id']) || !empty($_GET['kat']))) { include __DIR__ . '/../toko/fisik/fisik.php'; }
else { include __DIR__ . '/../toko/index.php'; }
} else switch ($page) {
case 'pulsa': include __DIR__ . '/../toko/digital/pulsa.php'; break;
case 'data': include __DIR__ . '/../toko/digital/data.php'; break;
case 'fisik': include __DIR__ . '/../toko/fisik/fisik.php'; break;
case 'shop':
case 'toko': include __DIR__ . '/../toko/index.php'; break;
case 'blog': include __DIR__ . '/../blog/index.php'; break;
case 'blog_dashboard': include __DIR__ . '/../blog/dashboard.php'; break;
case 'login': include __DIR__ . '/../user/index.php'; break;
case 'reg': include __DIR__ . '/../user/reg.php'; break;
case 'dashboard': include __DIR__ . '/../user/dashboard.php'; break;
case 'admin': include __DIR__ . '/../admin/index.php'; break;
case 'home':
default:
// Helper link langsung ke toko/<slug>.php jika file sudah tersedia
// Helper link langsung ke toko/digital/<slug>.php (atau toko/fisik/<slug>.php)
$rdDirectUrl = function (string $slug, string $fallback, string $folder = 'toko/digital/') {
  $safeSlug = strtolower(preg_replace('/[^a-z0-9_-]/i', '', $slug));
  if ($safeSlug === '' || $safeSlug === 'all' || $safeSlug === 'semua') {
    return $fallback;
  }
  return rtrim($folder, '/') . '/' . $safeSlug . '.php';
};

// 1) Kategori Atas: tepat 2x4 (7 kategori -> toko/<slug>.php + 1 slot "Semua" -> index.php?toko=digital)
$defaultTiles = [
['slug' => 'pulsa',    'name' => 'Pulsa',    'url' => toko_url('pulsa')],
['slug' => 'data',     'name' => 'Data',     'url' => toko_url('data')],
['slug' => 'ewallet',  'name' => 'E-Wallet', 'url' => toko_url('ewallet')],
['slug' => 'pln',      'name' => 'PLN',      'url' => toko_url('pln')],
['slug' => 'game',     'name' => 'Game',     'url' => toko_url('game')],
['slug' => 'voucher',  'name' => 'Voucher',  'url' => toko_url('voucher')],
['slug' => 'bpjs',     'name' => 'BPJS',     'url' => toko_url('bpjs')],
['slug' => 'pdam',     'name' => 'PDAM',     'url' => toko_url('pdam')],
['slug' => 'internet', 'name' => 'Internet', 'url' => toko_url('internet')],
];
$gridCategories = [];
if (!empty($categories) && is_array($categories)) {
foreach (array_slice($categories, 0, 7) as $cat) {
$slug = (string)($cat['slug'] ?? 'shop');
$name = (string)($cat['name'] ?? ucfirst($slug));
$isPhys = ($slug === 'fisik' || !empty($cat['is_physical']));
$fallback = $isPhys ? toko_url('fisik') : toko_url($slug);
$gridCategories[] = [
'slug' => $slug,
'name' => $name,
'url'  => $rdDirectUrl($slug, $fallback, $isPhys ? 'toko/fisik/' : 'toko/digital/'),
'icon' => $catIcons[$slug] ?? ($catIcons['all'] ?? ''),
];
}
}
if (count($gridCategories) < 7) {
$used = array_map(fn($c) => mb_strtolower($c['slug'], 'UTF-8'), $gridCategories);
foreach ($defaultTiles as $def) {
if (count($gridCategories) >= 7) break;
if (in_array($def['slug'], $used, true)) continue;
$gridCategories[] = [
'slug' => $def['slug'],
'name' => $def['name'],
'url'  => $rdDirectUrl($def['slug'], $def['url']),
'icon' => $catIcons[$def['slug']] ?? ($catIcons['all'] ?? ''),
];
}
}

// 3) Kategori Bawah (Produk Fisik): tepat 2x4 (7 kategori -> toko/<slug>.php + "Semua" -> index.php?toko=fisik)
$fisikCategories = [
[
'name' => 'Charger',
'url'  => $rdDirectUrl('charger', toko_url('fisik'), 'toko/fisik/') . '&kat=charger'),
'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>',
],
[
'name' => 'Kabel Data',
'url'  => $rdDirectUrl('kabel', toko_url('fisik'), 'toko/fisik/') . '&kat=kabel'),
'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/></svg>',
],
[
'name' => 'Headset',
'url'  => $rdDirectUrl('headset', toko_url('fisik'), 'toko/fisik/') . '&kat=headset'),
'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/></svg>',
],
[
'name' => 'Softcase',
'url'  => $rdDirectUrl('softcase', toko_url('fisik'), 'toko/fisik/') . '&kat=softcase'),
'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 6h4"/><circle cx="10" cy="6" r=".8" fill="currentColor"/><circle cx="14" cy="6" r=".8" fill="currentColor"/></svg>',
],
[
'name' => 'TG',
'url'  => $rdDirectUrl('tg', toko_url('fisik'), 'toko/fisik/') . '&kat=tg'),
'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M10 8l4-4"/><path d="M10 13l6-6"/></svg>',
],
[
'name' => 'Powerbank',
'url'  => $rdDirectUrl('powerbank', toko_url('fisik'), 'toko/fisik/') . '&kat=powerbank'),
'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="2.5"/><path d="M12.5 8l-2.5 4h4l-2.5 4"/><line x1="9" y1="18" x2="15" y2="18"/></svg>',
],
[
'name' => 'Holder HP',
'url'  => $rdDirectUrl('holder', toko_url('fisik'), 'toko/fisik/') . '&kat=holder'),
'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="14" rx="2"/><path d="M12 16v5"/><path d="M8 21h8"/></svg>',
],
[
'name' => 'Semua',
'url'  => toko_url('fisik'),
'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
],
];
?>
<!-- 1. Kategori & Produk (Grid 2x4 = 8 kotak dengan capsule monokrom) -->
<section class="rd-card">
<div class="rd-card-head">
<h2>Kategori &amp; Produk</h2>
<a class="rd-head-chevron" href="<?= toko_url('digital') ?>" aria-label="Lihat semua produk digital">&rsaquo;</a>
</div>
<div class="rd-cat-grid">
<?php foreach ($gridCategories as $item): ?>
<a class="rd-cat-item" data-slug="<?= htmlspecialchars($item['slug'], ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>">
<span class="rd-cat-icon rd-ico-mono"><?= $item['icon'] ?></span>
<span class="rd-cat-label"><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></span>
</a>
<?php endforeach; ?>
<a class="rd-cat-item rd-cat-all" data-slug="all" href="<?= toko_url('digital') ?>">
<span class="rd-cat-icon rd-ico-mono"><?= $catIcons['all'] ?? '' ?></span>
<span class="rd-cat-label">Semua</span>
</a>
</div>
</section>
<!-- 2. Kirim & Terima Antar Negara (tetap pakai class & gaya kartu tengah asli) -->
<section class="rd-special-section">
<h2 class="rd-section-title">Kirim &amp; Terima Antar Negara</h2>
<div class="rd-special-grid">
<a class="rd-special-card" href="<?= htmlspecialchars($rdDirectUrl('kirim', 'toko/kirim.php'), ENT_QUOTES, 'UTF-8') ?>">
<div class="rd-special-top">
<span class="rd-special-icon rd-ico-paypal" aria-hidden="true">
<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a13 13 0 0 1 3.5 9A13 13 0 0 1 12 21a13 13 0 0 1-3.5-9A13 13 0 0 1 12 3z"/>
</svg>
</span>
<span class="rd-mini-chevron" aria-hidden="true">&rsaquo;</span>
</div>
<div class="rd-special-title">Kirim</div>
<div class="rd-special-sub">Transfer Antar Negara</div>
</a>
<a class="rd-special-card" href="<?= htmlspecialchars($rdDirectUrl('terima', 'toko/terima.php'), ENT_QUOTES, 'UTF-8') ?>">
<div class="rd-special-top">
<span class="rd-special-icon rd-ico-qris" aria-hidden="true">
<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<path d="M12 3v12m0 0l-4-4m4 4l4-4"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>
</svg>
</span>
<span class="rd-mini-chevron" aria-hidden="true">&rsaquo;</span>
</div>
<div class="rd-special-title">Terima</div>
<div class="rd-special-sub">Terima Dana Antar Negara</div>
</a>
</div>
</section>
<!-- 3. Produk Fisik (Grid 2x4 = 8 ikon kategori perlengkapan smartphone monokrom) -->
<section class="rd-card rd-fisik-card">
<div class="rd-card-head">
<h2>Produk Fisik</h2>
<a class="rd-head-chevron" href="<?= toko_url('fisik') ?>" aria-label="Lihat semua produk fisik">&rsaquo;</a>
</div>
<div class="rd-fisik-grid">
<?php foreach ($fisikCategories as $fc): ?>
<a class="rd-fisik-item" href="<?= htmlspecialchars($fc['url'], ENT_QUOTES, 'UTF-8') ?>">
<span class="rd-fisik-thumb rd-ico-mono" aria-hidden="true"><?= $fc['icon'] ?></span>
<span class="rd-fisik-name"><?= htmlspecialchars($fc['name'], ENT_QUOTES, 'UTF-8') ?></span>
</a>
<?php endforeach; ?>
</div>
</section>
<!-- 4. Blok SEO ringkas + H1 beranda (monokrom, selaras desain aplikasi) -->
<section class="rd-card" style="padding:14px 16px;">
  <h1 style="margin:0 0 6px;font-size:14.5px;font-weight:800;line-height:1.35;color:inherit;">RDCMC &mdash; Pulsa, Paket Data, PPOB &amp; Perlengkapan Smartphone</h1>
  <p style="margin:0;font-size:12.5px;line-height:1.55;opacity:0.82;">
    Layanan transaksi <a href="<?= toko_url('digital') ?>" style="color:inherit;text-decoration:underline;text-underline-offset:2px;">produk digital</a> seperti pulsa semua operator, paket data, e-wallet, token PLN, voucher game, hingga pembayaran tagihan BPJS, PDAM, internet, dan TV kabel dalam satu tempat. Tersedia juga katalog <a href="<?= toko_url('fisik') ?>" style="color:inherit;text-decoration:underline;text-underline-offset:2px;">perlengkapan smartphone</a> (charger, kabel data, headset, TWS, softcase, TG, powerbank) serta panduan lengkap di <a href="<?= page_url('blog') ?>" style="color:inherit;text-decoration:underline;text-underline-offset:2px;">blog RDCMC</a>.
  </p>
</section>
<?php break; } ?>
</main>
<script>
(() => {
const items = <?= json_encode($dasiItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const el = document.getElementById('rdDasiTicker');
if (!el || items.length < 2) return;
const iconEl    = document.getElementById('rdDasiIcon');
const titleEl   = document.getElementById('rdDasiTitle');
const excerptEl = document.getElementById('rdDasiExcerpt');
const duration  = parseInt(el.dataset.duration || '5500', 10);
let idx = 0;
let timer = null;
function showNext() {
idx = (idx + 1) % items.length;
const item = items[idx];
el.classList.add('is-switching');
setTimeout(() => {
el.href = item.url;
el.title = item.title;
iconEl.textContent = item.icon;
titleEl.textContent = item.title;
excerptEl.textContent = item.excerpt;
el.classList.remove('is-switching');
}, 320);
}
function start() {
if (!timer) timer = setInterval(showNext, duration);
}
function stop() {
clearInterval(timer);
timer = null;
}
el.addEventListener('mouseenter', stop);
el.addEventListener('mouseleave', start);
el.addEventListener('touchstart', stop, { passive: true });
el.addEventListener('touchend', start, { passive: true });
start();
})();
</script>