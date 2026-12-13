<?php
/* Erasmus+ program şablonu. Kurulumda pasif eklenir; Yönetim › Programlar'dan açılır.
   Rehber metni başlangıç taslağıdır; program yöneticisi Yönetim › Program ayarları'ndan düzenler. */
defined('ETD_APP') || exit;

return [
    'name' => 'Erasmus+',
    'config' => [
        'short' => 'Erasmus+',
        'tagline' => 'Erasmus+ okul projeleri destek ağı',
        'welcome' => '',
        'colors' => ['brand' => '#5b2a86', 'accent' => '#ffb81c'],
        'levels' => [
            ['id' => 'anaokulu', 'name' => 'Anaokulu', 'g' => 1],
            ['id' => 'ilkokul', 'name' => 'İlkokul', 'g' => 1],
            ['id' => 'ortaokul', 'name' => 'Ortaokul', 'g' => 2],
            ['id' => 'lise', 'name' => 'Lise', 'g' => 2],
        ],
        'activeLevels' => ['anaokulu', 'ilkokul', 'ortaokul', 'lise'],
        'topics' => [
            ['id' => 'akreditasyon', 'name' => 'Akreditasyon (KA120) başvurusu'],
            ['id' => 'ka121', 'name' => 'Akredite proje (KA121) yürütme'],
            ['id' => 'ka122', 'name' => 'Kısa dönem proje (KA122)'],
            ['id' => 'ka210', 'name' => 'Küçük ölçekli ortaklık (KA210)'],
            ['id' => 'ka220', 'name' => 'İşbirliği ortaklığı (KA220)'],
            ['id' => 'butce', 'name' => 'Bütçe ve hibe kuralları'],
            ['id' => 'hareketlilik', 'name' => 'Hareketlilik hazırlığı'],
            ['id' => 'raporlama', 'name' => 'Raporlama ve Beneficiary Module'],
            ['id' => 'ortak', 'name' => 'Ortak kurum bulma'],
            ['id' => 'diger', 'name' => 'Diğer'],
        ],
        'areas' => ['Okul yönetimi', 'Yabancı dil', 'Fen ve matematik', 'Sosyal bilimler', 'Sanat ve müzik', 'Beden eğitimi', 'Bilişim', 'Özel eğitim',
            'Kapsayıcılık', 'Dijital dönüşüm', 'Çevre ve iklim', 'Diğer'],
        'products' => ['Tanışma ve ortak pano', 'Anket ve beyin fırtınası', 'Poster ve görsel tasarım', 'Video ve animasyon', 'Ortak e-kitap ve hikâye'],
        // Kalite etiketi eTwinning'e özeldir; bu programda gösterilmez
        'modules' => ['disabled' => [], 'order' => [], 'hidden' => ['kalite']],
        'sections' => [],
        'rehber' => [
            'steps' => [
                ['Kurum kaydı', 'Okulunuz için Avrupa Komisyonu Organisation Registration sisteminden kurum kimlik numarası (OID) alın.'],
                ['Proje türünü seçin', 'Okulunuzun hedeflerine göre akreditasyon, kısa dönem proje ya da ortaklık projesi arasından seçim yapın.'],
                ['Ortak bulun', 'Ortaklık projeleri için Ortak bul bölümünü ve eTwinning ağını kullanın.'],
                ['Başvuruyu hazırlayın', 'Ulusal Ajans’ın yayımladığı rehber ve son başvuru tarihlerine göre formu doldurun; mentorunuzdan okuma desteği isteyin.'],
                ['Sonuç ve sözleşme', 'Kabul edilen projeler için hibe sözleşmesi imzalanır.'],
                ['Uygulama ve raporlama', 'Hareketlilikleri gerçekleştirin, kanıtları düzenli saklayın ve raporu zamanında gönderin.'],
            ],
            'faq' => [
                ['Bu rehber kesin bilgi mi?', 'Hayır. Başlangıç taslağıdır; güncel kurallar için Ulusal Ajans duyurularını izleyin. Yönetici bu metni düzenleyebilir.'],
            ],
            'links' => [
                ['title' => 'Erasmus+ (Avrupa Komisyonu)', 'url' => 'https://erasmus-plus.ec.europa.eu/'],
                ['title' => 'Türkiye Ulusal Ajansı', 'url' => 'https://www.ua.gov.tr/'],
            ],
        ],
    ],
    'docs' => [],
];
