<?php
/**
 * toko/index.php — Direktori Semua Kategori RDCMC (28 Kategori Monokrom)
 * Mendukung 3 halaman sekaligus:
 * 1) https://rdcmc.my.id/toko/index.php       (atau index.php?toko=all)
 * 2) https://rdcmc.my.id/index.php?toko=digital (Non-Fisik + Tagihan PPOB)
 * 3) https://rdcmc.my.id/index.php?toko=fisik   (Produk Fisik / Perlengkapan HP)
 */

$rdDirectAccess = !defined('RD_IN_INDEX') && !isset($toko);
if ($rdDirectAccess) {
    $qs = [];
    if (isset($_GET['toko'])) $qs['toko'] = (string)$_GET['toko'];
    if (isset($_GET['q']))    $qs['q']    = (string)$_GET['q'];
    if (empty($qs['toko']))   $qs['toko'] = 'all';
    header('Location: ../index.php?' . http_build_query($qs));
    exit;
}

if (!function_exists('toko_url')) {
    function toko_url($cat = 'all') {
        return 'index.php?toko=' . urlencode((string)$cat);
    }
}

$activeToko = strtolower(trim((string)($_GET['toko'] ?? ($toko ?? 'all'))));
if ($activeToko === 'digital') {
    $initialFilter = 'nonfisik';
    $pageHeading   = 'Produk Digital';
} elseif ($activeToko === 'fisik') {
    $initialFilter = 'fisik';
    $pageHeading   = 'Produk Fisik';
} elseif ($activeToko === 'tagihan' || $activeToko === 'ppob') {
    $initialFilter = 'tagihan';
    $pageHeading   = 'Pembayaran & Tagihan';
} else {
    $initialFilter = 'all';
    $pageHeading   = 'Semua Kategori';
}

