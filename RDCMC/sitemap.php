<?php
declare(strict_types=1);

// Base URL tetap HTTPS sesuai domain produksi Cloudflare
$baseUrl = 'https://rdcmc.my.id';

// Load config database jika tersedia (aman kalau ada spasi/notice)
ob_start();
if (is_file(__DIR__ . '/config.php')) {
    @require_once __DIR__ . '/config.php';
}
ob_end_clean();

header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex, follow');

function xml_esc(string $s): string
{
    return htmlspecialchars($s, ENT_XML1 | ENT_COMPAT, 'UTF-8');
}

function fmt_date(?string $raw, string $fallback): string
{
    if (!$raw) {
        return $fallback;
    }
    $ts = strtotime($raw);
    return ($ts !== false && $ts > 0) ? date('Y-m-d', $ts) : $fallback;
}

function db_fetch_all(string $sql): array
{
    foreach (['pdo', 'db'] as $v) {
        if (isset($GLOBALS[$v]) && $GLOBALS[$v] instanceof PDO) {
            try {
                $stmt = $GLOBALS[$v]->query($sql);
                return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (Throwable) {
                return [];
            }
        }
    }
    foreach (['conn', 'mysqli', 'db'] as $v) {
        if (isset($GLOBALS[$v]) && $GLOBALS[$v] instanceof mysqli) {
            try {
                $res = @$GLOBALS[$v]->query($sql);
                if ($res instanceof mysqli_result) {
                    $rows = [];
                    while ($row = $res->fetch_assoc()) {
                        $rows[] = $row;
                    }
                    $res->free();
                    return $rows;
                }
                return [];
            } catch (Throwable) {
                return [];
            }
        }
    }
    return [];
}

$today = date('Y-m-d');
$urls  = [];
$seen  = [];

$addUrl = static function (string $loc, string $lastmod, string $changefreq = 'weekly', string $priority = '0.7') use (&$urls, &$seen): void {
    if (isset($seen[$loc])) {
        return;
    }
    $seen[$loc] = true;
    $urls[] = [
        'loc'        => $loc,
        'lastmod'    => $lastmod,
        'changefreq' => $changefreq,
        'priority'   => $priority,
    ];
};

// 1. Halaman statis utama & kategori shortcut beranda
$addUrl($baseUrl . '/', $today, 'daily', '1.0');
$addUrl($baseUrl . '/index.php?toko=all', $today, 'daily', '0.9');
$addUrl($baseUrl . '/index.php?toko=digital', $today, 'weekly', '0.8');
$addUrl($baseUrl . '/index.php?toko=fisik', $today, 'weekly', '0.8');
$addUrl($baseUrl . '/index.php?page=blog', $today, 'daily', '0.9');
$addUrl($baseUrl . '/index.php?toko=voucher', $today, 'weekly', '0.8');
$addUrl($baseUrl . '/index.php?toko=bpjs', $today, 'weekly', '0.8');
$addUrl($baseUrl . '/index.php?toko=pdam', $today, 'weekly', '0.8');
$addUrl($baseUrl . '/index.php?toko=internet', $today, 'weekly', '0.8');

// 2. Kategori toko (dari tabel categories; otomatis skip jika duplikat)
$catRows = db_fetch_all("SELECT * FROM categories ORDER BY id DESC LIMIT 100");
foreach ($catRows as $row) {
    $slug = trim((string)($row['slug'] ?? ''));
    if ($slug !== '') {
        $addUrl(
            $baseUrl . '/index.php?toko=' . rawurlencode($slug),
            fmt_date((string)($row['updated_at'] ?? $row['created_at'] ?? ''), $today),
            'weekly',
            '0.8'
        );
    }
}

// 3. Produk (dari tabel products)
$prodRows = db_fetch_all("SELECT * FROM products ORDER BY id DESC LIMIT 500");
foreach ($prodRows as $row) {
    if (isset($row['status']) && in_array(strtolower((string)$row['status']), ['draft', 'inactive', '0', 'nonaktif'], true)) {
        continue;
    }
    $slug = trim((string)($row['slug'] ?? ''));
    $id   = (int)($row['id'] ?? 0);
    if ($slug !== '') {
        $loc = $baseUrl . '/index.php?toko=produk&slug=' . rawurlencode($slug);
    } elseif ($id > 0) {
        $loc = $baseUrl . '/index.php?toko=produk&id=' . $id;
    } else {
        continue;
    }
    $addUrl(
        $loc,
        fmt_date((string)($row['updated_at'] ?? $row['created_at'] ?? ''), $today),
        'weekly',
        '0.7'
    );
}

// 4. Artikel Blog Evergreen (dari tabel posts)
$postRows = db_fetch_all("SELECT * FROM posts ORDER BY id DESC LIMIT 1000");
foreach ($postRows as $row) {
    if (isset($row['status']) && in_array(strtolower((string)$row['status']), ['draft', 'private', '0', 'pending'], true)) {
        continue;
    }
    $slug = trim((string)($row['slug'] ?? ''));
    $id   = (int)($row['id'] ?? 0);
    if ($slug !== '') {
        $loc = $baseUrl . '/index.php?page=blog&slug=' . rawurlencode($slug);
    } elseif ($id > 0) {
        $loc = $baseUrl . '/index.php?page=blog&id=' . $id;
    } else {
        continue;
    }
    $addUrl(
        $loc,
        fmt_date((string)($row['updated_at'] ?? $row['published_at'] ?? $row['created_at'] ?? ''), $today),
        'monthly',
        '0.8'
    );
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url>\n";
    echo '    <loc>' . xml_esc($u['loc']) . "</loc>\n";
    echo '    <lastmod>' . xml_esc($u['lastmod']) . "</lastmod>\n";
    echo '    <changefreq>' . xml_esc($u['changefreq']) . "</changefreq>\n";
    echo '    <priority>' . xml_esc($u['priority']) . "</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";