<?php
/** @var array $site @var string $content */
$pageTitle = isset($title) && $title ? "$title | {$site['tagline']}" : "{$site['tagline']} | {$site['domain']}";
$desc = $description ?? $site['meta_description'];
$canonical = 'https://' . $site['domain'] . (App::$path === '/' ? '/' : App::$path);
$nav = ['/' => 'Ana Sayfa', '/hizmetler' => 'Hizmetler', '/urunler' => 'Ürünler', '/hakkimizda' => 'Hakkımızda', '/iletisim' => 'İletişim'];
$wa = 'https://wa.me/' . $site['whatsapp'] . '?text=' . rawurlencode($site['whatsapp_text'] ?? 'Merhaba, servis kaydı açmak istiyorum.');
?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="tr_TR">
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="stylesheet" href="/assets/css/style.css?v=2">
<style>:root{--brand:<?= e($site['color']) ?>}</style>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'LocalBusiness',
    'name' => $site['name'],
    'description' => $site['meta_description'],
    'url' => 'https://' . $site['domain'],
    'telephone' => $site['phone'],
    'email' => $site['email'],
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $site['address'], 'addressCountry' => 'TR'],
    'openingHours' => $site['hours_schema'] ?? $site['hours'],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
</head>
<body>
<div class="topbar"><div class="wrap">
  <span><?= e($site['hours']) ?></span>
  <span><a href="tel:<?= e(preg_replace('/\s+/', '', $site['phone'])) ?>"><?= e($site['phone']) ?></a> · <a href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a></span>
</div></div>
<header class="header"><div class="wrap">
  <a class="logo" href="/"><span><strong><?= e($site['brand']) ?></strong> <?= e($site['logo_suffix'] ?? 'Servis') ?></span><small><?= e($site['tagline']) ?></small></a>
  <input type="checkbox" id="menu" hidden><label for="menu" class="burger" aria-label="Menü">☰</label>
  <nav>
    <?php foreach ($nav as $href => $label): ?>
      <a href="<?= $href ?>"<?= App::$path === $href ? ' class="active"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
    <a class="btn btn-shop" href="<?= e(shop_link($site['shop'], 'menu')) ?>" target="_blank" rel="noopener">Online Mağaza ↗</a>
  </nav>
</div></header>
<main><?= $content ?></main>
<footer class="footer"><div class="wrap grid4">
  <div><h4><?= e($site['name']) ?></h4><p><?= e($site['tagline']) ?>.</p><p><?= e($site['address']) ?></p></div>
  <div><h4>Sayfalar</h4><?php foreach ($nav as $href => $label): ?><a href="<?= $href ?>"><?= e($label) ?></a><?php endforeach; ?></div>
  <div><h4>Diğer markalarımız</h4><?php foreach ($site['sister_sites'] as $s): ?><a href="<?= e($s['url']) ?>" target="_blank" rel="noopener"><?= e($s['title']) ?></a><?php endforeach; ?></div>
  <div><h4>Online satış</h4><a class="lp-logo light" href="<?= e($site['shop']) ?>" target="_blank"><img src="/assets/img/licomprint-logo.png" alt="Licomprint" width="180"></a><p>Orijinal ürün ve sarf malzemeleri:</p><?php if (!empty($site['youtube_channel'])): ?><a href="<?= e($site['youtube_channel']) ?>" target="_blank" rel="noopener">▶ YouTube kanalımız</a><?php endif; ?><a class="btn btn-shop" href="<?= e(shop_link($site['shop'], 'footer')) ?>" target="_blank" rel="noopener">licomprint.com.tr ↗</a></div>
</div><div class="wrap copy">© <?= date('Y') ?> <?= e($site['company']) ?> · <?= e($site['domain']) ?><br><small><?= e($site['trademark'] ?? "Xerox, Xerox Corporation'ın tescilli markasıdır.") ?></small></div></footer>
<a class="wa" href="<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="WhatsApp">WhatsApp</a>
<script>
// Ürün resmi büyüteci
document.querySelectorAll('.pimage .thumb').forEach(function (t) {
  var img = t.querySelector('img'); if (!img) return;
  t.classList.add('zoom');
  function at(e) { var r = t.getBoundingClientRect(), p = e.touches ? e.touches[0] : e;
    img.style.transformOrigin = ((p.clientX - r.left) / r.width * 100) + '% ' + ((p.clientY - r.top) / r.height * 100) + '%'; }
  t.addEventListener('mouseenter', function (e) { at(e); t.classList.add('on'); });
  t.addEventListener('mousemove', at);
  t.addEventListener('mouseleave', function () { t.classList.remove('on'); });
  t.addEventListener('touchstart', function (e) { at(e); t.classList.toggle('on'); }, {passive: true});
  t.addEventListener('touchmove', function (e) { if (t.classList.contains('on')) { at(e); e.preventDefault(); } }, {passive: false});
});
</script>
</body>
</html>
