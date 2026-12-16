<?php
/**
 * Yönetim paneli (/yonetim). Şifre: config/local.php > admin_password
 * Sekmeler: ürünler (düzenle, resim, gizle), ürün ekle, sayfa yazıları, videolar, ürün güncelleme.
 * Tüm değişiklikler storage/<site>/ altında tutulur; Git'e girmez, dağıtım ve cron ezmez.
 */
declare(strict_types=1);
header('X-Robots-Tag: noindex');
session_name('licomadm'); session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
$pass = App::$local['admin_password'] ?? '';
$msg = ''; $err = false;
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
$post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($post && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Geçersiz istek'); }

if ($post && isset($_POST['login'])) {
    if ($pass !== '' && hash_equals($pass, (string)$_POST['password'])) { session_regenerate_id(true); $_SESSION['ok'] = App::$site['domain']; }
    else { sleep(2); $msg = 'Şifre hatalı.'; $err = true; }
}
if (isset($_GET['cikis'])) { $_SESSION = []; header('Location: /yonetim'); exit; }
$in = ($_SESSION['ok'] ?? '') === App::$site['domain'];
$tab = $in ? (string)($_GET['b'] ?? 'urunler') : '';
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
$P = fn(string $k) => trim((string)($_POST[$k] ?? ''));
$go = function (string $to, string $m) { $_SESSION['flash'] = $m; header('Location: /yonetim?' . $to); exit; };
if (isset($_SESSION['flash'])) { $msg = $_SESSION['flash']; unset($_SESSION['flash']); }

/** Yüklenen resmi web klasörüne (uploads/) kaydeder, adresini döndürür. */
$upload = function (string $field, string $base): ?string {
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Resim yüklenemedi (en fazla 5 MB).');
    if ($f['size'] > 5 * 1024 * 1024) throw new RuntimeException('Resim 5 MB\'dan büyük olamaz.');
    $info = @getimagesize($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$info['mime'] ?? ''] ?? null;
    if (!$ext) throw new RuntimeException('Sadece JPG, PNG, WEBP veya GIF resim yüklenebilir.');
    $dir = dirname((string)$_SERVER['SCRIPT_FILENAME']) . '/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        file_put_contents("$dir/.htaccess", "Options -Indexes\n<FilesMatch \"\\.(php\\d?|phtml|phar|cgi|pl)$\">\n  Require all denied\n</FilesMatch>\n");
    }
    $name = trim(Catalog::slug($base), '-') ?: 'resim';
    $name = substr($name, 0, 60) . '-' . bin2hex(random_bytes(3)) . ".$ext";
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('Resim kaydedilemedi.');
    return "/uploads/$name";
};

