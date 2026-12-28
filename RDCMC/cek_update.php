<?php
declare(strict_types=1);

// Ganti kunci ini sebelum upload ke hosting!
const UPDATE_KEY     = 'roysthea77';
const GH_USER        = 'roysthea';
const GH_REPO        = 'RDCMC';
const GH_BRANCH      = 'main';
const GH_SUBFOLDER   = 'RDCMC/';
const VERSION_JSON   = 'https://raw.githubusercontent.com/' . GH_USER . '/' . GH_REPO . '/' . GH_BRANCH . '/version.json';
const FALLBACK_ZIP   = 'https://codeload.github.com/' . GH_USER . '/' . GH_REPO . '/zip/refs/heads/' . GH_BRANCH;

const PROTECTED_FILES = [
    'config.php',
    'cek_update.php',
    '.htaccess',
];

session_start();

$sessionAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
$providedKey  = isset($_REQUEST['key']) ? (string)$_REQUEST['key'] : '';
$keyValid     = (UPDATE_KEY !== '' && UPDATE_KEY !== 'ganti-dengan-pin-rahasia-rdcmc' && hash_equals(UPDATE_KEY, $providedKey));

if (!$sessionAdmin && !$keyValid) {
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h3>403 Forbidden</h3><p>Ganti <code>UPDATE_KEY</code> di <code>cek_update.php</code> dan akses dengan <code>?key=KUNCI_KAMU</code>, atau login sebagai Admin terlebih dahulu.</p>';
    exit;
}

$rootDir = realpath(__DIR__) ?: __DIR__;

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    || (isset($_SERVER['HTTP_CF_VISITOR']) && strpos((string)$_SERVER['HTTP_CF_VISITOR'], '"scheme":"https"') !== false);

function http_get(string $url, int $timeout = 45): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_USERAGENT      => 'RDCMC-Updater/1.0 (+https://rdcmc.my.id)',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => ['Cache-Control: no-cache'],
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($body !== false && $code >= 200 && $code < 300) {
            return ['ok' => true, 'code' => $code, 'body' => $body, 'error' => ''];
        }
        return ['ok' => false, 'code' => $code, 'body' => '', 'error' => $err ?: "HTTP {$code}"];
    }

    if (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => $timeout,
                'header'  => "User-Agent: RDCMC-Updater/1.0\r\nCache-Control: no-cache\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body !== false) {
            return ['ok' => true, 'code' => 200, 'body' => $body, 'error' => ''];
        }
    }

    return ['ok' => false, 'code' => 0, 'body' => '', 'error' => 'cURL dan allow_url_fopen tidak tersedia.'];
}

$localVersion = 'Belum terpasang';
$versionFile  = $rootDir . '/version.php';
if (is_file($versionFile)) {
    $vContent = (string)file_get_contents($versionFile);
    if (preg_match('/(?:APP_VERSION|\$app_version|\$version)\s*[=,]?\s*[\'"]([^\'"]+)[\'"]/i', $vContent, $m)) {
        $localVersion = $m[1];
    }
}

$remoteMeta  = null;
$remoteError = '';
$verResp     = http_get(VERSION_JSON . '?t=' . time(), 20);
if ($verResp['ok']) {
    $decoded = json_decode($verResp['body'], true);
    if (is_array($decoded)) {
        $remoteMeta = $decoded;
    } else {
        $remoteError = 'Format version.json tidak valid.';
    }
} else {
    $remoteError = $verResp['error'];
}

