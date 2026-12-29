<?php
/**
 * toko/digital/e-wallet.php — Halaman Top-Up E-Wallet Mandiri (RDCMC)
 * Upload ke GitHub: roysthea/RDCMC -> RDCMC/toko/digital/e-wallet.php
 * URL: https://rdcmc.my.id/toko/digital/e-wallet.php
 *
 * 100% memakai CSS yang sudah di-load inc/header.php (root.css, roysthea-skin.css, style.css, extra.css) — TANPA tag <style> inline!
 */
declare(strict_types=1);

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
    } catch (Throwable $e) {
        // biarkan kosong jika tabel belum ada
    }
}

$siteTitle = $settings['site_title'] ?? 'RDCMC';
$siteDesc  = $settings['site_desc']  ?? 'Top-up saldo DANA, GoPay, OVO, ShopeePay, dan LinkAja instan, bayar QRIS/Tripay/PayPal.';
$pageName  = 'E-Wallet';
$page      = 'ewallet';
$toko      = 'ewallet';
$bodyClass = 'roysthea-page';

if (!function_exists('page_url')) {
    function page_url(string $p): string {
        if ($p === 'home') return '/index.php';
        return '/index.php?page=' . urlencode($p);
    }
}
if (!function_exists('toko_url')) {
    function toko_url(string $t): string {
        if ($t === 'pulsa')   return '/toko/digital/pulsa.php';
        if ($t === 'data')    return '/toko/digital/data.php';
        if ($t === 'pln')     return '/toko/digital/pln.php';
        if ($t === 'ewallet') return '/toko/digital/e-wallet.php';
        return '/index.php?toko=' . urlencode($t);
    }
}

// Daftar provider e-wallet
$walletList = [
    'dana'      => 'DANA',
    'gopay'     => 'GoPay',
    'ovo'       => 'OVO',
    'shopeepay' => 'ShopeePay',
    'linkaja'   => 'LinkAja',
];
$selectedWallet = strtolower(trim((string)($_GET['w'] ?? 'dana')));
if (!isset($walletList[$selectedWallet])) {
    $selectedWallet = 'dana';
}

// Nominal e-wallet default: selalu GENAP (8 kartu = 4 baris x 2 kolom)
$ewalletItems = [
    ['code' => 'EW20',  'label' => '20rb',  'note' => 'Instan', 'price' => 21500,  'usd' => '1.35'],
    ['code' => 'EW25',  'label' => '25rb',  'note' => 'Instan', 'price' => 26500,  'usd' => '1.66'],
    ['code' => 'EW50',  'label' => '50rb',  'note' => 'Instan', 'price' => 51500,  'usd' => '3.22'],
    ['code' => 'EW75',  'label' => '75rb',  'note' => 'Instan', 'price' => 76500,  'usd' => '4.78'],
    ['code' => 'EW100', 'label' => '100rb', 'note' => 'Instan', 'price' => 101500, 'usd' => '6.34'],
    ['code' => 'EW150', 'label' => '150rb', 'note' => 'Instan', 'price' => 151500, 'usd' => '9.47'],
    ['code' => 'EW200', 'label' => '200rb', 'note' => 'Instan', 'price' => 201500, 'usd' => '12.59'],
    ['code' => 'EW500', 'label' => '500rb', 'note' => 'Instan', 'price' => 501500, 'usd' => '31.34'],
];

// Jika tabel products punya data kategori 'ewallet', pakai dari DB & pastikan tetap genap
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $stmt = $pdo->query("SELECT code, name, price_idr, price_usd FROM products WHERE LOWER(category) IN ('ewallet','e-wallet') ORDER BY price_idr ASC");
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        if (count($rows) >= 2) {
            $dbItems = [];
            foreach ($rows as $r) {
                $name = (string)($r['name'] ?? '');
                $shortLabel = $name;
                if (preg_match('/(\d+)\s*(?:000|rb|k)/i', $name, $ml)) {
                    $shortLabel = $ml[1] . 'rb';
                }
                $dbItems[] = [
                    'code'  => (string)$r['code'],
                    'label' => $shortLabel,
                    'note'  => 'Instan',
                    'price' => (int)$r['price_idr'],
                    'usd'   => number_format((float)($r['price_usd'] ?? ((int)$r['price_idr'] / 16000)), 2, '.', ''),
                ];
            }
            if (count($dbItems) % 2 !== 0) {
                array_pop($dbItems);
            }
            if (!empty($dbItems)) {
                $ewalletItems = $dbItems;
            }
        }
    } catch (Throwable $e) {
        // fallback ke $ewalletItems default
    }
}