if ($in && $post) {
    try {
        // --- Ürün düzenleme ---
        if (isset($_POST['save_product'])) {
            $code = $P('code');
            $p = Products::byCode($code) ?? throw new RuntimeException('Ürün bulunamadı.');
            $img = $upload('image_file', $p['name']) ?? $P('image');
            if (!empty($p['manual'])) {
                $all = Store::get('elle-urunler');
                $all[$code] = array_merge($all[$code], [
                    'name' => $P('name') ?: $p['name'], 'models' => $P('models'), 'category' => isset(Catalog::CATEGORIES[$P('category')]) ? $P('category') : $p['category'],
                    'description' => $P('description'), 'image' => $img, 'shop_url' => $P('shop_url'), 'on_shop' => $P('shop_url') !== '',
                ]);
                Store::put('elle-urunler', $all);
                $ed = Store::get('urun-duzenleme'); $ed[$code] = ['hidden' => isset($_POST['hidden'])]; Store::put('urun-duzenleme', $ed);
            } else {
                $ed = Store::get('urun-duzenleme');
                $ed[$code] = array_filter([
                    'name' => $P('name') !== $p['name'] || isset($ed[$code]['name']) ? $P('name') : '',
                    'models' => $P('models') !== ($p['models'] ?? '') || isset($ed[$code]['models']) ? $P('models') : '',
                    'category' => $P('category') !== $p['category'] || isset($ed[$code]['category']) ? $P('category') : '',
                    'description' => $P('description') !== Products::description($p) || isset($ed[$code]['description']) ? $P('description') : '',
                    'image' => $img !== ($p['image'] ?? '') || isset($ed[$code]['image']) ? $img : '',
                    'hidden' => isset($_POST['hidden']),
                ]);
                Store::put('urun-duzenleme', $ed);
            }
            $go('b=urun&kod=' . rawurlencode($code), 'Kaydedildi.');
        }
        if (isset($_POST['reset_product'])) {
            $code = $P('code'); $ed = Store::get('urun-duzenleme'); unset($ed[$code]); Store::put('urun-duzenleme', $ed);
            $go('b=urun&kod=' . rawurlencode($code), 'Ürün licomprint\'ten gelen haline döndü.');
        }
        if (isset($_POST['delete_product'])) {
            $code = $P('code'); $all = Store::get('elle-urunler'); unset($all[$code]); Store::put('elle-urunler', $all);
            $go('b=urunler', 'Ürün silindi.');
        }
        // --- Elle ürün ekleme ---
        if (isset($_POST['add_product'])) {
            $name = $P('name'); $code = mb_strtoupper(preg_replace('/\s+/', '', $P('code')));
            if ($name === '' || $code === '') throw new RuntimeException('Ürün adı ve ürün kodu gerekli.');
            if (!preg_match('/^[A-Z0-9._-]{2,40}$/', $code)) throw new RuntimeException('Ürün kodu yalnızca harf, rakam, nokta, tire içerebilir.');
            if (Products::byCode($code)) throw new RuntimeException("$code kodlu ürün zaten var.");
            $cat = isset(Catalog::CATEGORIES[$P('category')]) ? $P('category') : Catalog::category($name);
            $p = [
                'code' => $code, 'name' => $name, 'slug' => Catalog::slug($name), 'category' => $cat,
                'color' => Catalog::color($name), 'capacity' => Catalog::capacity($name), 'old_code' => Catalog::oldCode($name),
                'models' => $P('models') !== '' ? $P('models') : Catalog::models($name, $code),
                'barcode' => '', 'image' => $upload('image_file', $name) ?? $P('image'),
                'shop_url' => $P('shop_url'), 'on_shop' => $P('shop_url') !== '', 'updated' => date('Y-m-d'),
            ];
            foreach (Products::all(true) as $o) if ($o['slug'] === $p['slug']) $p['slug'] .= '-' . strtolower($code);
            $p['description'] = $P('description') !== '' ? $P('description') : Catalog::describe($p, App::$site);
            $all = Store::get('elle-urunler'); $all[$code] = $p; Store::put('elle-urunler', $all);
            $go('b=urun&kod=' . rawurlencode($code), 'Ürün eklendi.');
        }
        // --- Sayfa yazıları ---
        if (isset($_POST['save_texts'])) {
            $t = Store::get('metinler');
            foreach (array_keys($_POST['t'] ?? []) as $k) {
                if (!isset(Store::fields()[$k])) continue;
                unset($t[$k]);
                $v = trim(str_replace("\r\n", "\n", (string)($_POST['t'][$k] ?? '')));
                // varsayılanla aynıysa kaydetme: sonradan ayar dosyası değişirse o geçerli olsun
                if ($v !== '' && $v !== trim(Store::defaultText(App::$siteDefaults, $k))) $t[$k] = $v;
            }
            Store::put('metinler', $t);
            $go('b=' . ($P('back') === 'hakkimizda' ? 'hakkimizda' : 'metinler'), 'Yazılar kaydedildi.');
        }
        // --- Videolar ---
        $rules = Products::videoRules();
        $saveRules = function (array $rules) {
            $f = Products::videoFile(); @mkdir(dirname($f), 0775, true);
            file_put_contents($f, json_encode(array_values($rules), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        };
        if (isset($_POST['add'])) {
            $type = in_array($_POST['type'] ?? '', ['kod', 'model', 'kategori'], true) ? $_POST['type'] : 'kod';
            $value = trim((string)($type === 'kategori' ? ($_POST['cat'] ?? '') : ($_POST['value'] ?? '')));
            $id = Products::youtubeId((string)($_POST['url'] ?? ''));
            if ($value === '' || !$id) throw new RuntimeException('Eşleşme değeri ve geçerli bir YouTube linki gerekli.');
            $values = $type === 'kod' ? preg_split('/[\s,;]+/', strtoupper($value), -1, PREG_SPLIT_NO_EMPTY) : [$value];
            foreach ($values as $v) $rules[] = ['type' => $type, 'value' => $v, 'id' => $id, 'title' => $P('title')];
            $saveRules($rules); $go('b=videolar', count($values) . ' video kuralı eklendi.');
        }
        if (isset($_POST['del'])) { unset($rules[(int)$_POST['del']]); $saveRules($rules); $go('b=videolar', 'Kural silindi.'); }
        // --- Ürünleri şimdi güncelle ---
        if (isset($_POST['import'])) {
            @set_time_limit(300);
            $src = App::$local['feed_source'] ?? 'https://www.licomprint.com.tr/gmerchant.xml';
            $r = Importer::run(App::$siteDefaults, $src);
            $go('b=guncelle', sprintf('Güncellendi: %d ürün, %d tanesi resimli, %d yeni ürün, %d ürün licomprint\'ten kalkmış.', $r['count'], $r['images'], $r['new'], $r['gone']));
        }
    } catch (Throwable $ex) {
        $msg = $ex->getMessage(); $err = true;
    }
}

$tabs = ['urunler' => 'Ürünler', 'ekle' => 'Ürün ekle', 'metinler' => 'Sayfa yazıları', 'hakkimizda' => 'Hakkımızda', 'videolar' => 'Videolar', 'guncelle' => 'Ürünleri güncelle'];
$catOptions = function (string $sel) { $o = ''; foreach (Catalog::CATEGORIES as $k => $l) $o .= '<option value="' . $k . '"' . ($k === $sel ? ' selected' : '') . '>' . e($l) . '</option>'; return $o; };
?><!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title>Yönetim · <?= e(App::$site['domain']) ?></title><link rel="stylesheet" href="/assets/css/style.css">
<style>body{background:var(--bg)}.box{max-width:1040px;margin:30px auto;background:#fff;border:1px solid var(--line);border-radius:12px;padding:28px}
table{width:100%;border-collapse:collapse;font-size:.92rem}td,th{padding:8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
.f{display:grid;grid-template-columns:200px 1fr;gap:10px 14px;align-items:start;margin-bottom:24px}.f label{padding-top:9px}
.f input:not([type=checkbox]):not([type=file]),.f select,.f textarea{padding:9px;border:1px solid #cdd2da;border-radius:8px;font:inherit;width:100%}
.del{background:none;border:0;color:#b00;cursor:pointer;font:inherit}.thumb-yt{width:96px;border-radius:6px}
.tabs{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 22px;border-bottom:1px solid var(--line);padding-bottom:10px}
.tabs a{padding:7px 12px;border-radius:8px;text-decoration:none;color:inherit}.tabs a.on{background:var(--brand);color:#fff}
.pimg{width:56px;height:56px;object-fit:contain;background:#f4f5f7;border-radius:6px}.big{max-width:220px;max-height:220px;object-fit:contain;background:#f4f5f7;border-radius:8px}
.tag{font-size:.75rem;padding:2px 6px;border-radius:5px;background:#eef;margin-left:6px}.tag.h{background:#fde}.row{display:flex;gap:8px;align-items:center}
.btn2{background:#fff;border:1px solid #cdd2da;color:inherit}</style></head><body>
<div class="box">
<h1>Yönetim</h1>
<p class="muted"><?= e(App::$site['domain']) ?> · <a href="/" target="_blank">Siteyi aç ↗</a><?php if ($in): ?> · <a href="/yonetim?cikis=1">Çıkış</a><?php endif; ?></p>
<?php if ($msg): ?><div class="notice <?= $err ? 'err' : 'ok' ?>"><?= e($msg) ?></div><?php endif; ?>

<?php if (!$in): ?>
  <?php if ($pass === ''): ?><div class="notice err">Şifre tanımlı değil. <?= is_file(App::localFile())
    ? "Dosya okundu ama içinde 'admin_password' yok veya boş: "
    : 'Ayar dosyası bulunamadı. Şu adla oluşturun: ' ?><code><?= e(App::localFile()) ?></code></div><?php endif; ?>
  <form method="post" class="f"><?= $csrf ?>
    <label>Şifre</label><input type="password" name="password" autofocus><span></span><button class="btn" name="login" value="1">Giriş</button></form>
<?php else: ?>
<nav class="tabs"><?php foreach ($tabs as $k => $l): ?><a href="/yonetim?b=<?= $k ?>"<?= $tab === $k || ($tab === 'urun' && $k === 'urunler') ? ' class="on"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'urunler'):
  $q = trim((string)($_GET['q'] ?? '')); $ql = mb_strtolower($q);
  $list = array_filter(Products::all(true), function ($p) use ($ql) {
      if ($ql === '') return true;
      $hay = mb_strtolower($p['name'] . ' ' . $p['code']);
      foreach (preg_split('/\s+/', $ql) as $w) if (!str_contains($hay, $w)) return false;
      return true;
  });
  if (isset($_GET['resimsiz'])) $list = array_filter($list, fn($p) => empty($p['image']));
  $total = count($list); $list = array_slice($list, 0, 100); ?>
  <form class="row" style="margin-bottom:14px"><input type="hidden" name="b" value="urunler">
    <input name="q" value="<?= e($q) ?>" placeholder="Ürün adı veya kodu" style="flex:1;padding:9px;border:1px solid #cdd2da;border-radius:8px">
    <label class="row"><input type="checkbox" name="resimsiz"<?= isset($_GET['resimsiz']) ? ' checked' : '' ?>> Sadece resimsizler</label><button class="btn">Ara</button></form>
  <p class="muted"><?= $total ?> ürün<?= $total > 100 ? ' (ilk 100 gösteriliyor, aramayı daraltın)' : '' ?>. Düzenlemek için ürüne tıklayın.</p>
  <table><tr><th></th><th>Kod</th><th>Ürün</th><th></th></tr>
  <?php foreach ($list as $p): ?>
    <tr><td><?php if (!empty($p['image'])): ?><img class="pimg" src="<?= e($p['image']) ?>" alt="" loading="lazy"><?php endif; ?></td>
      <td><?= e($p['code']) ?></td>
      <td><a href="/yonetim?b=urun&kod=<?= e(rawurlencode($p['code'])) ?>"><?= e($p['name']) ?></a>
        <?php if (!empty($p['manual'])): ?><span class="tag">elle eklendi</span><?php endif; ?>
        <?php if (!empty($p['hidden'])): ?><span class="tag h">gizli</span><?php endif; ?></td>
      <td><a href="/urun/<?= e($p['slug']) ?>" target="_blank">Gör ↗</a></td></tr>
  <?php endforeach; ?></table>

<?php elseif ($tab === 'urun' && ($p = Products::byCode((string)($_GET['kod'] ?? '')))):
  $manual = !empty($p['manual']); $edited = isset(Store::get('urun-duzenleme')[$p['code']]); ?>
  <h2><?= e($p['code']) ?> <?= $manual ? '<span class="tag">elle eklendi</span>' : '' ?></h2>
  <p class="muted"><?= $manual ? 'Bu ürün yalnızca bu sitede var.' : 'Bu ürün licomprint\'ten geliyor. Burada yaptığınız değişiklikler günlük güncellemede korunur.' ?>
    <a href="/urun/<?= e($p['slug']) ?>" target="_blank">Sayfayı gör ↗</a></p>
  <form method="post" class="f" enctype="multipart/form-data"><?= $csrf ?><input type="hidden" name="code" value="<?= e($p['code']) ?>">
    <label>Ürün adı</label><input name="name" value="<?= e($p['name']) ?>" required>
    <label>Kategori</label><select name="category"><?= $catOptions($p['category']) ?></select>
    <label>Uyumlu modeller</label><input name="models" value="<?= e($p['models'] ?? '') ?>">
    <label>Açıklama</label><textarea name="description" rows="8"><?= e(Products::description($p)) ?></textarea>
    <label>Resim</label><span>
      <?php if (!empty($p['image'])): ?><img class="big" src="<?= e($p['image']) ?>" alt=""><br><?php endif; ?>
      <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif"><br>
      <small class="muted">Bilgisayardan yükleyin veya resim adresi yapıştırın:</small>
      <input name="image" value="<?= e($p['image'] ?? '') ?>" placeholder="https://..."></span>
    <?php if ($manual): ?><label>Satın alma linki</label><input name="shop_url" value="<?= e($p['shop_url'] ?? '') ?>" placeholder="https://www.licomprint.com.tr/... (boşsa mağaza ana sayfası)"><?php endif; ?>
    <label>Sitede gizle</label><label class="row" style="padding:0"><input type="checkbox" name="hidden"<?= !empty($p['hidden']) ? ' checked' : '' ?>> Bu ürün sitede görünmesin</label>
    <span></span><span class="row"><button class="btn" name="save_product" value="1">Kaydet</button>
      <?php if (!$manual && $edited): ?><button class="btn btn2" name="reset_product" value="1" onclick="return confirm('Bu üründeki tüm değişiklikler silinsin mi?')">Değişiklikleri geri al</button><?php endif; ?>
      <?php if ($manual): ?><button class="del" name="delete_product" value="1" onclick="return confirm('Ürün silinsin mi?')">Ürünü sil</button><?php endif; ?></span>
  </form>

<?php elseif ($tab === 'ekle'): ?>
  <h2>Yeni ürün ekle</h2>
  <p class="muted">licomprint'te olmayan bir ürünü bu siteye ekler. Açıklamayı boş bırakırsanız otomatik yazılır.</p>
  <form method="post" class="f" enctype="multipart/form-data"><?= $csrf ?>
    <label>Ürün adı *</label><input name="name" required placeholder="Xerox 106R03396 Siyah Toner VersaLink B7025">
    <label>Ürün kodu *</label><input name="code" required placeholder="106R03396">
    <label>Kategori</label><select name="category"><option value="">Otomatik (addan)</option><?= $catOptions('') ?></select>
    <label>Uyumlu modeller</label><input name="models" placeholder="Boşsa addan çıkarılır">
    <label>Açıklama</label><textarea name="description" rows="6"></textarea>
    <label>Resim</label><span><input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif"><br>
      <small class="muted">veya resim adresi:</small><input name="image" placeholder="https://..."></span>
    <label>Satın alma linki</label><input name="shop_url" placeholder="https://www.licomprint.com.tr/... (boşsa mağaza ana sayfası)">
    <span></span><button class="btn" name="add_product" value="1">Ekle</button>
  </form>

<?php elseif ($tab === 'metinler' || $tab === 'hakkimizda'): $about = $tab === 'hakkimizda'; ?>
  <h2><?= $about ? 'Hakkımızda sayfası' : 'Sayfa yazıları' ?></h2>
  <p class="muted">Kutuyu boşaltırsanız varsayılan yazı geri gelir.<?php if ($about): ?> <a href="/hakkimizda" target="_blank">Sayfayı gör ↗</a><?php endif; ?></p>
  <form method="post" class="f"><?= $csrf ?><input type="hidden" name="back" value="<?= $tab ?>">
    <?php foreach ($about ? Store::ABOUT : Store::TEXTS as $k => [$label, $rows]): $v = Store::textValue(App::$siteDefaults, $k); ?>
      <label><?= e($label) ?></label>
      <?php if ($rows > 1): ?><textarea name="t[<?= $k ?>]" rows="<?= $rows ?>"><?= e($v) ?></textarea>
      <?php else: ?><input name="t[<?= $k ?>]" value="<?= e($v) ?>"><?php endif; ?>
    <?php endforeach; ?>
    <span></span><button class="btn" name="save_texts" value="1">Kaydet</button>
  </form>

<?php elseif ($tab === 'videolar'):
  $rules = Products::videoRules();
  $count = fn(array $r) => count(array_filter(Products::all(), fn($p) => Products::ruleMatches($r, $p)));
  $typeLabel = ['kod' => 'Ürün kodu', 'model' => 'Model / ad içinde geçen', 'kategori' => 'Kategori']; ?>
  <h2>Yeni video ata</h2>
  <p class="muted">Bir videoyu tek ürüne, aynı modeldeki tüm ürünlere veya bir kategorinin tamamına atayabilirsiniz. Öncelik: ürün kodu, sonra model, sonra kategori.</p>
  <form method="post" class="f"><?= $csrf ?>
    <label>YouTube linki</label><input name="url" placeholder="https://www.youtube.com/watch?v=..." required>
    <label>Neye atansın?</label>
    <select name="type" onchange="document.getElementById('v').style.display=this.value==='kategori'?'none':'';document.getElementById('c').style.display=this.value==='kategori'?'':'none'">
      <option value="kod">Ürün kodu (bir veya birden çok, virgülle)</option><option value="model">Model (örn. VersaLink B7030)</option><option value="kategori">Kategori</option></select>
    <label>Değer</label>
    <span><input id="v" name="value" placeholder="106R03396, 113R00779  veya  VersaLink B7030">
      <select id="c" name="cat" style="display:none"><?= $catOptions('') ?></select></span>
    <label>Başlık (isteğe bağlı)</label><input name="title" placeholder="Videonun başlığı">
    <span></span><button class="btn" name="add" value="1">Ekle</button>
  </form>
  <h2>Atanmış videolar (<?= count($rules) ?>)</h2>
  <table><tr><th></th><th>Tür</th><th>Değer</th><th>Başlık</th><th>Ürün</th><th></th></tr>
  <?php foreach ($rules as $i => $r): ?>
    <tr><td><a href="https://youtu.be/<?= e($r['id']) ?>" target="_blank"><img class="thumb-yt" src="https://i.ytimg.com/vi/<?= e($r['id']) ?>/mqdefault.jpg" alt=""></a></td>
      <td><?= e($typeLabel[$r['type']]) ?></td><td><?= e($r['type'] === 'kategori' ? Catalog::CATEGORIES[$r['value']] ?? $r['value'] : $r['value']) ?></td>
      <td><?= e($r['title']) ?></td><td><?= $count($r) ?></td>
      <td><form method="post"><?= $csrf ?><button class="del" name="del" value="<?= $i ?>" onclick="return confirm('Silinsin mi?')">Sil</button></form></td></tr>
  <?php endforeach; ?>
  </table>
  <?php if (!empty(App::$site['youtube_channel'])): ?><p class="muted small">Kanal: <a href="<?= e(App::$site['youtube_channel']) ?>" target="_blank"><?= e(App::$site['youtube_channel']) ?></a></p><?php endif; ?>

<?php elseif ($tab === 'guncelle'):
  $dataDir = ROOT . '/data/sites/' . App::$site['domain'];
  $last = is_file("$dataDir/son-guncelleme.txt") ? trim((string)file_get_contents("$dataDir/son-guncelleme.txt")) : 'henüz yok';
  $all = Products::all(true); $withImg = count(array_filter($all, fn($p) => !empty($p['image'])));
  $warn = is_file("$dataDir/uyarilar.txt") ? trim((string)file_get_contents("$dataDir/uyarilar.txt")) : ''; ?>
  <h2>Ürünleri licomprint'ten güncelle</h2>
  <p>Ürün adları, linkleri ve resimleri licomprint.com.tr'nin ürün listesinden çekilir. Bu iş her gece otomatik de çalışır.
     Sizin panelden yaptığınız değişiklikler korunur.</p>
  <p class="muted">Son güncelleme: <?= e($last) ?> · <?= count($all) ?> ürün, <?= $withImg ?> tanesi resimli.</p>
  <form method="post" onsubmit="var b=this.querySelector('button');setTimeout(function(){b.disabled=true;b.textContent='Güncelleniyor, bekleyin...'},0)"><?= $csrf ?>
    <input type="hidden" name="import" value="1"><button class="btn">Ürünleri şimdi güncelle</button></form>
  <?php if ($warn !== ''): ?><h3>Uyarılar</h3><pre style="white-space:pre-wrap;font-size:.85rem"><?= e($warn) ?></pre><?php endif; ?>

<?php else: ?><p>Sayfa bulunamadı. <a href="/yonetim">Yönetime dön</a></p><?php endif; ?>
<?php endif; ?>
</div></body></html>
