<?php
declare(strict_types=1);

/** Ürün adını çözümler (tür, renk, kapasite, uyumlu modeller) ve siteye özel açıklama üretir. */
final class Catalog
{
    public const CATEGORIES = [
        'makineler'   => 'Yazıcı ve Fotokopi Makineleri',
        'toner'       => 'Toner',
        'drum'        => 'Drum ve Görüntüleme Ünitesi',
        'fuser'       => 'Fuser (Isıtıcı) Ünitesi',
        'transfer'    => 'Transfer Belt ve Roller',
        'developer'   => 'Developer',
        'atik-toner'  => 'Atık Toner Kutusu',
        'yedek-parca' => 'Diğer Yedek Parçalar',
    ];

    public static function category(string $name): string
    {
        $n = mb_strtolower($name);
        if (preg_match('/yazıcı|fotokopi makinesi|çok fonksiyonlu/u', $n) && !str_contains($n, 'toner')) return 'makineler';
        if (preg_match('/atık|waste/u', $n)) return 'atik-toner';
        if (preg_match('/fuser|fusing|füzer|isıtıcı/u', $n)) return 'fuser';
        if (preg_match('/transfer|ibt|İbt|belt/iu', $n)) return 'transfer';
        if (preg_match('/developer|devoloper/u', $n)) return 'developer';
        if (preg_match('/drum|imaging|görüntüleme|i̇maging/u', $n)) return 'drum';
        if (str_contains($n, 'toner')) return 'toner';
        return 'yedek-parca';
    }

    public static function color(string $name): ?string
    {
        $n = mb_strtolower($name);
        foreach (['siyah' => 'siyah', 'black' => 'siyah', 'mavi' => 'mavi (cyan)', 'cyan' => 'mavi (cyan)',
                  'kırmızı' => 'kırmızı (magenta)', 'magenta' => 'kırmızı (magenta)', 'sarı' => 'sarı (yellow)', 'yellow' => 'sarı (yellow)'] as $k => $v) {
            if (preg_match('/\b' . $k . '\b/u', $n)) return $v;
        }
        return null;
    }

    public static function capacity(string $name): ?string
    {
        $n = mb_strtolower($name);
        if (str_contains($n, 'ultra yüksek')) return 'ultra yüksek kapasiteli';
        if (str_contains($n, 'ekstra yüksek')) return 'ekstra yüksek kapasiteli';
        if (str_contains($n, 'yüksek kapasite')) return 'yüksek kapasiteli';
        if (str_contains($n, 'standart kapasite')) return 'standart kapasiteli';
        return null;
    }

    public static function oldCode(string $name): ?string
    {
        return preg_match('/\(([0-9A-Z]{6,12})\s*ESK[İI]\s*KOD\)/iu', $name, $m) ? strtoupper($m[1]) : null;
    }

    /** Ürün adından uyumlu model ifadesini çıkarır: "Phaser 6510/WC 6515" gibi. */
    public static function models(string $name, string $code): string
    {
        $s = preg_replace('/\(.*?\)/u', ' ', $name);
        $s = preg_replace('/\b(xerox|' . preg_quote($code, '/') . ')\b/iu', ' ', $s);
        $stop = 'siyah|mavi|kırmızı|sarı|black|cyan|magenta|yellow|ultra|ekstra|yüksek|standart|kapasiteli|kapasite|toner|drum|developer|fuser|fusing|unit|unite|ünitesi|ünite|assy|asy|assembly|module|modül|transfer|belt|roller|atık|kutusu|ibt|i̇bt|kit|twin|dual|pack|220v|imaging|i̇maging|görüntüleme|heat|için|uyumlu|orijinal|kartuş|surge|ve|renkli';
        $s = preg_replace('/(?<![\w])(' . $stop . ')(?![\w])/iu', ' ', $s);
        $s = trim(preg_replace('/\s+/u', ' ', $s), " -/,+");
        return $s;
    }

