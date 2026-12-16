<?php
/**
 * licomprint.com.tr ürünlerini bir siteye aktarır.
 *
 *   php tools/import.php xeroxtoneri.com.tr [kaynak]
 *
 * kaynak: .xlsx dosyası, .xml dosyası veya canlı XML adresi (https://...).
 * Verilmezse config/local.php içindeki 'feed_source' kullanılır.
 * cPanel > Cron İşleri ile günde bir kez çalıştırılır. Aynı işi /yonetim > Güncelleme sekmesi de yapar.
 *
 * Kurallar:
 *  - Sitenin "product_filter" ayarına uyan ürünler alınır (örn. adında "Xerox" geçenler). Fiyat alınmaz.
 *  - Ürün licomprint'ten kalkarsa sayfası silinmez; "Satın al" linki licomprint ana sayfasına döner.
 *  - Açıklama yalnızca yeni ürünlerde üretilir. Yönetimden yapılan düzenlemeler (storage/) hiç ezilmez.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

define('ROOT', dirname(__DIR__));
require ROOT . '/app/lib/Feed.php';
require ROOT . '/app/lib/Catalog.php';
require ROOT . '/app/lib/Importer.php';

$domain = $argv[1] ?? exit("Kullanım: php tools/import.php <alanadi> [kaynak]\n");
$site   = require ROOT . "/config/sites/" . basename($domain) . ".php";
$local  = is_file(ROOT . '/config/local.php') ? require ROOT . '/config/local.php' : [];
$source = $argv[2] ?? ($local['feed_source'] ?? exit("Kaynak belirtilmedi.\n"));

try {
    $r = Importer::run($site, $source);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
printf("%s: %d ürün (%d resimli, %d yeni açıklama, %d licomprint'ten kalkmış, %d uyarı)\n",
    $domain, $r['count'], $r['images'], $r['new'], $r['gone'], $r['warn']);
