<?php
$cat = $cat ?? null;
$q = trim((string)($_GET['q'] ?? ''));
$list = Products::byCategory($cat, $q);
$counts = Products::counts();
$perPage = 48; $page = max(1, (int)($_GET['s'] ?? 1)); $total = count($list);
$list = array_slice($list, ($page - 1) * $perPage, $perPage);
$qs = fn($p) => '?' . http_build_query(array_filter(['q' => $q, 's' => $p > 1 ? $p : null]));
?>
<section class="page-head"><div class="wrap">
  <nav class="crumbs"><a href="/">Ana Sayfa</a> › <a href="/urunler">Ürünler</a><?= $cat ? ' › ' . e(Catalog::label($cat)) : '' ?></nav>
  <h1><?= e($cat ? $site['brand'] . ' ' . Catalog::label($cat) : 'Orijinal ' . $site['brand'] . ' Ürünleri') ?></h1>
  <p><?= e($site['products_lead'] ?? 'Ürün koduyla, eski koduyla veya cihaz modelinizle arayabilirsiniz.') ?> Siparişler <strong>licomprint.com.tr</strong> üzerinden verilir.</p>
  <form class="search" action="<?= e($cat ? "/urunler/$cat" : '/urunler') ?>"><input name="q" value="<?= e($q) ?>" placeholder="<?= e($site['search_example'] ?? 'Örn. 106R03393, B7030, VersaLink C405') ?>"><button class="btn">Ara</button></form>
</div></section>
<section class="wrap section catalog">
  <aside class="cats">
    <a href="/urunler"<?= !$cat ? ' class="active"' : '' ?>>Tümü <span><?= count(Products::all()) ?></span></a>
    <?php foreach ($counts as $k => $n): ?>
      <a href="/urunler/<?= $k ?>"<?= $cat === $k ? ' class="active"' : '' ?>><?= e(Catalog::label($k)) ?> <span><?= $n ?></span></a>
    <?php endforeach; ?>
  </aside>
  <div>
    <p class="muted"><?= $total ?> ürün<?= $q !== '' ? ' · “' . e($q) . '” araması' : '' ?></p>
    <div class="plist">
      <?php foreach ($list as $p): ?>
        <a class="pitem" href="/urun/<?= e($p['slug']) ?>" title="<?= e($p['name']) ?>">
          <?php require __DIR__ . '/_thumb.php'; ?>
          <span class="pcode"><?= e($p['code']) ?></span>
          <span class="pname"><?= e($p['name']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if ($total > $perPage): ?><div class="pager">
      <?php for ($i = 1; $i <= ceil($total / $perPage); $i++): ?>
        <a href="<?= e($qs($i)) ?>"<?= $i === $page ? ' class="active"' : '' ?>><?= $i ?></a>
      <?php endfor; ?>
    </div><?php endif; ?>
  </div>
</section>
