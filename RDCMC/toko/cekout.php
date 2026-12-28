<?php
// RDCMC/toko/cekout.php
// Halaman Konfirmasi Pembayaran Terpadu (tanpa topbar kapsul & dasi ungu)

$layanan = isset($_GET['layanan']) ? htmlspecialchars(trim($_GET['layanan']), ENT_QUOTES, 'UTF-8') : 'Token PLN';
$kode    = isset($_GET['kode'])    ? htmlspecialchars(trim($_GET['kode']), ENT_QUOTES, 'UTF-8')    : 'PLN50';
$tujuan  = isset($_GET['tujuan'])  ? htmlspecialchars(trim($_GET['tujuan']), ENT_QUOTES, 'UTF-8')  : '-';
$nominal = isset($_GET['nominal']) ? htmlspecialchars(trim($_GET['nominal']), ENT_QUOTES, 'UTF-8') : '50.000';
$harga   = isset($_GET['harga'])   ? (int)$_GET['harga']   : 50000;
$coret   = isset($_GET['coret'])   ? (int)$_GET['coret']   : 0;
$admin   = isset($_GET['admin'])   ? (int)$_GET['admin']   : 1400;
$kembali = isset($_GET['kembali']) ? htmlspecialchars(trim($_GET['kembali']), ENT_QUOTES, 'UTF-8') : 'digital/pln.php';

$total = $harga + $admin;

