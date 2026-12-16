<?php
// Bu dosyayı sunucuda config/local.php adıyla kopyalayın. Git'e EKLENMEZ.
return [
    'dev'          => false,              // true: ?site=alanadi ile yerelde site seçilebilir
    'default_site' => 'xeroxtoneri.com.tr',
    'mail_to'      => 'servis@ornek.com', // formların gideceği adres
    'admin_password' => 'BURAYA-GUCLU-BIR-SIFRE',  // /yonetim sayfası (video atama)
    'mail_from'    => 'no-reply@xeroxtoneri.com.tr',
    'feed_source'  => 'https://www.licomprint.com.tr/gmerchant.xml', // tools/import.php varsayılan kaynağı
];
