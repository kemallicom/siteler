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

    public static function all(): array
    {
        if (self::$all === null) {
            self::$all = self::json('products.json');
            uasort(self::$all, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
        }
        return self::$all;
    }

    public static function bySlug(string $slug): ?array
    {
        foreach (self::all() as $p) if ($p['slug'] === $slug) return $p;
        return null;
    }

    public static function byCategory(?string $cat, string $q = ''): array
    {
        $q = mb_strtolower(trim($q));
        return array_filter(self::all(), function ($p) use ($cat, $q) {
            if ($cat && $p['category'] !== $cat) return false;
            if ($q !== '') {
                $hay = mb_strtolower($p['name'] . ' ' . $p['code'] . ' ' . ($p['old_code'] ?? ''));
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
        self::$desc ??= self::json('descriptions.json');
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
        return ($p['on_shop'] && $p['shop_url']) ? $p['shop_url'] : App::$site['shop'];
    }
}
