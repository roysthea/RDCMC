<?php
/**
 * toko/pln.php — Halaman Pilih Nominal Token PLN (RDCMC)
 * Upload ke GitHub: roysthea/RDCMC -> RDCMC/toko/pln.php
 * URL: https://rdcmc.my.id/toko/pln.php
 */
$prefillNominal = preg_replace('/\D+/', '', (string)($_GET['nominal'] ?? '50000'));
$prefillMeter   = preg_replace('/\D+/', '', (string)($_GET['meter'] ?? ''));

$nominals = [
    ['amount' => 20000,   'label' => '20.000',    'strike' => 20000,  'price' => 19500,  'badge' => 'HEMAT'],
    ['amount' => 50000,   'label' => '50.000',    'strike' => 50000,  'price' => 49500,  'badge' => 'HEMAT'],
    ['amount' => 100000,  'label' => '100.000',   'strike' => 100000, 'price' => 99500,  'badge' => 'HEMAT'],
    ['amount' => 200000,  'label' => '200.000',   'strike' => 200000, 'price' => 199500, 'badge' => 'HEMAT'],
    ['amount' => 500000,  'label' => '500.000',   'strike' => 500000, 'price' => 499500, 'badge' => 'HEMAT'],
    ['amount' => 1000000, 'label' => '1.000.000', 'strike' => 0,      'price' => 1000000,'badge' => ''],
    ['amount' => 5000000, 'label' => '5.000.000', 'strike' => 0,      'price' => 5000000,'badge' => ''],
];
$validAmounts = array_column($nominals, 'amount');
if (!in_array((int)$prefillNominal, $validAmounts, true)) {
    $prefillNominal = 50000;
} else {
    $prefillNominal = (int)$prefillNominal;
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Beli Token PLN - RDCMC</title>
<meta name="description" content="Isi nomor meter dan beli token listrik PLN prabayar cepat di RDCMC. Dilengkapi Kalkulator Setrum untuk estimasi pemakaian bulanan.">
<style>
  :root {
    --bg: #f4f5f7;
    --surface: #ffffff;
    --surface-soft: #f3f4f6;
    --border: #e6e8ee;
    --text: #181a20;
    --muted: #5b616e;
    --muted-2: #8b92a0;
    --dark: #181f2a;
    --purple: #2b0047;
    --gold: #ffd52b;
  }
  body.rd-dark {
    --bg: #0f131a;
    --surface: #181e28;
    --surface-soft: #222a38;
    --border: #2a3444;
    --text: #f3f4f6;
    --muted: #aeb6c4;
    --muted-2: #7e8797;
    --dark: #f3f4f6;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    background: var(--bg);
    color: var(--text);
    max-width: 480px;
    margin: 0 auto;
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
  }
  a { color: inherit; text-decoration: none; }

  /* Floating capsule topbar */
  .topbar-wrap { background: var(--surface); padding: 12px 14px 10px; }
  .topbar { display: flex; align-items: center; gap: 10px; }
  .logo-circle {
    width: 38px; height: 38px; border-radius: 50%;
    border: 1.5px solid var(--border); background: var(--surface);
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 13px; letter-spacing: -0.5px; flex-shrink: 0;
  }
  .logo-r { color: #e85a19; }
  .logo-d { color: #198754; }
  .search-pill {
    flex: 1; height: 38px; border-radius: 999px;
    background: var(--surface-soft); border: 1px solid var(--border);
    display: flex; align-items: center; padding: 0 14px; gap: 8px;
  }
  .search-pill input {
    border: 0; outline: 0; background: transparent; width: 100%;
    font-size: 13px; color: var(--text);
  }
  .moon-btn {
    width: 38px; height: 38px; border-radius: 50%;
    border: 1.5px solid var(--border); background: var(--surface);
    display: flex; align-items: center; justify-content: center;
    font-size: 15px; color: var(--text); cursor: pointer; flex-shrink: 0;
  }

  /* Purple header-dasi + curved header-jass */
  .dasi-wrap { background: var(--surface); padding: 4px 10px 0; }
  .header-dasi {
    background: var(--purple); color: #fff;
    border-radius: 22px 22px 0 0; padding: 13px 18px 16px; text-align: center;
  }
  .dasi-title { font-size: 14.5px; font-weight: 800; color: var(--gold); margin-bottom: 3px; }
  .dasi-sub { font-size: 11px; color: #e6dcf0; }
  .jass-svg { display: block; width: 100%; height: 20px; margin-top: -1px; }

  .content { padding: 12px 14px 28px; }
  .page-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
  .page-head-left { display: flex; align-items: center; gap: 8px; }
  .back-btn { font-size: 20px; font-weight: 700; line-height: 1; padding: 2px 4px; }
  .page-title { font-size: 18px; font-weight: 800; }

  .card {
    background: var(--surface); border: 1px solid var(--border);
    border-radius: 20px; padding: 15px; margin-bottom: 14px;
  }
  .input-wrap {
    background: var(--surface-soft); border: 1.5px solid var(--border);
    border-radius: 14px; padding: 11px 14px;
    display: flex; justify-content: space-between; align-items: center; gap: 10px;
    margin-bottom: 14px;
  }
  .input-area { flex: 1; }
  .input-lbl { font-size: 11px; font-weight: 600; color: var(--muted); margin-bottom: 3px; }
  .input-area input {
    width: 100%; border: 0; outline: 0; background: transparent;
    font-size: 18px; font-weight: 800; color: var(--text); letter-spacing: 0.4px;
  }
  .clear-btn {
    width: 24px; height: 24px; border-radius: 50%; border: 0;
    background: #374151; color: #fff; font-size: 14px; font-weight: 700;
    cursor: pointer; display: flex; align-items: center; justify-content: center; flex-shrink: 0;
  }

  .mode-row {
    display: flex; align-items: center; justify-content: space-between; gap: 10px;
    margin-bottom: 14px; padding-bottom: 14px; border-bottom: 1px solid var(--border);
  }
  .radio-pill { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 800; }
  .radio-dot {
    width: 20px; height: 20px; min-width: 20px; min-height: 20px;
    border-radius: 50%; border: 2.5px solid var(--dark);
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
  }
  .radio-dot::after {
    content: ""; width: 10px; height: 10px; border-radius: 50%; background: var(--dark);
  }
  .calc-btn {
    background: #181f2a; color: #fff; border-radius: 999px;
    padding: 8px 13px; font-size: 12px; font-weight: 700;
    display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;
  }
  .calc-dot { color: var(--gold); }

  .recent-lbl { font-size: 12.5px; font-weight: 700; color: var(--muted); margin-bottom: 8px; }
  .recent-pill {
    display: inline-flex; align-items: center; gap: 10px;
    border: 1px solid var(--border); background: var(--surface-soft);
    border-radius: 999px; padding: 7px 14px 7px 8px; cursor: pointer;
  }
  .pln-ico {
    width: 34px; height: 34px; border-radius: 50%;
    background: var(--surface); border: 1px solid var(--border);
    display: flex; align-items: center; justify-content: center; font-size: 15px;
  }
  .rec-num { font-size: 13.5px; font-weight: 800; }
  .rec-name { font-size: 11px; color: var(--muted); }

  .grid-title { font-size: 12.5px; font-weight: 700; color: var(--muted); margin-bottom: 12px; }
  .nom-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 10px; }
  .nom-card {
    border: 1.5px solid var(--border); border-radius: 16px;
    overflow: hidden; background: var(--surface); cursor: pointer;
    text-align: left; padding: 0; color: inherit; transition: transform .1s ease;
  }
  .nom-card:active { transform: scale(0.98); }
  .nom-card.selected { border: 2px solid var(--dark); }
  .nom-badge {
    display: inline-block; background: #181f2a; color: var(--gold);
    font-size: 9.5px; font-weight: 800; letter-spacing: 0.4px;
    padding: 3px 9px; border-radius: 0 0 10px 0;
  }
  .nom-top { padding: 8px 13px 10px; }
  .nom-top.no-badge { padding-top: 22px; }
  .nom-amount { font-size: 19px; font-weight: 800; letter-spacing: -0.3px; }
  .nom-bottom {
    background: var(--surface-soft); padding: 9px 13px; border-top: 1px solid var(--border);
  }
  .nom-card.selected .nom-bottom { background: #181f2a; border-top-color: #181f2a; }
  .nom-strike {
    font-size: 11px; color: var(--muted-2); text-decoration: line-through;
    display: block; margin-bottom: 1px;
  }
  .nom-card.selected .nom-strike { color: #9aa4b2; }
  .nom-price { font-size: 14px; font-weight: 800; }
  .nom-card.selected .nom-price { color: #fff; }

  .error-msg {
    display: none; font-size: 12px; font-weight: 600; color: #b91c1c;
    background: #fef2f2; border: 1px solid #fecaca;
    border-radius: 10px; padding: 8px 10px; margin-bottom: 12px;
  }
  .footnote { text-align: center; font-size: 11px; color: var(--muted); line-height: 1.45; }
</style>
</head>
<body>

  <div class="topbar-wrap">
    <div class="topbar">
      <a href="../index.php" class="logo-circle" aria-label="RDCMC"><span class="logo-r">R</span><span class="logo-d">D</span></a>
      <form class="search-pill" action="../index.php" method="get">
        <input type="hidden" name="toko" value="all">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><line x1="20" y1="20" x2="16.2" y2="16.2"/></svg>
        <input type="search" name="q" placeholder="Cari pulsa, token PLN, alat..">
      </form>
      <button type="button" class="moon-btn" id="themeBtn" aria-label="Ganti tema">&#9790;</button>
    </div>
  </div>

  <div class="dasi-wrap">
    <div class="header-dasi">
      <div class="dasi-title">Token Listrik PLN</div>
      <div class="dasi-sub">Isi nomor meter, pilih nominal, atau hitung kebutuhan dulu.</div>
    </div>
    <svg class="jass-svg" viewBox="0 0 400 20" preserveAspectRatio="none">
      <path d="M0,0 Q200,24 400,0 L400,0 L0,0 Z" fill="#2b0047"/>
    </svg>
  </div>

  <div class="content">
    <div class="page-head">
      <div class="page-head-left">
        <a href="../index.php?toko=all" class="back-btn" aria-label="Kembali">&larr;</a>
        <h1 class="page-title">PLN</h1>
      </div>
    </div>

    <div class="card">
      <div class="input-wrap">
        <div class="input-area">
          <div class="input-lbl">ID Pelanggan / No Meter</div>
          <input type="tel" id="meterInput" inputmode="numeric" maxlength="13" placeholder="Contoh: 14229852927" value="<?php echo htmlspecialchars($prefillMeter, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <button type="button" class="clear-btn" id="clearBtn" aria-label="Hapus">&times;</button>
      </div>

      <div class="error-msg" id="meterError">Masukkan nomor meter / ID pelanggan PLN yang valid (minimal 10 digit angka).</div>

      <div class="mode-row">
        <div class="radio-pill">
          <div class="radio-dot"></div>
          <span>Token</span>
        </div>
        <a href="../tools/kalkulator-setrum.php" class="calc-btn">
          <span class="calc-dot">&#9889;</span>
          <span>Kalkulator Setrum</span>
          <span>&rarr;</span>
        </a>
      </div>

      <div id="recentWrap" style="display:none;">
        <div class="recent-lbl">Bayar lagi</div>
        <button type="button" class="recent-pill" id="recentBtn">
          <span class="pln-ico">&#9889;</span>
          <span style="text-align:left;">
            <span class="rec-num" id="recentNum" style="display:block;"></span>
            <span class="rec-name">PLN Token</span>
          </span>
        </button>
      </div>
    </div>

    <div class="card">
      <div class="grid-title">Pilih Nominal Token</div>
      <div class="nom-grid">
        <?php foreach ($nominals as $item):
          $isSelected = ((int)$item['amount'] === $prefillNominal);
          $badgeText = $isSelected ? 'DIPILIH' : $item['badge'];
        ?>
        <button
          type="button"
          class="nom-card<?php echo $isSelected ? ' selected' : ''; ?>"
          data-amount="<?php echo (int)$item['amount']; ?>"
          data-price="<?php echo (int)$item['price']; ?>"
          data-strike="<?php echo (int)$item['strike']; ?>"
        >
          <?php if ($badgeText !== ''): ?>
            <span class="nom-badge"><?php echo htmlspecialchars($badgeText, ENT_QUOTES, 'UTF-8'); ?></span>
            <div class="nom-top">
          <?php else: ?>
            <div class="nom-top no-badge">
          <?php endif; ?>
            <div class="nom-amount"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></div>
          </div>
          <div class="nom-bottom">
            <?php if ($item['strike'] > 0): ?>
              <span class="nom-strike">Rp <?php echo number_format($item['strike'], 0, ',', '.'); ?></span>
            <?php else: ?>
              <span class="nom-strike" style="visibility:hidden;">-</span>
            <?php endif; ?>
            <span class="nom-price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></span>
          </div>
        </button>
        <?php endforeach; ?>
      </div>
    </div>

    <p class="footnote">Harga di halaman ini masih contoh sebelum terhubung ke API/supplier. Klik nominal untuk lanjut ke Konfirmasi Pembayaran.</p>
  </div>

<script>
(function() {
  const meterInput = document.getElementById('meterInput');
  const clearBtn   = document.getElementById('clearBtn');
  const meterError = document.getElementById('meterError');
  const recentWrap = document.getElementById('recentWrap');
  const recentBtn  = document.getElementById('recentBtn');
  const recentNum  = document.getElementById('recentNum');
  const themeBtn   = document.getElementById('themeBtn');

  if (localStorage.getItem('rd_theme') === 'dark') {
    document.body.classList.add('rd-dark');
  }
  themeBtn.addEventListener('click', function() {
    document.body.classList.toggle('rd-dark');
    localStorage.setItem('rd_theme', document.body.classList.contains('rd-dark') ? 'dark' : 'light');
  });

  const savedMeter = localStorage.getItem('rd_last_pln_meter') || '';
  if (savedMeter.length >= 10) {
    recentNum.textContent = savedMeter;
    recentWrap.style.display = 'block';
  }
  recentBtn.addEventListener('click', function() {
    meterInput.value = savedMeter;
    meterError.style.display = 'none';
    meterInput.focus();
  });

  meterInput.addEventListener('input', function() {
    this.value = this.value.replace(/\D+/g, '').slice(0, 13);
    if (this.value.length >= 10) meterError.style.display = 'none';
  });

  clearBtn.addEventListener('click', function() {
    meterInput.value = '';
    meterError.style.display = 'none';
    meterInput.focus();
  });

  document.querySelectorAll('.nom-card').forEach(function(card) {
    card.addEventListener('click', function() {
      const meter = meterInput.value.replace(/\D+/g, '');
      if (meter.length < 10) {
        meterError.style.display = 'block';
        meterInput.focus();
        return;
      }
      localStorage.setItem('rd_last_pln_meter', meter);
      const amount = card.getAttribute('data-amount');
      const price  = card.getAttribute('data-price');
      const strike = card.getAttribute('data-strike');
      const url = '../cekout.php?layanan=' + encodeURIComponent('PLN Token')
        + '&kode=pln'
        + '&tujuan=' + encodeURIComponent(meter)
        + '&nominal=' + encodeURIComponent(amount)
        + '&harga=' + encodeURIComponent(price)
        + '&coret=' + encodeURIComponent(strike)
        + '&admin=1900'
        + '&kembali=' + encodeURIComponent('digital/pln.php?nominal=' + amount + '&meter=' + meter);
      window.location.href = url;
    });
  });
})();
</script>
</body>
</html>
