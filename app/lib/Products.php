<?php
declare(strict_types=1);

/** tools/import.php'nin ürettiği ürün verisini okur. */
final class Products
{
    private static ?array $all = null;
    private static ?array $desc = null;
    private static ?array $videos = null;

    private static function dir(): string { return ROOT . '/data/sites/' . App::$site['domain']; }

    private static function json(string $file): array
    {
        $f = self::dir() . "/$file";
        return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    }

    /** Tüm ürünler: licomprint'ten gelenler + elle eklenenler, panel düzenlemeleri uygulanmış. */
    public static function all(bool $withHidden = false): array
    {
        if (self::$all === null) {
            $list = self::json('products.json');
            foreach (Store::get('elle-urunler') as $code => $p) $list[$code] = $p + ['manual' => true];
            foreach (Store::get('urun-duzenleme') as $code => $ed) {
                if (!isset($list[$code])) continue;
                foreach (['name', 'image', 'models'] as $k) if (($ed[$k] ?? '') !== '') $list[$code][$k] = $ed[$k];
                if (isset($ed['category']) && isset(Catalog::CATEGORIES[$ed['category']])) $list[$code]['category'] = $ed['category'];
                $list[$code]['hidden'] = !empty($ed['hidden']);
            }
            uasort($list, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
            self::$all = $list;
        }
        return $withHidden ? self::$all : array_filter(self::$all, fn($p) => empty($p['hidden']));
    }

    public static function byCode(string $code): ?array { return self::all(true)[$code] ?? null; }

    /** Panel değişikliğinden sonra önbelleği boşalt */
    public static function reset(): void { self::$all = self::$desc = self::$videos = null; }

    public static function bySlug(string $slug): ?array
    {
        foreach (self::all() as $p) if ($p['slug'] === $slug) return $p;
        return null;
    }

    public static function byCategory(?string $cat, string $q = ''): array
    {
        $q = Catalog::fold(trim($q));
        return array_filter(self::all(), function ($p) use ($cat, $q) {
            if ($cat && $p['category'] !== $cat) return false;
            if ($q !== '') {
                $hay = Catalog::fold($p['name'] . ' ' . $p['code'] . ' ' . ($p['old_code'] ?? '') . ' ' . ($p['models'] ?? ''));
                foreach (preg_split('/\s+/', $q) as $w) if (!str_contains($hay, $w)) return false;
            }
            return true;
        });
    }

    public static function counts(): array
    {
        $c = array_fill_keys(array_keys(Catalog::CATEGORIES), 0);
        foreach (self::all() as $p) $c[$p['category']]++;
        return array_filter($c);
    }

    public static function description(array $p): string
    {
        if (self::$desc === null) {
            self::$desc = self::json('descriptions.json');
            foreach (Store::get('elle-urunler') as $code => $m) if (($m['description'] ?? '') !== '') self::$desc[$code] = $m['description'];
            foreach (Store::get('urun-duzenleme') as $code => $ed) if (($ed['description'] ?? '') !== '') self::$desc[$code] = $ed['description'];
        }
        return self::$desc[$p['code']] ?? '';
    }

    public static function metaDescription(array $p): string
    {
        return mb_substr(self::description($p), 0, 155);
    }

    /** Video kuralları /yonetim sayfasından girilir, storage/<site>/videos.json'da tutulur. */
    public static function videoFile(): string { return ROOT . '/storage/' . App::$site['domain'] . '/videos.json'; }

    public static function videoRules(): array
    {
        $f = self::videoFile();
        return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    }

    /** Bir kural bu ürüne uyuyor mu? type: kod | model | kategori */
    public static function ruleMatches(array $r, array $p): bool
    {
        $v = mb_strtolower(trim($r['value']));
        return match ($r['type']) {
            'kod'      => mb_strtolower($p['code']) === $v,
            'model'    => self::modelMatch($v, $p),
            'kategori' => $p['category'] === $r['value'],
            default    => false,
        };
    }

    /** "VersaLink B7030" -> ürün adında hem "versalink" hem "b7030" kelimesi geçmeli */
    private static function modelMatch(string $v, array $p): bool
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', $v, -1, PREG_SPLIT_NO_EMPTY);
        if (!$words) return false;
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($p['name'] . ' ' . $p['models']), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($words as $w) if (!in_array($w, $tokens, true)) return false;
        return true;
    }

    /** Öncelik: ürün kodu > model > kategori */
    public static function video(array $p): ?array
    {
        self::$videos ??= self::videoRules();
        foreach (['kod', 'model', 'kategori'] as $type) {
            foreach (self::$videos as $r) if ($r['type'] === $type && self::ruleMatches($r, $p)) return $r;
        }
        return null;
    }

    public static function youtubeId(string $s): ?string
    {
        $s = trim($s);
        if (preg_match('/^[\w-]{11}$/', $s)) return $s;
        return preg_match('#(?:v=|youtu\.be/|embed/|shorts/|live/)([\w-]{11})#', $s, $m) ? $m[1] : null;
    }

    /** Aynı modellere ait diğer ürünler */
    public static function related(array $p, int $limit = 8): array
    {
        $out = [];
        $m = mb_strtolower($p['models'] ?? '');
        if ($m === '') return [];
        foreach (self::all() as $o) {
            if ($o['code'] !== $p['code'] && mb_strtolower($o['models'] ?? '') === $m) $out[] = $o;
            if (count($out) >= $limit) break;
        }
        return $out;
    }

    /** Ürün licomprint'te varsa ürün sayfası, yoksa licomprint ana sayfası */
    public static function shopUrl(array $p): string
    {
        return (!empty($p['on_shop']) && !empty($p['shop_url'])) ? $p['shop_url'] : App::$site['shop'];
    }
}
