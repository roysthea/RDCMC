<?php
// RDCMC/toko/pln.php
$rekomendasi = isset($_GET['rekomendasi']) ? (int)$_GET['rekomendasi'] : 0;

$produk_pln = [
    ['kode' => 'PLN20',   'nominal' => '20.000',    'nilai' => 20000,   'harga' => 20000,   'coret' => 21500,   'admin' => 1400],
    ['kode' => 'PLN50',   'nominal' => '50.000',    'nilai' => 50000,   'harga' => 50000,   'coret' => 51500,   'admin' => 1400],
    ['kode' => 'PLN100',  'nominal' => '100.000',   'nilai' => 100000,  'harga' => 100000,  'coret' => 102000,  'admin' => 1400],
    ['kode' => 'PLN200',  'nominal' => '200.000',   'nilai' => 200000,  'harga' => 200000,  'coret' => 202500,  'admin' => 1400],
    ['kode' => 'PLN500',  'nominal' => '500.000',   'nilai' => 500000,  'harga' => 500000,  'coret' => 503000,  'admin' => 1400],
    ['kode' => 'PLN1000', 'nominal' => '1.000.000', 'nilai' => 1000000, 'harga' => 1000000, 'coret' => 1003500, 'admin' => 1400],
];

function rupiah($angka) {
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Token Listrik PLN - RDCMC</title>
  <style>
    :root {
      --bg: #f4f4f5;
      --surface: #ffffff;
      --text: #111111;
      --muted: #6b7280;
      --border: #e5e7eb;
      --purple: #6d28d9;
      --purple-soft: #f5f3ff;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: var(--bg);
      color: var(--text);
      padding-bottom: 40px;
    }
    /* Topbar kapsul + dasi ungu */
    .header-wrap {
      background: var(--purple);
      padding: 14px 16px 34px;
      border-bottom-left-radius: 26px;
      border-bottom-right-radius: 26px;
    }
    .topbar-capsule {
      max-width: 480px;
      margin: 0 auto;
      background: var(--surface);
      border-radius: 999px;
      padding: 8px 14px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      box-shadow: 0 4px 14px rgba(0,0,0,0.08);
    }
    .brand {
      font-weight: 900;
      font-size: 16px;
      letter-spacing: -0.02em;
      color: var(--text);
      text-decoration: none;
    }
    .top-actions {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .icon-btn {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      border: 1px solid var(--border);
      background: var(--surface);
      color: var(--text);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
      font-size: 14px;
    }
    .hero-text {
      max-width: 480px;
      margin: 14px auto 0;
      color: #ffffff;
      text-align: center;
    }
    .hero-text h1 { font-size: 20px; font-weight: 800; }
    .hero-text p { font-size: 13px; opacity: 0.9; margin-top: 4px; }

    .container {
      max-width: 480px;
      margin: -20px auto 0;
      padding: 0 16px;
      display: flex;
      flex-direction: column;
      gap: 14px;
    }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 16px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.03);
    }
    .mode-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 14px;
    }
    .radio-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 14px;
      font-weight: 700;
      cursor: default;
    }
    .radio-dot {
      width: 16px;
      height: 16px;
      border-radius: 50%;
      border: 5px solid #111111;
      background: #ffffff;
    }
    .btn-calc {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 7px 12px;
      border-radius: 999px;
      background: var(--purple-soft);
      color: var(--purple);
      border: 1px solid #ddd6fe;
      font-size: 12px;
      font-weight: 700;
      text-decoration: none;
    }
    .label-input {
      display: block;
      font-size: 12px;
      font-weight: 700;
      color: var(--muted);
      margin-bottom: 6px;
    }
    .input-meter {
      width: 100%;
      padding: 11px 14px;
      border: 1.5px solid var(--border);
      border-radius: 12px;
      font-size: 15px;
      font-weight: 600;
      color: var(--text);
      outline: none;
    }
    .input-meter:focus { border-color: #111111; }
    .history-wrap {
      margin-top: 10px;
      display: none;
      align-items: center;
      gap: 6px;
      flex-wrap: wrap;
    }
    .history-label { font-size: 11px; color: var(--muted); font-weight: 600; }
    .history-chip {
      border: 1px solid var(--border);
      background: #fafafa;
      color: var(--text);
      border-radius: 999px;
      padding: 4px 10px;
      font-size: 11px;
      font-weight: 600;
      cursor: pointer;
    }
    .grid-title {
      font-size: 14px;
      font-weight: 700;
      margin-bottom: 10px;
    }
    .grid-nominal {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }
    .nom-card {
      border: 1.5px solid var(--border);
      border-radius: 14px;
      padding: 14px 12px;
      background: var(--surface);
      text-align: left;
      cursor: pointer;
      display: flex;
      flex-direction: column;
      gap: 4px;
      transition: border-color 0.15s, transform 0.1s;
    }
    .nom-card:active { transform: scale(0.98); }
    .nom-card.recommended {
      border-color: var(--purple);
      background: var(--purple-soft);
    }
    .nom-badge {
      display: inline-block;
      align-self: flex-start;
      font-size: 10px;
      font-weight: 700;
      color: var(--purple);
      background: #ede9fe;
      padding: 2px 7px;
      border-radius: 999px;
      margin-bottom: 2px;
    }
    .nom-title {
      font-size: 16px;
      font-weight: 800;
      color: var(--text);
    }
    .nom-coret {
      font-size: 11px;
      color: var(--muted);
      text-decoration: line-through;
    }
    .nom-harga {
      font-size: 13px;
      font-weight: 700;
      color: #111111;
    }
    .err-msg {
      display: none;
      margin-top: 8px;
      font-size: 12px;
      color: #dc2626;
      font-weight: 600;
    }
  </style>
</head>
<body>

  <header class="header-wrap">
    <div class="topbar-capsule">
      <a href="../index.php" class="brand">RD</a>
      <div class="top-actions">
        <a href="../index.php" class="icon-btn" title="Beranda">&#8962;</a>
      </div>
    </div>
    <div class="hero-text">
      <h1>Token Listrik PLN</h1>
      <p>Isi token prabayar cepat &amp; praktis</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <div class="mode-row">
        <div class="radio-pill">
          <span class="radio-dot"></span>
          <span>Token</span>
        </div>
        <a href="../tools/kalkulator-setrum.php" class="btn-calc">Kalkulator Setrum &rarr;</a>
      </div>

      <label for="idMeter" class="label-input">No. Meter / ID Pelanggan</label>
      <input
        type="tel"
        id="idMeter"
        class="input-meter"
        placeholder="Contoh: 531234567890"
        inputmode="numeric"
        maxlength="16"
      />
      <div class="err-msg" id="errMsg">Masukkan No. Meter / ID Pelanggan dulu (minimal 8 digit).</div>

      <div class="history-wrap" id="historyWrap">
        <span class="history-label">Bayar lagi:</span>
        <div id="historyList" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
      </div>
    </section>

    <section class="card">
      <div class="grid-title">Pilih Nominal Token</div>
      <div class="grid-nominal">
        <?php foreach ($produk_pln as $item): ?>
          <?php $isRec = ($rekomendasi > 0 && $rekomendasi === $item['nilai']); ?>
          <button
            type="button"
            class="nom-card<?= $isRec ? ' recommended' : '' ?>"
            data-kode="<?= $item['kode'] ?>"
            data-nominal="<?= $item['nominal'] ?>"
            data-harga="<?= $item['harga'] ?>"
            data-coret="<?= $item['coret'] ?>"
            data-admin="<?= $item['admin'] ?>"
          >
            <?php if ($isRec): ?>
              <span class="nom-badge">Rekomendasi</span>
            <?php endif; ?>
            <span class="nom-title"><?= $item['nominal'] ?></span>
            <span class="nom-coret"><?= rupiah($item['coret']) ?></span>
            <span class="nom-harga"><?= rupiah($item['harga'] + $item['admin']) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    </section>
  </main>

  <script>
    const idInput = document.getElementById('idMeter');
    const errMsg = document.getElementById('errMsg');
    const historyWrap = document.getElementById('historyWrap');
    const historyList = document.getElementById('historyList');
    const STORAGE_KEY = 'rdcmc_pln_history';

    function loadHistory() {
      let list = [];
      try {
        list = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
      } catch (e) { list = []; }
      if (!list.length) return;
      historyWrap.style.display = 'flex';
      historyList.innerHTML = '';
      list.slice(0, 3).forEach(num => {
        const chip = document.createElement('button');
        chip.type = 'button';
        chip.className = 'history-chip';
        chip.textContent = num;
        chip.addEventListener('click', () => {
          idInput.value = num;
          errMsg.style.display = 'none';
        });
        historyList.appendChild(chip);
      });
    }

    function saveHistory(num) {
      let list = [];
      try {
        list = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
      } catch (e) { list = []; }
      list = [num, ...list.filter(x => x !== num)].slice(0, 5);
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
      } catch (e) {}
    }

    document.querySelectorAll('.nom-card').forEach(btn => {
      btn.addEventListener('click', () => {
        const tujuan = idInput.value.replace(/\D/g, '');
        if (tujuan.length < 8) {
          errMsg.style.display = 'block';
          idInput.focus();
          return;
        }
        errMsg.style.display = 'none';
        saveHistory(tujuan);

        const params = new URLSearchParams({
          layanan: 'Token PLN',
          kode: btn.dataset.kode,
          tujuan: tujuan,
          nominal: btn.dataset.nominal,
          harga: btn.dataset.harga,
          coret: btn.dataset.coret,
          admin: btn.dataset.admin,
          kembali: 'pln.php'
        });
        window.location.href = 'cekout.php?' + params.toString();
      });
    });

    idInput.addEventListener('input', () => {
      if (idInput.value.replace(/\D/g, '').length >= 8) {
        errMsg.style.display = 'none';
      }
    });

    loadHistory();
  </script>
</body>
</html>