function rupiah($angka) {
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Konfirmasi Pembayaran - RDCMC</title>
  <style>
    :root {
      --bg: #f6f6f7;
      --surface: #ffffff;
      --text: #111111;
      --muted: #6b7280;
      --border: #e5e7eb;
      --accent: #111111;
      --accent-text: #ffffff;
      --danger: #dc2626;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: var(--bg);
      color: var(--text);
      line-height: 1.5;
      padding-bottom: 100px;
    }
    .topbar-simple {
      position: sticky;
      top: 0;
      z-index: 20;
      background: var(--surface);
      border-bottom: 1px solid var(--border);
      padding: 14px 16px;
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .btn-close {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 34px;
      height: 34px;
      border-radius: 50%;
      border: 1px solid var(--border);
      color: var(--text);
      text-decoration: none;
      font-size: 18px;
      background: var(--surface);
    }
    .topbar-title {
      font-size: 16px;
      font-weight: 700;
    }
    .container {
      max-width: 480px;
      margin: 0 auto;
      padding: 16px;
      display: flex;
      flex-direction: column;
      gap: 14px;
    }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 16px;
    }
    .card-title {
      font-size: 13px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--muted);
      margin-bottom: 12px;
    }
    .row {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 12px;
      padding: 6px 0;
      font-size: 14px;
    }
    .row .label { color: var(--muted); }
    .row .value { font-weight: 600; text-align: right; word-break: break-word; }
    .strike {
      color: var(--muted);
      text-decoration: line-through;
      font-weight: 400;
      font-size: 12px;
      margin-right: 6px;
    }
    .divider {
      border: 0;
      border-top: 1px dashed var(--border);
      margin: 10px 0;
    }
    .row.total .label,
    .row.total .value {
      font-size: 16px;
      font-weight: 800;
      color: var(--text);
    }
    .methods {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .method-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      border: 1.5px solid var(--border);
      border-radius: 12px;
      padding: 12px 14px;
      cursor: pointer;
      transition: border-color 0.15s, background 0.15s;
    }
    .method-item.active {
      border-color: var(--accent);
      background: #f9fafb;
    }
    .method-left {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .method-name { font-size: 14px; font-weight: 700; }
    .method-desc { font-size: 12px; color: var(--muted); }
    .method-item input[type="radio"] {
      accent-color: var(--accent);
      width: 18px;
      height: 18px;
    }
    .footer-bar {
      position: fixed;
      left: 0;
      right: 0;
      bottom: 0;
      background: var(--surface);
      border-top: 1px solid var(--border);
      padding: 12px 16px;
      z-index: 30;
    }
    .footer-inner {
      max-width: 480px;
      margin: 0 auto;
    }
    .btn-pay {
      width: 100%;
      border: none;
      border-radius: 999px;
      padding: 14px 20px;
      background: var(--accent);
      color: var(--accent-text);
      font-size: 15px;
      font-weight: 700;
      cursor: pointer;
    }
    .btn-pay:active { opacity: 0.9; }
    .toast {
      display: none;
      margin-top: 10px;
      padding: 10px 12px;
      border-radius: 10px;
      background: #111111;
      color: #ffffff;
      font-size: 13px;
      text-align: center;
    }
  </style>
</head>
<body>

  <header class="topbar-simple">
    <a href="<?= $kembali ?>" class="btn-close" aria-label="Tutup">&times;</a>
    <div class="topbar-title">Konfirmasi pembayaran</div>
  </header>

  <main class="container">
    <section class="card">
      <div class="card-title">Detail Transaksi</div>
      <div class="row">
        <span class="label">Layanan</span>
        <span class="value"><?= $layanan ?></span>
      </div>
      <div class="row">
        <span class="label">Produk</span>
        <span class="value"><?= $nominal ?> (<?= $kode ?>)</span>
      </div>
      <div class="row">
        <span class="label">ID / Tujuan</span>
        <span class="value"><?= $tujuan ?></span>
      </div>
    </section>

    <section class="card">
      <div class="card-title">Rincian Harga</div>
      <div class="row">
        <span class="label">Harga Produk</span>
        <span class="value">
          <?php if ($coret > $harga): ?>
            <span class="strike"><?= rupiah($coret) ?></span>
          <?php endif; ?>
          <?= rupiah($harga) ?>
        </span>
      </div>
      <div class="row">
        <span class="label">Biaya Admin</span>
        <span class="value"><?= rupiah($admin) ?></span>
      </div>
      <hr class="divider" />
      <div class="row total">
        <span class="label">Total Bayar</span>
        <span class="value"><?= rupiah($total) ?></span>
      </div>
    </section>

    <section class="card">
      <div class="card-title">Metode Pembayaran</div>
      <div class="methods" id="methodList">
        <label class="method-item active">
          <div class="method-left">
            <div>
              <div class="method-name">QRIS</div>
              <div class="method-desc">Scan dari semua bank &amp; e-wallet</div>
            </div>
          </div>
          <input type="radio" name="metode" value="QRIS" checked />
        </label>

        <label class="method-item">
          <div class="method-left">
            <div>
              <div class="method-name">Transfer Bank</div>
              <div class="method-desc">BCA / BRI / BNI / Mandiri</div>
            </div>
          </div>
          <input type="radio" name="metode" value="Transfer Bank" />
        </label>

        <label class="method-item">
          <div class="method-left">
            <div>
              <div class="method-name">E-Wallet</div>
              <div class="method-desc">DANA / OVO / GoPay / ShopeePay</div>
            </div>
          </div>
          <input type="radio" name="metode" value="E-Wallet" />
        </label>
      </div>
      <div class="toast" id="payToast"></div>
    </section>
  </main>

  <div class="footer-bar">
    <div class="footer-inner">
      <button type="button" class="btn-pay" id="btnPay">Bayar <?= rupiah($total) ?> &rarr;</button>
    </div>
  </div>

  <script>
    const items = document.querySelectorAll('.method-item');
    items.forEach(item => {
      item.addEventListener('click', () => {
        items.forEach(el => el.classList.remove('active'));
        item.classList.add('active');
        item.querySelector('input[type="radio"]').checked = true;
      });
    });

    document.getElementById('btnPay').addEventListener('click', () => {
      const metode = document.querySelector('input[name="metode"]:checked').value;
      const toast = document.getElementById('payToast');
      toast.style.display = 'block';
      toast.textContent = 'Pesanan <?= $kode ?> (' + metode + ') sebesar <?= rupiah($total) ?> siap dihubungkan ke payment gateway.';
    });
  </script>
</body>
</html>
