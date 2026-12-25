<?php
$slug = trim($_GET['post'] ?? '');
$q = trim($_GET['q'] ?? '');
if ($slug !== '') {
$stmt = $pdo->prepare("SELECT * FROM posts WHERE slug = ? LIMIT 1");
$stmt->execute([$slug]);
$post = $stmt->fetch();
echo '<section class="mp-app-card">';
if (!$post) {
echo '<h2 style="margin:0 0 8px;">Artikel tidak ditemukan</h2><a href="' . page_url('blog') . '" class="mp-pill-action">&larr; Kembali ke Blog</a>';
} else {
echo '<div style="font-size:11px;color:#71717a;margin-bottom:4px;">' . htmlspecialchars($post['created_at']) . '</div>';
echo '<h2 style="margin:0 0 10px;font-size:20px;">' . htmlspecialchars($post['title']) . '</h2>';
echo '<div style="font-size:14px;line-height:1.75;white-space:pre-line;">' . htmlspecialchars($post['content']) . '</div>';
echo '<div style="margin-top:16px;"><a href="' . page_url('blog') . '" class="mp-pill-action">&larr; Semua Artikel</a></div>';
}
echo '</section>';
return;
}
$allPosts = ($q !== '')
? $pdo->prepare("SELECT id, title, slug, content, created_at FROM posts WHERE title LIKE ? OR content LIKE ? ORDER BY id DESC")
: null;
if ($allPosts) { $like = '%' . $q . '%'; $allPosts->execute([$like, $like]); $posts = $allPosts->fetchAll(); }
else { $posts = $pdo->query("SELECT id, title, slug, content, created_at FROM posts ORDER BY id DESC")->fetchAll(); }
?>
<section class="mp-app-card">
<div class="mp-card-head">
<h2 style="margin:0; font-size:18px;">Blog &amp; Info <?= htmlspecialchars($siteTitle) ?></h2>
<?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
<a class="mp-pill-action" href="index.php?page=admin&tab=blog">+ Tulis Artikel</a>
<?php endif; ?>
</div>
<form method="get" action="index.php" style="margin:10px 0 12px; display:flex; gap:6px;">
<input type="hidden" name="page" value="blog"/>
<input class="mp-input" style="margin:0;" name="q" placeholder="Cari artikel..." value="<?= htmlspecialchars($q) ?>"/>
<button class="mp-pill-action" type="submit">Cari</button>
</form>
<?php foreach ($posts as $post): ?>
<article style="margin-bottom:14px; padding-bottom:12px; border-bottom:1px solid #e4e4e7;">
<h3 style="margin:0 0 4px; font-size:15px;"><a href="index.php?page=blog&post=<?= urlencode($post['slug']) ?>" style="color:inherit;text-decoration:none;"><?= htmlspecialchars($post['title']) ?></a></h3>
<div style="font-size:11px; color:#71717a; margin-bottom:6px;"><?= htmlspecialchars($post['created_at']) ?></div>
<p style="margin:0 0 8px; font-size:13px; line-height:1.6;"><?= htmlspecialchars(mb_strimwidth($post['content'], 0, 160, '...')) ?></p>
<a href="index.php?page=blog&post=<?= urlencode($post['slug']) ?>" class="adm-btn-sm">Baca Selengkapnya &rarr;</a>
</article>
<?php endforeach; ?>
</section>
