<?php
// Cegah HTTP 500 jika diakses langsung via /toko/ atau /toko/index.php
if (!function_exists('page_url') || !isset($products) || !isset($categories)) {
    header('Location: ../index.php?toko=all');
    exit;
}
$selCat = strtolower(trim((string)($_GET['toko'] ?? ($_GET['cat'] ?? 'all'))));
$searchQ = trim((string)($_GET['q'] ?? ''));

$catCounts = [];
foreach ($products as $pr) {
    $cSlug = strtolower(trim((string)($pr['category'] ?? '')));
    $catCounts[$cSlug] = ($catCounts[$cSlug] ?? 0) + 1;
}

$digitalCats = [];
$physicalCats = [];
$catBySlug = [];
foreach ($categories as $c) {
    $slug = strtolower(trim((string)($c['slug'] ?? '')));
    $catBySlug[$slug] = $c;
    if (!empty($c['is_physical'])) {
        $physicalCats[] = $c;
    } else {
        $digitalCats[] = $c;
    }
}

$shopProds = array_values(array_filter($products, function ($p) use ($selCat, $searchQ) {
    $pCat = strtolower(trim((string)($p['category'] ?? '')));
    $isPhys = !empty($p['is_physical']);
    if ($selCat === 'digital' && $isPhys) return false;
    if ($selCat === 'fisik' && !$isPhys) return false;
    if ($selCat !== 'all' && $selCat !== 'digital' && $selCat !== 'fisik' && $pCat !== $selCat) return false;
    if ($searchQ !== '') {
        $hay = strtolower((string)($p['name'] ?? '') . ' ' . $pCat . ' ' . (string)($p['code'] ?? ''));
        if (strpos($hay, strtolower($searchQ)) === false) return false;
    }
    return true;
}));

$rekCats = array_slice($digitalCats, 0, 4);
if (empty($rekCats)) {
    $rekCats = array_slice($categories, 0, 4);
}

$tilePalette = [
    'pulsa'    => 'linear-gradient(135deg,#2563eb,#3b82f6)',
    'data'     => 'linear-gradient(135deg,#0891b2,#06b6d4)',
    'ewallet'  => 'linear-gradient(135deg,#00880d,#10b981)',
    'pln'      => 'linear-gradient(135deg,#d97706,#f59e0b)',
    'game'     => 'linear-gradient(135deg,#5b21b6,#7c3aed)',
    'voucher'  => 'linear-gradient(135deg,#be185d,#ec4899)',
    'bpjs'     => 'linear-gradient(135deg,#047857,#10b981)',
    'pdam'     => 'linear-gradient(135deg,#0369a1,#0ea5e9)',
    'internet' => 'linear-gradient(135deg,#4338ca,#6366f1)',
    'tv'       => 'linear-gradient(135deg,#9333ea,#a855f7)',
    'fisik'    => 'linear-gradient(135deg,#ea580c,#f67938)',
];
$fallbackGrads = [
    'linear-gradient(135deg,#f67938,#ea580c)',
    'linear-gradient(135deg,#5b21b6,#7c3aed)',
    'linear-gradient(135deg,#00880d,#16a34a)',
    'linear-gradient(135deg,#2563eb,#3b82f6)',
];

$catUrlOf = function ($c) {
    $slug = strtolower(trim((string)($c['slug'] ?? '')));
    if ($slug === 'pulsa') return 'index.php?page=pulsa';
    if ($slug === 'data') return 'index.php?page=data';
    if (!empty($c['is_physical'])) return 'index.php?page=fisik&cat=' . urlencode($slug);
    return 'index.php?toko=' . urlencode($slug);
};

