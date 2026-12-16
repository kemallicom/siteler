<?php
/**
 * licomprint.com.tr ürünlerini bir siteye aktarır.
 *
 *   php tools/import.php xerox-servis.com [kaynak]
 *
 * kaynak: .xlsx dosyası, .xml dosyası veya canlı XML adresi (https://...).
 * Verilmezse config/local.php içindeki 'feed_source' kullanılır.
 * cPanel > Cron İşleri ile günde bir kez çalıştırılabilir.
 *
 * Kurallar:
 *  - Sitenin "product_filter" ayarına uyan ürünler alınır (örn. adında "Xerox" geçenler).
 *  - Fiyat alınmaz.
 *  - Ürün licomprint'ten kalkarsa sayfası silinmez; "Satın al" linki licomprint ana sayfasına döner.
 *  - Açıklama yalnızca yeni ürünlerde üretilir; data/sites/<site>/descriptions.json elle düzenlenebilir.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

define('ROOT', dirname(__DIR__));
require ROOT . '/app/lib/Feed.php';
require ROOT . '/app/lib/Catalog.php';

$domain = $argv[1] ?? exit("Kullanım: php tools/import.php <alanadi> [kaynak]\n");
$site   = require ROOT . "/config/sites/" . basename($domain) . ".php";
$local  = is_file(ROOT . '/config/local.php') ? require ROOT . '/config/local.php' : [];
$source = $argv[2] ?? ($local['feed_source'] ?? exit("Kaynak belirtilmedi.\n"));

$dir = ROOT . "/data/sites/$domain";
@mkdir($dir, 0775, true);
$productsFile = "$dir/products.json";
$descFile     = "$dir/descriptions.json";
$existing = is_file($productsFile) ? json_decode(file_get_contents($productsFile), true) : [];
$descs    = is_file($descFile) ? json_decode(file_get_contents($descFile), true) : [];

$filter = $site['product_filter'];
$rows = Feed::load($source);
$seen = []; $new = 0; $warn = [];
foreach ($rows as $r) {
    $name = preg_replace('/\s+/u', ' ', $r['ADI'] ?? '');
    if ($name === '' || !preg_match($filter['name_regex'], $name)) continue;
    if (isset($r['DURUM']) && mb_strtoupper($r['DURUM']) !== 'AKTİF') continue;
    $feedCode = mb_strtoupper(trim($r['URUNKODU']));
    // Ürün adındaki parça numarası esas alınır (licomprint'te bazı stok kodları hatalı/çift)
    $code = preg_match('/\b(\d{3}[A-Z]\d{5})\b/i', $name, $mm) ? strtoupper($mm[1]) : $feedCode;
    if ($code !== $feedCode) $warn[] = "Stok kodu farklı: licomprint '$feedCode', ürün adında '$code' -> $name";
    if (isset($seen[$code])) { $warn[] = "Aynı kod iki kez: $code -> $name"; $code .= '-' . substr(md5($name), 0, 4); }
    $shopUrl = $r['URL'] ?? '';
    if ($shopUrl !== '' && !preg_match('#^https?://#', $shopUrl)) $shopUrl = rtrim($site['shop'], '/') . '/' . ltrim($shopUrl, '/');

    $p = [
        'code'     => $code,
        'name'     => $name,
        'slug'     => Catalog::slug($name),
        'category' => Catalog::category($name),
        'color'    => Catalog::color($name),
        'capacity' => Catalog::capacity($name),
        'old_code' => Catalog::oldCode($name),
        'models'   => Catalog::models($name, $code),
        'barcode'  => $r['URETICIKODU'] ?? ($r['BARKODNO'] ?? ''),
        'image'    => $r['RESIM'] ?? ($existing[$code]['image'] ?? ''),
        'shop_url' => $shopUrl,
        'on_shop'  => true,
        'updated'  => date('Y-m-d'),
    ];
    $existing[$code] = $p;
    $seen[$code] = true;
    if (!isset($descs[$code])) { $descs[$code] = Catalog::describe($p, $site); $new++; }
}
$gone = 0;
foreach ($existing as $code => &$p) {
    if (!isset($seen[$code]) && $p['on_shop']) { $p['on_shop'] = false; $gone++; }
}
unset($p);
ksort($existing); ksort($descs);
$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
file_put_contents($productsFile, json_encode($existing, $flags));
file_put_contents($descFile, json_encode($descs, $flags));
file_put_contents("$dir/uyarilar.txt", implode("\n", $warn) . "\n");
printf("%s: %d ürün (%d yeni açıklama, %d licomprint'ten kalkmış, %d uyarı)\n", $domain, count($seen), $new, $gone, count($warn));
