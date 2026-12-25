<?php
$latestPosts = $pdo->query("SELECT title, slug, content, created_at FROM posts ORDER BY id DESC LIMIT 3")->fetchAll();
?>
<section class="mp-app-card">
<div class="mp-card-head">
<h2 style="margin:0; font-size:16px;">Blog &amp; Info</h2>
<a class="mp-pill-action" href="<?= page_url('blog') ?>">Lihat semua &rarr;</a>
</div>
<?php if (empty($latestPosts)): ?>
<p style="font-size:13px; color:#71717a; margin:8px 0 0;">Belum ada artikel terbaru.</p>
<?php else: ?>
<?php foreach ($latestPosts as $post): ?>
<div style="margin-top:8px; padding-top:8px; border-top:1px solid #e4e4e7;">
<a href="index.php?page=blog&post=<?= urlencode($post['slug']) ?>" style="font-weight:700; font-size:13px; color:inherit; text-decoration:none;"><?= htmlspecialchars($post['title']) ?></a>
<div style="font-size:12px; opacity:0.8; margin-top:2px;"><?= htmlspecialchars(mb_strimwidth($post['content'], 0, 110, '...')) ?></div>
</div>
<?php endforeach; ?>
<?php endif; ?>
</section>
