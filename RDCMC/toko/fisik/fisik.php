<?php
$selCat = strtolower(trim($_GET['cat'] ?? 'all'));
$fisikProducts = array_values(array_filter($products, function ($p) use ($selCat) {
    if ((int)($p['is_physical'] ?? 0) !== 1) return false;
    if ($selCat !== 'all' && strtolower(trim($p['category'] ?? '')) !== $selCat) return false;
    return true;
}));
?>
<div class="gp-wrap">
  <div class="gp-topbar">
    <div class="gp-topbar-left">
      <a class="gp-back" href="<?= toko_url('all') ?>" title="Kembali ke Toko">&larr;</a>
      <h1 class="gp-title">Produk Fisik</h1>
    </div>
    <a class="gp-pill-btn" href="index.php?toko=all">Semua</a>
  </div>

  <div class="gp-card">
    <div style="font-size:13px;font-weight:800;margin-bottom:6px;">Data Penerima &amp; Ongkir</div>
    <input class="mp-input" id="custTarget" type="text" placeholder="Nama Penerima / No HP"/>
    <div id="shippingCourierBox" style="margin-top:8px;">
      <label style="font-size:12px;font-weight:700;display:block;">Pilih Layanan Kurir</label>
      <select class="mp-select" id="shippingCourier">
        <?php foreach ($shippingServices as $svc): ?>
          <option value="<?= htmlspecialchars($svc['code'] ?? 'REG') ?>">
            <?= htmlspecialchars(($svc['name'] ?? 'Kurir') . ' — Rp ' . number_format((int)($svc['rate_idr'] ?? 0), 0, ',', '.') . '/kg' . (!empty($svc['etd']) ? ' (' . $svc['etd'] . ')' : '')) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <textarea class="mp-textarea" id="shippingAddress" rows="3" placeholder="Alamat lengkap pengiriman (wajib untuk Ongkir &amp; COD)"></textarea>
    <?php if ($freeShipMinIdr > 0): ?>
      <div class="gp-info-strip" style="margin-top:10px;">
        Gratis ongkir minimal belanja Rp<?= number_format($freeShipMinIdr, 0, ',', '.') ?>
      </div>
    <?php elseif ($codEnabled && $codNote !== ''): ?>
      <div class="gp-info-strip" style="margin-top:10px;">
        COD aktif: <?= htmlspecialchars($codNote) ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="gp-nom-grid">
    <?php if (empty($fisikProducts)): ?>
      <div class="gp-card" style="grid-column:1/-1;font-size:13px;color:#71717a;">Belum ada produk fisik aktif.</div>
    <?php else: foreach ($fisikProducts as $p): ?>
      <button type="button"
              class="gp-nom-card"
              onclick="openConfirmForProduct(<?= htmlspecialchars(json_encode($p['code']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($p['name']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode(((int)$p['weight_gram']) . ' gram'), ENT_QUOTES, 'UTF-8') ?>)">
        <div class="gp-nom-top">
          <span class="gp-nom-val" style="font-size:14px;"><?= htmlspecialchars($p['name']) ?></span>
          <span class="gp-nom-days"><?= (int)$p['weight_gram'] ?>g</span>
        </div>
        <div class="gp-nom-price">
          Rp<?= number_format((int)$p['price_idr'], 0, ',', '.') ?>
          <span class="gp-nom-usd">$<?= number_format((float)$p['price_usd'], 2) ?></span>
        </div>
      </button>
    <?php endforeach; endif; ?>
  </div>
</div>