$log = [];
$updateSuccess = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['act']) && $_POST['act'] === 'auto_update') {
    if (!class_exists('ZipArchive')) {
        $updateSuccess = false;
        $log[] = 'GAGAL: Ekstensi PHP ZipArchive tidak aktif.';
    } else {
        $downloadUrl = (!empty($remoteMeta['download_url']) && is_string($remoteMeta['download_url']))
            ? $remoteMeta['download_url']
            : FALLBACK_ZIP;

        $log[] = 'Mengunduh ZIP dari: ' . $downloadUrl;
        $zipResp = http_get($downloadUrl, 90);

        if (!$zipResp['ok'] && $downloadUrl !== FALLBACK_ZIP) {
            $log[] = 'Gagal dari download_url (' . $zipResp['error'] . '), mencoba URL fallback...';
            $zipResp = http_get(FALLBACK_ZIP, 90);
        }

        if (!$zipResp['ok'] || strlen($zipResp['body']) < 1000) {
            $updateSuccess = false;
            $log[] = 'GAGAL mengunduh ZIP: ' . ($zipResp['error'] ?: 'File kosong/terlalu kecil.');
        } else {
            $tmpZip = sys_get_temp_dir() . '/rdcmc_update_' . uniqid('', true) . '.zip';
            if (@file_put_contents($tmpZip, $zipResp['body']) === false) {
                $tmpZip = $rootDir . '/_tmp_rdcmc_' . uniqid('', true) . '.zip';
                file_put_contents($tmpZip, $zipResp['body']);
            }

            $zip = new ZipArchive();
            if ($zip->open($tmpZip) !== true) {
                $updateSuccess = false;
                $log[] = 'GAGAL membuka arsip ZIP.';
            } else {
                $updated = 0;
                $skipped = 0;

                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entry = $zip->getNameIndex($i);
                    if ($entry === false) {
                        continue;
                    }

                    $norm = str_replace('\\', '/', $entry);
                    if (!preg_match('#^[^/]+/' . preg_quote(GH_SUBFOLDER, '#') . '(.*)$#', $norm, $m)) {
                        continue;
                    }

                    $relPath = ltrim($m[1], '/');
                    if ($relPath === '' || str_contains($relPath, '..')) {
                        continue;
                    }

                    if (str_ends_with($relPath, '/')) {
                        $dirTarget = $rootDir . '/' . rtrim($relPath, '/');
                        if (!is_dir($dirTarget)) {
                            @mkdir($dirTarget, 0755, true);
                        }
                        continue;
                    }

                    if (in_array(strtolower($relPath), PROTECTED_FILES, true)) {
                        $skipped++;
                        continue;
                    }

                    $targetPath = $rootDir . '/' . $relPath;
                    $targetDir  = dirname($targetPath);
                    if (!is_dir($targetDir)) {
                        @mkdir($targetDir, 0755, true);
                    }

                    $data = $zip->getFromIndex($i);
                    if ($data !== false && @file_put_contents($targetPath, $data) !== false) {
                        $updated++;
                    } else {
                        $log[] = 'Gagal menulis: ' . $relPath;
                    }
                }

                $zip->close();
                @unlink($tmpZip);

                if (!empty($remoteMeta['version'])) {
                    $newVer  = preg_replace('/[^0-9A-Za-z._-]/', '', (string)$remoteMeta['version']);
                    $newDate = preg_replace('/[^0-9-]/', '', (string)($remoteMeta['released'] ?? date('Y-m-d')));
                    $phpVer  = "<?php\n"
                             . "if (!defined('APP_VERSION')) define('APP_VERSION', '" . $newVer . "');\n"
                             . "if (!defined('APP_RELEASED')) define('APP_RELEASED', '" . $newDate . "');\n"
                             . "\$app_version = '" . $newVer . "';\n";
                    @file_put_contents($versionFile, $phpVer);
                    $localVersion = $newVer;
                    $log[] = 'version.php diperbarui ke v' . $newVer . ' (' . $newDate . ').';
                }

                $updateSuccess = true;
                $log[] = "SELESAI: {$updated} file diperbarui, {$skipped} file terproteksi dilewati.";
            }

            if (is_file($tmpZip)) {
                @unlink($tmpZip);
            }
        }
    }
}

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$envChecks = [
    'PHP Version'    => PHP_VERSION,
    'ZipArchive'     => class_exists('ZipArchive') ? 'AKTIF' : 'TIDAK AKTIF',
    'cURL'           => function_exists('curl_init') ? 'AKTIF' : 'TIDAK AKTIF',
    'allow_url_fopen'=> ini_get('allow_url_fopen') ? 'ON' : 'OFF',
    'Folder Writable'=> is_writable($rootDir) ? 'YA' : 'TIDAK',
    'HTTPS Proxy'    => $isHttps ? 'AKTIF (Cloudflare)' : 'HTTP',
    'GitHub JSON'    => $remoteMeta !== null ? 'HTTP 200 OK' : 'GAGAL: ' . $remoteError,
];
$actionUrl = 'cek_update.php' . ($keyValid ? '?key=' . rawurlencode($providedKey) : '');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>RDCMC GitHub Updater</title>
<style>
  body{font-family:system-ui,-apple-system,sans-serif;background:#f4f5f7;color:#1f2937;margin:0;padding:16px}
  .card{max-width:680px;margin:0 auto;background:#fff;border-radius:12px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,.06)}
  h1{font-size:1.2rem;margin:0 0 12px;color:#ea580c}
  table{width:100%;border-collapse:collapse;font-size:.9rem;margin:12px 0}
  td{padding:6px 8px;border-bottom:1px solid #e5e7eb}
  td:first-child{color:#6b7280;width:42%}
  .ok{color:#059669;font-weight:600}.bad{color:#dc2626;font-weight:600}
  .btn{background:#f67938;color:#fff;border:0;border-radius:8px;padding:10px 18px;font-size:.95rem;font-weight:600;cursor:pointer}
  .btn:hover{background:#ea580c}
  .log{background:#111827;color:#e5e7eb;border-radius:8px;padding:12px;font-family:monospace;font-size:.82rem;white-space:pre-wrap;margin-top:14px}
  .badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:.78rem;background:#ffedd5;color:#c2410c;font-weight:600}
</style>
</head>
<body>
<div class="card">
  <h1>RDCMC GitHub Auto-Updater <span class="badge"><?= h(GH_USER . '/' . GH_REPO) ?></span></h1>

  <table>
    <tr><td>Versi Lokal</td><td><strong><?= h($localVersion) ?></strong></td></tr>
    <tr><td>Versi GitHub</td><td><strong><?= h((string)($remoteMeta['version'] ?? '-')) ?></strong><?= !empty($remoteMeta['released']) ? ' (' . h((string)$remoteMeta['released']) . ')' : '' ?></td></tr>
    <?php if (!empty($remoteMeta['changelog'])): ?>
      <tr><td>Changelog</td><td><?= h(is_array($remoteMeta['changelog']) ? implode('; ', $remoteMeta['changelog']) : (string)$remoteMeta['changelog']) ?></td></tr>
    <?php endif; ?>
    <?php foreach ($envChecks as $label => $val): ?>
      <tr>
        <td><?= h($label) ?></td>
        <td class="<?= (str_contains($val, 'TIDAK') || str_contains($val, 'GAGAL') || $val === 'OFF') ? 'bad' : 'ok' ?>"><?= h($val) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>

  <form method="post" action="<?= h($actionUrl) ?>" onsubmit="return confirm('Tarik & timpa file terbaru dari GitHub? (config.php, install.php, cek_update.php, .htaccess tetap aman)');">
    <input type="hidden" name="act" value="auto_update">
    <button class="btn" type="submit">Update Sekarang dari GitHub</button>
  </form>

  <?php if (!empty($log)): ?>
    <div class="log"><?= h(implode("\n", $log)) ?></div>
  <?php endif; ?>
</div>
</body>
</html>