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
      <a class="rd-hdr-logo" href="<?= page_url('home') ?>" title="<?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?>">
<img src="asset/icons/rd.png" alt="RD" width="22" height="22" style="width:22px;height:22px;object-fit:contain;border-radius:999px;display:block;"/>
        <span class="rd-hdr-brand">ROYSTHEA<b>77</b></span>
      </a>

      <a class="rd-hdr-scan" href="<?= function_exists('toko_url') ? toko_url('all') : page_url('home') ?>" aria-label="Scan QR" title="Scan QR">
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
// Ambil artikel blog acak untuk pita ungu (header-dasi)
$dasiItems = [];
try {
$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
$randFn = ($driver === 'sqlite') ? 'RANDOM()' : 'RAND()';
$posts = [];
try {
$posts = $pdo->query("SELECT title, slug, content FROM posts ORDER BY {$randFn} LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
$posts = $pdo->query("SELECT title, slug FROM posts ORDER BY {$randFn} LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);
}
foreach ($posts as $p) {
$title = trim((string)($p['title'] ?? ''));
if ($title === '') continue;
$plain = trim((string)preg_replace('/\s+/', ' ', strip_tags((string)($p['content'] ?? ''))));
$excerpt = $plain !== ''
? mb_strimwidth($plain, 0, 62, '....', 'UTF-8')
: trim((string)($tickerText ?? 'Selamat datang di Roysthea digital....'));
$lower = mb_strtolower($title, 'UTF-8');
if (preg_match('/promo|diskon|murah|cashback|hemat/', $lower)) {
$icon = '🔥';
} elseif (preg_match('/game|diamond|voucher|top\s?up|ff|mlbb|pubg/', $lower)) {
$icon = '🎮';
} elseif (preg_match('/pulsa|paket|data|kuota|token|listrik|pln/', $lower)) {
$icon = '📱';
} elseif (preg_match('/tips|cara|panduan|tutorial/', $lower)) {
$icon = '💡';
} elseif (preg_match('/update|baru|fitur|rilis/', $lower)) {
$icon = '🚀';
} elseif (preg_match('/selamat\s?datang|info|pengumuman|penting/', $lower)) {
$icon = '📌';
} else {
$icon = '📰';
}
$dasiItems[] = [
'icon'    => $icon,
'title'   => $title,
'excerpt' => $excerpt,
'url'     => 'index.php?page=blog&post=' . urlencode((string)($p['slug'] ?? '')),
];
}
} catch (Throwable $e) {}
if (empty($dasiItems)) {
$dasiItems[] = [
'icon'    => '📌',
'title'   => 'Selamat datang',
'excerpt' => 'Selamat datang di Roysthea digital....',
'url'     => page_url('blog'),
];
}
$firstDasi = $dasiItems[0];
?>
<div class="header-dasi rd-dasi-bar">
<a id="rdDasiTicker"
class="rd-dasi-rand"
data-duration="5000"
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
if ($toko === 'pulsa') { include __DIR__ . '/../toko/pulsa.php'; }
elseif ($toko === 'data') { include __DIR__ . '/../toko/data.php'; }
elseif ($toko === 'fisik') { include __DIR__ . '/../toko/fisik.php'; }
else { include __DIR__ . '/../toko/index.php'; }
} else switch ($page) {
case 'pulsa': include __DIR__ . '/../toko/pulsa.php'; break;
case 'data': include __DIR__ . '/../toko/data.php'; break;
case 'fisik': include __DIR__ . '/../toko/fisik.php'; break;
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
// Kategori 3x4 (maks 11 kategori + 1 slot "Semua" di kanan bawah)
$defaultTiles = [
['slug' => 'pulsa',       'name' => 'Pulsa',        'url' => toko_url('pulsa')],
['slug' => 'data',        'name' => 'Data',         'url' => toko_url('data')],
['slug' => 'pln',         'name' => 'PLN',          'url' => toko_url('pln')],
['slug' => 'ewallet',     'name' => 'E-Wallet',     'url' => toko_url('ewallet')],
['slug' => 'game',        'name' => 'Game',         'url' => toko_url('game')],
['slug' => 'voucher',     'name' => 'Voucher',      'url' => toko_url('voucher')],
['slug' => 'bpjs',        'name' => 'BPJS',         'url' => toko_url('bpjs')],
['slug' => 'pdam',        'name' => 'PDAM',         'url' => toko_url('pdam')],
['slug' => 'internet',    'name' => 'Internet',     'url' => toko_url('internet')],
['slug' => 'tv',          'name' => 'TV Kabel',     'url' => toko_url('tv')],
['slug' => 'fisik',       'name' => 'Produk Fisik', 'url' => toko_url('fisik')],
];
$gridCategories = [];
if (!empty($categories) && is_array($categories)) {
foreach (array_slice($categories, 0, 11) as $cat) {
$slug = (string)($cat['slug'] ?? 'shop');
$name = (string)($cat['name'] ?? ucfirst($slug));
if ($slug === 'pulsa')     $url = toko_url('pulsa');
elseif ($slug === 'data')  $url = toko_url('data');
elseif ($slug === 'fisik' || !empty($cat['is_physical'])) $url = toko_url('fisik');
else                       $url = toko_url($slug);
$gridCategories[] = [
'slug' => $slug,
'name' => $name,
'url'  => $url,
'icon' => $catIcons[$slug] ?? ($catIcons['all'] ?? ''),
];
}
}
if (count($gridCategories) < 11) {
$used = array_map(fn($c) => mb_strtolower($c['slug'], 'UTF-8'), $gridCategories);
foreach ($defaultTiles as $def) {
if (count($gridCategories) >= 11) break;
if (in_array($def['slug'], $used, true)) continue;
$gridCategories[] = [
'slug' => $def['slug'],
'name' => $def['name'],
'url'  => $def['url'],
'icon' => $catIcons[$def['slug']] ?? ($catIcons['all'] ?? ''),
];
}
}
// Ambil maksimal 8 produk fisik dari $products yang sudah dimuat index.php (is_physical == 1)
$fisikItems = [];
if (!empty($products) && is_array($products)) {
foreach ($products as $p) {
if (empty($p['is_physical'])) continue;
$price = (int)($p['price_idr'] ?? 0);
$priceLabel = $price >= 1000
? 'Rp ' . rtrim(rtrim(number_format($price / 1000, 1, ',', '.'), '0'), ',') . 'rb'
: 'Rp ' . number_format($price, 0, ',', '.');
$fisikItems[] = [
'name'  => (string)($p['name'] ?? 'Produk'),
'price' => $priceLabel,
'url'   => toko_url('fisik') . '&id=' . (int)($p['id'] ?? 0),
];
if (count($fisikItems) >= 8) break;
}
}
if (empty($fisikItems)) {
$fisikItems = [
['name' => 'Kaos Polos', 'price' => 'Rp 55rb',  'url' => toko_url('fisik')],
['name' => 'Hoodie',     'price' => 'Rp 120rb', 'url' => toko_url('fisik')],
['name' => 'Topi',       'price' => 'Rp 35rb',  'url' => toko_url('fisik')],
['name' => 'Tas',        'price' => 'Rp 85rb',  'url' => toko_url('fisik')],
['name' => 'Powerbank',  'price' => 'Rp 110rb', 'url' => toko_url('fisik')],
['name' => 'Earphone',   'price' => 'Rp 45rb',  'url' => toko_url('fisik')],
['name' => 'Charger',    'price' => 'Rp 40rb',  'url' => toko_url('fisik')],
['name' => 'Casing HP',  'price' => 'Rp 25rb',  'url' => toko_url('fisik')],
];
}
?>
<!-- 1. Kategori & Produk (Grid 3x4, tombol Semua di kanan bawah) -->
<section class="rd-card">
<div class="rd-card-head">
<h2>Kategori &amp; Produk</h2>
<a class="rd-head-chevron" href="<?= toko_url('all') ?>" aria-label="Lihat semua kategori">&rsaquo;</a>
</div>
<div class="rd-cat-grid">
<?php foreach ($gridCategories as $item): ?>
<a class="rd-cat-item" data-slug="<?= htmlspecialchars($item['slug'], ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>">
<span class="rd-cat-icon"><?= $item['icon'] ?></span>
<span class="rd-cat-label"><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></span>
</a>
<?php endforeach; ?>
<a class="rd-cat-item rd-cat-all" data-slug="all" href="<?= toko_url('all') ?>">
<span class="rd-cat-icon"><?= $catIcons['all'] ?? '' ?></span>
<span class="rd-cat-label">Semua</span>
</a>
</div>
</section>
<!-- 2. Spesial cuma buat kamu -->
<section class="rd-special-section">
<h2 class="rd-section-title">Spesial cuma buat kamu</h2>
<div class="rd-special-grid">
<a class="rd-special-card" href="<?= toko_url('all') ?>">
<div class="rd-special-top">
<span class="rd-special-icon rd-ico-paypal" aria-hidden="true">
<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a13 13 0 0 1 3.5 9A13 13 0 0 1 12 21a13 13 0 0 1-3.5-9A13 13 0 0 1 12 3z"/>
</svg>
</span>
<span class="rd-mini-chevron" aria-hidden="true">&rsaquo;</span>
</div>
<div class="rd-special-title">Ambil GRATIS Biaya</div>
<div class="rd-special-sub">Pembayaran PayPal (USD)</div>
</a>
<a class="rd-special-card" href="<?= toko_url('pulsa') ?>">
<div class="rd-special-top">
<span class="rd-special-icon rd-ico-qris" aria-hidden="true">
<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/>
<rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h3v3h-3zM20 14v6h-3"/>
</svg>
</span>
<span class="rd-mini-chevron" aria-hidden="true">&rsaquo;</span>
</div>
<div class="rd-special-title">Transaksi Online</div>
<div class="rd-special-sub">QRIS &amp; Tripay 24 Jam</div>
</a>
</div>
</section>
<!-- 3. Produk Fisik (Grid 2x4) -->
<section class="rd-card rd-fisik-card">
<div class="rd-card-head">
<h2>Produk Fisik</h2>
<a class="rd-head-chevron" href="<?= toko_url('fisik') ?>" aria-label="Lihat semua produk fisik">&rsaquo;</a>
</div>
<div class="rd-fisik-grid">
<?php foreach ($fisikItems as $fp): ?>
<a class="rd-fisik-item" href="<?= htmlspecialchars($fp['url'], ENT_QUOTES, 'UTF-8') ?>">
<div class="rd-fisik-thumb" aria-hidden="true">
<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
<polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>
</svg>
</div>
<div class="rd-fisik-name"><?= htmlspecialchars($fp['name'], ENT_QUOTES, 'UTF-8') ?></div>
<div class="rd-fisik-price"><?= htmlspecialchars($fp['price'], ENT_QUOTES, 'UTF-8') ?></div>
</a>
<?php endforeach; ?>
</div>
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
const duration  = parseInt(el.dataset.duration || '5000', 10);
let lastIndex = 0;
let timer = null;
function showRandom() {
let nextIndex = lastIndex;
while (nextIndex === lastIndex) {
nextIndex = Math.floor(Math.random() * items.length);
}
lastIndex = nextIndex;
const item = items[nextIndex];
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
if (!timer) timer = setInterval(showRandom, duration);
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