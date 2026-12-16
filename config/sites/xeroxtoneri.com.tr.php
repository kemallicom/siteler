<?php
// xeroxtoneri.com.tr site ayarları (toner ve sarf odaklı). "DOLDUR" yazan yerleri gerçek bilgilerle değiştirin.
return [
    'domain'   => 'xeroxtoneri.com.tr',
    'brand'    => 'Xerox',
    'name'     => 'Xerox Toneri',
    'tagline'  => 'Orijinal Xerox Toner ve Sarf Malzemeleri',
    'logo_suffix' => 'Toneri',
    'company'  => 'Licomprint',
    'phone'    => '0212 616 16 66',
    'whatsapp' => '905494421400',
    'email'    => 'info@licomprint.com',
    'address'  => 'Merkez Mahallesi Şirinler Sokak No:5/A-B Gaziosmanpaşa / İSTANBUL',
    'hours'    => 'Pazartesi - Cuma 09:00 - 18:00, hafta sonu kapalı',
    'hours_schema' => 'Mo-Fr 09:00-18:00',
    'shop'     => 'https://www.licomprint.com.tr',
    'shop_register' => 'https://www.licomprint.com.tr/uye-ol',
    'youtube_channel' => 'https://www.youtube.com/@licomprint',

    // licomprint ürün listesinden bu siteye alınacak ürünler
    'product_filter' => ['name_regex' => '/\\bxerox\\b/iu'],
    'color'    => '#c8102e',
    'meta_description' => 'Orijinal Xerox toner, drum, fuser ve sarf malzemeleri. Parça numarası, eski kod veya cihaz modeliyle doğru ürünü bulun; Xerox yetkili satış bayisinden güvenle sipariş verin.',

    'hero' => [
        'title' => 'Orijinal Xerox toner ve sarf malzemeleri',
        'primary' => ['Ürünleri incele', '/urunler'],
        'text'  => 'Xerox yazıcı ve fotokopi makineniz için toner, drum, fuser ve yedek parçayı parça numarası, eski kod veya cihaz modeliyle kolayca bulun. Xerox yetkili satış ve servis bayisi güvencesiyle.',
    ],

    'services' => [
        ['icon' => '🛠️', 'title' => 'Arıza ve Onarım',      'text' => 'Kâğıt sıkışması, baskı kalitesi, hata kodları ve donanım arızalarında yerinde veya atölyede onarım.'],
        ['icon' => '🔄', 'title' => 'Periyodik Bakım',      'text' => 'Cihaz ömrünü uzatan, beklenmedik duruşları azaltan planlı bakım ve temizlik.'],
        ['icon' => '📋', 'title' => 'Bakım Sözleşmesi',     'text' => 'Kurumlar için sabit ücretli, öncelikli müdahale garantili yıllık servis anlaşmaları.'],
        ['icon' => '🖨️', 'title' => 'Kurulum ve Ağ Ayarı',  'text' => 'Yeni cihaz kurulumu, ağ ve tarama ayarları, sürücü ve kullanıcı eğitimi.'],
        ['icon' => '🧩', 'title' => 'Orijinal Yedek Parça', 'text' => 'Drum, fuser, transfer belt ve diğer parçalarda orijinal ürün değişimi.'],
        ['icon' => '📦', 'title' => 'Toner ve Sarf',        'text' => 'Orijinal Xerox toner, drum ve atık toner kutusu; hızlı teslimat.'],
    ],


    // Kardeş siteler: alt bilgide ve "Diğer markalarımız" bölümünde görünür.
    'sister_sites' => [
        ['title' => 'Xerox Yetkili Servis',   'text' => 'Teknik servis ve bakım',        'url' => 'https://xerox-servis.com'],
        ['title' => 'Xerox İstanbul',         'text' => 'Xerox ürünleri',                'url' => 'https://xeroxistanbul.com.tr'],
        ['title' => 'Kodak Doküman Tarayıcı', 'text' => 'Yetkili servis ve satış bayisi', 'url' => 'https://kodaktarayici.com.tr'],
        ['title' => 'Canon Yazıcı ve Toner',  'text' => 'Kurumsal bayi',                 'url' => 'https://canonteknikservis.com.tr'],
        ['title' => 'Brother Etiket Makinesi','text' => 'Etiket makinesi ve şeritleri',  'url' => 'https://brotheretiket.com'],
    ],

    'faq' => [
        ['q' => 'Cihazıma uygun toneri nasıl bulurum?', 'a' => 'Arama kutusuna cihazınızın modelini (örn. VersaLink B7030) veya eski tonerinizin üzerindeki parça numarasını yazın. Emin değilseniz bizi arayın, doğru ürünü birlikte belirleyelim.'],
        ['q' => 'Ürünler orijinal mi?', 'a' => 'Evet. Xerox yetkili satış ve servis bayisi olarak yalnızca orijinal Xerox ürünleri satıyoruz.'],
        ['q' => 'Siparişi nereden veririm?', 'a' => 'Ürün sayfalarındaki Satın Al bağlantısı sizi online satış sitemiz licomprint.com.tr\'ye götürür. Telefonla da sipariş verebilirsiniz.'],
        ['q' => 'Toner değişimini siz yapıyor musunuz?', 'a' => 'Drum, fuser ve diğer parçaların değişimini yetkili teknik servisimiz yerinde veya servisimizde yapabilir.'],
    ],
];
