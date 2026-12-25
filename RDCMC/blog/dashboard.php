<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
echo '<section class="mp-app-card"><h2 style="margin:0 0 8px;">Blog Dashboard</h2><p style="font-size:13px;">Akses khusus Admin. Silakan <a href="' . page_url('login') . '">login dengan akun Admin</a>.</p></section>';
return;
}
$bMsg = '';
$bErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$act = $_POST['act'] ?? '';
try {
if ($act === 'save_post') {
$id = (int)($_POST['id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$slug = strtolower(trim($_POST['slug'] ?: $title));
$slug = trim(preg_replace('/[^a-z0-9]+/', '-', $slug), '-') ?: ('post-' . time());
$content = trim($_POST['content'] ?? '');
if ($id > 0) {
$pdo->prepare("UPDATE posts SET title=?, slug=?, content=? WHERE id=?")->execute([$title, $slug, $content, $id]);
$bMsg = 'Artikel diperbarui.';
} else {
$pdo->prepare("INSERT INTO posts (title, slug, content) VALUES (?,?,?)")->execute([$title, $slug, $content]);
$bMsg = 'Artikel diterbitkan.';
}
} elseif ($act === 'del_post') {
$pdo->prepare("DELETE FROM posts WHERE id=?")->execute([(int)($_POST['id'] ?? 0)]);
$bMsg = 'Artikel dihapus.';
}
} catch (Throwable $e) {
$bErr = $e->getMessage();
}
}
$editPost = null;
if (isset($_GET['edit'])) {
$st = $pdo->prepare("SELECT * FROM posts WHERE id=?");
$st->execute([(int)$_GET['edit']]);
$editPost = $st->fetch();
}
$allPosts = $pdo->query("SELECT * FROM posts ORDER BY id DESC")->fetchAll();
?>
<section class="mp-app-card">
<div class="mp-card-head">
<h2 style="margin:0;font-size:18px;">Blog Dashboard</h2>
<a href="<?= page_url('blog') ?>" class="mp-pill-action">Lihat Blog &rarr;</a>
</div>
<?php if ($bMsg): ?><div class="adm-msg" style="margin-top:8px;"><?= htmlspecialchars($bMsg) ?></div><?php endif; ?>
<?php if ($bErr): ?><div class="adm-msg" style="margin-top:8px;background:#fee2e2;color:#991b1b;"><?= htmlspecialchars($bErr) ?></div><?php endif; ?>
<form method="post" style="margin:12px 0;">
<input type="hidden" name="act" value="save_post"/>
<input type="hidden" name="id" value="<?= (int)($editPost['id'] ?? 0) ?>"/>
<label style="font-size:12px;font-weight:700;">Judul Artikel</label>
<input class="mp-input" name="title" required placeholder="Judul artikel..." value="<?= htmlspecialchars($editPost['title'] ?? '') ?>"/>
<label style="font-size:12px;font-weight:700;display:block;margin-top:8px;">Slug (opsional)</label>
<input class="mp-input" name="slug" placeholder="otomatis-dari-judul" value="<?= htmlspecialchars($editPost['slug'] ?? '') ?>"/>
<label style="font-size:12px;font-weight:700;display:block;margin-top:8px;">Isi Artikel</label>
<textarea class="mp-textarea" name="content" rows="6" required placeholder="Tulis artikel di sini..."><?= htmlspecialchars($editPost['content'] ?? '') ?></textarea>
<button class="mp-dock-btn" style="margin-top:10px;" type="submit"><?= $editPost ? 'Update Artikel' : 'Terbitkan Artikel' ?></button>
</form>
<table class="adm-table">
<thead><tr><th>Judul</th><th>Tanggal</th><th>Aksi</th></tr></thead>
<tbody>
<?php foreach ($allPosts as $post): ?>
<tr>
<td><a href="index.php?page=blog&post=<?= urlencode($post['slug']) ?>" style="font-weight:700;color:inherit;"><?= htmlspecialchars($post['title']) ?></a></td>
<td><?= htmlspecialchars($post['created_at']) ?></td>
<td style="white-space:nowrap;">
<a class="adm-btn-sm" href="index.php?page=blog_dashboard&edit=<?= (int)$post['id'] ?>">Edit</a>
<form method="post" style="display:inline;" onsubmit="return confirm('Hapus artikel?')">
<input type="hidden" name="act" value="del_post"/><input type="hidden" name="id" value="<?= (int)$post['id'] ?>"/>
<button class="adm-btn-sm adm-btn-del" type="submit">Hapus</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</section>
