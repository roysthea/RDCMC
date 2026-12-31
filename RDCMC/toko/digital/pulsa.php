<?php
/**
 * toko/digital/pulsa.php — Pulsa (RDCMC)
 * Support 2 mode panggil tanpa header ganda:
 * 1) Langsung: https://rdcmc.my.id/toko/digital/pulsa.php
 * 2) Via index: https://rdcmc.my.id/index.php?toko=pulsa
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
    $siteDesc  = $settings['site_desc']  ?? 'Isi ulang pulsa instan, deteksi prefix otomatis, bayar QRIS/Tripay/PayPal.';
    $pageName  = 'Pulsa';
    $page      = 'pulsa';
    $toko      = 'pulsa';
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

$pageProviders = [];
$selectedProv = '';

// Sampul acak assets/sampul/1.gif sampai 7.gif
$rdSampul = '/assets/sampul/' . random_int(1, 7) . '.gif';

// Deteksi promo pembelian pertama: potongan 3/4 (diskon 75%, bayar 25% dari harga normal)
$isFirstPurchase = true;
if (!empty($_SESSION['rdcmc_has_purchased']) || (isset($_COOKIE['rdcmc_first_done']) && $_COOKIE['rdcmc_first_done'] === '1')) {
    $isFirstPurchase = false;
} elseif (isset($pdo) && $pdo instanceof PDO) {
    $uid = (int)($_SESSION['user_id'] ?? $_SESSION['member_id'] ?? 0);
    if ($uid > 0) {
        try {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status NOT IN ('cancelled','expired','CL')");
            $chk->execute([$uid]);
            if ((int)$chk->fetchColumn() > 0) {
                $isFirstPurchase = false;
            }
        } catch (Throwable $e) {
            // abaikan jika struktur tabel orders berbeda
        }
    }
}

// 10 blok nominal default (5 baris x 2 kolom)
$defaultItems = [
    ['code' => 'P5',   'label' => '5rb',   'note' => '7 hari',  'price' => 6900],
    ['code' => 'P10',  'label' => '10rb',  'note' => '15 hari', 'price' => 12000],
    ['code' => 'P12',  'label' => '12rb',  'note' => '15 hari', 'price' => 13400],
    ['code' => 'P15',  'label' => '15rb',  'note' => '20 hari', 'price' => 16200],
    ['code' => 'P20',  'label' => '20rb',  'note' => '30 hari', 'price' => 21100],
    ['code' => 'P25',  'label' => '25rb',  'note' => '30 hari', 'price' => 26200],
    ['code' => 'P30',  'label' => '30rb',  'note' => '30 hari', 'price' => 31000],
    ['code' => 'P40',  'label' => '40rb',  'note' => '30 hari', 'price' => 41000],
    ['code' => 'P50',  'label' => '50rb',  'note' => '30 hari', 'price' => 50500],
    ['code' => 'P100', 'label' => '100rb', 'note' => '30 hari', 'price' => 99500],
];

// Ambil dari DB products; jika jumlahnya < 10, lengkapi otomatis dari default agar SELALU 10 blok
$pageItems = $defaultItems;
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $stmt = $pdo->query("SELECT code, name, price_idr FROM products WHERE LOWER(category) IN ('pulsa') ORDER BY price_idr ASC LIMIT 10");
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        if (!empty($rows)) {
            $merged = [];
            $seenNom = [];
            foreach ($rows as $r) {
                $name = (string)$r['name'];
                $numKey = '';
                if (preg_match('/(\d{1,3})\s*(?:[.,]000|000|rb|k)/i', $name, $m)) {
                    $numKey = $m[1];
                }
                if ($numKey !== '') {
                    $seenNom[$numKey] = true;
                }
                $merged[] = [
                    'code'  => (string)$r['code'],
                    'label' => $name,
                    'note'  => 'Instan',
                    'price' => (int)$r['price_idr'],
                ];
            }
            foreach ($defaultItems as $def) {
                if (count($merged) >= 10) {
                    break;
                }
                $defKey = '';
                if (preg_match('/(\d{1,3})/', $def['label'], $m)) {
                    $defKey = $m[1];
                }
                if ($defKey !== '' && isset($seenNom[$defKey])) {
                    continue;
                }
                $merged[] = $def;
            }
            usort($merged, static fn(array $a, array $b): int => $a['price'] <=> $b['price']);
            if (count($merged) > 10) {
                $merged = array_slice($merged, 0, 10);
            }
            if (count($merged) % 2 !== 0) {
                array_pop($merged);
            }
            $pageItems = $merged;
        }
    } catch (Throwable $e) {}
}

$presetTarget = trim((string)($_GET['no'] ?? ''));

if ($isStandalone) {
    include $rootDir . '/inc/header.php';
    include $rootDir . '/inc/topbar.php';
    echo '<div class="header-dasi rd-sampul-hero" style="background-image:url(\'' . htmlspecialchars($rdSampul, ENT_QUOTES, 'UTF-8') . '\');">'
       . '<div class="rd-dasi-head">'
       . '<div class="rd-dasi-title">Pulsa All Operator</div>'
       . '<p class="rd-dasi-excerpt">Isi ulang pulsa instan semua operator, proses otomatis 24 jam.</p>'
       . '</div></div>';
    echo '<div class="header-jass" aria-hidden="true"></div>';
    echo '<main class="mp-container rd-home-main">';
}
?>
<div class="gp-wrap">
  <div class="gp-topbar">
    <div class="gp-topbar-left">
      <a class="gp-back" href="/index.php" title="Kembali ke Beranda">&larr;</a>
      <h1 class="gp-title">Pulsa</h1>
    </div>
  </div>

  <div class="gp-card">
    <div class="gp-phone-row">
      <div class="gp-phone-box">
        <div class="gp-phone-fields">
          <div class="gp-phone-label" id="rdTargetLabel">Nomor HP Tujuan</div>
          <input class="gp-phone-input" id="rdTargetInput" type="tel" inputmode="numeric"
                 placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($presetTarget, ENT_QUOTES, 'UTF-8') ?>"/>
        </div>
        <span class="gp-op-badge" id="rdBadge">HP</span>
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

    <a class="gp-postpaid" href="/toko/digital/data.php">
      <span>Butuh paket data atau kuota? Klik di sini</span>
      <span aria-hidden="true">&rarr;</span>
    </a>

    <div class="gp-recent-title">Riwayat tujuan terakhir</div>
    <div class="gp-recent-row" id="rdRecentRow"></div>

    <div class="gp-info-strip">
      Pulsa instan &bull; Bayar via QRIS / Tripay (IDR) atau PayPal (USD)
    </div>
  </div>

  <?php if ($isFirstPurchase): ?>
    <div class="gp-promo-pill-wrap">
      <div class="gp-promo-pill">Promo Pembelian Pertama &bull; Diskon 75%</div>
    </div>
  <?php endif; ?>

  <div class="gp-nom-grid" id="rdNomGrid">
    <?php foreach ($pageItems as $item):
        $normalPrice = (int)$item['price'];
        $finalPrice  = $isFirstPurchase ? (int)round($normalPrice * 0.25) : $normalPrice;
        $usdVal      = number_format($finalPrice / 16000, 2, '.', '');
    ?>
      <button type="button" class="gp-nom-card"
              data-code="<?= htmlspecialchars($item['code'], ENT_QUOTES, 'UTF-8') ?>"
              data-label="<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>"
              data-normal="<?= $normalPrice ?>"
              data-price="<?= $finalPrice ?>"
              data-promo="<?= $isFirstPurchase ? '1' : '0' ?>">
        <div class="gp-nom-top">
          <span class="gp-nom-val"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
          <?php if ($isFirstPurchase): ?>
            <span class="gp-promo-badge">-75%</span>
          <?php else: ?>
            <span class="gp-nom-days"><?= htmlspecialchars($item['note'], ENT_QUOTES, 'UTF-8') ?></span>
          <?php endif; ?>
        </div>
        <div class="gp-nom-price-row">
          <?php if ($isFirstPurchase): ?>
            <span class="gp-nom-strike">Rp<?= number_format($normalPrice, 0, ',', '.') ?></span>
          <?php endif; ?>
          <span class="gp-nom-price">Rp<?= number_format($finalPrice, 0, ',', '.') ?></span>
        </div>
        <div class="gp-nom-usd">&approx; $<?= htmlspecialchars($usdVal, ENT_QUOTES, 'UTF-8') ?></div>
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
  const cards = document.querySelectorAll('#rdNomGrid .gp-nom-card');

  const STORAGE_KEY = 'rdcmc_recent_pulsa';
  const PAGE_TITLE = 'Pulsa';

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
      const tag = (detectPrefix(val) || { tag: 'HP' }).tag;
      chip.innerHTML = '<span class="gp-recent-dot">' + tag + '</span><span>' + val + '</span>';
      chip.addEventListener('click', function () { input.value = val; updateUI(); });
      recentRow.appendChild(chip);
    });
  }

  function updateUI() {
    const cleaned = String(input.value || '').replace(/[^0-9]/g, '');
    if (input.value !== cleaned) input.value = cleaned;
    const op = detectPrefix(cleaned);
    badge.textContent = op ? op.tag : 'HP';
    label.textContent = op ? op.name : 'Nomor HP Tujuan';
  }

  input.addEventListener('input', updateUI);

  cards.forEach(card => {
    card.addEventListener('click', function () {
      const val = String(input.value || '').trim();
      if (val.length < 4) {
        alert('Isi Nomor HP Tujuan dulu ya.');
        input.focus();
        return;
      }
      saveRecent(val);
      const op = detectPrefix(val);
      const layanan = op ? (PAGE_TITLE + ' ' + op.tag) : PAGE_TITLE;
      const url = '/toko/cekout.php?layanan=' + encodeURIComponent(layanan)
        + '&kode=' + encodeURIComponent(card.dataset.code)
        + '&nominal=' + encodeURIComponent(card.dataset.label)
        + '&tujuan=' + encodeURIComponent(val)
        + '&harga=' + encodeURIComponent(card.dataset.price)
        + '&harga_normal=' + encodeURIComponent(card.dataset.normal)
        + '&promo=' + encodeURIComponent(card.dataset.promo)
        + '&kembali=' + encodeURIComponent('digital/pulsa.php?no=' + val);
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