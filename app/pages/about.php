<section class="page-head"><div class="wrap"><h1>Hakkımızda</h1></div></section>
<section class="wrap section prose">
<?php if (!empty($site['about_text'])): ?>
  <?php foreach (preg_split('/\R\s*\R/u', trim($site['about_text'])) as $para): ?><p><?= nl2br(e(trim($para))) ?></p><?php endforeach; ?>
<?php else: ?>
  <p><?= e($site['company']) ?> olarak <strong>Xerox yetkili servis ve satış bayisi</strong>, <strong>Kodak doküman tarayıcı yetkili servis ve satış bayisi</strong>, <strong>Canon yazıcı ve toner kurumsal bayisi</strong> ve <strong>Brother etiket makinesi ve şerit satış bayisi</strong> olarak hizmet veriyoruz.</p>
  <p>Ürün satışlarımızı online mağazamız <a href="<?= e(shop_link($site['shop'], 'hakkimizda')) ?>" target="_blank" rel="noopener">licomprint.com.tr</a> üzerinden yapıyoruz.</p>
<?php endif; ?>
  <h2>Diğer markalarımız</h2>
  <div class="cards">
    <?php foreach ($site['sister_sites'] as $s): ?>
      <a class="card product" href="<?= e($s['url']) ?>" target="_blank" rel="noopener"><h3><?= e($s['title']) ?></h3><p><?= e($s['text']) ?></p></a>
    <?php endforeach; ?>
  </div>
</section>
