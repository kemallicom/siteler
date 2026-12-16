<section class="hero"><div class="wrap">
  <div>
    <span class="badge"><?= e($site['tagline']) ?></span>
    <h1><?= e($site['hero']['title']) ?></h1>
    <p><?= e($site['hero']['text']) ?></p>
    <div class="actions">
      <?php [$l, $h] = $site['hero']['primary'] ?? ['Servis kaydı aç', '/iletisim']; ?>
      <a class="btn" href="<?= e($h) ?>"><?= e($l) ?></a>
      <a class="btn btn-ghost" href="<?= e($site['shop']) ?>" target="_blank">licomprint.com.tr'de alışveriş ↗</a>
    </div>
  </div>
  <ul class="hero-facts">
    <li><strong>Yetkili</strong>servis ve satış</li>
    <li><strong>Orijinal</strong>parça ve toner</li>
    <li><strong>Yerinde</strong>servis desteği</li>
  </ul>
</div></section>

<?php require __DIR__ . '/_products.php'; ?>

<section class="wrap section">
  <h2>Hizmetlerimiz</h2>
  <div class="cards">
    <?php foreach (array_slice($site['services'], 0, 6) as $s): ?>
      <div class="card"><div class="icon"><?= $s['icon'] ?></div><h3><?= e($s['title']) ?></h3><p><?= e($s['text']) ?></p></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="wrap section">
  <h2>Sık sorulan sorular</h2>
  <?php foreach ($site['faq'] as $f): ?>
    <details class="faq"><summary><?= e($f['q']) ?></summary><p><?= e($f['a']) ?></p></details>
  <?php endforeach; ?>
</section>

<section class="cta"><div class="wrap">
  <h2>Cihazınız mı arızalandı?</h2>
  <p>Modeli ve sorunu yazın, aynı gün size dönelim.</p>
  <a class="btn" href="/iletisim">Servis kaydı aç</a>
</div></section>
