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
- Depo cPanel'de `/home/xeroxkir/licom-sites` klasörüne klonlanır (yalnızca kaynak; site buradan çalışmaz).
- Git Version Control > Manage > Pull or Deploy > "Update from Remote", sonra "Deploy HEAD Commit".
- Deploy, `tools/deploy.sh` betiğini çalıştırır:
  - uygulama -> `/home/xeroxkir/licom-app` (web'e açık değil, cron buradan çalışır)
  - `public/` içeriği -> her site için `/home/xeroxkir/<alanadi>` (tools/deploy.sh > SITES). public_html'e dokunmaz.
  - Yeni site: config/sites/<alanadi>.php + deploy.sh SITES listesine ekle + cron satırı.
  - İlk dağıtımda o klasördeki eski dosyalar `/home/xeroxkir/yedek/` altına taşınır (.well-known ve cgi-bin kalır).
  - `data/` (cron ürün verisi) ve `storage/` (videolar, form kayıtları) korunur.
- Gizli ayarlar: `/home/xeroxkir/licom-app/config/local.php` (local.example.php'den kopyalanır, Git'e girmez).

## Yönetim paneli (/yonetim)
Şifre: `config/local.php` > `admin_password`. Sekmeler:
- **Ürünler**: ad, kategori, modeller, açıklama, resim (yükleme veya adres), sitede gizleme.
- **Ürün ekle**: licomprint'te olmayan ürünü yalnızca bu siteye ekler.
- **Sayfa yazıları**: telefon, adres, çalışma saatleri, ana sayfa, hakkımızda, hizmetler, SSS.
- **Videolar**: YouTube videosunu ürüne / modele / kategoriye atama.
- **Ürünleri güncelle**: licomprint ürün listesini hemen çeker (cron'un yaptığı iş).
Panel değişiklikleri `storage/<site>/*.json` dosyalarında, yüklenen resimler alan adı klasöründeki
`uploads/` içinde durur. Git'e girmez; dağıtım ve günlük güncelleme bunları ezmez.

## Ürünler (licomprint.com.tr'den)
    php tools/import.php xeroxtoneri.com.tr urunler.xlsx      # Qukasoft Excel dışa aktarımı
    php tools/import.php xeroxtoneri.com.tr https://www.licomprint.com.tr/gmerchant.xml   # Google Merchant XML (resimli)
- Sitenin `product_filter` ayarına uyan ürünler alınır, fiyat alınmaz.
- Ürün sayfasında "Online Sipariş Ver" linki, licomprint'teki ürüne tam ürün adıyla gider.
  Ürün licomprint'ten kalkarsa sayfa kalır, link licomprint ana sayfasına döner.
- Her siteye özel açıklama yalnızca ilk aktarımda üretilir: `data/sites/<site>/descriptions.json`
  dosyasından elle düzenlenebilir, sonraki aktarımlar üzerine yazmaz.
  Site ayarındaki `desc_style` metnin bakış açısını seçer (`servis`: xerox-servis.com, `hp`: hptoner.net.tr). Açıklamaları
  sunucuda yeniden yazdırmak için `data/sites/<site>/aciklama-surumu.txt` içeriğini değiştirip Deploy edin.
- Video: siteye `/yonetim` adresinden şifreyle girip YouTube linkini bir ürün koduna,
  bir modele (örn. VersaLink B7030) veya bir kategoriye atayın. Şifre: config/local.php > admin_password.
- Kod uyuşmazlıkları `data/sites/<site>/uyarilar.txt` dosyasına yazılır.
- Canlı XML gelince cPanel > Cron İşleri'ne günlük komut eklenir:
  `/usr/local/bin/php /home/xeroxkir/licom-app/tools/import.php xeroxtoneri.com.tr https://www.licomprint.com.tr/gmerchant.xml`

## HP sitesi (hptoner.net.tr)
- `parser => 'hp'`: parça numarası (CF283X), kartuş numarası (83X / 305XL), renk ve sayfa verimi
  HP ürün adından okunur. Kartuş numarası "Kartuş numarası" satırında gösterilir ve aramada kullanılır.
- `desc_style => 'hp'`: Xerox sitelerindeki cümlelerden tamamen farklı açıklamalar.
- Site ayarında metinler değiştirilebilir: `hero_facts`, `cta`, `category_labels`, `trademark`, `models_label` vb.
  Ayarlanmayan sitelerde eski metinler aynen kalır.
- HP için yetkili bayilik iddiası yoktur; alt bilgide "Bu site HP Inc. tarafından işletilmez" yazar.
