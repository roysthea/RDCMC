<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$siteTitle = 'RdCmc';
$siteTagline = 'Menembus Malam, Menjemput Siang';
$siteDesc = 'TokoPulsa77 - Top-up Pulsa, Data, Game, Token PLN, E-Wallet & Produk Fisik via QRIS, Dompet Digital, PayPal & COD.';
$canonicalUrl = 'http://rdcmc.my.id/';
$themeColor = '#f67938';
function page_url($page) { return 'index.php?page=' . urlencode($page); }
if (!function_exists('toko_url')) { function toko_url($cat = 'all') { return 'index.php?toko=' . urlencode((string)$cat); } }
$pdo = new PDO('mysql:host=' . 'sql209.byethost4.com' . ';dbname=' . 'b4_43711081_rdcmc7' . ';charset=utf8mb4', 'b4_43711081', '$@LZ94aPqm6mX#C', [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
