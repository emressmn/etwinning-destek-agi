# Geliştirici notları

Uygulama, sunucuda küçük bir PHP API'si ve tarayıcıda çalışan tek sayfalık bir arayüzden oluşur. Harici kütüphane, Composer ya da derleme adımı gerektirmez. PHP 8.1+, MySQL 5.7+ / MariaDB 10.3+ ile çalışır. nginx ve Apache'de `.htaccess` gerekmez.

## Dosya yapısı

| Yol | İçerik |
| --- | --- |
| `index.php` | Uygulama kabuğu (HTML). Modül dosyalarını kendiliğinden ekler. |
| `api.php` | JSON API giriş noktası: `api.php?r=rota` |
| `sw.php` | Servis çalışanı: çevrimdışı önbellek, güncelleme, anlık bildirim |
| `manifest.php` | Telefona kurulum bildirimi (PWA) |
| `kurulum.php` | Kurulum sihirbazı (kurulumdan sonra kendini siler) |
| `app/bootstrap.php` | Yükleyici; güncellemeden sonraki ilk istekte veritabanı geçişlerini çalıştırır |
| `app/version.php` | Sürüm numarası ve tarihi |
| `app/release.json` | Kurulu sürümün dosya listesi ve SHA-256 özetleri (yayın aracı üretir) |
| `app/migrations.php` | Sürüm sürüm veritabanı geçişleri |
| `app/lib/update.php` | Kendi kendini güncelleme |
| `app/lib/` | Çekirdek: veritabanı, oturum, e-posta, web push, bildirim, doküman deposu |
| `app/api/` | Hesap, üyelik ve yönetim uçları |
| `app/modules/` | Sunucu modülleri: veri türleri, erişim kuralları ve özel işlemler |
| `app/presets/` | Program şablonları (`etwinning.php`, `erasmus.php`) |
| `app/schema.php` | Veritabanı şeması |
| `app/config.php` | Kurulumun oluşturduğu ayar dosyası (pakette ve depoda yok) |
| `app/.data/` | Sunucuda oluşur: güncelleme yedekleri ve kilit dosyası (dışarıya kapalı) |
| `assets/brand/` | Program logoları: `ad-logo.png` (açık zemin) ve `ad-logo-dark.png` (koyu zemin) |
| `assets/js/core.js` | Sunucu bağlantısı, IndexedDB önbelleği, eşitleme, modül kaydı, yönlendirme |
| `assets/js/ui.js` | Bileşenler, uygulama kabuğu, olay bağlama |
| `assets/js/auth.js` | Giriş, kayıt, şifre ekranları |
| `assets/js/main.js` | Açılış, PWA (kurulum, güncelleme, bildirim), menü |
| `assets/js/modules/` | Arayüz modülleri; her dosya bir bölüm |

`app/` altındaki tüm dosyalar `.php`'dir ve doğrudan açıldığında boş döner. Bu nedenle ayarlar, şema ve şablonlar web'den okunamaz.

## Programlar (eTwinning, Erasmus+ ve sonrakiler)

Her program kendi üyelerini, rollerini, mentorlarını, dokümanlarını ve ayarlarını tutar. Kullanıcı hesabı ve ortak okul rehberi programlar arasında ortaktır.

Yeni bir program iki yoldan eklenir:

- **Arayüzden:** Yönetim › Programlar › Yeni program. Mevcut bir şablon seçilir.
- **Yeni şablonla:** `app/presets/` klasörüne şablon dosyası eklenir. Dosya `config` (konu listesi, kademeler, renkler, rehber, gizli modüller) ve `docs` (başlangıç içeriği) döndürür. Ardından yeni şablon Yönetim › Programlar'da seçilebilir hale gelir.

Bir modülü belirli bir programda tamamen gizlemek için şablonda `modules.hidden` kullanılır. Örneğin Erasmus+ şablonunda kalite etiketi modülü gizlidir.

## Yeni bölüm (modül) eklemek

### Arayüz modülü

`assets/js/modules/` klasörüne yeni bir dosya eklenir. Bu dosya menüye, sıralamaya ve Yönetim › Bölümler paneline kendiliğinden girer:

