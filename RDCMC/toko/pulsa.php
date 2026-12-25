<?php
$pulsaProducts = array_values(array_filter($products, function ($p) {
    return strtolower(trim($p['category'] ?? '')) === 'pulsa';
}));
?>
<div class="gp-wrap">
  <div class="gp-topbar">
    <div class="gp-topbar-left">
      <a class="gp-back" href="<?= toko_url('all') ?>" title="Kembali ke Toko">&larr;</a>
      <h1 class="gp-title">Pulsa</h1>
    </div>
    <a class="gp-pill-btn" href="index.php?page=data">Eksplor data</a>
  </div>

  <div class="gp-card">
    <div class="gp-phone-row">
      <div class="gp-phone-box">
        <div class="gp-phone-fields">
          <div class="gp-phone-label" id="gpProviderName">Nomor Tujuan</div>
          <input class="gp-phone-input" id="custTarget" type="tel" inputmode="numeric" placeholder="08xxxxxxxxxx" autocomplete="tel"/>
        </div>
        <div class="gp-op-badge" id="gpOpBadge" style="display:none;">OP</div>
      </div>
      <button class="gp-contact-btn" type="button" onclick="document.getElementById('custTarget').focus()" title="Isi Nomor">
        <span class="gp-contact-ico">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8V21h19.2v-1.8c0-3.2-6.4-4.8-9.6-4.8z"/></svg>
        </span>
        <span>Kontak</span>
      </button>
    </div>

    <a class="gp-postpaid" href="index.php?toko=all">
      <span>Lihat kategori lain atau produk fisik</span>
      <span>&rarr;</span>
    </a>

    <div class="gp-recent-title">Nomor yang sering dipakai</div>
    <div class="gp-recent-row" id="gpRecentRow"></div>

    <div class="gp-info-strip">
      Deteksi otomatis provider &bull; Bayar via Tripay (IDR) atau PayPal (USD)
    </div>
  </div>

  <div class="gp-nom-grid">
    <?php if (empty($pulsaProducts)): ?>
      <div class="gp-card" style="grid-column:1/-1;font-size:13px;color:#71717a;">Belum ada produk pulsa aktif.</div>
    <?php else: foreach ($pulsaProducts as $p):
      $rawName = $p['name'];
      $displayVal = $rawName;
      $displayDays = 'Instan';
      if (preg_match('/(\d{1,3})\.?000/', $rawName, $m)) {
          $num = (int)$m[1];
          $displayVal = $num . 'rb';
          $displayDays = $num <= 5 ? '7 hari' : ($num <= 12 ? '15 hari' : ($num <= 15 ? '20 hari' : '30 hari'));
      }
    ?>
      <button type="button"
              class="gp-nom-card"
              onclick="openConfirmForProduct(<?= htmlspecialchars(json_encode($p['code']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($displayVal), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($displayDays), ENT_QUOTES, 'UTF-8') ?>)">
        <div class="gp-nom-top">
          <span class="gp-nom-val"><?= htmlspecialchars($displayVal) ?></span>
          <span class="gp-nom-days"><?= htmlspecialchars($displayDays) ?></span>
        </div>
        <div class="gp-nom-price">
          Rp<?= number_format((int)$p['price_idr'], 0, ',', '.') ?>
          <span class="gp-nom-usd">$<?= number_format((float)$p['price_usd'], 2) ?></span>
        </div>
      </button>
    <?php endforeach; endif; ?>
  </div>
</div>
