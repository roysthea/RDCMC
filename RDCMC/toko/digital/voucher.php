<?php
/**
 * toko/digital/voucher.php — Voucher Digital (RDCMC)
 * Support 2 mode panggil tanpa header ganda:
 * 1) Langsung: https://rdcmc.my.id/toko/digital/voucher.php
 * 2) Via index: https://rdcmc.my.id/index.php?toko=voucher
 * Menggunakan CSS inc/head.php (root.css, style.css, cs-pelengkap.css) — tanpa inline style.
 */
declare(strict_types=1);

$isStandalone = !defined('RD_IN_INDEX');
if ($isStandalone) {
    $rootDir = dirname(__DIR__, 2);
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (file_exists($rootDir . '/config.php')) {
        require_once $rootDir . '/config.php';
    }
    $settings = [];
    if (isset($pdo) && $pdo instanceof PDO) {
        try {
            foreach ($pdo->query("SELECT `key`, `value` FROM site_settings")->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $settings[$row['key']] = (string)$row['value'];
            }
        } catch (Throwable $e) {}
    }
    $siteTitle = $settings['site_title'] ?? 'RDCMC';
    $siteDesc  = $settings['site_desc']  ?? 'Google Play, Steam, Spotify, Netflix, dan voucher belanja digital.';
    $pageName  = 'Voucher Digital';
    $page      = 'voucher';
    $toko      = 'voucher';
    $bodyClass = 'roysthea-page';
    if (!function_exists('page_url')) {
        function page_url(string $pg): string {
            return $pg === 'home' ? '/index.php' : '/index.php?page=' . urlencode($pg);
        }
    }
    if (!function_exists('toko_url')) {
        function toko_url(string $tk): string {
            $direct = ['pulsa','data','ewallet','pln','game','voucher','bpjs'];
            return in_array($tk, $direct, true) ? '/toko/digital/' . $tk . '.php' : '/index.php?toko=' . urlencode($tk);
        }
    }
}

$pageProviders = [
    'gplay' => 'Google Play',
    'steam' => 'Steam',
    'spotify' => 'Spotify',
    'netflix' => 'Netflix',
    'alfamart' => 'Alfamart',
];
$selectedProv = strtolower(trim((string)($_GET['p'] ?? 'gplay')));
if (!isset($pageProviders[$selectedProv])) { $selectedProv = 'gplay'; }

// Nominal default selalu GENAP (2 kolom)
$pageItems = [
    ['code' => 'VC10', 'label' => '10rb', 'note' => 'Kode', 'price' => 11500, 'usd' => '0.72'],
    ['code' => 'VC20', 'label' => '20rb', 'note' => 'Kode', 'price' => 21500, 'usd' => '1.34'],
    ['code' => 'VC50', 'label' => '50rb', 'note' => 'Kode', 'price' => 51500, 'usd' => '3.22'],
    ['code' => 'VC100', 'label' => '100rb', 'note' => 'Kode', 'price' => 101500, 'usd' => '6.34'],
    ['code' => 'VC150', 'label' => '150rb', 'note' => 'Kode', 'price' => 151500, 'usd' => '9.47'],
    ['code' => 'VC200', 'label' => '200rb', 'note' => 'Kode', 'price' => 201500, 'usd' => '12.59'],
    ['code' => 'VC300', 'label' => '300rb', 'note' => 'Kode', 'price' => 301500, 'usd' => '18.84'],
    ['code' => 'VC500', 'label' => '500rb', 'note' => 'Kode', 'price' => 501500, 'usd' => '31.34'],
];

// Ambil dari DB products jika tersedia, tetap dijaga genap
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $stmt = $pdo->query("SELECT code, name, price_idr, price_usd FROM products WHERE LOWER(category) IN ('voucher') ORDER BY price_idr ASC");
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        if (count($rows) >= 2) {
            $dbItems = [];
            foreach ($rows as $r) {
                $dbItems[] = [
                    'code'  => (string)$r['code'],
                    'label' => (string)$r['name'],
                    'note'  => 'Instan',
                    'price' => (int)$r['price_idr'],
                    'usd'   => number_format((float)($r['price_usd'] ?? ((int)$r['price_idr'] / 16000)), 2, '.', ''),
                ];
            }
            if (count($dbItems) % 2 !== 0) {
                array_pop($dbItems);
            }
            if (!empty($dbItems)) {
                $pageItems = $dbItems;
            }
        }
    } catch (Throwable $e) {}
}