```js
(function () {
  const E = window.ETD;
  E.def({
    id: 'hareketlilik', title: 'Hareketlilikler', icon: 'calendar', order: 10,
    render(sub) { return E.pageHead('Hareketlilikler', '') + '...'; },
    actions: { /* data-act="..." ile bağlanan işlemler */ },
  });
})();
```

Veri okumak ve yazmak için şu işlevler kullanılır:

- **Okuma:** `E.col('koleksiyon')`, `E.getDoc(koleksiyon, id)`
- **Yazma:** `E.save(koleksiyon, veri, id)`, `E.patch(...)`, `E.remove(...)`

Veriler cihazda önbelleğe alınır ve her 30 saniyede bir yalnızca değişenler çekilir.

### Sunucu modülü

Yeni bir veri türü için `app/modules/` klasörüne kuralları tanımlayan bir dosya eklenir. Tablo oluşturmak gerekmez; tüm dokümanlar `docs` tablosunda JSON olarak tutulur.

```php
return [
  'collections' => [
    'mobilities' => [
      'create' => 'member', 'edit' => 'owner_or_admin', 'delete' => 'admin',
      'fields' => ['title' => ['str', 200, true], 'date' => ['date'], 'note' => ['text', 4000]],
    ],
  ],
  'actions' => [ 'mobility/approve' => function (): array { /* ... */ } ],
];
```

Kural seçenekleri şunlardır:

- **Kural değerleri:** `member`, `admin`, `owner`, `owner_or_admin`, `self` (kişiye özel, tek kayıt), `none` ya da bir işlev.
- **`private => true`:** Kaydı yalnızca sahibi okur.
- **`fields`:** Gelen veriyi beyaz listeye göre süzer.
- **`defaults`:** Sunucunun yönettiği alanları tanımlar; istemci bu alanları değiştiremez.

## Güvenlik

- **Şifreler ve oturum:**
  - Şifreler `password_hash` ile saklanır.
  - Oturum jetonları veritabanında SHA-256 özetiyle tutulur.
  - Çerezler `HttpOnly`, `Secure` ve `SameSite=Lax` ayarlıdır.
- **CSRF:** Her POST isteğinde çift gönderimli CSRF jetonu (`X-CSRF` başlığı) kontrol edilir.
- **Hız sınırı:** Giriş, kayıt ve şifre sıfırlama isteklerinde uygulanır.
- **Veritabanı sorguları:** Tümü hazırlanmış ifadelerle (prepared statements) çalışır.
- **İstemci çıktısı:** Tüm çıktı HTML'e kaçışlanarak yazılır. İçerik Güvenlik Politikası (CSP) satır içi betiğe izin vermez.
- **Kurulum sihirbazı:** Yalnızca `localhost` veritabanına bağlanır, kurulumdan sonra kilitlenir ve kendini siler.

## Anlık bildirimler

Web Push (RFC 8291 ve 8292) harici kütüphane olmadan `app/lib/push.php` içinde uygulanmıştır. VAPID anahtarları kurulumda üretilir.

Gönderim yanıttan sonra yapılır (`fastcgi_finish_request`). Sırada kalan bildirimler sonraki isteklerde tamamlanır. cURL eklentisi yoksa anlık bildirim gönderilmez, uygulama içi bildirimler yine çalışır.

## API özeti

| Alan | Rotalar |
| --- | --- |
| Hesap | `auth/me`, `auth/register`, `auth/login`, `auth/logout`, `auth/forgot`, `auth/reset`, `auth/verify`, `auth/account`, `auth/password`, `auth/delete` |
| Veri | `sync`, `doc/save`, `doc/patch`, `doc/delete` |
| Üyelik | `member/join`, `member/profile` |
| Talepler | `request/claim`, `request/assign`, `request/solve`, `request/release`, `request/reopen` |
| Ortak okullar | `partners/search`, `partners/countries`, `partners/add`, `partners/delete`, `partners/import` |
| Bildirim | `notify/list`, `notify/read`, `push/subscribe`, `push/unsubscribe`, `push/test` |
| Yönetim | `admin/members`, `admin/member`, `admin/program`, `admin/stats`, `admin/settings`, `admin/test-mail`, `admin/programs`, `admin/program-create`, `admin/program-state`, `admin/audit`, `admin/backup` |

