<?php
// inc/topbar.php — Kapsul topbar border 1px transparan (Logo tamu / Avatar user + Searchbar + Dark Mode)
$isLoggedIn = !empty($_SESSION['user_id']);
$userName   = trim($_SESSION['user_name'] ?? 'User');
$userAvatar = trim($_SESSION['user_avatar'] ?? '');
$userInit   = strtoupper(mb_substr($userName !== '' ? $userName : 'U', 0, 1, 'UTF-8'));
$searchVal  = trim($_GET['q'] ?? '');
?>
<div class="rd-cap-wrap">
<div class="rd-cap-bar">
<!-- Logo (tamu) / Avatar (user login) -->
<?php if ($isLoggedIn): ?>
<a class="rd-cap-brand" href="<?= function_exists('page_url') ? page_url('dashboard') : 'index.php?page=dashboard' ?>" title="Dashboard (<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>)">
<?php if ($userAvatar !== ''): ?>
<img src="<?= htmlspecialchars($userAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>"/>
<?php else: ?>
<span aria-hidden="true"><?= htmlspecialchars($userInit, ENT_QUOTES, 'UTF-8') ?></span>
<?php endif; ?>
</a>
<?php else: ?>
<a class="rd-cap-brand" href="<?= function_exists('page_url') ? page_url('home') : 'index.php?page=home' ?>" title="ROYSTHEA DIGITAL">
<img src="asset/icons/rd.png" alt="Logo RD" onerror="this.onerror=null;this.replaceWith(Object.assign(document.createElement('span'),{textContent:'RD'}));"/>
</a>
<?php endif; ?>

<!-- Searchbar -->
<form class="rd-cap-search" action="index.php" method="get" onsubmit="if(typeof handleTopSearch==='function'){handleTopSearch(this.q.value);return false;}">
<input type="hidden" name="toko" value="all"/>
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
<circle cx="11" cy="11" r="8"></circle>
<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
</svg>
<input class="rd-cap-input" type="search" name="q" value="<?= htmlspecialchars($searchVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="Cari pulsa, paket data, produk..." oninput="if(typeof handleTopSearch==='function') handleTopSearch(this.value);" aria-label="Cari produk"/>
</form>

<!-- Toggle Mode Dark -->
<button class="rd-cap-theme" type="button" onclick="if(typeof toggleThemeMode==='function'){toggleThemeMode();}else{document.documentElement.classList.toggle('dark-mode');document.body.classList.toggle('dark-mode');try{localStorage.setItem('theme',document.documentElement.classList.contains('dark-mode')?'dark':'light');}catch(e){}}" title="Ganti Mode Terang / Gelap" aria-label="Ganti Mode Gelap">
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
</svg>
</button>
</div>
</div>
