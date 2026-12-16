<?php $aboutText = $site['about_text'] ?? Store::defaultText(App::$siteDefaults, 'about_text'); ?>
<section class="page-head"><div class="wrap"><h1><?= e($site['about_title'] ?? 'Hakkımızda') ?></h1></div></section>
<section class="wrap section prose">
  <?php foreach (preg_split('/\R\s*\R/u', trim($aboutText)) as $para): ?><p><?= Store::format($para) ?></p><?php endforeach; ?>
  <?php if (!empty($site['sister_sites'])): ?>
  <h2><?= e($site['about_brands_title'] ?? 'Diğer markalarımız') ?></h2>
  <div class="cards">
    <?php foreach ($site['sister_sites'] as $s): ?>
      <a class="card product" href="<?= e($s['url']) ?>" target="_blank" rel="noopener"><h3><?= e($s['title']) ?></h3><p><?= e($s['text']) ?></p></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