## Sürüm yayımlama ve kendi kendini güncelleme

Depo düzeni: `www/` (sunucuya giden dosyalar), `docs/`, `tools/release.py`, `tools/test/`, `release/latest.json`, `release/notlar/<sürüm>.txt`.

Yeni sürüm yayımlamak:

1. Değişikliği `www/` içinde yapın. Veritabanı değişikliği gerekiyorsa `app/schema.php`ye `CREATE TABLE IF NOT EXISTS` ekleyin ya da `app/migrations.php`ye sürüm anahtarıyla tekrar çalıştırılabilir bir adım yazın (yalnızca ekleme; eski sürüm de yeni şemayla çalışabilmeli).
2. `www/app/version.php` içindeki sürümü ve tarihi artırın. `release/notlar/<sürüm>.txt` dosyasına her satıra bir madde yazın.
3. `python3 tools/release.py` çalıştırın. Araç sözdizimi denetimi yapar, PHP 8.2+ özelliklerini yakalar ve `www/app/release.json` dosyasını yazar.
4. Değişikliği gönderin (commit 1). Commit kimliğini alın.
5. `python3 tools/release.py --ref <commit-kimliği>` ile `release/latest.json` dosyasını yazın ve gönderin (commit 2).

Sunucular `release/latest.json` dosyasını yarım saatte bir okur. Dosyalar sabit commit adresinden (`raw.githubusercontent.com/<sahip>/<depo>/<commit>/www/...`) indirilir, böylece yayın sırasında karışık sürüm inmez.

Sunucunun güncelleme adımları:

1. değişen dosyaları indirme ve SHA-256 denetimi,
2. PHP dosyalarının sözdizimi denetimi (`token_get_all(..., TOKEN_PARSE)`),
3. yazma izni denetimi,
4. `app/.data/yedek/` altına yedek,
5. dosyaları geçici adla yazıp yerine taşıma (önce varlıklar, en son giriş dosyaları) ve `opcache_invalidate`,
6. kendi adresine `api.php?r=health`, `/` ve `sw.php` istekleri. İstek önce sunucunun kendisi üzerinden (127.0.0.1), olmazsa alan adı üzerinden gider. Hangi yolun çalıştığı güncellemeden önce eski sürümle sınanır.

Sağlık denetimi geçmezse yedek geri yüklenir ve o sürüm "atlanacak" olarak işaretlenir. Son 3 yedek saklanır.

Sunucu GitHub'a ulaşamıyorsa `python3 tools/release.py --paket --fark <kurulu sürümün commit'i>` ile `dist/etd-<sürüm>.guncelleme` paketi üretilir. `--fark` yalnızca değişen dosyaları koyar; sunucuların çoğunda yükleme sınırı 2 MB olduğu için tam paket (video dahil) yüklenemeyebilir. Bu paket Yönetim › Güncelleme sekmesinden yüklenir. İlk kurulum paketini `--zip` üretir.

Telefonlardaki uygulama: `sync` ve `auth/me` yanıtlarında sunucu sürümü gelir. Sürüm farklıysa servis çalışanı yenilenir. Yeni çalışan hazır olunca uygulama arka plana alındığında, bir sonraki açılışta ya da sayfa değiştiğinde yenilenir. Açık pencere ya da yazılmış metin varsa yenileme bekler.

## Yerel deneme

`tools/test/reset.sh` yerel ortamı sıfırlar: MariaDB, `php -S` (`PHP_CLI_SERVER_WORKERS=4` ile, yoksa sağlık denetimi kendine ulaşamaz) ve 8090'da sahte GitHub gerekir. Ardından şu testler çalıştırılır:

- `api_test.py`: 100 API denetimi,
- `update_test.py`: güncelleme, geri dönüş, bozuk sürüm, değiştirilmiş dosya ve paket yükleme,
- `e2e*.py`: Playwright ile ekran denetimleri.