$presetTarget = trim((string)($_GET['no'] ?? ''));

if ($isStandalone) {
    include $rootDir . '/inc/head.php';
    include $rootDir . '/inc/topbar.php';
    echo '<div class="header-dasi"><div class="rd-dasi-head"><div class="rd-dasi-title">Voucher Digital & Streaming</div><p class="rd-dasi-excerpt">Google Play, Steam, Spotify, Netflix, dan voucher belanja digital.</p></div></div>';
    echo '<div class="header-jass" aria-hidden="true"></div>';
    echo '<main class="mp-container rd-home-main">';
}
?>
<div class="gp-wrap">
  <div class="gp-topbar">
    <div class="gp-topbar-left">
      <a class="gp-back" href="/index.php" title="Kembali ke Beranda">&larr;</a>
      <h1 class="gp-title">Voucher Digital</h1>
    </div>
    <a class="gp-pill-btn" href="/toko/digital/game.php">Game</a>
  </div>

  <div class="gp-card">
      <div class="gp-recent-title">Pilih Layanan</div>
      <div class="gp-recent-row" id="rdProviderRow">
        <?php foreach ($pageProviders as $pk => $pv): ?>
          <button type="button"
                  class="gp-recent-pill <?= $selectedProv === $pk ? 'rd-btn-primary' : '' ?>"
                  data-prov="<?= htmlspecialchars($pk, ENT_QUOTES, 'UTF-8') ?>"
                  data-prov-name="<?= htmlspecialchars($pv, ENT_QUOTES, 'UTF-8') ?>">
            <span class="gp-recent-dot"><?= htmlspecialchars(strtoupper(substr($pv, 0, 2)), ENT_QUOTES, 'UTF-8') ?></span>
            <span><?= htmlspecialchars($pv, ENT_QUOTES, 'UTF-8') ?></span>
          </button>
        <?php endforeach; ?>
      </div>

    <div class="gp-phone-row">
      <div class="gp-phone-box">
        <div class="gp-phone-fields">
          <div class="gp-phone-label" id="rdTargetLabel">Nomor HP / Email Penerima</div>
          <input class="gp-phone-input" id="rdTargetInput" type="text" inputmode="text"
                 placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($presetTarget, ENT_QUOTES, 'UTF-8') ?>"/>
        </div>
        <span class="gp-op-badge" id="rdBadge">GP</span>
      </div>
      <button class="gp-contact-btn" type="button" onclick="document.getElementById('rdTargetInput').focus()" title="Isi Data">
        <span class="gp-contact-ico">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8V21h19.2v-1.8c0-3.2-6.4-4.8-9.6-4.8z"/>
          </svg>
        </span>
        <span>Isi</span>
      </button>
    </div>

    <a class="gp-postpaid" href="/toko/digital/game.php">
      <span>Butuh top-up diamond game? Klik di sini</span>
      <span aria-hidden="true">&rarr;</span>
    </a>

    <div class="gp-recent-title">Riwayat tujuan terakhir</div>
    <div class="gp-recent-row" id="rdRecentRow"></div>

    <div class="gp-info-strip">
      Kode voucher terkirim cepat &bull; Bayar via QRIS / Tripay (IDR) atau PayPal (USD)
    </div>
  </div>

  <div class="gp-nom-grid" id="rdNomGrid">
    <?php foreach ($pageItems as $item): ?>
      <button type="button" class="gp-nom-card"
              data-code="<?= htmlspecialchars($item['code'], ENT_QUOTES, 'UTF-8') ?>"
              data-label="<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>"
              data-price="<?= (int)$item['price'] ?>">
        <div class="gp-nom-top">
          <span class="gp-nom-val"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
          <span class="gp-nom-days"><?= htmlspecialchars($item['note'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="gp-nom-price">Rp<?= number_format((int)$item['price'], 0, ',', '.') ?></div>
        <div class="gp-nom-usd">&approx; $<?= htmlspecialchars($item['usd'], ENT_QUOTES, 'UTF-8') ?></div>
      </button>
    <?php endforeach; ?>
  </div>
</div>

<script>
(function () {
  const input = document.getElementById('rdTargetInput');
  const label = document.getElementById('rdTargetLabel');
  const badge = document.getElementById('rdBadge');
  const recentRow = document.getElementById('rdRecentRow');
  const provBtns = document.querySelectorAll('#rdProviderRow button[data-prov]');
  const cards = document.querySelectorAll('#rdNomGrid .gp-nom-card');

  const IS_PHONE = false;
  const NUM_ONLY = false;
  const STORAGE_KEY = 'rdcmc_recent_voucher';
  const PAGE_TITLE = 'Voucher Digital';
  let activeProv = <?= json_encode($selectedProv !== '' ? ($pageProviders[$selectedProv] ?? '') : '') ?>;
  let activeKey  = <?= json_encode($selectedProv) ?>;

  function detectPrefix(num) {
    const p4 = num.slice(0, 4);
    const rules = [
      ['TSEL', 'Telkomsel', ['0811','0812','0813','0821','0822','0823','0852','0853']],
      ['BYU',  'by.U',      ['0851']],
      ['IM3',  'Indosat',   ['0814','0815','0816','0855','0856','0857','0858']],
      ['XL',   'XL Axiata', ['0817','0818','0819','0859','0877','0878']],
      ['AXIS', 'AXIS',      ['0831','0832','0833','0838']],
      ['TRI',  'Tri (3)',   ['0895','0896','0897','0898','0899']],
      ['SF',   'Smartfren', ['0881','0882','0883','0884','0885','0886','0887','0888','0889']],
    ];
    for (const [tag, name, list] of rules) {
      if (list.includes(p4)) return { tag, name };
    }
    return null;
  }

  function getRecent() {
    try {
      const a = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
      return Array.isArray(a) ? a : [];
    } catch (e) { return []; }
  }

  function saveRecent(val) {
    if (val.length < 4) return;
    let a = getRecent().filter(x => x !== val);
    a.unshift(val);
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(a.slice(0, 6))); } catch (e) {}
  }

  function renderRecent() {
    const a = getRecent();
    recentRow.innerHTML = '';
    if (!a.length) {
      const hint = document.createElement('span');
      hint.className = 'gp-nom-days';
      hint.textContent = 'Belum ada riwayat — otomatis tersimpan saat lanjut order.';
      recentRow.appendChild(hint);
      return;
    }
    a.forEach(val => {
      const chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'gp-recent-pill';
      const tag = IS_PHONE ? ((detectPrefix(val) || { tag: 'HP' }).tag) : 'GP';
      chip.innerHTML = '<span class="gp-recent-dot">' + tag + '</span><span>' + val + '</span>';
      chip.addEventListener('click', function () { input.value = val; updateUI(); });
      recentRow.appendChild(chip);
    });
  }

  function updateUI() {
    if (NUM_ONLY) {
      const cleaned = String(input.value || '').replace(/[^0-9]/g, '');
      if (input.value !== cleaned) input.value = cleaned;
    }
    if (IS_PHONE) {
      const op = detectPrefix(String(input.value || ''));
      badge.textContent = op ? op.tag : 'GP';
      label.textContent = op ? op.name : 'Nomor HP / Email Penerima';
    }
  }

  provBtns.forEach(btn => {
    btn.addEventListener('click', function () {
      provBtns.forEach(b => b.classList.remove('rd-btn-primary'));
      btn.classList.add('rd-btn-primary');
      activeKey = btn.dataset.prov;
      activeProv = btn.dataset.provName;
      badge.textContent = activeProv.slice(0, 5).toUpperCase();
      label.textContent = 'Nomor HP / Email Penerima (' + activeProv + ')';
    });
  });

  input.addEventListener('input', updateUI);

  cards.forEach(card => {
    card.addEventListener('click', function () {
      const val = String(input.value || '').trim();
      if (val.length < 4) {
        alert('Isi Nomor HP / Email Penerima dulu ya.');
        input.focus();
        return;
      }
      saveRecent(val);
      const layanan = activeProv ? (PAGE_TITLE + ' ' + activeProv) : (IS_PHONE && detectPrefix(val) ? PAGE_TITLE + ' ' + detectPrefix(val).tag : PAGE_TITLE);
      const url = '/toko/cekout.php?layanan=' + encodeURIComponent(layanan)
        + '&kode=' + encodeURIComponent(card.dataset.code)
        + '&nominal=' + encodeURIComponent(card.dataset.label)
        + '&tujuan=' + encodeURIComponent(val)
        + '&harga=' + encodeURIComponent(card.dataset.price)
        + '&kembali=' + encodeURIComponent('digital/voucher.php?no=' + val + (activeKey ? '&p=' + activeKey : ''));
      window.location.href = url;
    });
  });

  renderRecent();
  updateUI();
})();
</script>
<?php
if ($isStandalone) {
    echo '</main>';
    include $rootDir . '/inc/footer.php';
}
?>
