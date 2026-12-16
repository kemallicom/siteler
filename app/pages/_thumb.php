<?php /** @var array $p */
$dot = ['siyah' => '#111', 'mavi (cyan)' => '#00a3e0', 'kırmızı (magenta)' => '#d6006e', 'sarı (yellow)' => '#ffd100'][$p['color'] ?? ''] ?? null; ?>
<span class="thumb"><?php if (!empty($p['image'])): ?><img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php else: ?>
  <span class="ph"><?php if ($dot): ?><i style="background:<?= $dot ?>"></i><?php endif; ?><b><?= e(Catalog::CATEGORIES[$p['category']]) ?></b></span>
<?php endif; ?></span>
