<?php
/** Basit yönetim: ürün videolarını kod gerektirmeden atama. Şifre config/local.php > admin_password */
declare(strict_types=1);
header('X-Robots-Tag: noindex');
session_name('licomadm'); session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
$pass = App::$local['admin_password'] ?? '';
$msg = '';
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
$post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($post && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Geçersiz istek'); }

if ($post && isset($_POST['login'])) {
    if ($pass !== '' && hash_equals($pass, (string)$_POST['password'])) { session_regenerate_id(true); $_SESSION['ok'] = App::$site['domain']; }
    else { sleep(2); $msg = 'Şifre hatalı.'; }
}
if (isset($_GET['cikis'])) { $_SESSION = []; header('Location: /yonetim'); exit; }
$in = ($_SESSION['ok'] ?? '') === App::$site['domain'];

$rules = Products::videoRules();
$save = function (array $rules) {
    $f = Products::videoFile(); @mkdir(dirname($f), 0775, true);
    file_put_contents($f, json_encode(array_values($rules), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
};
if ($in && $post && isset($_POST['add'])) {
    $type = in_array($_POST['type'] ?? '', ['kod', 'model', 'kategori'], true) ? $_POST['type'] : 'kod';
    $value = trim((string)($type === 'kategori' ? ($_POST['cat'] ?? '') : ($_POST['value'] ?? '')));
    $id = Products::youtubeId((string)($_POST['url'] ?? ''));
    if ($value === '' || !$id) { $msg = 'Eşleşme değeri ve geçerli bir YouTube linki gerekli.'; }
    else {
        $values = $type === 'kod' ? preg_split('/[\s,;]+/', strtoupper($value), -1, PREG_SPLIT_NO_EMPTY) : [$value];
        foreach ($values as $v) $rules[] = ['type' => $type, 'value' => $v, 'id' => $id, 'title' => trim((string)($_POST['title'] ?? ''))];
        $save($rules); $msg = count($values) . ' kural eklendi.';
    }
}
if ($in && $post && isset($_POST['del'])) { unset($rules[(int)$_POST['del']]); $save($rules); $msg = 'Kural silindi.'; }

$count = fn(array $r) => count(array_filter(Products::all(), fn($p) => Products::ruleMatches($r, $p)));
$typeLabel = ['kod' => 'Ürün kodu', 'model' => 'Model / ad içinde geçen', 'kategori' => 'Kategori'];
?><!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title>Yönetim · <?= e(App::$site['domain']) ?></title><link rel="stylesheet" href="/assets/css/style.css">
<style>body{background:var(--bg)}.box{max-width:960px;margin:30px auto;background:#fff;border:1px solid var(--line);border-radius:12px;padding:28px}
table{width:100%;border-collapse:collapse;font-size:.92rem}td,th{padding:8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
.f{display:grid;grid-template-columns:180px 1fr;gap:10px 14px;align-items:center;margin-bottom:24px}.f input,.f select{padding:9px;border:1px solid #cdd2da;border-radius:8px;font:inherit;width:100%}
.del{background:none;border:0;color:#b00;cursor:pointer}.thumb-yt{width:96px;border-radius:6px}</style></head><body>
<div class="box">
<h1>Ürün videoları</h1>
<p class="muted"><?= e(App::$site['domain']) ?> · <?php if ($in): ?><a href="/yonetim?cikis=1">Çıkış</a><?php endif; ?></p>
<?php if ($msg): ?><div class="notice <?= str_contains($msg, 'eklendi') || str_contains($msg, 'silindi') ? 'ok' : 'err' ?>"><?= e($msg) ?></div><?php endif; ?>
<?php if (!$in): ?>
  <?php if ($pass === ''): ?><div class="notice err">Şifre tanımlı değil. <?= is_file(App::localFile())
    ? "Dosya okundu ama içinde 'admin_password' yok veya boş: "
    : 'Ayar dosyası bulunamadı. Şu adla oluşturun: ' ?><code><?= e(App::localFile()) ?></code></div><?php endif; ?>
  <form method="post" class="f"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <label>Şifre</label><input type="password" name="password" autofocus><span></span><button class="btn" name="login" value="1">Giriş</button></form>
<?php else: ?>
  <h2>Yeni video ata</h2>
  <p class="muted">Bir videoyu tek ürüne, aynı modeldeki tüm ürünlere veya bir kategorinin tamamına atayabilirsiniz. Öncelik: ürün kodu, sonra model, sonra kategori.</p>
  <form method="post" class="f"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <label>YouTube linki</label><input name="url" placeholder="https://www.youtube.com/watch?v=..." required>
    <label>Neye atansın?</label>
    <select name="type" onchange="document.getElementById('v').style.display=this.value==='kategori'?'none':'';document.getElementById('c').style.display=this.value==='kategori'?'':'none'">
      <option value="kod">Ürün kodu (bir veya birden çok, virgülle)</option><option value="model">Model (örn. VersaLink B7030)</option><option value="kategori">Kategori</option></select>
    <label>Değer</label>
    <span><input id="v" name="value" placeholder="106R03396, 113R00779  veya  VersaLink B7030">
      <select id="c" name="cat" style="display:none"><?php foreach (Catalog::CATEGORIES as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></span>
    <label>Başlık (isteğe bağlı)</label><input name="title" placeholder="Videonun başlığı">
    <span></span><button class="btn" name="add" value="1">Ekle</button>
  </form>
  <h2>Atanmış videolar (<?= count($rules) ?>)</h2>
  <table><tr><th></th><th>Tür</th><th>Değer</th><th>Başlık</th><th>Ürün</th><th></th></tr>
  <?php foreach ($rules as $i => $r): ?>
    <tr><td><a href="https://youtu.be/<?= e($r['id']) ?>" target="_blank"><img class="thumb-yt" src="https://i.ytimg.com/vi/<?= e($r['id']) ?>/mqdefault.jpg" alt=""></a></td>
      <td><?= e($typeLabel[$r['type']]) ?></td><td><?= e($r['type'] === 'kategori' ? Catalog::CATEGORIES[$r['value']] ?? $r['value'] : $r['value']) ?></td>
      <td><?= e($r['title']) ?></td><td><?= $count($r) ?></td>
      <td><form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><button class="del" name="del" value="<?= $i ?>" onclick="return confirm('Silinsin mi?')">Sil</button></form></td></tr>
  <?php endforeach; ?>
  </table>
  <p class="muted small">Kanal: <a href="<?= e(App::$site['youtube_channel']) ?>" target="_blank"><?= e(App::$site['youtube_channel']) ?></a></p>
<?php endif; ?>
</div></body></html>
