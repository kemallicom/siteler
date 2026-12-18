<?php
$sent = false; $errors = []; $form = ['name' => '', 'phone' => '', 'email' => '', 'model' => '', 'message' => ''];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    foreach ($form as $k => $_) { $form[$k] = trim((string)($_POST[$k] ?? '')); }
    $isBot = ($_POST['website'] ?? '') !== '' || (time() - (int)($_POST['t'] ?? 0)) < 3;
    if ($form['name'] === '')  $errors[] = 'Adınızı yazın.';
    if ($form['phone'] === '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Telefon veya geçerli bir e-posta yazın.';
    if (mb_strlen($form['message']) < 5) $errors[] = 'Kısaca sorunu veya talebinizi yazın.';
    if (!$errors && !$isBot) {
        $body = "Site: {$site['domain']}\n";
        foreach ($form as $k => $v) { $body .= ucfirst($k) . ": $v\n"; }
        $body .= 'IP: ' . ($_SERVER['REMOTE_ADDR'] ?? '') . "\nTarih: " . date('Y-m-d H:i:s') . "\n";
        $to = App::$local['mail_to'] ?? $site['email'];
        $headers = 'From: ' . (App::$local['mail_from'] ?? "no-reply@{$site['domain']}") . "\r\nContent-Type: text/plain; charset=UTF-8";
        if (filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $headers .= "\r\nReply-To: {$form['email']}";
        @mail($to, '=?UTF-8?B?' . base64_encode(($site['mail_subject'] ?? 'Servis talebi') . " - {$site['domain']}") . '?=', $body, $headers);
        @file_put_contents(ROOT . '/storage/messages.log', $body . str_repeat('-', 40) . "\n", FILE_APPEND | LOCK_EX);
    }
    if (!$errors) { $sent = true; }
}
?>
<section class="page-head"><div class="wrap"><h1><?= e($site['contact_title'] ?? 'İletişim ve servis kaydı') ?></h1><p><?= e($site['contact_lead'] ?? 'Cihaz modelini ve sorunu yazın, aynı gün dönüş yapalım.') ?></p></div></section>
<section class="wrap section contact">
  <div>
    <?php if ($sent): ?>
      <div class="notice ok">Talebiniz alındı. En kısa sürede size dönüş yapacağız.</div>
    <?php else: ?>
      <?php if ($errors): ?><div class="notice err"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
      <form method="post" class="form">
        <label>Ad Soyad / Firma<input name="name" value="<?= e($form['name']) ?>" required></label>
        <div class="row">
          <label>Telefon<input name="phone" type="tel" value="<?= e($form['phone']) ?>"></label>
          <label>E-posta<input name="email" type="email" value="<?= e($form['email']) ?>"></label>
        </div>
        <label>Cihaz modeli<input name="model" placeholder="Örn. <?= e($site['model_example'] ?? 'Xerox VersaLink C405') ?>" value="<?= e($form['model']) ?>"></label>
        <label>Talebiniz<textarea name="message" rows="5" required><?= e($form['message']) ?></textarea></label>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
        <input type="hidden" name="t" value="<?= time() ?>">
        <button class="btn" type="submit">Gönder</button>
      </form>
    <?php endif; ?>
  </div>
  <aside class="card">
    <h3>Bize ulaşın</h3>
    <p><strong>Telefon:</strong> <a href="tel:<?= e(preg_replace('/\s+/', '', $site['phone'])) ?>"><?= e($site['phone']) ?></a></p>
    <p><strong>E-posta:</strong> <a href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a></p>
    <p><strong>Adres:</strong> <?= e($site['address']) ?></p>
    <p><strong>Çalışma saatleri:</strong> <?= e($site['hours']) ?></p>
    <a class="btn btn-ghost" href="https://wa.me/<?= e($site['whatsapp']) ?>" target="_blank" rel="noopener">WhatsApp'tan yaz</a>
  </aside>
</section>
