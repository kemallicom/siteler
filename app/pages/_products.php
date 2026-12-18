<section class="section alt"><div class="wrap">
  <h2>Ürün kategorileri</h2>
  <p class="lead">Tüm ürünleri online mağazamız <strong>licomprint.com.tr</strong> üzerinden güvenle sipariş edebilirsiniz.</p>
  <div class="catgrid">
    <?php foreach (Products::counts() as $k => $n): ?>
      <a href="/urunler/<?= $k ?>"><?= e($site['brand'] . ' ' . Catalog::label($k)) ?><span><?= $n ?> ürün</span></a>
    <?php endforeach; ?>
  </div>
  <form class="search" action="/urunler"><input name="q" placeholder="<?= e($site['search_placeholder'] ?? 'Ürün kodu veya cihaz modeli ile arayın') ?>"><button class="btn">Ara</button></form>
</div></section>