$rdKatGroups = [
    [
        'key'   => 'nonfisik',
        'title' => 'Produk Digital',
        'badge' => 'Non-Fisik',
        'items' => [
            [
                'name' => 'Pulsa',
                'keys' => 'pulsa telkomsel indosat xl axis tri smartfren',
                'url'  => toko_url('pulsa'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z"/></svg>',
            ],
            [
                'name' => 'Paket Data',
                'keys' => 'paket data kuota internet',
                'url'  => toko_url('data'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M1 9l2 2c4.97-4.97 13.03-4.97 18 0l2-2C16.93 2.93 7.08 2.93 1 9zm8 8l3 3 3-3c-1.65-1.66-4.34-1.66-6 0zm-4-4l2 2c2.76-2.76 7.24-2.76 10 0l2-2C15.14 9.14 8.87 9.14 5 13z"/></svg>',
            ],
            [
                'name' => 'Masa Aktif',
                'keys' => 'masa aktif kartu perpanjang',
                'url'  => toko_url('pulsa') . '&kat=masa-aktif',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
            ],
            [
                'name' => 'E-Wallet',
                'keys' => 'ewallet e-wallet dana ovo gopay shopeepay linkaja',
                'url'  => toko_url('ewallet'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8z"/></svg>',
            ],
            [
                'name' => 'Token PLN',
                'keys' => 'token pln listrik prabayar',
                'url'  => toko_url('pln'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M11 21h-1l1-7H7.5c-.58 0-.57-.32-.38-.66L13 3h1l-1 7h3.5c.49 0 .56.33.47.51L11 21z"/></svg>',
            ],
            [
                'name' => 'Game',
                'keys' => 'game topup diamond mobile legends free fire pubg',
                'url'  => toko_url('game'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M21 6H3c-1.1 0-2 .9-2 2v8c0 1.1.9 2 2 2h18c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-10 7H8v3H6v-3H3v-2h3V8h2v3h3v2z"/></svg>',
            ],
            [
                'name' => 'Voucher',
                'keys' => 'voucher digital kupon google play steam',
                'url'  => toko_url('voucher'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M22 10V6c0-1.11-.9-2-2-2H4c-1.1 0-1.99.89-1.99 2v4c1.1 0 1.99.9 1.99 2s-.89 2-2 2v4c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2v-4c-1.1 0-2-.9-2-2s.9-2 2-2z"/></svg>',
            ],
            [
                'name' => 'Streaming',
                'keys' => 'streaming netflix spotify disney vidio youtube',
                'url'  => toko_url('voucher') . '&kat=streaming',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polygon points="10,8 16,12 10,16" fill="currentColor"/></svg>',
            ],
        ],
    ],
    [
        'key'   => 'tagihan',
        'title' => 'Pembayaran & Tagihan',
        'badge' => 'PPOB',
        'items' => [
            [
                'name' => 'BPJS',
                'keys' => 'bpjs kesehatan ketenagakerjaan',
                'url'  => toko_url('bpjs'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm4 12h-3v3h-2v-3H8v-2h3V8h2v3h3v2z"/></svg>',
            ],
            [
                'name' => 'PDAM',
                'keys' => 'pdam air tagihan',
                'url'  => toko_url('pdam'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c-5.33 4.55-8 8.48-8 11.8 0 4.98 3.8 8.2 8 8.2s8-3.22 8-8.2c0-3.32-2.67-7.25-8-11.8z"/></svg>',
            ],
            [
                'name' => 'Internet',
                'keys' => 'internet indihome biznet wifi rumah',
                'url'  => toko_url('internet'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93z"/></svg>',
            ],
            [
                'name' => 'TV Kabel',
                'keys' => 'tv kabel transvision k-vision nex parabola',
                'url'  => toko_url('tv'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M21 3H3c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h5v2h8v-2h5c1.1 0 1.99-.9 1.99-2L23 5c0-1.1-.9-2-2-2zm0 14H3V5h18v12z"/></svg>',
            ],
            [
                'name' => 'PLN Pasca',
                'keys' => 'pln pascabayar listrik tagihan bulanan',
                'url'  => toko_url('pln') . '&kat=pasca',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M12 11l-2 4h4l-2 4"/></svg>',
            ],
            [
                'name' => 'Telkom',
                'keys' => 'telkom telepon rumah speedy',
                'url'  => toko_url('internet') . '&kat=telkom',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
            ],
            [
                'name' => 'Multifinance',
                'keys' => 'multifinance cicilan kredit angsuran fif adira wom',
                'url'  => toko_url('multifinance'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>',
            ],
            [
                'name' => 'Gas PGN',
                'keys' => 'gas pgn negara tagihan',
                'url'  => toko_url('gas'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2c.5 4.5-3 6.5-3 10a5 5 0 0 0 10 0c0-3-2-5-2-7-1 1.5-2.5 2-2.5 2s-.5-3-2.5-5z"/></svg>',
            ],
        ],
    ],
    [
        'key'   => 'fisik',
        'title' => 'Produk Fisik',
        'badge' => 'Perlengkapan HP',
        'items' => [
            [
                'name' => 'Charger',
                'keys' => 'charger adaptor kepala cas fast charging',
                'url'  => toko_url('fisik') . '&kat=charger',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>',
            ],
            [
                'name' => 'Kabel Data',
                'keys' => 'kabel data usb type c lightning micro',
                'url'  => toko_url('fisik') . '&kat=kabel',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/></svg>',
            ],
            [
                'name' => 'Headset',
                'keys' => 'headset earphone handsfree kabel audio',
                'url'  => toko_url('fisik') . '&kat=headset',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/></svg>',
            ],
            [
                'name' => 'TWS',
                'keys' => 'tws bluetooth earbuds wireless',
                'url'  => toko_url('fisik') . '&kat=tws',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="10" r="3"/><path d="M8 13v6"/><circle cx="16" cy="10" r="3"/><path d="M16 13v6"/></svg>',
            ],
            [
                'name' => 'Softcase',
                'keys' => 'softcase casing case pelindung hp',
                'url'  => toko_url('fisik') . '&kat=softcase',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 6h4"/></svg>',
            ],
            [
                'name' => 'TG',
                'keys' => 'tg tempered glass anti gores layar',
                'url'  => toko_url('fisik') . '&kat=tg',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M10 8l4-4"/><path d="M10 13l6-6"/></svg>',
            ],
            [
                'name' => 'Powerbank',
                'keys' => 'powerbank power bank baterai portable',
                'url'  => toko_url('fisik') . '&kat=powerbank',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="2.5"/><path d="M12.5 8l-2.5 4h4l-2.5 4"/><line x1="9" y1="18" x2="15" y2="18"/></svg>',
            ],
            [
                'name' => 'Holder HP',
                'keys' => 'holder stand hp meja motor mobil',
                'url'  => toko_url('fisik') . '&kat=holder',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="14" rx="2"/><path d="M12 16v5"/><path d="M8 21h8"/></svg>',
            ],
            [
                'name' => 'Adapter/OTG',
                'keys' => 'adapter otg converter jack usb',
                'url'  => toko_url('fisik') . '&kat=otg',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="7" width="16" height="10" rx="2"/><line x1="8" y1="7" x2="8" y2="4"/><line x1="16" y1="7" x2="16" y2="4"/><line x1="12" y1="17" x2="12" y2="21"/></svg>',
            ],
            [
                'name' => 'Speaker',
                'keys' => 'speaker bluetooth portable musik',
                'url'  => toko_url('fisik') . '&kat=speaker',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><circle cx="12" cy="14" r="4"/><circle cx="12" cy="7" r="1" fill="currentColor"/></svg>',
            ],
            [
                'name' => 'Memori',
                'keys' => 'memori microsd sd card flashdisk',
                'url'  => toko_url('fisik') . '&kat=memori',
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h9l5 5v15H6z"/><line x1="10" y1="6" x2="10" y2="9"/><line x1="13" y1="6" x2="13" y2="9"/><line x1="16" y1="7" x2="16" y2="9"/></svg>',
            ],
            [
                'name' => 'Merch',
                'keys' => 'merch merchandise kaos apparel aksesoris',
                'url'  => toko_url('merchandise'),
                'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>',
            ],
        ],
    ],
];
?>
<style>
  /* Khusus halaman direktori kategori: tanpa latar #header orange */
  #header { display: none !important; }
  .header-dasi {
    margin: 2px 10px 0 !important;
    border-radius: 18px 18px 0 0 !important;
    padding-bottom: 18px !important;
  }
  .header-jass {
    margin-top: -12px !important;
    height: 18px !important;
  }

  .rd-dir-wrap {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding-top: 2px;
  }
  .rd-dir-head {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 2px;
  }
  .rd-dir-back {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 999px;
    color: #1f2937;
    text-decoration: none;
    font-size: 20px;
    font-weight: 700;
    line-height: 1;
  }
  .dark-mode .rd-dir-back { color: #f3f4f6; }
  .rd-dir-title {
    margin: 0;
    font-size: 18px;
    font-weight: 800;
    color: #111827;
  }
  .dark-mode .rd-dir-title { color: #f9fafb; }

  .rd-dir-chips {
    display: flex;
    gap: 7px;
    overflow-x: auto;
    padding: 2px 2px 4px;
    scrollbar-width: none;
  }
  .rd-dir-chips::-webkit-scrollbar { display: none; }
  .rd-dir-chip {
    flex: 0 0 auto;
    padding: 7px 14px;
    border-radius: 999px;
    border: 1px solid #e5e7eb;
    background: #ffffff;
    color: #374151;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .rd-dir-chip.active {
    background: #1f2937;
    border-color: #1f2937;
    color: #ffffff;
  }
  .dark-mode .rd-dir-chip {
    background: #1f1f23;
    border-color: #323238;
    color: #e5e7eb;
  }
  .dark-mode .rd-dir-chip.active {
    background: #f3f4f6;
    border-color: #f3f4f6;
    color: #111827;
  }

  .rd-dir-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 20px;
    padding: 13px 10px 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
  }
  .dark-mode .rd-dir-card {
    background: #18181b;
    border-color: #27272a;
  }
  .rd-dir-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 4px;
    margin-bottom: 10px;
  }
  .rd-dir-card-head h2 {
    margin: 0;
    font-size: 14.5px;
    font-weight: 800;
    color: #111827;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
  .dark-mode .rd-dir-card-head h2 { color: #f4f4f5; }
  .rd-dir-badge {
    font-size: 10px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
    background: #f3f4f6;
    border: 1px solid #e5e7eb;
    color: #4b5563;
  }
  .dark-mode .rd-dir-badge {
    background: #27272a;
    border-color: #3f3f46;
    color: #d4d4d8;
  }
  .rd-dir-cnt {
    font-size: 11px;
    font-weight: 700;
    color: #6b7280;
  }
  .rd-dir-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
  }
  .rd-dir-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 9px 4px 8px;
    border-radius: 15px;
    background: #f8fafc;
    border: 1px solid #e5e7eb;
    text-decoration: none;
    color: #1f2937;
    text-align: center;
    min-width: 0;
    transition: transform 0.12s ease;
  }
  .rd-dir-item:visited,
  .rd-dir-item:hover,
  .rd-dir-item:focus {
    color: #1f2937 !important;
    text-decoration: none !important;
  }
  .dark-mode .rd-dir-item:visited,
  .dark-mode .rd-dir-item:hover,
  .dark-mode .rd-dir-item:focus {
    color: #e5e7eb !important;
  }
  .rd-dir-item:active { transform: scale(0.96); }
  .dark-mode .rd-dir-item {
    background: #1f1f23;
    border-color: #323238;
    color: #e5e7eb;
  }
  .rd-dir-ico {
    width: 38px;
    height: 38px;
    border-radius: 11px;
    background: #f3f4f6;
    border: 1px solid #e5e7eb;
    color: #374151;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }
  .dark-mode .rd-dir-ico {
    background: #27272a;
    border-color: #3f3f46;
    color: #e5e7eb;
  }
  .rd-dir-lbl {
    font-size: 10.5px;
    font-weight: 700;
    line-height: 1.25;
    max-width: 100%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .rd-dir-empty {
    display: none;
    text-align: center;
    padding: 28px 14px;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 18px;
    color: #6b7280;
    font-size: 13px;
    font-weight: 600;
  }
  .dark-mode .rd-dir-empty {
    background: #18181b;
    border-color: #27272a;
    color: #a1a1aa;
  }
</style>

<div class="rd-dir-wrap" id="rdKatDir" data-initial-filter="<?= htmlspecialchars($initialFilter, ENT_QUOTES, 'UTF-8') ?>">
  <div class="rd-dir-head">
    <a class="rd-dir-back" href="<?= function_exists('page_url') ? page_url('home') : 'index.php?page=home' ?>" aria-label="Kembali ke beranda">&larr;</a>
    <h1 class="rd-dir-title" id="rdDirTitle"><?= htmlspecialchars($pageHeading, ENT_QUOTES, 'UTF-8') ?></h1>
  </div>

  <div class="rd-dir-chips" role="tablist" aria-label="Filter kategori">
    <button type="button" class="rd-dir-chip" data-filter="all" data-title="Semua Kategori">Semua (28)</button>
    <button type="button" class="rd-dir-chip" data-filter="nonfisik" data-title="Produk Digital">Non-Fisik (8)</button>
    <button type="button" class="rd-dir-chip" data-filter="tagihan" data-title="Pembayaran & Tagihan">Tagihan (8)</button>
    <button type="button" class="rd-dir-chip" data-filter="fisik" data-title="Produk Fisik">Fisik (12)</button>
  </div>

  <?php foreach ($rdKatGroups as $grp): ?>
  <section class="rd-dir-card" data-group="<?= htmlspecialchars($grp['key'], ENT_QUOTES, 'UTF-8') ?>">
    <div class="rd-dir-card-head">
      <h2>
        <?= htmlspecialchars($grp['title'], ENT_QUOTES, 'UTF-8') ?>
        <span class="rd-dir-badge"><?= htmlspecialchars($grp['badge'], ENT_QUOTES, 'UTF-8') ?></span>
      </h2>
      <span class="rd-dir-cnt"><?= count($grp['items']) ?> kategori</span>
    </div>
    <div class="rd-dir-grid">
      <?php foreach ($grp['items'] as $it): ?>
      <a class="rd-dir-item"
         href="<?= htmlspecialchars($it['url'], ENT_QUOTES, 'UTF-8') ?>"
         data-search="<?= htmlspecialchars(mb_strtolower($it['name'] . ' ' . $it['keys'], 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>">
        <span class="rd-dir-ico" aria-hidden="true"><?= $it['icon'] ?></span>
        <span class="rd-dir-lbl"><?= htmlspecialchars($it['name'], ENT_QUOTES, 'UTF-8') ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endforeach; ?>

  <div class="rd-dir-empty" id="rdDirEmpty">Kategori tidak ditemukan. Coba kata kunci lain.</div>
</div>

<script>
(() => {
  const root   = document.getElementById('rdKatDir');
  if (!root) return;
  const chips  = Array.from(root.querySelectorAll('.rd-dir-chip'));
  const groups = Array.from(root.querySelectorAll('.rd-dir-card'));
  const empty  = document.getElementById('rdDirEmpty');
  const title  = document.getElementById('rdDirTitle');
  const search = document.querySelector('.rd-cap-input, .mp-search-input');

  let activeFilter = root.dataset.initialFilter || 'all';

  function applyFilter() {
    const q = search ? search.value.trim().toLowerCase() : '';
    let visibleGroups = 0;

    chips.forEach(c => {
      const isAct = c.dataset.filter === activeFilter;
      c.classList.toggle('active', isAct);
      if (isAct && title && c.dataset.title) {
        title.textContent = c.dataset.title;
      }
    });

    groups.forEach(g => {
      const gKey = g.dataset.group;
      const filterMatch = activeFilter === 'all' || gKey === activeFilter;
      let visibleItems = 0;

      g.querySelectorAll('.rd-dir-item').forEach(item => {
        const hay = item.dataset.search || '';
        const match = filterMatch && (q === '' || hay.includes(q));
        item.style.display = match ? 'flex' : 'none';
        if (match) visibleItems++;
      });

      g.style.display = visibleItems > 0 ? 'block' : 'none';
      if (visibleItems > 0) visibleGroups++;
    });

    if (empty) empty.style.display = visibleGroups === 0 ? 'block' : 'none';
  }

  chips.forEach(c => {
    c.addEventListener('click', () => {
      activeFilter = c.dataset.filter || 'all';
      applyFilter();
    });
  });

  if (search) {
    search.addEventListener('input', applyFilter);
  }

  applyFilter();
})();
</script>