$presetPhone = preg_replace('/[^0-9]/', '', (string)($_GET['no'] ?? ''));

include $rootDir . '/inc/header.php';
include $rootDir . '/inc/topbar.php';
?>

<!-- Pita Dasi Ungu + Lengkungan menggunakan class bawaan roysthea-skin.css & extra.css -->
<div class="header-dasi">
  <div class="rd-dasi-head">
    <div class="rd-dasi-title">Top-Up E-Wallet</div>
    <p class="rd-dasi-excerpt">Isi saldo DANA, GoPay, OVO, ShopeePay, dan LinkAja langsung masuk tanpa ribet.</p>
  </div>
</div>
<div class="header-jass" aria-hidden="true"></div>

<main class="mp-container rd-home-main">
  <div class="gp-wrap">
    <div class="gp-topbar">
      <div class="gp-topbar-left">
        <a class="gp-back" href="/index.php" title="Kembali ke Beranda">&larr;</a>
        <h1 class="gp-title">E-Wallet</h1>
      </div>
      <a class="gp-pill-btn" href="/index.php?toko=all">Semua Toko</a>
    </div>

    <div class="gp-card">
      <!-- Pilih Provider E-Wallet -->
      <div class="gp-recent-title">Pilih Dompet Digital</div>
      <div class="gp-recent-row" id="ewProviderRow">
        <?php foreach ($walletList as $wKey => $wName): ?>
          <button type="button"
                  class="gp-recent-pill <?= $selectedWallet === $wKey ? 'rd-btn-primary' : '' ?>"
                  data-wallet="<?= htmlspecialchars($wKey, ENT_QUOTES, 'UTF-8') ?>"
                  data-wallet-name="<?= htmlspecialchars($wName, ENT_QUOTES, 'UTF-8') ?>">
            <span class="gp-recent-dot"><?= htmlspecialchars(strtoupper(substr($wName, 0, 2)), ENT_QUOTES, 'UTF-8') ?></span>
            <span><?= htmlspecialchars($wName, ENT_QUOTES, 'UTF-8') ?></span>
          </button>
        <?php endforeach; ?>
      </div>

      <!-- Input Nomor HP Terdaftar -->
      <div class="gp-phone-row">
        <div class="gp-phone-box">
          <div class="gp-phone-fields">
            <div class="gp-phone-label" id="ewWalletLabel">Nomor <?= htmlspecialchars($walletList[$selectedWallet], ENT_QUOTES, 'UTF-8') ?></div>
            <input class="gp-phone-input" id="ewPhoneInput" type="tel" inputmode="numeric" maxlength="15"
                   placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($presetPhone, ENT_QUOTES, 'UTF-8') ?>" autocomplete="tel"/>
          </div>
          <span class="gp-op-badge" id="ewOpBadge"><?= htmlspecialchars(strtoupper($walletList[$selectedWallet]), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <button class="gp-contact-btn" type="button" onclick="document.getElementById('ewPhoneInput').focus()" title="Isi Nomor">
          <span class="gp-contact-ico">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8V21h19.2v-1.8c0-3.2-6.4-4.8-9.6-4.8z"/>
            </svg>
          </span>
          <span>Kontak</span>
        </button>
      </div>

      <a class="gp-postpaid" href="/toko/digital/pulsa.php">
        <span>Butuh pulsa atau paket data? Klik di sini</span>
        <span aria-hidden="true">&rarr;</span>
      </a>

      <div class="gp-recent-title">Nomor yang sering dipakai</div>
      <div class="gp-recent-row" id="ewRecentRow"></div>

      <div class="gp-info-strip">
        Top-up saldo instan &bull; Bayar via QRIS / Tripay (IDR) atau PayPal (USD)
      </div>
    </div>

    <!-- Grid Nominal 2 Kolom GENAP (pakai .gp-nom-grid bawaan style.css) -->
    <div class="gp-nom-grid" id="ewNomGrid">
      <?php foreach ($ewalletItems as $item): ?>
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
</main>

<script>
(function () {
  const input = document.getElementById('ewPhoneInput');
  const label = document.getElementById('ewWalletLabel');
  const badge = document.getElementById('ewOpBadge');
  const recentRow = document.getElementById('ewRecentRow');
  const providerBtns = document.querySelectorAll('#ewProviderRow button[data-wallet]');
  const nomCards = document.querySelectorAll('#ewNomGrid .gp-nom-card');

  const STORAGE_KEY = 'rdcmc_recent_ewallet_numbers';
  let activeWallet = <?= json_encode($walletList[$selectedWallet]) ?>;
  let activeKey = <?= json_encode($selectedWallet) ?>;

  function cleanNum(val) {
    return String(val || '').replace(/[^0-9]/g, '').slice(0, 15);
  }

  function getRecent() {
    try {
      const arr = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
      return Array.isArray(arr) ? arr : [];
    } catch (e) {
      return [];
    }
  }

  function saveRecent(num, wName) {
    if (num.length < 9) return;
    const entry = wName + '|' + num;
    let arr = getRecent().filter(x => x !== entry);
    arr.unshift(entry);
    arr = arr.slice(0, 6);
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(arr)); } catch (e) {}
  }

  function renderRecent() {
    const arr = getRecent();
    recentRow.innerHTML = '';
    if (!arr.length) {
      const hint = document.createElement('span');
      hint.className = 'gp-nom-days';
      hint.textContent = 'Belum ada riwayat — nomor tersimpan otomatis saat lanjut order.';
      recentRow.appendChild(hint);
      return;
    }
    arr.forEach(entry => {
      const parts = String(entry).split('|');
      const wName = parts.length === 2 ? parts[0] : activeWallet;
      const num = parts.length === 2 ? parts[1] : parts[0];
      const chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'gp-recent-pill';
      chip.innerHTML = '<span class="gp-recent-dot">' + wName.slice(0, 2).toUpperCase() + '</span><span>' + num + '</span>';
      chip.addEventListener('click', function () {
        input.value = num;
        activeWallet = wName;
        label.textContent = 'Nomor ' + wName;
        badge.textContent = wName.toUpperCase();
      });
      recentRow.appendChild(chip);
    });
  }

  providerBtns.forEach(btn => {
    btn.addEventListener('click', function () {
      providerBtns.forEach(b => b.classList.remove('rd-btn-primary'));
      btn.classList.add('rd-btn-primary');
      activeKey = btn.dataset.wallet;
      activeWallet = btn.dataset.walletName;
      label.textContent = 'Nomor ' + activeWallet;
      badge.textContent = activeWallet.toUpperCase();
    });
  });

  input.addEventListener('input', function () {
    const num = cleanNum(input.value);
    if (input.value !== num) input.value = num;
  });

  nomCards.forEach(card => {
    card.addEventListener('click', function () {
      const num = cleanNum(input.value);
      if (num.length < 9) {
        alert('Masukkan nomor HP terdaftar ' + activeWallet + ' dulu (minimal 9 digit).');
        input.focus();
        return;
      }
      saveRecent(num, activeWallet);
      const url = '../cekout.php?layanan=' + encodeURIComponent('E-Wallet ' + activeWallet)
        + '&kode=' + encodeURIComponent(card.dataset.code)
        + '&nominal=' + encodeURIComponent(card.dataset.label)
        + '&tujuan=' + encodeURIComponent(num)
        + '&harga=' + encodeURIComponent(card.dataset.price)
        + '&kembali=' + encodeURIComponent('digital/e-wallet.php?w=' + activeKey + '&no=' + num);
      window.location.href = url;
    });
  });

  renderRecent();
})();
</script>

<?php include $rootDir . '/inc/footer.php'; ?>
