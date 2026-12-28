<?php
// RDCMC/tools/kalkulator-setrum.php
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kalkulator Pemakaian Setrum - RDCMC</title>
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
      position: relative;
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
      cursor: pointer;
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
      position: relative;
      z-index: 2;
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
    .card-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
    }
    .card-title { font-size: 15px; font-weight: 700; }
    .grid-2 {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }
    label.field {
      display: flex;
      flex-direction: column;
      gap: 4px;
      font-size: 12px;
      font-weight: 600;
      color: var(--muted);
    }
    select, input[type="number"], input[type="text"] {
      width: 100%;
      padding: 9px 10px;
      border: 1px solid var(--border);
      border-radius: 10px;
      font-size: 14px;
      color: var(--text);
      background: #ffffff;
    }
    .presets {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin-bottom: 12px;
    }
    .preset-btn {
      border: 1px solid var(--border);
      background: var(--surface);
      color: var(--text);
      border-radius: 999px;
      padding: 6px 11px;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
    }
    .preset-btn:active { background: var(--purple-soft); border-color: var(--purple); }
    .alat-list {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .alat-row {
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 10px;
      display: flex;
      flex-direction: column;
      gap: 8px;
      background: #fafafa;
    }
    .alat-top {
      display: flex;
      gap: 8px;
      align-items: center;
    }
    .btn-del {
      border: none;
      background: #fee2e2;
      color: #b91c1c;
      border-radius: 8px;
      padding: 8px 10px;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
    }
    .alat-inputs {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
    }
    .btn-add {
      width: 100%;
      margin-top: 10px;
      padding: 10px 14px;
      border-radius: 10px;
      border: 1.5px dashed #a1a1aa;
      background: transparent;
      color: var(--text);
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
    }
    .result-box {
      background: #111111;
      color: #ffffff;
      border-radius: 16px;
      padding: 16px;
    }
    .result-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
      margin-bottom: 14px;
    }
    .res-label { font-size: 12px; color: #d4d4d8; }
    .res-val { font-size: 20px; font-weight: 800; margin-top: 2px; }
    .btn-buy {
      display: block;
      width: 100%;
      text-align: center;
      background: #ffffff;
      color: #111111;
      text-decoration: none;
      padding: 12px 16px;
      border-radius: 999px;
      font-size: 14px;
      font-weight: 800;
    }
    .note {
      font-size: 12px;
      color: var(--muted);
      line-height: 1.55;
    }
    .note strong { color: var(--text); }
  </style>
</head>
<body>

  <header class="header-wrap">
    <div class="topbar-capsule">
      <a href="../index.php" class="brand">RD</a>
      <div class="top-actions">
        <a href="../digital/pln.php" class="icon-btn" title="Token PLN">&#9889;</a>
        <a href="../index.php" class="icon-btn" title="Beranda">&#8962;</a>
      </div>
    </div>
    <div class="hero-text">
      <h1>Kalkulator Setrum Rumah</h1>
      <p>Hitung estimasi kWh &amp; kebutuhan token PLN per bulan</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <div class="card-title" style="margin-bottom:10px;">Golongan Tarif &amp; PPJ</div>
      <div class="grid-2">
        <label class="field">
          Tarif per kWh
          <select id="tarif">
            <option value="1352">900 VA Non-Subsidi (Rp 1.352)</option>
            <option value="1444.7" selected>1.300–2.200 VA (Rp 1.445)</option>
            <option value="1699.5">3.500–5.500 VA (Rp 1.700)</option>
            <option value="605">900 VA Subsidi (Rp 605)</option>
          </select>
        </label>
        <label class="field">
          PPJ Daerah (%)
          <input type="number" id="ppj" value="5" min="0" max="15" step="0.5" />
        </label>
      </div>
    </section>

    <section class="card">
      <div class="card-head">
        <div class="card-title">Daftar Alat Listrik</div>
      </div>

      <div class="presets">
        <button type="button" class="preset-btn" data-nama="Kipas Angin" data-watt="50" data-jam="8">+ Kipas</button>
        <button type="button" class="preset-btn" data-nama="TV LED" data-watt="65" data-jam="6">+ TV</button>
        <button type="button" class="preset-btn" data-nama="Kulkas" data-watt="120" data-jam="12">+ Kulkas</button>
        <button type="button" class="preset-btn" data-nama="Rice Cooker" data-watt="350" data-jam="2">+ Rice Cooker</button>
        <button type="button" class="preset-btn" data-nama="AC 1/2 PK" data-watt="400" data-jam="8">+ AC</button>
      </div>

      <div class="alat-list" id="alatList"></div>
      <button type="button" class="btn-add" id="btnAdd">+ Tambah Alat</button>
    </section>

    <section class="result-box">
      <div class="result-grid">
        <div>
          <div class="res-label">Pemakaian / hari</div>
          <div class="res-val" id="resHari">0,00 kWh</div>
        </div>
        <div>
          <div class="res-label">Pemakaian / bulan (30 hr)</div>
          <div class="res-val" id="resBulan">0,00 kWh</div>
        </div>
        <div>
          <div class="res-label">Estimasi Biaya + PPJ</div>
          <div class="res-val" id="resBiaya">Rp 0</div>
        </div>
        <div>
          <div class="res-label">Rekomendasi Token</div>
          <div class="res-val" id="resToken">Rp 20.000</div>
        </div>
      </div>
      <a href="../digital/pln.php" class="btn-buy" id="btnBuyToken">Beli Token Rp 20.000 &rarr;</a>
    </section>

    <section class="card">
      <p class="note">
        <strong>Catatan teknis:</strong> Perhitungan memakai rumus energi standar
        <strong>E (kWh) = (Watt &times; Jam) / 1000</strong>.
        Alat seperti <strong>kulkas</strong>, <strong>AC</strong>, dan <strong>dispenser</strong> memiliki siklus nyala-mati otomatis (<em>duty cycle</em>), sehingga jam aktif efektifnya biasanya lebih rendah dari 24 jam.
      </p>
    </section>
  </main>

  <script>
    const alatList = document.getElementById('alatList');
    const tarifEl = document.getElementById('tarif');
    const ppjEl = document.getElementById('ppj');
    const nominalOptions = [20000, 50000, 100000, 200000, 500000, 1000000];

    function formatRp(n) {
      return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    function addAlat(nama = 'Lampu LED', watt = 15, jam = 10) {
      const row = document.createElement('div');
      row.className = 'alat-row';
      row.innerHTML = `
        <div class="alat-top">
          <input type="text" class="in-nama" value="${nama}" placeholder="Nama alat" />
          <button type="button" class="btn-del" title="Hapus">&times;</button>
        </div>
        <div class="alat-inputs">
          <label class="field">Daya (Watt)
            <input type="number" class="in-watt" value="${watt}" min="0" step="1" />
          </label>
          <label class="field">Lama (Jam/hari)
            <input type="number" class="in-jam" value="${jam}" min="0" max="24" step="0.5" />
          </label>
        </div>
      `;
      row.querySelector('.btn-del').addEventListener('click', () => {
        row.remove();
        hitung();
      });
      row.querySelectorAll('input').forEach(inp => inp.addEventListener('input', hitung));
      alatList.appendChild(row);
      hitung();
    }

    function hitung() {
      let totalHariKwh = 0;
      document.querySelectorAll('.alat-row').forEach(row => {
        const watt = parseFloat(row.querySelector('.in-watt').value) || 0;
        const jam  = parseFloat(row.querySelector('.in-jam').value) || 0;
        totalHariKwh += (watt * jam) / 1000;
      });

      const totalBulanKwh = totalHariKwh * 30;
      const tarif = parseFloat(tarifEl.value) || 1444.7;
      const ppj   = parseFloat(ppjEl.value) || 0;
      const biaya = totalBulanKwh * tarif * (1 + ppj / 100);

      let rekToken = nominalOptions[nominalOptions.length - 1];
      for (const opt of nominalOptions) {
        if (biaya <= opt) {
          rekToken = opt;
          break;
        }
      }

      document.getElementById('resHari').textContent  = totalHariKwh.toFixed(2).replace('.', ',') + ' kWh';
      document.getElementById('resBulan').textContent = totalBulanKwh.toFixed(2).replace('.', ',') + ' kWh';
      document.getElementById('resBiaya').textContent = formatRp(biaya);
      document.getElementById('resToken').textContent = formatRp(rekToken);

      const buyBtn = document.getElementById('btnBuyToken');
      buyBtn.textContent = 'Beli Token ' + formatRp(rekToken) + ' \u2192';
      buyBtn.href = '../digital/pln.php?rekomendasi=' + rekToken;
    }

    document.getElementById('btnAdd').addEventListener('click', () => addAlat('Alat Baru', 50, 2));
    document.querySelectorAll('.preset-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        addAlat(btn.dataset.nama, btn.dataset.watt, btn.dataset.jam);
      });
    });

    tarifEl.addEventListener('change', hitung);
    ppjEl.addEventListener('input', hitung);

    // Contoh awal
    addAlat('Lampu LED Rumah', 40, 10);
    addAlat('Kulkas', 120, 12);
  </script>
</body>
</html>
