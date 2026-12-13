<?php
/* eTwinning program şablonu: ayarlar ve başlangıç içeriği. */
defined('ETD_APP') || exit;

$all = ['anaokulu', 'ilkokul', 'ortaokul', 'lise'];
$tool = fn (string $id, string $name, string $use, array $products, array $levels, string $link, string $cost, string $tip) => [
    'coll' => 'tools', 'id' => $id,
    'data' => compact('name', 'use', 'products', 'levels', 'link', 'cost', 'tip'),
];

return [
    'name' => 'eTwinning',
    'config' => [
        'short' => 'eTwinning',
        'tagline' => 'Yenimahalle öğretmen ve mentor buluşma noktası',
        'welcome' => '',
        'colors' => ['brand' => '#2c286c', 'accent' => '#f3ce4c'],
        'logo' => 'etwinning',
        'logoTitle' => 'Destek Ağı',
        'logoNote' => 'eTwinning, Avrupa Komisyonu’nun Erasmus+ programı kapsamındaki bir girişimidir. Bu uygulama Yenimahalle İlçe MEM eTwinning ekibinin destek ağıdır; resmî eTwinning platformu değildir.',
        'levels' => [
            ['id' => 'anaokulu', 'name' => 'Anaokulu', 'g' => 1],
            ['id' => 'ilkokul', 'name' => 'İlkokul', 'g' => 1],
            ['id' => 'ortaokul', 'name' => 'Ortaokul', 'g' => 2],
            ['id' => 'lise', 'name' => 'Lise', 'g' => 2],
        ],
        'activeLevels' => ['anaokulu', 'ilkokul'],
        'topics' => [
            ['id' => 'ortak', 'name' => 'Proje ortağı bulma'],
            ['id' => 'esep', 'name' => 'ESEP ve TwinSpace kullanımı'],
            ['id' => 'kalite', 'name' => 'Kalite etiketi başvurusu'],
            ['id' => 'web2', 'name' => 'Web 2.0 araçları'],
            ['id' => 'fikir', 'name' => 'Proje fikri ve planlama'],
            ['id' => 'guvenlik', 'name' => 'e-Güvenlik ve telif'],
            ['id' => 'diger', 'name' => 'Diğer'],
        ],
        'areas' => ['Okul öncesi', 'Türkçe', 'Matematik', 'Hayat bilgisi', 'Fen bilimleri', 'Sosyal bilgiler', 'Yabancı dil', 'Görsel sanatlar',
            'Müzik', 'Beden eğitimi', 'Bilişim ve kodlama', 'Değerler eğitimi', 'Çevre ve iklim', 'Özel eğitim', 'Diğer'],
        'products' => ['Tanışma ve ortak pano', 'Ortak e-kitap ve hikâye', 'Oyun ve etkinlik', 'Anket ve beyin fırtınası', 'Poster ve görsel tasarım',
            'Video ve animasyon', 'Kodlama ve 3B tasarım', 'Harita ve ortak keşif'],
        'modules' => ['disabled' => [], 'order' => [], 'hidden' => []],
        'sections' => [],
        'rehber' => [
            'steps' => [
                ['Hesap açın', 'Avrupa Okul Eğitimi Platformu’na (ESEP) EU Login hesabıyla kaydolun ve eTwinning’e katılmak istediğinizi belirtin.'],
                ['Onayı bekleyin', 'Kaydınızı eTwinning Türkiye Ulusal Destek Servisi onaylar. Onay gelmeden proje kurulamaz.'],
                ['Profilinizi doldurun', 'Branş, kademe ve ilgi alanlarınızı yazın; ortaklar sizi bu bilgilerle bulur.'],
                ['Ortak bulun', 'ESEP’teki ortak arama forumlarını ve bu uygulamanın Ortak bul bölümünü kullanın. Kademesi yakın okulları seçin.'],
                ['Projeyi kurun', 'İki kurucu öğretmen projeyi birlikte oluşturur: amaç, yaş grubu, dersler ve çalışma planı. Onaydan sonra TwinSpace açılır.'],
                ['TwinSpace’te çalışın', 'Sayfaları düzenleyin, öğrenci hesaplarını açın. Her ortak kendi katkısını ad, soyad ve okul adıyla paylaşır.'],
                ['Paylaşın ve başvurun', 'Projeyi veli, okul ve çevreyle paylaşın; proje bitince Kalite etiketine başvurun.'],
            ],
            'faq' => [
                ['Öğrenci fotoğrafı paylaşabilir miyim?', 'Veli izni olmadan yüz görünen fotoğraf paylaşmayın. TwinSpace’i kapalı tutun, öğrencileri ilk adla anın.'],
                ['Ortağım yanıt vermiyor, ne yapmalıyım?', 'İki hafta bekleyip hatırlatın; sonra yeni ortak arayın. Mentorunuz alternatif okul önerebilir.'],
                ['Ulusal proje de yapabilir miyim?', 'Evet, Türkiye’den okullarla proje kurabilirsiniz; ancak kalite etiketi için Avrupa projesi gerekir.'],
            ],
            'links' => [
                ['title' => 'Avrupa Okul Eğitimi Platformu (ESEP)', 'url' => 'https://school-education.ec.europa.eu/tr'],
                ['title' => 'eTwinning Türkiye', 'url' => 'https://etwinning.meb.gov.tr/'],
                ['title' => 'eTwinning nedir? (Yenimahalle İlçe MEM)', 'url' => 'https://yenimahalle.meb.gov.tr/www/etwinning-nedir/icerik/1764'],
                ['title' => 'eTwinning’e nasıl başlanır? (Yenimahalle İlçe MEM)', 'url' => 'https://yenimahalle.meb.gov.tr/www/etwinninge-nasil-baslanir/icerik/1765'],
            ],
        ],
    ],
    'docs' => [
        $tool('padlet', 'Padlet', 'Ortak dijital pano: tanışma, fikir toplama ve ürün sergileme. Her okul kendi sütununa paylaşım yapar.', ['Tanışma ve ortak pano', 'Anket ve beyin fırtınası'], $all, 'https://padlet.com', 'Ücretsiz sürümü var', 'Panoyu yalnızca bağlantıya sahip olanlara açın; öğrencilerin tam adını yazdırmayın.'),
        $tool('canva', 'Canva', 'Poster, afiş, sunum ve kısa video. Ortaklar aynı tasarımı birlikte düzenleyebilir.', ['Poster ve görsel tasarım', 'Video ve animasyon'], ['ilkokul', 'ortaokul', 'lise'], 'https://www.canva.com/education/', 'Ücretsiz sürümü var', 'Ortak afişte her okula bir bölüm ayırın; sonuç gerçek bir ortak ürün olur.'),
        $tool('bookcreator', 'Book Creator', 'Ortak e-kitap: her okul sayfalarını ekler, metin, resim ve ses birleşir.', ['Ortak e-kitap ve hikâye'], ['anaokulu', 'ilkokul', 'ortaokul'], 'https://bookcreator.com', 'Ücretsiz sürümü var', 'Sesli anlatım ekleyerek okuma bilmeyen anaokulu öğrencilerini de katın.'),
        $tool('storyjumper', 'StoryJumper', 'Resimli hikâye kitabı hazırlama; ortak hikâyenin bölümlerini farklı okullar yazar.', ['Ortak e-kitap ve hikâye'], ['ilkokul', 'ortaokul'], 'https://www.storyjumper.com', 'Ücretsiz sürümü var', 'Hikâyeyi zincir gibi kurgulayın: her okul bir önceki okulun bıraktığı yerden devam etsin.'),
        $tool('wordwall', 'Wordwall', 'Eşleştirme, çarkıfelek, kelime avı gibi hazır oyun şablonları.', ['Oyun ve etkinlik'], ['ilkokul', 'ortaokul'], 'https://wordwall.net', 'Ücretsiz sürümü var', 'Her ortak okul bir oyun hazırlasın, diğer okulların öğrencileri oynasın.'),
        $tool('learningapps', 'LearningApps', 'Etkileşimli alıştırmalar: eşleştirme, sıralama, boşluk doldurma.', ['Oyun ve etkinlik'], ['ilkokul', 'ortaokul'], 'https://learningapps.org', 'Ücretsiz', 'Uygulamaları TwinSpace sayfasına gömerek tek yerde toplayın.'),
        $tool('jigsawplanet', 'Jigsaw Planet', 'Fotoğraf ya da çizimden çevrim içi yapboz.', ['Oyun ve etkinlik', 'Tanışma ve ortak pano'], ['anaokulu', 'ilkokul'], 'https://www.jigsawplanet.com', 'Ücretsiz', 'Okulunuzun ya da şehrinizin fotoğrafından yapboz yapıp ortaklara tanıtın.'),
        $tool('genially', 'Genially', 'Etkileşimli sunum, bilgi grafiği ve kaçış oyunu.', ['Oyun ve etkinlik', 'Poster ve görsel tasarım'], ['ilkokul', 'ortaokul', 'lise'], 'https://genially.com', 'Ücretsiz sürümü var', 'Ortak kaçış oyununda her bulmacayı farklı bir okul hazırlasın.'),
        $tool('mentimeter', 'Mentimeter', 'Canlı anket, kelime bulutu ve soru toplama.', ['Anket ve beyin fırtınası'], ['ilkokul', 'ortaokul', 'lise'], 'https://www.mentimeter.com', 'Ücretsiz sürümü var', 'Ortak çevrim içi toplantılarda öğrencilerin fikirlerini anında toplayın.'),
        $tool('kahoot', 'Kahoot!', 'Yarışma tipi bilgi oyunu; ortak canlı yarışmalar için uygun.', ['Oyun ve etkinlik'], ['ilkokul', 'ortaokul', 'lise'], 'https://kahoot.com', 'Ücretsiz sürümü var', 'Takımları okul karışık kurun; yarış değil işbirliği öne çıksın.'),
        $tool('scratchjr', 'ScratchJr', 'Tablet uygulaması: blok kodlamayla kısa hikâye ve animasyon.', ['Kodlama ve 3B tasarım', 'Video ve animasyon'], ['anaokulu', 'ilkokul'], 'https://www.scratchjr.org', 'Ücretsiz', 'Ortak hikâyenin sahnelerini farklı okullar canlandırsın.'),
        $tool('scratch', 'Scratch', 'Blok tabanlı kodlamayla oyun ve animasyon; projeler paylaşılıp geliştirilebilir.', ['Kodlama ve 3B tasarım', 'Video ve animasyon'], ['ilkokul', 'ortaokul'], 'https://scratch.mit.edu', 'Ücretsiz', 'Bir okulun başlattığı oyunu diğer okul “yeniden karıştır” ile geliştirsin.'),
        $tool('tinkercad', 'Tinkercad', '3B tasarım ve basit devre benzetimi.', ['Kodlama ve 3B tasarım'], ['ilkokul', 'ortaokul', 'lise'], 'https://www.tinkercad.com', 'Ücretsiz', 'Ortak tasarım görevi verin: bir okul gövdeyi, diğeri parçaları tasarlasın.'),
        $tool('googleearth', 'Google Earth', 'Ortak harita ve sanal gezi; ortak okulları ve şehirleri haritada işaretleme.', ['Harita ve ortak keşif'], $all, 'https://earth.google.com', 'Ücretsiz', 'Her okul kendi şehrinden bir noktayı fotoğraf ve kısa açıklamayla eklesin.'),
        $tool('answergarden', 'AnswerGarden', 'Tek soruya kısa yanıtlarla anlık kelime bulutu.', ['Anket ve beyin fırtınası'], ['ilkokul', 'ortaokul', 'lise'], 'https://answergarden.ch', 'Ücretsiz', 'Proje başında ve sonunda aynı soruyu sorup değişimi karşılaştırın.'),
        $tool('thinglink', 'ThingLink', 'Görsellere etkileşimli etiket ekleme; sanal okul turu ve tanışma.', ['Tanışma ve ortak pano', 'Harita ve ortak keşif'], ['ilkokul', 'ortaokul', 'lise'], 'https://www.thinglink.com', 'Ücretsiz sürümü var', 'Okul fotoğrafına öğrenci çizimleri ve ses kayıtları ekleyin.'),
        $tool('chatterpix', 'ChatterPix Kids', 'Tablet uygulaması: bir resme ağız çizip sesle konuşturma.', ['Video ve animasyon', 'Tanışma ve ortak pano'], ['anaokulu', 'ilkokul'], '', 'Ücretsiz', 'Öğrenci yüzü yerine çizimleri ya da oyuncakları konuşturun.'),
        $tool('clipchamp', 'Clipchamp', 'Tarayıcıda video düzenleme; ortakların gönderdiği klipleri tek videoda birleştirme.', ['Video ve animasyon'], ['ilkokul', 'ortaokul', 'lise'], 'https://clipchamp.com', 'Ücretsiz sürümü var', 'İlkokulda kurguyu öğretmen yapsın, öğrenciler sahneleri çeksin.'),
    ],
];
