<?php /** @var array $p */
$desc = Products::description($p); $video = Products::video($p); $shop = Products::shopUrl($p);
$canon = 'https://' . $site['domain'] . '/urun/' . $p['slug'];
?>
<script type="application/ld+json"><?= json_encode([
  '@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'Product', 'name' => $p['name'], 'sku' => $p['code'], 'mpn' => $p['code'], 'description' => $desc,
     'brand' => ['@type' => 'Brand', 'name' => $site['brand']], 'url' => $canon] + (!empty($p['image']) ? ['image' => $p['image']] : []),
    ['@type' => 'BreadcrumbList', 'itemListElement' => [
      ['@type' => 'ListItem', 'position' => 1, 'name' => 'Ürünler', 'item' => 'https://' . $site['domain'] . '/urunler'],
      ['@type' => 'ListItem', 'position' => 2, 'name' => Catalog::label($p['category']), 'item' => 'https://' . $site['domain'] . '/urunler/' . $p['category']],
      ['@type' => 'ListItem', 'position' => 3, 'name' => $p['name']],
    ]],
  ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<section class="wrap section product-page">
  <nav class="crumbs"><a href="/">Ana Sayfa</a> › <a href="/urunler">Ürünler</a> › <a href="/urunler/<?= $p['category'] ?>"><?= e(Catalog::label($p['category'])) ?></a></nav>
  <div class="pgrid">
    <div class="pimage"><?php require __DIR__ . '/_thumb.php'; ?></div>
    <div>
      <h1><?= e($p['name']) ?></h1>
      <table class="specs">
        <tr><th>Parça numarası</th><td><?= e($p['code']) ?></td></tr>
        <?php if ($p['old_code']): ?><tr><th>Eski kod</th><td><?= e($p['old_code']) ?></td></tr><?php endif; ?>
        <?php if ($p['models']): ?><tr><th><?= e($site['models_label'] ?? 'Uyumlu modeller') ?></th><td><?= e($p['models']) ?></td></tr><?php endif; ?>
        <?php if ($p['color']): ?><tr><th>Renk</th><td><?= e(ucfirst($p['color'])) ?></td></tr><?php endif; ?>
        <?php if (!empty($p['yield'])): ?><tr><th><?= str_ends_with($p['yield'], 'ml') ? 'Hacim' : 'Sayfa verimi' ?></th><td>~<?= e($p['yield']) ?></td></tr><?php endif; ?>
        <?php if ($p['capacity']): ?><tr><th>Kapasite</th><td><?= e(ucfirst($p['capacity'])) ?></td></tr><?php endif; ?>
        <tr><th>Durum</th><td>Orijinal <?= e($site['brand']) ?> ürünü</td></tr>
      </table>
      <div class="order">
        <h2>Online Sipariş Ver</h2>
        <a class="order-link" href="<?= e($shop) ?>" target="_blank" title="<?= e($p['name']) ?>"><?= e($p['on_shop'] ? $p['name'] : 'licomprint.com.tr') ?></a>
        <a class="btn" href="<?= e($shop) ?>" target="_blank" title="<?= e($p['name']) ?>">Satın Al ↗</a>
      </div>
    </div>
  </div>

  <div class="pbody">
    <div>
      <h2>Ürün hakkında</h2>
      <p><?= e($desc) ?></p>
      <?php if ($video): ?>
        <h2>Ürün videosu</h2>
        <div class="video"><iframe src="https://www.youtube-nocookie.com/embed/<?= e($video['id']) ?>" title="<?= e($video['title'] ?: $p['name']) ?>" loading="lazy" allowfullscreen></iframe></div>
        <?php if ($video['type'] !== 'kod'): ?><p class="muted small">Video, bu ürünle aynı ailedeki cihazlar için hazırlanmıştır.</p><?php endif; ?>
      <?php endif; ?>
    </div>
    <aside class="card info">
      <h3>Ürün Hakkında Daha Fazla Bilgi Alın</h3>
      <p>Ürün hakkında bilgi ve fiyat almak için <a href="tel:<?= e(preg_replace('/\s+/', '', $site['phone'])) ?>"><?= e($site['phone']) ?></a> numaralı çağrı merkezimizi arayabilirsiniz.</p>
      <p>Yeni ürünler ve kampanyalardan haberdar olmak için Licomprint online satış sitesine üye olabilirsiniz.</p>
      <a class="btn" href="<?= e($site['shop_register']) ?>" target="_blank">Licomprint'e Üye Ol</a>
      <a class="lp-logo" href="<?= e($site['shop']) ?>" target="_blank"><img src="/assets/img/licomprint-logo.png" alt="Licomprint" width="180"></a>
    </aside>
  </div>

  <?php if ($rel = Products::related($p)): ?>
    <h2><?= e($site['related_title'] ?? 'Aynı cihazlar için diğer ürünler') ?></h2>
    <div class="plist">
      <?php foreach ($rel as $p): ?>
        <a class="pitem" href="/urun/<?= e($p['slug']) ?>" title="<?= e($p['name']) ?>"><?php require __DIR__ . '/_thumb.php'; ?><span class="pcode"><?= e($p['code']) ?></span><span class="pname"><?= e($p['name']) ?></span></a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
