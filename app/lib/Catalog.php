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
        'murekkep'    => 'Mürekkep Kartuşu',
        'baski-kafasi'=> 'Baskı Kafası',
        'yedek-parca' => 'Diğer Yedek Parçalar',
    ];

    /** Kategori adı; site ayarındaki 'category_labels' ile değiştirilebilir. */
    public static function label(string $cat): string
    {
        return App::$site['category_labels'][$cat] ?? self::CATEGORIES[$cat] ?? $cat;
    }

    /**
     * Ürün adından tüm alanları çıkarır. Site ayarındaki 'parser' => 'hp' HP adlandırmasını
     * ("HP CF283X (83X) SIYAH YUKSEK KAPASITELI TONER 2.200 SAYFA") kullanır; yoksa Xerox kuralları.
     */
    public static function parse(string $name, string $code, array $site): array
    {
        if (($site['parser'] ?? '') === 'hp') {
            return [
                'category' => self::hpCategory($name),
                'color'    => self::hpColor($name),
                'capacity' => self::hpCapacity($name),
                'old_code' => null,
                'models'   => self::hpFamily($name),
                'yield'    => self::pageYield($name),
            ];
        }
        return [
            'category' => self::category($name),
            'color'    => self::color($name),
            'capacity' => self::capacity($name),
            'old_code' => self::oldCode($name),
            'models'   => self::models($name, $code),
        ];
    }

    /** Büyük harfli, Türkçe karakterleri karışık yazılmış adları karşılaştırmak için sadeleştirir. */
    public static function fold(string $s): string
    {
        $s = mb_strtolower(str_replace(['İ', 'I'], ['i', 'i'], $s));
        $s = str_replace("\u{307}", '', $s);
        return strtr($s, ['ı' => 'i', 'ğ' => 'g', 'ü' => 'u', 'ş' => 's', 'ö' => 'o', 'ç' => 'c', 'â' => 'a']);
    }

    /** HP parça numarası: "HP CF283X (83X) ..." -> CF283X ; "HP LaserJet Pro 3003DW 3G654A" -> 3G654A */
    public static function hpCode(string $name): ?string
    {
        if (preg_match('/^HP\s+(?=[0-9A-Z]*\d)([0-9A-Z]{5,8})\b/u', $name, $m)) return $m[1];
        if (preg_match_all('/\b(\d[A-Z][0-9A-Z]{3,5}[A-Z])\b/u', $name, $m)) return end($m[1]);
        return null;
    }

    /** Kartuş / toner numarası: "(83X)" -> "HP 83X". Aynı numaralı ürünler birbirine bağlanır. */
    public static function hpFamily(string $name): string
    {
        return preg_match('/\(([0-9A-Z]{1,6})\)/u', $name, $m) ? 'HP ' . $m[1] : '';
    }

    public static function hpCategory(string $name): string
    {
        $n = self::fold($name);
        if (preg_match('/baski kafasi|printhead/u', $n)) return 'baski-kafasi';
        if (preg_match('/yazici|printer|tarayici/u', $n) && !preg_match('/kartus|toner|murekkep|\bink\b/u', $n)) return 'makineler';
        if (preg_match('/drum|drami|tambur/u', $n)) return 'drum';
        if (preg_match('/bakim/u', $n)) return 'yedek-parca';
        if (preg_match('/\btoner?\b/u', $n)) return 'toner';
        if (preg_match('/murekkep|kartus|\bink\b/u', $n)) return 'murekkep';
        return 'yedek-parca';
    }

    public static function hpColor(string $name): ?string
    {
        $n = self::fold($name);
        if (preg_match('/\b(3|uc) renk|tri colou?r|3 colou?r/u', $n)) return 'üç renkli';
        $found = [];
        foreach (['siyah' => 'siyah', 'black' => 'siyah', 'camgobegi' => 'mavi (cyan)', 'cyan' => 'mavi (cyan)', 'mavi' => 'mavi (cyan)',
                  'kirmizi' => 'kırmızı (magenta)', 'magenta' => 'kırmızı (magenta)', 'macenta' => 'kırmızı (magenta)',
                  'sari' => 'sarı (yellow)', 'yellow' => 'sarı (yellow)'] as $k => $v) {
            if (preg_match('/\b' . $k . '\b/u', $n)) $found[$v] = true;
        }
        return count($found) === 1 ? array_key_first($found) : null; // çok renkli baskı kafalarında boş
    }

    public static function hpCapacity(string $name): ?string
    {
        $n = self::fold($name);
        if (preg_match('/yuksek kapasit/u', $n) || preg_match('/\(\d{1,3}XL\)|\(\d{1,3}X\)/u', $name)) return 'yüksek kapasiteli';
        return null;
    }

    /** "2.200 SAYFA" -> "2.200 sayfa" ; "300 ML" -> "300 ml" */
    public static function pageYield(string $name): ?string
    {
        if (preg_match('/([\d.\/]+)\s*SAYFA/iu', $name, $m)) return $m[1] . ' sayfa';
        if (preg_match('/(\d+)\s*ML\b/iu', $name, $m)) return $m[1] . ' ml';
        return null;
    }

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
            'murekkep'   => 'mürekkep kartuşu',
            'baski-kafasi' => 'baskı kafası',
        ][$p['category']];

        if (($site['desc_style'] ?? '') === 'hp') return self::describeHp($p, $site);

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

        if (($site['desc_style'] ?? '') === 'servis') return self::describeService($p, $site, $type, $m);

        $text = $intro . ' ' . $pick($why, 3) . ' ' . $service;
        if ($old) $text .= " Bu ürün eski $old kodunun yerine geçer; eski kodla arama yapıyorsanız da doğru üründesiniz.";
        return $text;
    }

    /**
     * Servis sitesi metni: arıza belirtisi, değişim ve bakım odaklı. Satış/toner sitelerindeki
     * metinle aynı cümleleri kullanmaz (kopya içerik olmasın diye); seçimler alan adıyla da tuzlanır.
     */
    private static function describeService(array $p, array $site, string $type, string $m): string
    {
        $code = $p['code']; $brand = $site['brand']; $old = $p['old_code'];
        $pick = fn(array $a, int $salt = 0) => $a[(crc32($code . $site['domain']) + $salt) % count($a)];
        $cat = $p['category'];

        $intro = $pick([
            "$m cihazlarında servis sırasında en sık değiştirdiğimiz parçalardan biri olan $code, orijinal $brand $type olarak teknisyenlerimiz tarafından kullanılır.",
            "Teknik servisimiz $m modellerinde $type değişimi gerektiğinde $code parça numaralı orijinal $brand ürününü kullanır.",
            "$code, $m serisi cihazların bakımında kullanılan orijinal $brand $type ürünüdür.",
        ]);

        $symptom = $pick([
            'toner'      => ['Çıktılar soluklaşıyor ya da cihaz "toner az" uyarısı veriyorsa önce toner seviyesini ve drum durumunu kontrol ediyoruz; sorun tonerden kaynaklanıyorsa değişim birkaç dakikada tamamlanır.',
                             'Baskıda açık renkli şeritler veya boşluklar görülmesi çoğu zaman tonerin bittiğini gösterir; servis ziyaretinde cihazın sayaçlarını okuyup diğer sarfların ömrünü de raporluyoruz.'],
            'drum'       => ['Belirli aralıklarla tekrar eden noktalar veya gri arka plan görüyorsanız drum ömrü dolmuş olabilir; servis ziyaretinde drum sayacını okuyup değişim gerekip gerekmediğini netleştiriyoruz.',
                             'Drum değişiminden sonra cihazın görüntü kalibrasyonunu yapıyor, test sayfasıyla baskı kalitesini sizinle birlikte kontrol ediyoruz.'],
            'fuser'      => ['Fuser arızası genellikle kâğıt sıkışması, buruşan çıktı veya ısınma hata kodlarıyla kendini gösterir; arıza kaydını aldıktan sonra cihazı yerinde test edip değişimi aynı ziyarette yapabiliyoruz.',
                             'Toner elle silindiğinde kâğıttan kalkıyorsa sabitleme yapılmıyor demektir; fuser değişimini sıcak parçaların güvenli sökülmesi için yetkili teknisyenlerimiz yapar.'],
            'transfer'   => ['Renk kayması, soluk bölgeler veya transfer hata kodlarında belt ve roller birlikte kontrol edilir; gerekirse parça değişiminin ardından renk ayarı yapılır.',
                             'Transfer parçası yıprandığında renkli çıktılarda leke ve kayma oluşur; değişimden sonra cihazın renk kaydı ayarlarını yeniden yapıyoruz.'],
            'developer'  => ['Baskı yoğunluğunda dalgalanma ya da renk tonunda sapma developer kaynaklı olabilir; servisimiz parçayı değiştirip yoğunluk ayarını yeniler.'],
            'atik-toner' => ['Cihaz "atık toner kutusu dolu" uyarısıyla durduysa kutunun değişimi sırasında çevresindeki toner birikintisini de temizliyoruz.'],
            'yedek-parca'=> ['Bu parçanın değişimi cihazın sökülmesini gerektirebilir; arıza tespiti yapıldıktan sonra montajı yetkili teknisyenlerimiz yapar.',
                             'Doğru parçanın seçilmesi için cihazın seri numarası ve hata kodu önemlidir; servis kaydı açarken bu bilgileri bize iletin.'],
            'makineler'  => ['Cihazın kurulumunu, ağ ve tarama ayarlarını yapıyor, kullanıcılarınıza kısa bir eğitim veriyoruz; periyodik bakım sözleşmesiyle de destek sunuyoruz.'],
        ][$cat] ?? ['Değişim ve montaj işlemleri yetkili teknisyenlerimiz tarafından yapılır.'], 3);

        $close = $pick([
            'İstanbul ve çevresinde yerinde servis veriyoruz; cihaz modelini ve arızayı iletmeniz yeterli.',
            'Servis kaydı açmak için bizi arayabilir veya WhatsApp\'tan cihaz modelini ve hata kodunu yazabilirsiniz.',
            'Bakım sözleşmeli müşterilerimizde bu parçanın değişimi öncelikli olarak planlanır.',
        ], 7);

        $text = "$intro $symptom $close";
        if ($old) $text .= " Eski parça numarası $old olan cihazlarda da bu parça kullanılır.";
        return $text;
    }

    /**
     * hptoner.net.tr metni: HP kartuş numarası (83X, 305XL), sayfa verimi ve kullanım ipuçları odaklı.
     * Xerox sitelerindeki cümleleri kullanmaz; seçimler kod + alan adıyla tuzlanır.
     */
    private static function describeHp(array $p, array $site): string
    {
        $code = $p['code']; $fam = $p['models'] ?? ''; $color = $p['color']; $cap = $p['capacity']; $yield = $p['yield'] ?? null;
        $pick = fn(array $a, int $salt = 0) => $a[abs(crc32($code . '|' . $site['domain']) + $salt) % count($a)];
        $cat = $p['category'];
        $kind = ['toner' => 'toner kartuşu', 'murekkep' => 'mürekkep kartuşu', 'drum' => 'görüntüleme tamburu (drum)',
                 'baski-kafasi' => 'baskı kafası', 'makineler' => 'cihaz', 'yedek-parca' => 'sarf / bakım parçası'][$cat] ?? 'ürün';
        $desc = trim(($cap ? "$cap " : '') . ($color && $color !== 'üç renkli' ? explode(' ', $color)[0] . ' ' : ($color ? 'üç renkli ' : '')) . $kind);
        $famTxt = $fam !== '' ? $fam : 'HP';

        if ($cat === 'makineler') {
            $intro = $pick([
                "$code ürün kodlu bu HP cihazı, licomprint.com.tr güvencesiyle orijinal ve faturalı olarak tedarik edilir.",
                "HP $code, ofis ve proje ihtiyaçları için sunduğumuz orijinal HP cihazlarından biridir.",
            ]);
            $body = $pick([
                'Geniş format (DesignJet) modellerde mürekkep kartuşları ve baskı kafaları ayrı ayrı değiştirilebildiği için kullanım maliyetini parça bazında takip edebilirsiniz.',
                'Cihazı seçerken aylık baskı hacminizi, kâğıt genişliğini ve tarama ihtiyacınızı birlikte değerlendirmeniz doğru modeli bulmanızı kolaylaştırır.',
            ], 3);
            $close = $pick([
                'Teknik özellikler, teslim süresi ve teklif için çağrı merkezimizi arayabilirsiniz.',
                'Hangi modelin işinize uygun olduğundan emin değilseniz kullanım ihtiyacınızı bize yazın, birlikte karar verelim.',
            ], 5);
            return "$intro $body $close";
        }

        $intro = $pick([
            "$famTxt kodu ile de aranan $code, orijinal HP $desc ürünüdür.",
            "Yazıcınız $famTxt numaralı kartuşu kullanıyorsa doğru orijinal ürün $code parça numaralı HP $desc olacaktır.",
            "HP $code ($famTxt), HP yazıcılar için üretilmiş orijinal $desc olarak licomprint.com.tr üzerinden sipariş edilebilir.",
            "$famTxt ailesinden $code, yazıcınızın baskı kalitesini koruyan orijinal HP $desc seçeneğidir.",
            "Parça numarası $code olan bu orijinal HP $desc, piyasada çoğunlukla $famTxt adıyla bilinir.",
        ]);
        if ($yield && str_ends_with($yield, 'sayfa') && !in_array($cat, ['toner', 'murekkep'], true)) {
            $intro .= " Üretici verisine göre ömrü yaklaşık $yield'dır; gerçek değer baskı yoğunluğuna göre değişir.";
        } elseif ($yield && str_ends_with($yield, 'sayfa')) {
            $std = $cat === 'murekkep' ? 'ISO/IEC 24711' : ($color && $color !== 'siyah' ? 'ISO/IEC 19798' : 'ISO/IEC 19752');
            $intro .= ' ' . $pick([
                "Üretici verisine göre yaklaşık $yield baskı verir; bu değer $std standardına göre ölçülür ve gerçek verim sayfa doluluğuna göre değişir.",
                "Belirtilen yaklaşık $yield verim $std test standardına dayanır; yoğun grafik basılan sayfalarda verim daha düşük olabilir.",
            ], 2);
        } elseif ($yield) {
            $intro .= " Kartuş hacmi $yield'dir.";
        }

        $body = $pick([
            'toner' => [
                'Takmadan önce kartuşu ambalajından çıkarıp birkaç kez yavaşça sallamak tonerin eşit dağılmasını sağlar ve ilk sayfalardaki açık baskıyı önler.',
                'Orijinal HP toner, yazıcının kartuş çipini sorunsuz tanır; kalan toner seviyesi ve sipariş uyarıları yazıcı ekranında doğru gösterilir.',
                'Toner bittiğinde çıktılarda açık renkli dikey çizgiler görülür; yedek kartuşu önceden bulundurmak işinizin aksamasını engeller.',
                'Kullanılmış kartuşu çıkarırken yeni kartuşun kutusunu saklayabilir, eskisini aynı ambalajla geri dönüşüme gönderebilirsiniz.',
                'Toner tozu üzerinize veya masaya bulaşırsa sıcak değil soğuk suyla temizleyin; sıcak su tonerin kumaşa yapışmasına neden olur.',
            ],
            'murekkep' => [
                'Yeni kartuşu takmadan önce koruyucu bandı tamamen çıkarın ve yazıcının hizalama sayfasını yazdırın; böylece renkler ve metin keskin çıkar.',
                'Mürekkep kartuşunu açtıktan sonra uzun süre yazıcı dışında bırakmamak püskürtme uçlarının kurumasını önler.',
                'Orijinal HP mürekkep, yazıcının baskı kafasıyla birlikte test edilir; tıkanma ve soluk baskı riskini azaltır.',
                'Yazıcıyı uzun süre kullanmayacaksanız haftada bir test sayfası basmak mürekkebin kafada kurumasını önler.',
            ],
            'drum' => [
                'Görüntüleme tamburu tonerden ayrı bir sarftır; yazıcı tambur uyarısı verdiğinde veya çıktılarda tekrarlayan izler belirdiğinde değiştirilmelidir.',
                'Tamburu takarken ışığa duyarlı tambur yüzeyine dokunmamaya ve doğrudan ışığa uzun süre maruz bırakmamaya dikkat edin.',
            ],
            'baski-kafasi' => [
                'Baskı kafası değişiminden sonra yazıcının menüsünden hizalama ve renk kalibrasyonu yapmanız önerilir.',
                'Geniş format HP yazıcılarda baskı kafaları mürekkep kartuşlarından ayrı değiştirildiği için yalnızca yıpranan kafayı yenilemeniz yeterlidir.',
            ],
            'yedek-parca' => [
                'Bu parça yazıcının düzenli bakımı için kullanılır; yazıcı ekranındaki bakım uyarısı geldiğinde değiştirilmesi baskı kalitesini korur.',
            ],
        ][$cat] ?? ['Ürünün yazıcınıza uygunluğunu kartuş numarasıyla kontrol edebilirsiniz.'], 4);

        $close = $pick([
            'Kartuş numarasını yazıcının kapağının iç kısmında, eski kartuşun etiketinde veya yazıcının sarf malzemesi ekranında bulabilirsiniz.',
            "Hangi kartuşu kullandığınızdan emin değilseniz yazıcı modelinizi bize iletin; $famTxt dahil uyumlu ürünleri birlikte kontrol edelim.",
            'Kartuşları açılmamış ambalajında, oda sıcaklığında ve doğrudan güneş almayan bir yerde saklamanız ürün ömrünü korur.',
        ], 9);

        $extra = '';
        if (preg_match('/^HP (\d+)(XL|X)$/', $fam, $fm) && in_array($cat, ['toner', 'murekkep'], true)) {
            $std = $fm[2] === 'XL' ? $fm[1] : $fm[1] . 'A';
            $extra = ' ' . $pick([
                "Numaradaki {$fm[2]} ifadesi yüksek kapasiteyi gösterir; aynı yazıcıda kullanılan standart HP $std sürümüne göre sayfa başı maliyet daha düşüktür.",
                "Çok baskı alınan ofislerde {$fm[2]} sürümü tercih edilir, çünkü kartuş daha seyrek değişir ve sayfa başı maliyet düşer.",
            ], 11);
        }
        return "$intro$extra $body $close";
    }
}