    public static function slug(string $s): string
    {
        $s = strtr(mb_strtolower($s), ['ı' => 'i', 'ğ' => 'g', 'ü' => 'u', 'ş' => 's', 'ö' => 'o', 'ç' => 'c', 'i̇' => 'i', 'â' => 'a']);
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);
        return trim($s, '-');
    }

    /**
     * Siteye özel, licomprint'teki açıklamadan farklı bir metin üretir.
     * Bir kez üretilir ve kaydedilir; elle düzenlenen metinler korunur.
     */
    public static function describe(array $p, array $site): string
    {
        $code = $p['code']; $name = $p['name']; $brand = $site['brand'];
        $models = $p['models']; $color = $p['color']; $cap = $p['capacity']; $old = $p['old_code'];
        $pick = fn(array $a, int $salt = 0) => $a[(crc32($code) + $salt) % count($a)];
        $m = $models !== '' ? $models : "$brand";

        $type = [
            'toner'      => 'toner',
            'drum'       => 'drum (görüntüleme) ünitesi',
            'fuser'      => 'fuser ünitesi',
            'transfer'   => 'transfer parçası',
            'developer'  => 'developer',
            'atik-toner' => 'atık toner kutusu',
            'yedek-parca'=> 'yedek parça',
            'makineler'  => 'cihaz',
        ][$p['category']];

        $intro = $pick([
            "$code parça numaralı " . trim(($cap ? "$cap " : '') . ($color ? "$color " : '') . $type) . ", $m modelleriyle kullanılan orijinal $brand ürünüdür.",
            "$m cihazlarınız için " . trim(($color ? "$color renkli " : '') . ($cap ? "$cap " : '')) . " orijinal $type arıyorsanız doğru parça $code kodlu üründür.",
            "Bu sayfada $m uyumlu, $code kodlu orijinal $brand $type hakkında bilgi bulabilirsiniz.",
        ]);

        $why = [
            'toner' => [
                'Soluk, lekeli veya çizgili çıktılar genellikle tonerin azaldığını gösterir. Orijinal toner, cihazın drum ve fuser parçalarını korur ve sayfa verimini üretici değerlerinde tutar.',
                'Orijinal toner kullanımı baskı kalitesini sabit tutar, uyumsuz sarfların neden olduğu arıza ve kirlenme riskini ortadan kaldırır.',
            ],
            'drum' => [
                'Çıktılarda düzenli aralıklarla tekrar eden lekeler, gri fon veya silik bölgeler drum ömrünün dolduğuna işaret edebilir.',
                'Drum ünitesi baskı görüntüsünün kâğıda aktarıldığı ana parçadır; ömrü dolduğunda baskı kalitesi belirgin şekilde düşer.',
            ],
            'fuser' => [
                'Toner kâğıda tam yapışmıyorsa, çıktılar buruşuyorsa veya cihaz fuser hata kodu veriyorsa fuser ünitesinin değişmesi gerekebilir.',
                'Fuser ünitesi tonerin kâğıda ısıyla sabitlendiği parçadır; yıpranması kâğıt sıkışmalarına ve dağılan baskılara yol açar.',
            ],
            'transfer' => [
                'Renk kaymaları, soluk bölgeler veya transfer kaynaklı hata kodları bu parçanın ömrünü tamamladığını gösterebilir.',
                'Transfer parçaları görüntünün drumdan kâğıda düzgün aktarılmasını sağlar; aşındığında renkli baskılarda kayma ve lekeler görülür.',
            ],
            'developer' => ['Developer, tonerin drum yüzeyine eşit dağılmasını sağlar; ömrü dolduğunda baskılarda yoğunluk farkları oluşur.'],
            'atik-toner' => ['Atık toner kutusu dolduğunda cihaz baskıyı durdurur. Yedek bir kutu bulundurmak iş akışınızın kesilmesini önler.'],
            'yedek-parca' => ['Bu parça cihazın mekanik veya elektronik aksamında kullanılır; arıza tespitinden sonra doğru parça ile değişim yapılması önemlidir.'],
            'makineler' => ['Kurulum, ağ ve tarama ayarları ile kullanıcı eğitimi yetkili teknik ekibimiz tarafından yapılabilir.'],
        ][$p['category']];

        $service = $pick([
            "$brand yetkili servisi olarak parçanın cihazınıza uygunluğunu model ve seri numarasına göre kontrol ediyoruz.",
            "Değişim ve montaj işlemini yetkili teknisyenlerimiz yerinde veya servisimizde yapabilir.",
            "Hangi parçaya ihtiyacınız olduğundan emin değilseniz cihazınızın modelini bize iletin; doğru ürünü birlikte belirleyelim.",
        ], 7);

        $text = $intro . ' ' . $pick($why, 3) . ' ' . $service;
        if ($old) $text .= " Bu ürün eski $old kodunun yerine geçer; eski kodla arama yapıyorsanız da doğru üründesiniz.";
        return $text;
    }
}
