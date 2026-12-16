<?php
declare(strict_types=1);

/**
 * Yönetim panelinden yapılan değişiklikler: storage/<site>/<ad>.json
 * Bu dosyalar Git'e girmez, dağıtım ve ürün güncellemesi bunlara dokunmaz.
 *   metinler.json       site metinleri (config/sites/... değerlerinin üzerine yazar)
 *   urun-duzenleme.json ürün başına ad / açıklama / resim / gizle
 *   elle-urunler.json   licomprint'te olmayan, elle eklenen ürünler
 */
final class Store
{
    public static function file(string $name): string
    {
        return ROOT . '/storage/' . App::$site['domain'] . "/$name.json";
    }

    public static function get(string $name): array
    {
        $f = self::file($name);
        return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    }

    public static function put(string $name, array $data): void
    {
        $f = self::file($name);
        @mkdir(dirname($f), 0775, true);
        file_put_contents($f, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    /** Panelden düzenlenebilen metin alanları: anahtar => [etiket, satır sayısı] */
    public const TEXTS = [
        'name'             => ['Site adı', 1],
        'tagline'          => ['Slogan (logonun altı)', 1],
        'phone'            => ['Telefon', 1],
        'whatsapp'         => ['WhatsApp (905xxxxxxxxx)', 1],
        'email'            => ['E-posta', 1],
        'address'          => ['Adres', 1],
        'hours'            => ['Çalışma saatleri', 1],
        'meta_description' => ['Google açıklaması (en fazla 155 karakter)', 2],
        'hero.title'       => ['Ana sayfa başlığı', 1],
        'hero.text'        => ['Ana sayfa giriş yazısı', 3],
        'about_text'       => ['Hakkımızda yazısı (paragrafları boş satırla ayırın)', 8],
        'services'         => ['Hizmetler (her satır: Başlık | Açıklama)', 8],
        'faq'              => ['Sık sorulan sorular (her satır: Soru | Cevap)', 8],
    ];

    /** Kayıtlı metinleri site ayarına uygular. */
    public static function applyTexts(array $site): array
    {
        foreach (self::get('metinler') as $key => $val) {
            if (!is_string($val) || trim($val) === '' || !isset(self::TEXTS[$key])) continue;
            $val = trim($val);
            if ($key === 'services' || $key === 'faq') {
                $old = $site[$key] ?? [];
                $list = [];
                foreach (preg_split('/\R/u', $val) as $i => $line) {
                    $parts = array_map('trim', explode('|', $line, 2));
                    if ($parts[0] === '') continue;
                    $list[] = $key === 'faq'
                        ? ['q' => $parts[0], 'a' => $parts[1] ?? '']
                        : ['icon' => $old[$i]['icon'] ?? '✔️', 'title' => $parts[0], 'text' => $parts[1] ?? ''];
                }
                $site[$key] = $list;
            } elseif (str_contains($key, '.')) {
                [$a, $b] = explode('.', $key, 2);
                $site[$a][$b] = $val;
            } else {
                $site[$key] = $val;
            }
        }
        return $site;
    }

    /** Bir metin alanının panelde gösterilecek hali (kayıtlı değer yoksa sitedeki varsayılan). */
    public static function textValue(array $siteDefaults, string $key): string
    {
        $saved = self::get('metinler')[$key] ?? '';
        return is_string($saved) && trim($saved) !== '' ? $saved : self::defaultText($siteDefaults, $key);
    }

    /** config/sites/... dosyasındaki varsayılan metin */
    public static function defaultText(array $siteDefaults, string $key): string
    {
        if ($key === 'services') return implode("\n", array_map(fn($s) => $s['title'] . ' | ' . $s['text'], $siteDefaults['services'] ?? []));
        if ($key === 'faq') return implode("\n", array_map(fn($f) => $f['q'] . ' | ' . $f['a'], $siteDefaults['faq'] ?? []));
        if ($key === 'about_text') return ($siteDefaults['company'] ?? '') . " olarak Xerox yetkili servis ve satış bayisi, Kodak doküman tarayıcı yetkili servis ve satış bayisi, Canon yazıcı ve toner kurumsal bayisi ve Brother etiket makinesi ve şerit satış bayisi olarak hizmet veriyoruz.\n\nÜrün satışlarımızı online mağazamız licomprint.com.tr üzerinden yapıyoruz.";
        if (str_contains($key, '.')) { [$a, $b] = explode('.', $key, 2); return (string)($siteDefaults[$a][$b] ?? ''); }
        return (string)($siteDefaults[$key] ?? '');
    }
}
