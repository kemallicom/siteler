<section class="page-head"><div class="wrap"><h1>Hizmetler</h1><p><?= e($site['brand']) ?> cihazlarınız için uçtan uca teknik destek.</p></div></section>
<section class="wrap section"><div class="cards">
  <?php foreach ($site['services'] as $s): ?>
    <div class="card"><div class="icon"><?= $s['icon'] ?></div><h3><?= e($s['title']) ?></h3><p><?= e($s['text']) ?></p></div>
  <?php endforeach; ?>
</div></section>
<section class="cta"><div class="wrap"><h2>Servis talebi</h2><p>Formu doldurun veya bizi arayın: <?= e($site['phone']) ?></p><a class="btn" href="/iletisim">Servis kaydı aç</a></div></section>