$pageHeading = 'Semua Toko';
if ($selCat === 'digital') {
    $pageHeading = 'Digital & PPOB';
} elseif ($selCat === 'fisik') {
    $pageHeading = 'Produk Fisik';
} elseif ($selCat !== 'all' && isset($catBySlug[$selCat])) {
    $pageHeading = (string)($catBySlug[$selCat]['name'] ?? ucfirst($selCat));
}
?>
<style>
.rd-cap-wrap,#header,.header-dasi,.header-jass,.rd-dasi-bar{display:none !important;}
html,body{max-width:100% !important;overflow-x:hidden !important}
.rd-tk-wrap,.rd-tk-wrap *{box-sizing:border-box;min-width:0}
.rd-tk-wrap{width:100%;max-width:520px;margin:0 auto;padding:12px 12px 92px;display:flex;flex-direction:column;gap:14px;overflow-x:hidden}
.rd-tk-top{display:flex;align-items:center;gap:10px;padding:4px 2px}
.rd-tk-back{width:38px;height:38px;border-radius:999px;border:1px solid rgba(91,33,182,.14);background:#fff;color:#18181b;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;font-size:19px;font-weight:700;box-shadow:0 2px 8px rgba(15,23,42,.06);flex:0 0 38px}
.rd-tk-title{margin:0;font-size:19px;font-weight:800;color:#18181b;letter-spacing:-.2px;flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.rd-tk-badge-dot{width:10px;height:10px;border-radius:999px;background:linear-gradient(135deg,#f67938,#5b21b6);flex:0 0 10px}
.rd-tk-search{width:100%;display:flex;align-items:center;gap:8px;height:44px;padding:0 14px;border-radius:999px;background:#fff;border:1.5px solid rgba(91,33,182,.14);box-shadow:0 2px 10px rgba(15,23,42,.04);box-sizing:border-box}
.rd-tk-search svg{width:18px;height:18px;color:#5b21b6;flex:0 0 18px}
.rd-tk-search input{flex:1;min-width:0;border:0;outline:0;background:transparent;font-size:14px;color:#18181b}
.rd-tk-search input::placeholder{color:#71717a}
.rd-tk-card{width:100%;background:#fff;border:1px solid rgba(15,23,42,.06);border-radius:20px;padding:14px;box-shadow:0 2px 12px rgba(15,23,42,.045);box-sizing:border-box}
.rd-tk-head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px}
.rd-tk-head h2{margin:0;font-size:15.5px;font-weight:800;color:#18181b;display:flex;align-items:center;gap:8px}
.rd-tk-accent{width:4px;height:16px;border-radius:999px;background:linear-gradient(180deg,#f67938,#5b21b6);display:inline-block}
.rd-tk-count{font-size:11.5px;font-weight:700;color:#5b21b6;background:rgba(91,33,182,.08);padding:3px 9px;border-radius:999px}
.rd-tk-grid{width:100%;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px 8px}
.rd-tk-tile{display:flex;flex-direction:column;align-items:center;gap:6px;text-decoration:none;color:inherit;position:relative}
.rd-tk-ico{width:52px;height:52px;border-radius:16px;display:flex;align-items:center;justify-content:center;color:#fff;box-shadow:0 4px 12px rgba(15,23,42,.10);position:relative;transition:transform .15s ease}
.rd-tk-tile:active .rd-tk-ico{transform:scale(.94)}
.rd-tk-ico svg{width:24px;height:24px;fill:currentColor}
.rd-tk-tag{position:absolute;bottom:-6px;left:50%;transform:translateX(-50%);background:#00880d;color:#fff;font-size:8.5px;font-weight:800;letter-spacing:.2px;padding:2px 6px;border-radius:999px;white-space:nowrap;border:1.5px solid #fff;box-shadow:0 2px 5px rgba(0,136,13,.25)}
.rd-tk-lbl{font-size:11.5px;font-weight:600;line-height:1.25;text-align:center;color:#27272a;max-width:100%;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin-top:2px}
.rd-tk-pills{width:100%;max-width:100%;display:flex;align-items:center;gap:8px;overflow-x:auto;overflow-y:hidden;-webkit-overflow-scrolling:touch;padding:2px 2px 4px;scrollbar-width:none}
.rd-tk-pills::-webkit-scrollbar{display:none}
.rd-tk-pill{flex:0 0 auto;padding:7px 14px;border-radius:999px;font-size:12.5px;font-weight:700;text-decoration:none;border:1.5px solid rgba(15,23,42,.10);background:#fff;color:#3f3f46;white-space:nowrap;transition:all .15s ease}
.rd-tk-pill.active{background:linear-gradient(135deg,#f67938,#ea580c);border-color:#ea580c;color:#fff;box-shadow:0 3px 10px rgba(246,121,56,.28)}
.rd-tk-pgrid{width:100%;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.rd-tk-pcard{display:flex;flex-direction:column;justify-content:space-between;gap:6px;padding:12px;border-radius:16px;background:#fafafa;border:1px solid rgba(15,23,42,.08);text-decoration:none;color:inherit;cursor:pointer;transition:border-color .15s,transform .12s}
.rd-tk-pcard:active{transform:scale(.98)}
.rd-tk-pcard:hover{border-color:#f67938}
.rd-tk-pname{font-size:13px;font-weight:700;color:#18181b;line-height:1.3}
.rd-tk-pmeta{font-size:10.5px;font-weight:600;color:#5b21b6}
.rd-tk-pmeta.is-phys{color:#ea580c}
.rd-tk-pprice{font-size:13.5px;font-weight:800;color:#00880d}
.rd-tk-pusd{font-size:10.5px;font-weight:600;color:#71717a;margin-left:3px}
.rd-tk-empty{grid-column:1/-1;text-align:center;font-size:13px;color:#71717a;padding:18px 8px}

/* Dark Mode support */
.dark-mode .rd-tk-back{background:#18181b;border-color:rgba(255,255,255,.14);color:#f4f4f5}
.dark-mode .rd-tk-title{color:#f4f4f5}
.dark-mode .rd-tk-search{background:#18181b;border-color:rgba(167,139,250,.28)}
.dark-mode .rd-tk-search svg{color:#c4b5fd}
.dark-mode .rd-tk-search input{color:#f4f4f5}
.dark-mode .rd-tk-search input::placeholder{color:#a1a1aa}
.dark-mode .rd-tk-card{background:#18181b;border-color:rgba(255,255,255,.08)}
.dark-mode .rd-tk-head h2{color:#f4f4f5}
.dark-mode .rd-tk-count{background:rgba(167,139,250,.18);color:#ddd6fe}
.dark-mode .rd-tk-tag{border-color:#18181b}
.dark-mode .rd-tk-lbl{color:#e4e4e7}
.dark-mode .rd-tk-pill{background:#18181b;border-color:rgba(255,255,255,.14);color:#d4d4d8}
.dark-mode .rd-tk-pill.active{background:linear-gradient(135deg,#f67938,#ea580c);border-color:#f67938;color:#fff}
.dark-mode .rd-tk-pcard{background:#202024;border-color:rgba(255,255,255,.08)}
.dark-mode .rd-tk-pname{color:#f4f4f5}
.dark-mode .rd-tk-pmeta{color:#c4b5fd}
.dark-mode .rd-tk-pmeta.is-phys{color:#fdba74}
.dark-mode .rd-tk-pprice{color:#4ade80}
.dark-mode .rd-tk-pusd{color:#a1a1aa}
</style>

<div class="rd-tk-wrap">
  <div class="rd-tk-top">
    <a class="rd-tk-back" href="<?= page_url('home') ?>" aria-label="Kembali ke Beranda">&larr;</a>
    <h1 class="rd-tk-title"><?= htmlspecialchars($pageHeading, ENT_QUOTES, 'UTF-8') ?></h1>
    <span class="rd-tk-badge-dot" aria-hidden="true"></span>
  </div>

  <form class="rd-tk-search" method="get" action="index.php" role="search">
    <input type="hidden" name="toko" value="<?= htmlspecialchars($selCat, ENT_QUOTES, 'UTF-8') ?>"/>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>
    </svg>
    <input id="rdTkSearch" type="search" name="q" value="<?= htmlspecialchars($searchQ, ENT_QUOTES, 'UTF-8') ?>" placeholder="Cari pulsa, paket data, game, produk..." autocomplete="off"/>
  </form>

  <?php if (!empty($rekCats) && $selCat === 'all'): ?>
  <section class="rd-tk-card">
    <div class="rd-tk-head">
      <h2><span class="rd-tk-accent"></span>Rekomendasi buatmu</h2>
      <span class="rd-tk-count">Hemat</span>
    </div>
    <div class="rd-tk-grid">
      <?php foreach ($rekCats as $idx => $c):
        $slug = strtolower(trim((string)($c['slug'] ?? '')));
        $bg = $tilePalette[$slug] ?? $fallbackGrads[$idx % count($fallbackGrads)];
        $icon = $catIcons[$slug] ?? ($catIcons['all'] ?? '');
      ?>
        <a class="rd-tk-tile" href="<?= $catUrlOf($c) ?>" data-tk-name="<?= htmlspecialchars(strtolower((string)($c['name'] ?? '') . ' ' . $slug), ENT_QUOTES, 'UTF-8') ?>">
          <div class="rd-tk-ico" style="background:<?= $bg ?>;">
            <?= $icon ?>
            <?php if ($idx < 2): ?><span class="rd-tk-tag">MURAH</span><?php endif; ?>
          </div>
          <span class="rd-tk-lbl"><?= htmlspecialchars((string)($c['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <nav class="rd-tk-pills" aria-label="Filter kategori">
    <a class="rd-tk-pill <?= $selCat === 'all' ? 'active' : '' ?>" href="index.php?toko=all">Semua</a>
    <a class="rd-tk-pill <?= $selCat === 'digital' ? 'active' : '' ?>" href="index.php?toko=digital">Digital &amp; PPOB</a>
    <?php if (!empty($physicalCats)): ?>
      <a class="rd-tk-pill <?= $selCat === 'fisik' ? 'active' : '' ?>" href="index.php?toko=fisik">Produk Fisik</a>
    <?php endif; ?>
    <?php foreach ($categories as $c):
      $slug = strtolower(trim((string)($c['slug'] ?? '')));
      if ($slug === 'fisik') continue;
    ?>
      <a class="rd-tk-pill <?= $selCat === $slug ? 'active' : '' ?>" href="<?= $catUrlOf($c) ?>">
        <?= htmlspecialchars((string)($c['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <?php if (!empty($digitalCats) && ($selCat === 'all' || $selCat === 'digital')): ?>
  <section class="rd-tk-card" data-tk-group="digital">
    <div class="rd-tk-head">
      <h2><span class="rd-tk-accent"></span>Digital &amp; PPOB</h2>
      <span class="rd-tk-count"><?= count($digitalCats) ?> layanan</span>
    </div>
    <div class="rd-tk-grid">
      <?php foreach ($digitalCats as $idx => $c):
        $slug = strtolower(trim((string)($c['slug'] ?? '')));
        $bg = $tilePalette[$slug] ?? $fallbackGrads[$idx % count($fallbackGrads)];
        $icon = $catIcons[$slug] ?? ($catIcons['all'] ?? '');
      ?>
        <a class="rd-tk-tile" href="<?= $catUrlOf($c) ?>" data-tk-name="<?= htmlspecialchars(strtolower((string)($c['name'] ?? '') . ' ' . $slug), ENT_QUOTES, 'UTF-8') ?>">
          <div class="rd-tk-ico" style="background:<?= $bg ?>;">
            <?= $icon ?>
            <?php if ($slug === 'pulsa' || $slug === 'game'): ?><span class="rd-tk-tag">POPULER</span><?php endif; ?>
          </div>
          <span class="rd-tk-lbl"><?= htmlspecialchars((string)($c['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if (!empty($physicalCats) && ($selCat === 'all' || $selCat === 'fisik')): ?>
  <section class="rd-tk-card" data-tk-group="fisik">
    <div class="rd-tk-head">
      <h2><span class="rd-tk-accent"></span>Produk Fisik &amp; COD</h2>
      <span class="rd-tk-count"><?= count($physicalCats) ?> kategori</span>
    </div>
    <div class="rd-tk-grid">
      <?php foreach ($physicalCats as $idx => $c):
        $slug = strtolower(trim((string)($c['slug'] ?? '')));
        $bg = $tilePalette[$slug] ?? 'linear-gradient(135deg,#ea580c,#f67938)';
        $icon = $catIcons[$slug] ?? ($catIcons['all'] ?? '');
      ?>
        <a class="rd-tk-tile" href="<?= $catUrlOf($c) ?>" data-tk-name="<?= htmlspecialchars(strtolower((string)($c['name'] ?? '') . ' ' . $slug), ENT_QUOTES, 'UTF-8') ?>">
          <div class="rd-tk-ico" style="background:<?= $bg ?>;">
            <?= $icon ?>
            <span class="rd-tk-tag" style="background:#ea580c;">COD</span>
          </div>
          <span class="rd-tk-lbl"><?= htmlspecialchars((string)($c['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="rd-tk-card">
    <div class="rd-tk-head">
      <h2><span class="rd-tk-accent"></span><?= $selCat === 'all' ? 'Daftar Produk' : 'Produk: ' . htmlspecialchars($pageHeading, ENT_QUOTES, 'UTF-8') ?></h2>
      <span class="rd-tk-count" id="rdTkProdCnt"><?= count($shopProds) ?> item</span>
    </div>
    <div class="rd-tk-pgrid" id="rdTkProdGrid">
      <?php if (empty($shopProds)): ?>
        <div class="rd-tk-empty">Belum ada produk yang cocok di kategori ini.</div>
      <?php else: ?>
        <?php foreach ($shopProds as $p):
          $pCat = strtolower(trim((string)($p['category'] ?? '')));
          $isPhys = !empty($p['is_physical']);
          if ($pCat === 'pulsa') {
              $prodUrl = 'index.php?page=pulsa';
          } elseif ($pCat === 'data') {
              $prodUrl = 'index.php?page=data';
          } elseif ($isPhys) {
              $prodUrl = 'index.php?page=fisik&pick=' . urlencode((string)($p['code'] ?? ''));
          } else {
              $prodUrl = 'index.php?page=home&pick=' . urlencode((string)($p['code'] ?? ''));
          }
        ?>
          <a class="rd-tk-pcard" href="<?= $prodUrl ?>" data-tk-prod="<?= htmlspecialchars(strtolower((string)($p['name'] ?? '') . ' ' . $pCat . ' ' . (string)($p['code'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
            <div>
              <div class="rd-tk-pname"><?= htmlspecialchars((string)($p['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
              <div class="rd-tk-pmeta <?= $isPhys ? 'is-phys' : '' ?>">
                <?= $isPhys ? 'Fisik (' . (int)($p['weight_gram'] ?? 0) . 'g) &bull; COD' : ucfirst($pCat ?: 'Digital') ?>
              </div>
            </div>
            <div>
              <span class="rd-tk-pprice">Rp<?= number_format((int)($p['price_idr'] ?? 0), 0, ',', '.') ?></span>
              <span class="rd-tk-pusd">($<?= number_format((float)($p['price_usd'] ?? 0), 2) ?>)</span>
            </div>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>
</div>

<script>
(function(){
  var inp = document.getElementById('rdTkSearch');
  if (!inp) return;
  inp.addEventListener('input', function(){
    var q = (this.value || '').trim().toLowerCase();
    document.querySelectorAll('[data-tk-name]').forEach(function(el){
      var m = !q || el.getAttribute('data-tk-name').indexOf(q) !== -1;
      el.style.display = m ? '' : 'none';
    });
    var visible = 0;
    document.querySelectorAll('[data-tk-prod]').forEach(function(el){
      var m = !q || el.getAttribute('data-tk-prod').indexOf(q) !== -1;
      el.style.display = m ? '' : 'none';
      if (m) visible++;
    });
    var cnt = document.getElementById('rdTkProdCnt');
    if (cnt) cnt.textContent = visible + ' item';
  });
})();
</script>