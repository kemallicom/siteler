<?php
// hptoner.net.tr site ayarları (HP toner, mürekkep kartuşu ve sarf odaklı).
// Not: HP için yetkili bayilik iddiası yok; metinler "orijinal ürün, Licomprint güvencesi" üzerine kurulu.
return [
    'domain'   => 'hptoner.net.tr',
    'brand'    => 'HP',
    'name'     => 'HP Toner',
    'tagline'  => 'Orijinal HP Toner ve Kartuş',
    'logo_suffix' => 'Toner',
    'company'  => 'Licomprint',
    'phone'    => '0212 616 16 66',
    'whatsapp' => '905494421400',
    'whatsapp_text' => 'Merhaba, HP toner / kartuş hakkında bilgi almak istiyorum.',
    'email'    => 'info@licomprint.com',
    'address'  => 'Merkez Mahallesi Şirinler Sokak No:5/A-B Gaziosmanpaşa / İSTANBUL',
    'hours'    => 'Pazartesi - Cuma 09:00 - 18:00, hafta sonu kapalı',
    'hours_schema' => 'Mo-Fr 09:00-18:00',
    'shop'     => 'https://www.licomprint.com.tr',
    'shop_register' => 'https://www.licomprint.com.tr/uye-ol',
    'youtube_channel' => 'https://www.youtube.com/@licomprint',

    // licomprint ürün listesinden adı "HP " ile başlayan ürünler alınır.
    // parser/desc_style 'hp': parça numarası (CF283X), kartuş numarası (83X), sayfa verimi ad içinden okunur;
    // açıklamalar Xerox sitelerindeki cümlelerden tamamen farklıdır.
    'product_filter' => ['name_regex' => '/^HP\\s/u'],
    'parser'     => 'hp',
    'desc_style' => 'hp',
    'color'    => '#0073b7',
    'meta_description' => 'Orijinal HP toner, mürekkep kartuşu, görüntüleme tamburu ve DesignJet sarf malzemeleri. Parça numarası veya kartuş numarasıyla (85A, 305XL gibi) doğru ürünü bulun, licomprint.com.tr üzerinden sipariş verin.',

    'category_labels' => ['makineler' => 'Yazıcı ve Tarayıcılar', 'drum' => 'Görüntüleme Tamburu (Drum)', 'yedek-parca' => 'Bakım ve Diğer Sarflar'],
    'models_label'  => 'Kartuş numarası',
    'related_title' => 'Aynı kartuş numarasına sahip diğer ürünler',
    'search_placeholder' => 'Parça veya kartuş numarası ile arayın (CF283X, 83X, 305XL)',
    'search_example'     => 'Örn. CF283X, 83X, 305XL, W2070A',
    'products_lead'      => 'Parça numarası (CF283X) veya kartuş numarası (83X, 305XL) ile arayabilirsiniz.',
    'model_example'      => 'HP LaserJet Pro M404dn',
    'trademark'          => 'HP, HP Inc.\'in tescilli markasıdır. Bu site HP Inc. tarafından işletilmez.',
    'contact_title'      => 'İletişim ve ürün danışma',
    'contact_lead'       => 'Yazıcı modelinizi yazın, size uygun orijinal HP kartuşu birlikte bulalım.',
    'mail_subject'       => 'HP toner talebi',
    'services_lead'      => 'HP yazıcınız için doğru sarf malzemesini bulmanıza ve kesintisiz çalışmanıza yardımcı oluyoruz.',

    'hero' => [
        'title' => 'Orijinal HP toner ve mürekkep kartuşları',
        'primary' => ['Ürünleri incele', '/urunler'],
        'text'  => 'LaserJet tonerden DesignJet mürekkebine kadar orijinal HP sarf malzemelerini parça numarası veya kartuş numarasıyla kolayca bulun. Siparişlerinizi Licomprint güvencesiyle licomprint.com.tr üzerinden verin.',
    ],
    'hero_facts' => [
        ['Orijinal', 'HP sarf malzemesi'],
        ['Kolay', 'kartuş numarası ile arama'],
        ['Hızlı', 'teslimat ve destek'],
    ],
    'cta' => ['Hangi kartuşu alacağınızdan emin değil misiniz?', 'Yazıcı modelinizi yazın, uygun orijinal HP ürününü aynı gün bildirelim.', 'Bize yazın'],

    'services' => [
        ['icon' => '🔎', 'title' => 'Doğru Kartuşu Bulma',   'text' => 'Yazıcı modelinize göre uyumlu orijinal HP toner veya mürekkep kartuşunu birlikte belirliyoruz.'],
        ['icon' => '📦', 'title' => 'Orijinal HP Sarf',      'text' => 'LaserJet toner, görüntüleme tamburu, mürekkep kartuşu ve baskı kafalarında orijinal ürün.'],
        ['icon' => '🏢', 'title' => 'Kurumsal Tedarik',      'text' => 'Şirketlerin düzenli toner ve kartuş ihtiyacı için toplu sipariş ve faturalı satış.'],
        ['icon' => '📐', 'title' => 'DesignJet Sarfları',    'text' => 'Geniş format HP DesignJet yazıcılar için mürekkep kartuşu ve baskı kafası.'],
        ['icon' => '🚚', 'title' => 'Hızlı Teslimat',        'text' => 'Stoktaki ürünler licomprint.com.tr üzerinden hızla kargoya verilir.'],
        ['icon' => '💬', 'title' => 'Telefon ve WhatsApp',   'text' => 'Sipariş öncesi sorularınızı telefonla veya WhatsApp üzerinden yanıtlıyoruz.'],
    ],

    'about_text' => "Licomprint olarak yazıcı ve doküman çözümlerinde kurumsal ve bireysel müşterilere hizmet veriyoruz. **Xerox yetkili servis ve satış bayisi**, **Kodak doküman tarayıcı yetkili servis ve satış bayisi**, **Canon yazıcı ve toner kurumsal bayisi** ve **Brother etiket makinesi ve şerit satış bayisi** olarak çalışıyoruz.\n\nhptoner.net.tr'de orijinal HP toner, mürekkep kartuşu ve sarf malzemelerini tanıtıyoruz. Ürün satışlarımızı online mağazamız licomprint.com.tr üzerinden yapıyoruz.",

    // Kardeş siteler: alt bilgide ve "Diğer markalarımız" bölümünde görünür.
    'sister_sites' => [
        ['title' => 'Xerox Toner',            'text' => 'Orijinal toner ve sarf',        'url' => 'https://xeroxtoneri.com.tr'],
        ['title' => 'Xerox Yetkili Servis',   'text' => 'Teknik servis ve bakım',        'url' => 'https://xerox-servis.com'],
        ['title' => 'Kodak Doküman Tarayıcı', 'text' => 'Yetkili servis ve satış bayisi', 'url' => 'https://kodaktarayici.com.tr'],
        ['title' => 'Canon Yazıcı ve Toner',  'text' => 'Kurumsal bayi',                 'url' => 'https://canonteknikservis.com.tr'],
        ['title' => 'Brother Etiket Makinesi','text' => 'Etiket makinesi ve şeritleri',  'url' => 'https://brotheretiket.com'],
    ],

    'faq' => [
        ['q' => 'Yazıcıma uygun HP toneri nasıl bulurum?', 'a' => 'Eski kartuşun üzerindeki parça numarasını (örn. CF283X) veya kartuş numarasını (örn. 83X) arama kutusuna yazın. Numarayı bulamazsanız yazıcı modelinizi bize iletin.'],
        ['q' => '83A ile 83X arasındaki fark nedir?', 'a' => 'Numaranın sonundaki A standart kapasiteyi, X yüksek kapasiteyi gösterir. Mürekkep kartuşlarında aynı ayrımı XL ifadesi yapar. Yüksek kapasiteli kartuş sayfa başı maliyeti düşürür.'],
        ['q' => 'Ürünler orijinal mi?', 'a' => 'Evet. Sitede tanıtılan tüm ürünler orijinal HP ürünleridir ve licomprint.com.tr üzerinden faturalı olarak satılır.'],
        ['q' => 'Siparişi nereden veririm?', 'a' => 'Ürün sayfalarındaki Satın Al bağlantısı sizi online satış sitemiz licomprint.com.tr\'ye götürür. Telefonla da sipariş verebilirsiniz.'],
    ],
];
