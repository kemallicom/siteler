<?php
declare(strict_types=1);

/**
 * licomprint.com.tr ürünlerini bir siteye aktarır. tools/import.php (cron) ve
 * /yonetim > "Ürünleri şimdi güncelle" düğmesi bunu kullanır.
 */
final class Importer
{
    /** @return array{count:int,new:int,gone:int,warn:int,images:int} */
    public static function run(array $site, string $source): array
    {
        $domain = $site['domain'];
        $dir = ROOT . "/data/sites/$domain";
        @mkdir($dir, 0775, true);
        $productsFile = "$dir/products.json";
        $descFile     = "$dir/descriptions.json";
        $existing = is_file($productsFile) ? (json_decode((string)file_get_contents($productsFile), true) ?: []) : [];
        $descs    = is_file($descFile) ? (json_decode((string)file_get_contents($descFile), true) ?: []) : [];

        // Kodu farklı gelen ürünleri (örn. Google Merchant'ta sayısal id) URL veya adla eşleştirmek için
        $byUrl = $byName = $byBarcode = [];
        foreach ($existing as $c => $p) {
            if (!empty($p['shop_url'])) $byUrl[self::normUrl($p['shop_url'])] = (string)$c;
            $byName[mb_strtolower($p['name'])] = (string)$c;
            $bc = preg_replace('/\D/', '', (string)($p['barcode'] ?? ''));
            if (strlen($bc) >= 8) $byBarcode[$bc] = (string)$c;
        }

        $filter = $site['product_filter'];
        $rows = Feed::load($source);
        $seen = []; $new = 0; $warn = []; $images = 0;
        foreach ($rows as $r) {
            $name = preg_replace('/\s+/u', ' ', trim($r['ADI'] ?? ''));
            if ($name === '' || !preg_match($filter['name_regex'], $name)) continue;
            if (isset($r['DURUM']) && mb_strtoupper($r['DURUM']) !== 'AKTİF') continue;
            $feedCode = mb_strtoupper(trim($r['URUNKODU']));
            $shopUrl = $r['URL'] ?? '';
            if ($shopUrl !== '' && !preg_match('#^https?://#', $shopUrl)) $shopUrl = rtrim($site['shop'], '/') . '/' . ltrim($shopUrl, '/');

            // Ürün adındaki parça numarası esas alınır (licomprint'te bazı stok kodları hatalı/çift)
            $hp = ($site['parser'] ?? '') === 'hp';
            if ($hp) $feedCode = (string)preg_replace('/[\s\x{a0}]+/u', '', $feedCode); // Qukasoft MPN'inde görünmez boşluk var
            if ($hp && ($hc = Catalog::hpCode($name))) $code = $hc;
            elseif (!$hp && preg_match('/\b(\d{3}[A-Z]\d{5})\b/i', $name, $mm)) $code = strtoupper($mm[1]);
            elseif (isset($existing[$feedCode])) $code = $feedCode;
            else $code = $byUrl[self::normUrl($shopUrl)] ?? $byName[mb_strtolower($name)]
                ?? $byBarcode[preg_replace('/\D/', '', $feedCode)] ?? $byBarcode[preg_replace('/\D/', '', (string)($r['GTIN'] ?? ''))] ?? $feedCode;
            $code = (string)$code;
            if ($code !== $feedCode && !isset($r['FEEDID'])) $warn[] = "Stok kodu farklı: licomprint '$feedCode', ürün adında '$code' -> $name";
            if (isset($seen[$code])) { $warn[] = "Aynı kod iki kez: $code -> $name"; $code .= '-' . substr(md5($name), 0, 4); }

            $image = trim($r['RESIM'] ?? '');
            if ($image === '') $image = $existing[$code]['image'] ?? '';
            if ($image !== '') $images++;
            $p = [
                'code'     => $code,
                'name'     => $name,
                'slug'     => $existing[$code]['slug'] ?? Catalog::slug($name), // adres değişmesin
            ] + Catalog::parse($name, $code, $site) + [
                'barcode'  => $r['URETICIKODU'] ?? ($r['BARKODNO'] ?? ($r['GTIN'] ?? ($existing[$code]['barcode'] ?? ''))),
                'image'    => $image,
                'shop_url' => $shopUrl !== '' ? $shopUrl : ($existing[$code]['shop_url'] ?? ''),
                'on_shop'  => true,
                'updated'  => date('Y-m-d'),
            ];
            $existing[$code] = $p;
            $seen[$code] = true;
            if (!isset($descs[$code])) { $descs[$code] = Catalog::describe($p, $site); $new++; }
        }
        if (!$seen) throw new RuntimeException('Kaynakta bu siteye uyan ürün bulunamadı; mevcut veri korunuyor.');
        $gone = 0;
        foreach ($existing as $code => &$p) {
            if (!isset($seen[$code]) && $p['on_shop']) { $p['on_shop'] = false; $gone++; }
        }
        unset($p);
        ksort($existing); ksort($descs);
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        file_put_contents($productsFile, json_encode($existing, $flags), LOCK_EX);
        file_put_contents($descFile, json_encode($descs, $flags), LOCK_EX);
        file_put_contents("$dir/uyarilar.txt", implode("\n", $warn) . "\n");
        file_put_contents("$dir/son-guncelleme.txt", date('Y-m-d H:i') . ' · ' . $source . "\n");
        return ['count' => count($seen), 'new' => $new, 'gone' => $gone, 'warn' => count($warn), 'images' => $images];
    }

    private static function normUrl(string $u): string
    {
        $u = strtolower(rawurldecode($u));
        return rtrim((string)preg_replace('#^https?://(www\.)?#', '', $u), '/');
    }
}
