# Licom servis siteleri (ortak PHP altyapısı)

Tek kod tabanı, birden çok alan adı. Site, gelen alan adına göre `config/sites/<alanadi>.php`
dosyasından seçilir. Yeni site eklemek = yeni bir config dosyası + cPanel'de alan adının
belge kökünü `licom-sites/public` klasörüne yönlendirmek.

## Klasörler
- `public/` web'e açık kısım (index.php, .htaccess, css, görseller)
- `app/` sayfa ve şablonlar (web'e açık değil)
- `config/sites/` her sitenin ayarları (telefon, ürünler, licomprint linkleri)
- `config/local.php` sunucuya özel ayarlar, gizli bilgiler (Git'e girmez)
- `storage/` form mesajları kaydı (Git'e girmez)

## Yerelde çalıştırma
    SITE=xeroxtoneri.com.tr php -S localhost:8000 -t public tools/dev-router.php
Tarayıcıda http://localhost:8000

## Yayına alma (cPanel Git)
1. Kod GitHub'da özel (private) depoda durur (kemallicom/siteler).
2. cPanel > Git Version Control > Create > "Clone a Repository" ile depo
   `/home/KULLANICI/repositories/siteler` klasörüne klonlanır (SSH deploy key gerekir).
3. `.cpanel.yml` uygulamayı `~/licom-sites` klasörüne, `public/` içeriğini ise alan adının
   belge köküne (`WEBDIR`, varsayılan `~/public_html`) kopyalar. Belge kökü farklıysa `WEBDIR` satırını değiştirin.
4. Sunucuda `~/licom-sites/config/local.example.php` dosyasını `local.php` olarak kopyalayıp düzenleyin
   (yönetim şifresi, form e-posta adresi). Bu dosya Git'e girmez, dağıtım üzerine yazmaz.
5. Git Version Control > Manage > Pull or Deploy > "Update from Remote", sonra "Deploy HEAD Commit".
6. `data/` (cron ile güncellenen ürünler) ve `storage/` (videolar, form kayıtları) dağıtımda korunur.

## Ürünler (licomprint.com.tr'den)
    php tools/import.php xeroxtoneri.com.tr urunler.xlsx      # Qukasoft Excel dışa aktarımı
    php tools/import.php xeroxtoneri.com.tr https://www.licomprint.com.tr/gmerchant.xml   # Google Merchant XML (resimli)
- Sitenin `product_filter` ayarına uyan ürünler alınır, fiyat alınmaz.
- Ürün sayfasında "Online Sipariş Ver" linki, licomprint'teki ürüne tam ürün adıyla gider.
  Ürün licomprint'ten kalkarsa sayfa kalır, link licomprint ana sayfasına döner.
- Her siteye özel açıklama yalnızca ilk aktarımda üretilir: `data/sites/<site>/descriptions.json`
  dosyasından elle düzenlenebilir, sonraki aktarımlar üzerine yazmaz.
- Video: siteye `/yonetim` adresinden şifreyle girip YouTube linkini bir ürün koduna,
  bir modele (örn. VersaLink B7030) veya bir kategoriye atayın. Şifre: config/local.php > admin_password.
- Kod uyuşmazlıkları `data/sites/<site>/uyarilar.txt` dosyasına yazılır.
- Canlı XML gelince cPanel > Cron İşleri'ne günlük komut eklenir:
  `/usr/local/bin/php /home/KULLANICI/licom-sites/tools/import.php xeroxtoneri.com.tr https://www.licomprint.com.tr/gmerchant.xml`
