<?php
// xerox-servis.com site ayarları. "DOLDUR" yazan yerleri gerçek bilgilerle değiştirin.
return [
    'domain'   => 'xerox-servis.com',
    'brand'    => 'Xerox',
    'name'     => 'Xerox Servis',
    'tagline'  => 'Xerox Yetkili Servis ve Satış Bayisi',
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
    // Ürün açıklamaları servis bakış açısıyla üretilir (xeroxtoneri.com.tr ile aynı metin olmasın)
    'desc_style' => 'servis',

    'product_filter' => ['name_regex' => '/\\bxerox\\b/iu'],
    'color'    => '#c8102e',
    'meta_description' => 'Xerox yazıcı ve fotokopi makineleri için yetkili teknik servis, bakım, onarım, orijinal toner ve sarf malzemesi satışı. İstanbul ve çevresinde yerinde servis.',

    'hero' => [
        'title' => 'Xerox cihazlarınız için yetkili servis',
        'text'  => 'Yazıcı, fotokopi ve çok fonksiyonlu Xerox cihazlarınızın arıza, bakım ve kurulum işlerini yetkili teknisyenlerimiz yapar. Orijinal toner ve sarf malzemelerini aynı gün tedarik ederiz.',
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
        ['title' => 'Xerox Toner',            'text' => 'Orijinal toner ve sarf',        'url' => 'https://xeroxtoneri.com.tr'],
        ['title' => 'Kodak Doküman Tarayıcı', 'text' => 'Yetkili servis ve satış bayisi', 'url' => 'https://kodaktarayici.com.tr'],
        ['title' => 'Canon Yazıcı ve Toner',  'text' => 'Kurumsal bayi',                 'url' => 'https://canonteknikservis.com.tr'],
        ['title' => 'Brother Etiket Makinesi','text' => 'Etiket makinesi ve şeritleri',  'url' => 'https://brotheretiket.com'],
    ],

    'faq' => [
        ['q' => 'Servis için nasıl kayıt açarım?', 'a' => 'İletişim formunu doldurun, telefonla arayın ya da WhatsApp\'tan cihaz modelini ve arızayı yazın. Aynı gün dönüş yaparız.'],
        ['q' => 'Yerinde servis veriyor musunuz?',  'a' => 'Evet, İstanbul ve çevresinde yerinde servis veriyoruz. Gerekirse cihaz atölyemize alınır.'],
        ['q' => 'Orijinal toner nereden alabilirim?','a' => 'Tüm orijinal Xerox toner ve sarf malzemelerini licomprint.com.tr üzerinden sipariş edebilirsiniz.'],
    ],
];
