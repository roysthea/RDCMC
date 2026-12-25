<?php
$regMsg = '';
$regErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'register') {
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$pass = $_POST['password'] ?? '';
if (!$name || !$email || strlen($pass) < 6) {
$regErr = 'Nama, email valid, dan password minimal 6 karakter wajib diisi.';
} else {
$chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$chk->execute([$email]);
if ($chk->fetch()) {
$regErr = 'Email sudah terdaftar. Silakan login.';
} else {
$hash = password_hash($pass, PASSWORD_DEFAULT);
$pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'member')")
->execute([$name, $email, $hash]);
$_SESSION['user_id'] = (int)$pdo->lastInsertId();
$_SESSION['user_name'] = $name;
$_SESSION['user_email'] = $email;
$_SESSION['user_role'] = 'member';
header('Location: index.php?page=dashboard');
exit;
}
}
}
?>
<section class="mp-app-card" style="max-width:440px;margin:0 auto;">
<h2 style="margin:0 0 4px;font-size:18px;">Daftar Akun Member</h2>
<p style="margin:0 0 12px;font-size:12px;opacity:.75;">Buat akun untuk menyimpan riwayat transaksi, SN, Token PLN &amp; Resi.</p>
<?php if ($regErr): ?><div class="adm-msg" style="background:#fee2e2;color:#991b1b;"><?= htmlspecialchars($regErr) ?></div><?php endif; ?>
<?php if ($regMsg): ?><div class="adm-msg"><?= htmlspecialchars($regMsg) ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="act" value="register"/>
<label style="font-size:12px;font-weight:700;">Nama Lengkap</label>
<input class="mp-input" name="name" required placeholder="Nama Anda" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"/>
<label style="font-size:12px;font-weight:700;display:block;margin-top:8px;">Email</label>
<input class="mp-input" type="email" name="email" required placeholder="email@domain.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>
<label style="font-size:12px;font-weight:700;display:block;margin-top:8px;">Password (min. 6 karakter)</label>
<input class="mp-input" type="password" name="password" required minlength="6"/>
<button class="mp-dock-btn" style="margin-top:14px;" type="submit">Daftar Sekarang</button>
</form>
<p style="font-size:12px;text-align:center;margin:12px 0 0;">Sudah punya akun? <a href="<?= page_url('login') ?>">Masuk di sini</a></p>
</section>
