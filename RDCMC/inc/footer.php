<nav class="rd-footer-dock" aria-label="Navigasi Bawah">
  <div class="rd-footer-arch">
    <a class="rd-footer-link <?= ($toko === '' && $page === 'home') ? 'active' : '' ?>" href="<?= page_url('home') ?>">
      <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/>
      </svg>
      <span>Home</span>
    </a>

    <a class="rd-footer-link <?= ($toko === 'pulsa' || $toko === 'data' || $page === 'pulsa' || $page === 'data') ? 'active' : '' ?>" href="<?= toko_url('pulsa') ?>">
      <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M12 18h.01"/>
      </svg>
      <span>Pulsa</span>
    </a>

    <a class="rd-footer-center" href="<?= toko_url('all') ?>" aria-label="Buka Katalog <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?>">
      <span class="rd-footer-rd-pill">
        <span class="rd-footer-rd-badge">
          <img src="/assets/icons/rd.png" alt="RD" />
        </span>
      </span>
    </a>

    <a class="rd-footer-link <?= ($page === 'blog') ? 'active' : '' ?>" href="<?= page_url('blog') ?>">
      <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M4 4h16v16H4z" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>
      </svg>
      <span>Blog</span>
    </a>

    <a class="rd-footer-link <?= (in_array($page, ['dashboard', 'login', 'reg'], true)) ? 'active' : '' ?>" href="<?= isset($_SESSION['user_id']) ? page_url('dashboard') : page_url('login') ?>">
      <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6"/>
      </svg>
      <span>Akun</span>
    </a>
  </div>
</nav>

<div class="cfm-backdrop" id="confirmPayModal" onclick="if(event.target===this) closeConfirmModal()">
  <div class="cfm-sheet">
    <div class="cfm-head">
      <button type="button" class="cfm-close" onclick="closeConfirmModal()" aria-label="Tutup">&times;</button>
      <h3>Konfirmasi pembayaran</h3>
    </div>

    <div class="cfm-card">
      <div class="cfm-lbl">Nomor tujuan</div>
      <div class="cfm-target-box" id="cfmTarget">-</div>
    </div>

    <div class="cfm-card">
      <h4>Rincian pembelian</h4>
      <div class="cfm-row"><span>Provider</span><strong id="cfmProvider">-</strong></div>
      <div class="cfm-row"><span id="cfmProdLabel">Produk / Nominal</span><strong id="cfmProd">-</strong></div>
      <div class="cfm-row"><span>Masa berlaku / Tipe</span><strong id="cfmValidity">-</strong></div>
      <div class="cfm-row" id="cfmCourierRow" style="display:none;"><span>Kurir</span><strong id="cfmCourier">-</strong></div>
    </div>

    <div class="cfm-card">
      <h4>Rincian pembayaran</h4>
      <div class="cfm-row"><span>Harga</span><strong id="cfmBasePrice">-</strong></div>
      <div class="cfm-row" id="cfmShipRow" style="display:none;"><span>Ongkir</span><strong id="cfmShip">-</strong></div>
      <div class="cfm-row" id="cfmCodFeeRow" style="display:none;"><span>Biaya COD</span><strong id="cfmCodFee">-</strong></div>
      <div class="cfm-row cfm-total-row"><span>Total</span><strong id="cfmTotal">-</strong></div>
    </div>

    <div class="cfm-card">
      <h4>Metode pembayaran</h4>
      <div class="pay-opt-row" style="margin-top:4px;">
        <?php if ($tripayEnabled): ?>
          <button type="button" class="pay-opt-btn cfm-pay-opt" data-method="TRIPAY_IDR" onclick="setPaymentMethod('TRIPAY_IDR')">Tripay (IDR)</button>
        <?php endif; ?>
        <button type="button" class="pay-opt-btn cfm-pay-opt" data-method="PAYPAL_USD" onclick="setPaymentMethod('PAYPAL_USD')">PayPal (USD)</button>
        <?php if ($codEnabled): ?>
          <button type="button" id="cfmCodBtn" class="pay-opt-btn cfm-pay-opt" data-method="COD" onclick="setPaymentMethod('COD')" style="display:none;">COD</button>
        <?php endif; ?>
      </div>
    </div>

    <button type="button" class="cfm-pay-btn" id="btnConfirmPay" onclick="confirmAndSubmitOrder()">
      <span>Bayar</span>
      <span id="cfmBtnTotal">- &#10148;</span>
    </button>
  </div>
</div>

<div id="helpModal" class="rd-modal-backdrop" style="display:none;" onclick="if(event.target===this) closeModal('helpModal')">
  <div class="rd-modal-box">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
      <strong>Cara Order di <?= htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') ?></strong>
      <button type="button" class="rd-topbar-btn" onclick="closeModal('helpModal')" aria-label="Tutup">&times;</button>
    </div>
    <ol style="padding-left:18px; margin:0; font-size:13px; line-height:1.6;">
      <li>Masukkan nomor HP, ID tujuan, atau nama &amp; alamat penerima.</li>
      <li>Pilih kategori dan produk (Digital atau Fisik).</li>
      <li>Untuk produk fisik, ongkir otomatis dihitung per kg dan bisa pilih <strong>COD</strong> atau <strong>PayPal (USD)</strong>.</li>
      <li>Klik <strong>CHECKOUT SEKARANG</strong> untuk memproses pesanan.</li>
    </ol>
  </div>
</div>

<script>
window.STORE_CFG = {
  apiBaseUrl: <?= json_encode($apiBaseUrl) ?>,
  shipRateIdr: <?= (int)$shipRateIdr ?>,
  shipRateUsd: <?= json_encode((float)$shipRateUsd) ?>,
  freeShipMinIdr: <?= (int)$freeShipMinIdr ?>,
  shippingServices: <?= json_encode($shippingServices, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
  tripayEnabled: <?= $tripayEnabled ? 'true' : 'false' ?>,
  codEnabled: <?= $codEnabled ? 'true' : 'false' ?>,
  codFeeIdr: <?= (int)$codFeeIdr ?>,
  codFeeUsd: <?= json_encode((float)$codFeeUsd) ?>,
  codNote: <?= json_encode($codNote) ?>
};
const CATEGORIES = <?php echo json_encode($categories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const CATALOG = <?php echo json_encode($products, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
let currentCategory = 'all';
let searchKeyword = '';
let selectedProduct = CATALOG[0] || null;
let selectedPayment = 'PAYPAL_USD';
</script>
<script src="/assets/js/app.js?v=20261222-v2"></script>
</body>
</html>