<?php
/**
 * toko/digital/data.php — Halaman Beli Paket Data Mandiri (RDCMC)
 * Upload ke GitHub: roysthea/RDCMC -> RDCMC/toko/digital/data.php
 * URL: https://rdcmc.my.id/toko/digital/data.php
 *
 * Struktur: inc/header.php -> inc/topbar.php -> pita ungu .header-dasi + lengkungan .header-jass -> isi -> inc/footer.php
 * Palet warna: mengikuti assets/css/root.css & assets/css/roysthea-skin.css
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
$siteDesc  = $settings['site_desc']  ?? 'Beli paket data & kuota internet semua operator instan, bayar QRIS/Tripay/PayPal.';
$pageName  = 'Paket Data';
$page      = 'data';
$toko      = 'data';
$bodyClass = 'roysthea-page rd-data-page';

if (!function_exists('page_url')) {
    function page_url(string $p): string {
        if ($p === 'home') return '/index.php';
        return '/index.php?page=' . urlencode($p);
    }
}
if (!function_exists('toko_url')) {
    function toko_url(string $t): string {
        if ($t === 'pulsa') return '/toko/digital/pulsa.php';
        if ($t === 'data')  return '/toko/digital/data.php';
        if ($t === 'pln')   return '/toko/digital/pln.php';
        return '/index.php?toko=' . urlencode($t);
    }
}

// Data paket data default: selalu GENAP (8 kartu = 4 baris x 2 kolom)
$dataItems = [
    ['code' => 'D3G',  'label' => '3 GB',  'masa' => '7 hari',  'price' => 15000],
    ['code' => 'D5G',  'label' => '5 GB',  'masa' => '30 hari', 'price' => 25000],
    ['code' => 'D10G', 'label' => '10 GB', 'masa' => '30 hari', 'price' => 42000],
    ['code' => 'D15G', 'label' => '15 GB', 'masa' => '30 hari', 'price' => 58000],
    ['code' => 'D20G', 'label' => '20 GB', 'masa' => '30 hari', 'price' => 72000],
    ['code' => 'D25G', 'label' => '25 GB', 'masa' => '30 hari', 'price' => 86000],
    ['code' => 'D35G', 'label' => '35 GB', 'masa' => '30 hari', 'price' => 112000],
    ['code' => 'D50G', 'label' => '50 GB', 'masa' => '30 hari', 'price' => 145000],
];

// Jika tabel products punya data kategori 'data', pakai dari DB dan pastikan tetap genap
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $stmt = $pdo->query("SELECT code, name, price_idr FROM products WHERE LOWER(category) = 'data' ORDER BY price_idr ASC");
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        if (count($rows) >= 2) {
            $dbItems = [];
            foreach ($rows as $r) {
                $name = (string)($r['name'] ?? '');
                $masa = '30 hari';
                if (preg_match('/(\d+\s*hari)/i', $name, $m)) {
                    $masa = strtolower($m[1]);
                } elseif ((int)$r['price_idr'] <= 18000) {
                    $masa = '7 hari';
                }
                $shortLabel = $name;
                if (preg_match('/(\d+(?:\.\d+)?\s*(?:GB|MB))/i', $name, $ml)) {
                    $shortLabel = strtoupper(trim($ml[1]));
                }
                $dbItems[] = [
                    'code'  => (string)$r['code'],
                    'label' => $shortLabel,
                    'masa'  => $masa,
                    'price' => (int)$r['price_idr'],
                ];
            }
            if (count($dbItems) % 2 !== 0) {
                array_pop($dbItems);
            }
            if (!empty($dbItems)) {
                $dataItems = $dbItems;
            }
        }
    } catch (Throwable $e) {
        // fallback ke $dataItems default
    }
}

$presetPhone = preg_replace('/[^0-9]/', '', (string)($_GET['no'] ?? ''));

include $rootDir . '/inc/header.php';
include $rootDir . '/inc/topbar.php';
?>

<!-- Pita Dasi Ungu .header-dasi + Lengkungan .header-jass sesuai tema roysthea-skin.css -->
<div class="rd-dasi-wrap">
  <div class="header-dasi rd-data-dasi">
    <div class="rd-data-dasi-title">Paket Data Semua Operator</div>
    <div class="rd-data-dasi-sub">Kuota internet instan, deteksi prefix otomatis, harga hemat.</div>
  </div>
  <div class="header-jass rd-data-jass" aria-hidden="true"></div>
</div>

<style>
  .rd-data-page {
    background: var(--rd-body, #ededed);
    color: var(--rd-body-color, #333333);
  }
  .rd-dasi-wrap {
    padding: 4px 12px 0;
    position: relative;
  }
  .rd-data-dasi {
    max-width: 760px;
    margin: 0 auto;
    padding: 16px 18px 26px;
    border-radius: 22px 22px 0 0;
    background-color: #2A0845;
    background-image: var(--rd-header-dasi);
    background-size: 60px 52px;
    color: #ffffff;
    text-align: center;
    box-shadow: 0 6px 18px rgba(42, 8, 69, 0.22);
  }
  .rd-data-dasi-title {
    font-size: 17px;
    font-weight: 800;
    color: #FFD76A;
    margin-bottom: 3px;
    letter-spacing: 0.01em;
  }
  .rd-data-dasi-sub {
    font-size: 12.5px;
    color: rgba(255, 255, 255, 0.9);
    line-height: 1.4;
  }
  .rd-data-jass {
    max-width: 760px;
    margin: -18px auto 0;
    height: 26px;
    background-image: var(--rd-header-jass-bg);
    background-repeat: no-repeat;
    background-size: 100% 100%;
    background-position: bottom center;
    position: relative;
    z-index: 2;
  }
  .rd-data-wrap {
    max-width: 520px;
    margin: 0 auto;
    padding: 6px 14px 110px;
  }
  .rd-data-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 6px 2px 12px;
  }
  .rd-data-head-left {
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .rd-data-back {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 999px;
    background: var(--rd-archive-bg, #ffffff);
    color: var(--rd-heading-color, #000000);
    border: 1px solid var(--rd-border-light, #efefef);
    text-decoration: none;
    font-size: 17px;
    line-height: 1;
  }
  .rd-data-title {
    margin: 0;
    font-size: 18px;
    font-weight: 800;
    color: var(--rd-heading-color, #000000);
  }
  .rd-switch-pill {
    display: inline-flex;
    align-items: center;
    padding: 7px 13px;
    border-radius: 999px;
    background: var(--rd-archive-bg, #ffffff);
    border: 1px solid var(--rd-border-light, #efefef);
    color: var(--rd-primary, #f67938);
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
  }
  /* Kartu Input Atas */
  .rd-data-card {
    background: var(--rd-archive-bg, #ffffff);
    border: 1px solid var(--rd-border-light, #efefef);
    border-radius: 20px;
    overflow: hidden;
    margin-bottom: 14px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
  }
  .rd-data-card-inner {
    padding: 14px;
  }
  .rd-phone-row {
    display: flex;
    align-items: stretch;
    gap: 10px;
    margin-bottom: 12px;
  }
  .rd-phone-box {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 8px;
    background: var(--rd-bg-light, #f3f7f9);
    border: 1.5px solid var(--rd-border-light, #efefef);
    border-radius: 16px;
    padding: 10px 12px;
    min-width: 0;
    transition: border-color 0.15s ease;
  }
  .rd-phone-box:focus-within {
    border-color: var(--rd-primary, #f67938);
  }
  .rd-phone-fields {
    flex: 1;
    min-width: 0;
  }
  .rd-phone-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.03em;
    color: var(--rd-body-color, #333333);
    opacity: 0.72;
    text-transform: uppercase;
    margin-bottom: 2px;
  }
  .rd-phone-input {
    width: 100%;
    border: none;
    background: transparent;
    outline: none;
    font-size: 18px;
    font-weight: 800;
    letter-spacing: 0.02em;
    color: var(--rd-heading-color, #000000);
    padding: 0;
  }
  .rd-phone-input::placeholder {
    opacity: 0.45;
    font-weight: 600;
  }
  .rd-op-badge {
    flex-shrink: 0;
    padding: 5px 8px;
    border-radius: 8px;
    background: rgba(246, 121, 56, 0.12);
    border: 1px solid var(--rd-primary, #f67938);
    color: var(--rd-primary, #f67938);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.03em;
  }
  .rd-clear-btn {
    flex-shrink: 0;
    width: 26px;
    height: 26px;
    border-radius: 999px;
    border: none;
    background: #2A0845;
    color: #ffffff;
    font-size: 14px;
    line-height: 1;
    display: none;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    padding: 0;
  }
  .rd-contact-btn {
    flex-shrink: 0;
    width: 58px;
    border: none;
    background: transparent;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    cursor: pointer;
    color: var(--rd-body-color, #333333);
    font-size: 11.5px;
    font-weight: 600;
    padding: 0;
  }
  .rd-contact-ico {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: #2A0845;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  /* Baris Info Pulsa */
  .rd-postpaid {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 9px 12px;
    border-radius: 999px;
    background: rgba(246, 121, 56, 0.08);
    border: 1px solid rgba(246, 121, 56, 0.35);
    color: var(--rd-heading-color, #000000);
    text-decoration: none;
    font-size: 12.5px;
    font-weight: 600;
    margin-bottom: 14px;
  }
  .rd-postpaid:hover {
    color: var(--rd-primary, #f67938);
  }
  .rd-postpaid-left {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
  }
  .rd-info-dot {
    flex-shrink: 0;
    width: 20px;
    height: 20px;
    border-radius: 999px;
    background: var(--rd-primary, #f67938);
    color: #ffffff;
    font-size: 11.5px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }
  /* Riwayat Nomor */
  .rd-recent-title {
    font-size: 13px;
    font-weight: 700;
    color: var(--rd-heading-color, #000000);
    margin-bottom: 8px;
  }
  .rd-recent-row {
    display: flex;
    gap: 8px;
    overflow-x: auto;
    padding-bottom: 2px;
    scrollbar-width: none;
  }
  .rd-recent-row::-webkit-scrollbar { display: none; }
  .rd-recent-chip {
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 12px;
    border-radius: 999px;
    background: var(--rd-archive-bg, #ffffff);
    border: 1px solid var(--rd-border-light, #efefef);
    color: var(--rd-body-color, #333333);
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
  }
  .rd-recent-chip-tag {
    font-size: 10px;
    font-weight: 800;
    padding: 2px 6px;
    border-radius: 999px;
    background: rgba(42, 8, 69, 0.1);
    color: #2A0845;
  }
  .rd-info-strip {
    padding: 10px 14px;
    background: var(--rd-bg-light, #f3f7f9);
    color: var(--rd-body-color, #333333);
    font-size: 12px;
    font-weight: 500;
    border-top: 1px solid var(--rd-border-light, #efefef);
  }
  /* Grid Kuota 2 Kolom (GENAP) */
  .rd-nom-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
  }
  .rd-nom-card {
    text-align: left;
    background: var(--rd-archive-bg, #ffffff);
    border: 1.5px solid var(--rd-border-light, #efefef);
    border-radius: 16px;
    overflow: hidden;
    padding: 0;
    cursor: pointer;
    color: var(--rd-heading-color, #000000);
    transition: border-color 0.15s ease, transform 0.12s ease, box-shadow 0.15s ease;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
  }
  .rd-nom-card:active { transform: scale(0.985); }
  .rd-nom-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    padding: 14px 12px 12px;
  }
  .rd-nom-label {
    font-size: 19px;
    font-weight: 800;
    line-height: 1.1;
  }
  .rd-nom-masa {
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 999px;
    background: var(--rd-bg-light, #f3f7f9);
    color: var(--rd-body-color, #333333);
    white-space: nowrap;
  }
  .rd-nom-bottom {
    padding: 10px 12px 13px;
    border-top: 1px solid var(--rd-border-light, #efefef);
    font-size: 15px;
    font-weight: 700;
    color: var(--rd-primary, #f67938);
  }
  .rd-nom-card.selected {
    border-color: var(--rd-primary, #f67938);
    box-shadow: 0 4px 14px rgba(246, 121, 56, 0.18);
  }
  .rd-nom-card.selected .rd-nom-bottom {
    background: var(--rd-primary, #f67938);
    color: #ffffff;
    border-top-color: var(--rd-primary, #f67938);
  }
  /* Sticky Checkout Bar */
  .rd-checkout-bar {
    position: fixed;
    left: 50%;
    transform: translateX(-50%);
    bottom: 78px;
    width: calc(100% - 28px);
    max-width: 492px;
    background: #2A0845;
    background-image: var(--rd-header-dasi);
    background-size: 60px 52px;
    color: #ffffff;
    border-radius: 16px;
    padding: 11px 14px;
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    box-shadow: 0 10px 26px rgba(42, 8, 69, 0.35);
    z-index: 45;
  }
  .rd-checkout-bar.show { display: flex; }
  .rd-checkout-meta { min-width: 0; }
  .rd-checkout-sub { font-size: 11.5px; opacity: 0.88; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .rd-checkout-price { font-size: 16px; font-weight: 800; color: #FFD76A; }
  .rd-checkout-btn {
    flex-shrink: 0;
    border: none;
    border-radius: 999px;
    background: var(--rd-primary, #f67938);
    color: #ffffff;
    font-size: 13px;
    font-weight: 800;
    padding: 9px 16px;
    cursor: pointer;
    text-decoration: none;
  }
  .rd-checkout-btn:hover {
    background: var(--rd-btn-primary-hover, #f46013);
    color: #ffffff;
  }
  /* Penyesuaian Dark Mode selaras root.css (.dark-mode pakai aksen #bb86fc) */
  .dark-mode .rd-op-badge {
    background: rgba(187, 134, 252, 0.16);
    border-color: var(--rd-primary, #bb86fc);
    color: var(--rd-primary, #bb86fc);
  }
  .dark-mode .rd-postpaid {
    background: rgba(187, 134, 252, 0.12);
    border-color: rgba(187, 134, 252, 0.35);
  }
  .dark-mode .rd-contact-ico,
  .dark-mode .rd-clear-btn {
    background: var(--rd-primary, #bb86fc);
    color: #121212;
  }
  .dark-mode .rd-recent-chip-tag {
    background: rgba(187, 134, 252, 0.18);
    color: var(--rd-primary, #bb86fc);
  }
  .dark-mode .rd-nom-card.selected {
    box-shadow: 0 4px 14px rgba(187, 134, 252, 0.22);
  }
  .dark-mode .rd-nom-card.selected .rd-nom-bottom {
    color: #121212;
  }
  .dark-mode .rd-checkout-btn {
    color: #121212;
  }
</style>

<main class="rd-data-wrap">
  <div class="rd-data-head">
    <div class="rd-data-head-left">
      <a class="rd-data-back" href="/index.php" title="Kembali ke Beranda" aria-label="Kembali">&larr;</a>
      <h1 class="rd-data-title">Paket Data</h1>
    </div>
    <a class="rd-switch-pill" href="/toko/digital/pulsa.php">Cek Pulsa</a>
  </div>

  <!-- Kartu Input Nomor -->
  <section class="rd-data-card">
    <div class="rd-data-card-inner">
      <div class="rd-phone-row">
        <div class="rd-phone-box">
          <div class="rd-phone-fields">
            <div class="rd-phone-label" id="rdProviderLabel">Nomor Tujuan</div>
            <input class="rd-phone-input" id="rdPhoneInput" type="tel" inputmode="numeric" maxlength="15"
                   placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($presetPhone, ENT_QUOTES, 'UTF-8') ?>" autocomplete="tel"/>
          </div>
          <span class="rd-op-badge" id="rdOpBadge" style="display:none;">OP</span>
          <button class="rd-clear-btn" id="rdClearBtn" type="button" aria-label="Hapus nomor">&times;</button>
        </div>
        <button class="rd-contact-btn" type="button" id="rdFocusBtn" title="Isi Nomor">
          <span class="rd-contact-ico">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8V21h19.2v-1.8c0-3.2-6.4-4.8-9.6-4.8z"/>
            </svg>
          </span>
          <span>Kontak</span>
        </button>
      </div>

      <a class="rd-postpaid" href="/index.php?toko=all">
        <span class="rd-postpaid-left">
          <span class="rd-info-dot">i</span>
          <span>Lihat kategori digital &amp; produk lainnya</span>
        </span>
        <span aria-hidden="true">&rarr;</span>
      </a>

      <div class="rd-recent-title">Nomor yang sering dipakai</div>
      <div class="rd-recent-row" id="rdRecentRow"></div>
    </div>
    <div class="rd-info-strip">
      Kuota internet instan &bull; Bayar via QRIS / Tripay / PayPal
    </div>
  </section>

  <!-- Grid Kuota Data (Selalu GENAP: 2 kolom) -->
  <section class="rd-nom-grid" id="rdNomGrid" aria-label="Pilih paket data">
    <?php foreach ($dataItems as $item): ?>
      <button type="button" class="rd-nom-card"
              data-code="<?= htmlspecialchars($item['code'], ENT_QUOTES, 'UTF-8') ?>"
              data-label="<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>"
              data-masa="<?= htmlspecialchars($item['masa'], ENT_QUOTES, 'UTF-8') ?>"
              data-price="<?= (int)$item['price'] ?>">
        <div class="rd-nom-top">
          <span class="rd-nom-label"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
          <span class="rd-nom-masa"><?= htmlspecialchars($item['masa'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="rd-nom-bottom">
          Rp<?= number_format((int)$item['price'], 0, ',', '.') ?>
        </div>
      </button>
    <?php endforeach; ?>
  </section>
</main>

<!-- Bar Checkout Melayang -->
<div class="rd-checkout-bar" id="rdCheckoutBar">
  <div class="rd-checkout-meta">
    <div class="rd-checkout-sub" id="rdCheckoutSub">Paket Data</div>
    <div class="rd-checkout-price" id="rdCheckoutPrice">Rp0</div>
  </div>
  <a href="#" class="rd-checkout-btn" id="rdCheckoutBtn">Lanjut &rarr;</a>
</div>

<script>
(function () {
  const input = document.getElementById('rdPhoneInput');
  const clearBtn = document.getElementById('rdClearBtn');
  const focusBtn = document.getElementById('rdFocusBtn');
  const opBadge = document.getElementById('rdOpBadge');
  const providerLabel = document.getElementById('rdProviderLabel');
  const recentRow = document.getElementById('rdRecentRow');
  const cards = document.querySelectorAll('.rd-nom-card');
  const bar = document.getElementById('rdCheckoutBar');
  const subEl = document.getElementById('rdCheckoutSub');
  const priceEl = document.getElementById('rdCheckoutPrice');
  const btnGo = document.getElementById('rdCheckoutBtn');

  const STORAGE_KEY = 'rdcmc_recent_pulsa_numbers';
  let selectedItem = null;

  function detectProvider(num) {
    const p4 = num.slice(0, 4);
    const rules = [
      { tag: 'TSEL', name: 'Telkomsel',   prefixes: ['0811','0812','0813','0821','0822','0823','0852','0853'] },
      { tag: 'BYU',  name: 'by.U',        prefixes: ['0851'] },
      { tag: 'IM3',  name: 'Indosat IM3', prefixes: ['0814','0815','0816','0855','0856','0857','0858'] },
      { tag: 'XL',   name: 'XL Axiata',   prefixes: ['0817','0818','0819','0859','0877','0878'] },
      { tag: 'AXIS', name: 'AXIS',        prefixes: ['0831','0832','0833','0838'] },
      { tag: 'TRI',  name: 'Tri (3)',     prefixes: ['0895','0896','0897','0898','0899'] },
      { tag: 'SF',   name: 'Smartfren',   prefixes: ['0881','0882','0883','0884','0885','0886','0887','0888','0889'] },
    ];
    for (const r of rules) {
      if (r.prefixes.includes(p4)) return r;
    }
    return null;
  }

  function formatRp(n) {
    return 'Rp' + Number(n || 0).toLocaleString('id-ID');
  }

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

  function saveRecent(num) {
    if (num.length < 10) return;
    let arr = getRecent().filter(x => x !== num);
    arr.unshift(num);
    arr = arr.slice(0, 6);
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(arr)); } catch (e) {}
  }

  function renderRecent() {
    const arr = getRecent();
    recentRow.innerHTML = '';
    if (!arr.length) {
      const hint = document.createElement('span');
      hint.style.cssText = 'font-size:12px;opacity:.65;';
      hint.textContent = 'Belum ada riwayat — nomor otomatis tersimpan saat kamu lanjut order.';
      recentRow.appendChild(hint);
      return;
    }
    arr.forEach(num => {
      const op = detectProvider(num);
      const chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'rd-recent-chip';
      chip.innerHTML = '<span class="rd-recent-chip-tag">' + (op ? op.tag : 'HP') + '</span><span>' + num + '</span>';
      chip.addEventListener('click', function () {
        input.value = num;
        updateInputUI();
      });
      recentRow.appendChild(chip);
    });
  }

  function updateCheckoutBar() {
    if (!selectedItem) {
      bar.classList.remove('show');
      return;
    }
    const num = cleanNum(input.value);
    const op = detectProvider(num);
    subEl.textContent = (op ? op.name : 'Data') + ' ' + selectedItem.label + (num ? ' • ' + num : '');
    priceEl.textContent = formatRp(selectedItem.price);
    bar.classList.add('show');
  }

  function updateInputUI() {
    const num = cleanNum(input.value);
    if (input.value !== num) input.value = num;
    clearBtn.style.display = num.length > 0 ? 'inline-flex' : 'none';
    const op = detectProvider(num);
    if (op) {
      opBadge.textContent = op.tag;
      opBadge.style.display = 'inline-block';
      providerLabel.textContent = op.name;
    } else {
      opBadge.style.display = 'none';
      providerLabel.textContent = 'Nomor Tujuan';
    }
    updateCheckoutBar();
  }

  input.addEventListener('input', updateInputUI);
  clearBtn.addEventListener('click', function () {
    input.value = '';
    input.focus();
    updateInputUI();
  });
  focusBtn.addEventListener('click', function () { input.focus(); });

  cards.forEach(card => {
    card.addEventListener('click', function () {
      cards.forEach(c => c.classList.remove('selected'));
      card.classList.add('selected');
      selectedItem = {
        code: card.dataset.code,
        label: card.dataset.label,
        masa: card.dataset.masa,
        price: Number(card.dataset.price || 0),
      };
      updateCheckoutBar();
    });
  });

  btnGo.addEventListener('click', function (e) {
    e.preventDefault();
    const num = cleanNum(input.value);
    if (num.length < 9) {
      alert('Masukkan nomor tujuan yang valid dulu (minimal 9 digit).');
      input.focus();
      return;
    }
    if (!selectedItem) return;
    saveRecent(num);
    const op = detectProvider(num);
    const url = '../cekout.php?layanan=' + encodeURIComponent('Paket Data ' + (op ? op.tag : ''))
      + '&kode=' + encodeURIComponent(selectedItem.code)
      + '&nominal=' + encodeURIComponent(selectedItem.label)
      + '&tujuan=' + encodeURIComponent(num)
      + '&harga=' + encodeURIComponent(selectedItem.price)
      + '&kembali=' + encodeURIComponent('digital/data.php?no=' + num);
    window.location.href = url;
  });

  renderRecent();
  updateInputUI();
})();
</script>

<?php include $rootDir . '/inc/footer.php'; ?>