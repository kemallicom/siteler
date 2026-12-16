<?php
declare(strict_types=1);

/**
 * licomprint.com.tr (Qukasoft) ürün listesini okur.
 * Kaynak: Qukasoft'tan alınan .xlsx dışa aktarımı VEYA canlı XML adresi.
 * Her iki kaynak da aynı sütun adlarına çevrilir: URUNKODU, ADI, URL, DURUM, STOK, RESIM ...
 */
final class Feed
{
    /** @return array<int, array<string, string>> */
    public static function load(string $source): array
    {
        if (preg_match('#^https?://#i', $source)) {
            $data = false; $why = '';
            if (function_exists('curl_init')) {
                $ch = curl_init($source);
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 120,
                    CURLOPT_CONNECTTIMEOUT => 20, CURLOPT_USERAGENT => 'licom-sites-import', CURLOPT_ENCODING => '']);
                $data = curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                if ($data === false || $code >= 400) { $why = curl_error($ch) ?: "HTTP $code"; $data = false; }
                curl_close($ch);
            }
            if ($data === false && ini_get('allow_url_fopen')) {
                $ctx = stream_context_create(['http' => ['timeout' => 120, 'user_agent' => 'licom-sites-import']]);
                $data = @file_get_contents($source, false, $ctx);
            }
            if ($data === false || $data === '') throw new RuntimeException("Ürün listesi indirilemedi ($source)" . ($why ? ": $why" : '') . '. Sunucunun dış bağlantısı kapalı olabilir; hosting firmasına sorun.');
            return self::fromXml($data);
        }
        if (!is_file($source)) throw new RuntimeException("Dosya yok: $source");
        return str_ends_with(strtolower($source), '.xlsx')
            ? self::fromXlsx($source)
            : self::fromXml((string)file_get_contents($source));
    }

    /** Ek kütüphane gerektirmeden ilk sayfayı okur. */
    public static function fromXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new RuntimeException('xlsx açılamadı');
        $strings = [];
        if (($ss = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $x = simplexml_load_string($ss);
            foreach ($x->si as $si) {
                $t = '';
                if (isset($si->t)) $t = (string)$si->t;
                foreach ($si->r as $r) $t .= (string)$r->t;
                $strings[] = $t;
            }
        }
        $sheet = simplexml_load_string((string)$zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $col = self::colIndex(preg_replace('/\d+/', '', (string)$c['r']));
                $type = (string)$c['t'];
                $v = $type === 'inlineStr' ? (string)$c->is->t : (string)$c->v;
                if ($type === 's') $v = $strings[(int)$v] ?? '';
                $cells[$col] = $v;
            }
            $rows[] = $cells;
        }
        $head = array_map(fn($h) => strtoupper(trim((string)$h)), array_shift($rows) ?? []);
        $out = [];
        foreach ($rows as $r) {
            $item = [];
            foreach ($head as $i => $h) $item[$h] = trim((string)($r[$i] ?? ''));
            if (($item['URUNKODU'] ?? '') !== '') $out[] = $item;
        }
        return $out;
    }

    /**
     * XML: tekrar eden ürün düğümlerini bulur, alt etiketleri büyük harfli anahtarlara çevirir.
     * Qukasoft XML'indeki etiket adları farklıysa MAP ile eşleştirin.
     */
    public const MAP = [
        'STOKKODU' => 'URUNKODU', 'STOCKCODE' => 'URUNKODU', 'KOD' => 'URUNKODU', 'CODE' => 'URUNKODU',
        'URUNADI' => 'ADI', 'NAME' => 'ADI', 'BASLIK' => 'ADI', 'TITLE' => 'ADI',
        'LINK' => 'URL', 'URUNLINK' => 'URL', 'SEOURL' => 'URL',
        'RESIM1' => 'RESIM', 'IMAGE' => 'RESIM', 'IMAGE1' => 'RESIM', 'PICTURE' => 'RESIM',
        'STOCK' => 'STOK', 'MIKTAR' => 'STOK',
        'MARKA' => 'MARKA', 'BRAND' => 'MARKA',
        // Google Merchant (gmerchant.xml) alanları
        'IMAGE_LINK' => 'RESIM', 'MPN' => 'URUNKODU', 'ID' => 'FEEDID', 'AVAILABILITY' => 'STOKDURUMU',
    ];

    public static function fromXml(string $xml): array
    {
        $doc = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA);
        if (!$doc) throw new RuntimeException('XML okunamadı');
        // RSS / Google Merchant: <rss><channel><item> ; diğerleri: kök altındaki tekrar eden düğümler
        if (isset($doc->channel->item)) {
            $list = $doc->channel->item;
        } else {
            $list = $doc->children();
            if (count($list) === 1) $list = $list[0]->children();
        }
        $out = [];
        foreach ($list as $node) {
            $item = [];
            // Hem ad alanısız hem de g: (Google) ad alanındaki etiketleri oku
            $sets = [$node->children()];
            foreach ($node->getNamespaces(true) as $ns) $sets[] = $node->children($ns);
            foreach ($sets as $set) foreach ($set as $k => $v) {
                $key = strtoupper($k);
                $key = self::MAP[$key] ?? $key;
                if (!isset($item[$key]) || $item[$key] === '') $item[$key] = trim((string)$v);
            }
            if (($item['URUNKODU'] ?? '') === '' && isset($item['FEEDID'])) $item['URUNKODU'] = $item['FEEDID'];
            if (($item['URUNKODU'] ?? '') !== '') $out[] = $item;
        }
        return $out;
    }

    private static function colIndex(string $letters): int
    {
        $n = 0;
        foreach (str_split($letters) as $ch) $n = $n * 26 + (ord($ch) - 64);
        return $n - 1;
    }
}
