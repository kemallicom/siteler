<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/** licomprint linkleri temiz verilir (SEO için parametre eklenmez). */
function shop_link(string $url, string $content = ''): string { return $url; }

require __DIR__ . '/lib/Catalog.php';
require __DIR__ . '/lib/Products.php';
require __DIR__ . '/lib/Store.php';
require __DIR__ . '/lib/Feed.php';
require __DIR__ . '/lib/Importer.php';

function url(string $path = ''): string { return '/' . ltrim($path, '/'); }

final class App
{
    public static array $site = [];
    public static array $siteDefaults = []; // panel düzenlemeleri uygulanmadan önceki ayarlar
    public static array $local = [];
    public static string $path = '/';

    public static function localFile(): string { return ROOT . '/config/local.php'; }

    public static function run(): void
    {
        $lf = self::localFile();
        if (is_file($lf)) {
            if (function_exists('opcache_invalidate')) @opcache_invalidate($lf, true); // yeni düzenleme hemen geçerli olsun
            $r = require $lf;
            self::$local = is_array($r) ? $r : [];
        }
        self::$site  = self::loadSite();
        self::$siteDefaults = self::$site;
        self::$site = Store::applyTexts(self::$site);

        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        self::$path = rtrim($path, '/') ?: '/';

        // Dinamik sayfalar: ürün, kategori, site haritası
        if (preg_match('#^/urun/(.+)$#', self::$path, $m)) {
            $p = Products::bySlug(rawurldecode($m[1]));
            if ($p) { self::render('product', ['p' => $p, 'title' => $p['name'], 'description' => Products::metaDescription($p)]); return; }
        }
        if (preg_match('#^/urunler/([a-z-]+)$#', self::$path, $m) && isset(Catalog::CATEGORIES[$m[1]])) {
            self::render('products', ['cat' => $m[1], 'title' => Catalog::CATEGORIES[$m[1]] . ' - ' . self::$site['brand'], 'description' => null]);
            return;
        }
        if (self::$path === '/yonetim') { require ROOT . '/app/pages/admin.php'; return; }
        if (self::$path === '/sitemap.xml') { require ROOT . '/app/pages/sitemap.php'; return; }
        if (self::$path === '/robots.txt') {
            header('Content-Type: text/plain; charset=utf-8');
            echo "User-agent: *\nAllow: /\nSitemap: https://" . self::$site['domain'] . "/sitemap.xml\n";
            return;
        }

        $routes = self::$site['routes'];
        if (!isset($routes[self::$path])) {
            http_response_code(404);
            self::render('404', ['title' => 'Sayfa bulunamadı']);
            return;
        }
        [$page, $title, $desc] = $routes[self::$path] + [null, null, null];
        self::render($page, ['title' => $title, 'description' => $desc]);
    }

    private static function loadSite(): array
    {
        $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
        $host = preg_replace('/^www\./', '', $host);
        // Yerel testte ?site=... veya SITE ortam değişkeni ile seçilebilir
        $override = getenv('SITE') ?: (self::$local['dev'] ?? false ? ($_GET['site'] ?? '') : '');
        $domain = $override ?: $host;
        $file = ROOT . '/config/sites/' . basename($domain) . '.php';
        if (!preg_match('/^[a-z0-9.-]+$/', $domain) || !is_file($file)) {
            $file = ROOT . '/config/sites/' . (self::$local['default_site'] ?? 'xeroxtoneri.com.tr') . '.php';
        }
        $site = require $file;
        $site['routes'] ??= [
            '/'          => ['home', null, null],
            '/hizmetler' => ['services', 'Hizmetler', null],
            '/urunler'   => ['products', 'Ürünler', null],
            '/hakkimizda'=> ['about', 'Hakkımızda', null],
            '/iletisim'  => ['contact', 'İletişim', null],
        ];
        return $site;
    }

    public static function render(string $page, array $vars = []): void
    {
        $site = self::$site;
        extract($vars);
        ob_start();
        $file = ROOT . "/app/pages/{$page}.php";
        require is_file($file) ? $file : ROOT . '/app/pages/404.php';
        $content = ob_get_clean();
        require ROOT . '/app/templates/layout.php';
    }
}
