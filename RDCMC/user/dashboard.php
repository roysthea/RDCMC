<?php
$highlightRef = trim($_GET['ref'] ?? '');
$allUserTrx = [];
if (isset($_SESSION['user_id'])) {
$st = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 30");
$st->execute([$_SESSION['user_id']]);
$allUserTrx = $st->fetchAll();
}
?>
<section class="mp-app-card">
<h2 style="margin:0 0 8px; font-size:18px;">Dashboard Member</h2>
<?php if (!isset($_SESSION['user_id'])): ?>
<p style="font-size:13px;">Silakan <a href="<?= page_url('login') ?>">login terlebih dahulu</a>.</p>
<?php else: ?>
<?php if ($highlightRef !== ''): ?><div class="adm-msg">Ref transaksi: <?= htmlspecialchars($highlightRef) ?></div><?php endif; ?>
<p style="font-size:13px;">Halo, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong> (<?= htmlspecialchars($_SESSION['user_role'] ?? 'member') ?>)</p>
<table class="adm-table">
<thead><tr><th>Ref</th><th>Produk</th><th>Metode &amp; Status</th><th>SN / Resi</th></tr></thead>
<tbody>
<?php foreach ($allUserTrx as $t): ?>
<tr>
<td><strong><?= htmlspecialchars($t['ref_id']) ?></strong><br/>Rp <?= number_format((int)$t['amount_idr'], 0, ',', '.') ?></td>
<td><?= htmlspecialchars($t['product_name']) ?><br/><span style="opacity:0.7;"><?= htmlspecialchars($t['target_number']) ?></span></td>
<td><?= htmlspecialchars($t['payment_method']) ?> / <?= htmlspecialchars($t['payment_status']) ?></td>
<td><?= htmlspecialchars($t['sn_token'] ?: '-') ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
</section>
