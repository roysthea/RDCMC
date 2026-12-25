<?php
$loginMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'], $_POST['password'])) {
$email = trim($_POST['email']);
$pass = $_POST['password'];
$mode = $_POST['mode'] ?? 'login';
if ($mode === 'register') {
$name = trim($_POST['name'] ?? '') ?: explode('@', $email)[0];
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) { $loginMsg = 'Email sudah terdaftar.'; }
else {
$pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'member')")->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
$_SESSION['user_id'] = (int)$pdo->lastInsertId(); $_SESSION['user_name'] = $name; $_SESSION['user_role'] = 'member';
echo '<script>location.href="index.php?page=dashboard";</script>'; return;
}
} else {
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?"); $stmt->execute([$email]); $u = $stmt->fetch();
if ($u && password_verify($pass, $u['password'])) {
$_SESSION['user_id'] = (int)$u['id']; $_SESSION['user_name'] = $u['name']; $_SESSION['user_role'] = $u['role'];
echo '<script>location.href="index.php?page=dashboard";</script>'; return;
} else { $loginMsg = 'Email atau password salah.'; }
}
}
?>
<section class="mp-app-card">
<h2 style="margin:0 0 8px; font-size:18px;">Login / Daftar Member</h2>
<?php if ($loginMsg): ?><p style="color:#dc2626; font-size:13px;"><?= htmlspecialchars($loginMsg) ?></p><?php endif; ?>
<form method="post" action="<?= page_url('login') ?>">
<input class="mp-input" type="text" name="name" placeholder="Nama (khusus daftar baru)"/>
<input class="mp-input" type="email" name="email" placeholder="Alamat Email" required/>
<input class="mp-input" type="password" name="password" placeholder="Password" required/>
<div style="display:flex; gap:8px; margin-top:12px;">
<button class="mp-dock-btn" type="submit" name="mode" value="login">Masuk</button>
<button class="mp-pill-action" style="padding:0 16px;" type="submit" name="mode" value="register">Daftar</button>
</div>
</form>
</section>
