# eTwinning Destek Ağı — Kurulum

Sürüm 1.1.0 · PHP 8.1+ ve MySQL/MariaDB üzerinde çalışır. Ücretli bir hizmete ihtiyaç duymaz.

Bu paket üç parçadan oluşur:

- `www/` klasörü: sunucuya yüklenecek uygulama dosyaları.
- `KURULUM.md`: bu belge.
- `GELISTIRICI.md`: yapıyı ve yeni bölüm ya da program eklemeyi anlatan teknik notlar.

Bu iki belgeyi sunucuya yüklemeyin.

## 1. Dosyaları yükleyin (FileZilla)

1. FileZilla'da **Dosya › Site Yöneticisi › Yeni site** yolunu izleyin.
2. Bağlantı bilgilerini girin:
   - **Protokol:** SFTP
   - **Sunucu:** etwinning.temasal.com
   - **Bağlantı noktası:** 22
   - **Oturum türü:** Normal
   - **Kullanıcı:** etwinning
   - **Şifre:** arkadaşınızın verdiği SFTP şifresi
3. **Bağlan**'a basın. İlk bağlantıda sunucu anahtarı sorulursa **Tamam**'a basın.
4. Sağ tarafta (sunucu) **www** klasörünü açın.
5. Sol tarafta (bilgisayarınız) bu paketteki **www** klasörünün *içine* girin.
6. Soldaki tüm dosya ve klasörleri seçin (Ctrl+A) ve sağdaki www klasörüne sürükleyin.
7. "Dosya zaten var" diye sorulursa **Üzerine yaz**'ı seçin ve **Her zaman bu işlemi kullan** kutusunu işaretleyin.

## 2. Kurulum sihirbazını çalıştırın

1. Tarayıcıda şu adresi açın: `https://etwinning.temasal.com/kurulum.php`
2. **Sunucu kontrolü** bölümündeki maddelerin yeşil olduğunu kontrol edin.
3. **Veritabanı** bölümünde sunucu, veritabanı adı ve kullanıcı adı hazır gelir. Yalnızca **şifreyi** yazın.
4. **Site yöneticisi hesabı** bölümünde e-posta `erasmusprojectankara@gmail.com` olarak hazır gelir; şifre unutulursa kurtarma bağlantısı bu adrese gider. Adınızı ve okulunuzu girin. Şifreniz en az 10 karakter olmalı.
5. **Kurulumu başlat**'a basın.

"Kurulum tamamlandı" yazısını görünce sihirbaz kendini siler; bir daha çalıştırılamaz. Uygulamayı açıp yönetici hesabınızla giriş yapabilirsiniz.

## 3. Kurulumdan sonra yapılacaklar

- **Şifreleri değiştirin.** SFTP ve veritabanı şifreleri sohbette paylaşıldı. Arkadaşınızdan ikisini de değiştirmesini isteyin. Uygulama bundan etkilenmez, çünkü veritabanı şifresi sunucudaki ayar dosyasında durur. Veritabanı şifresi değişirse sunucudaki `app/config.php` dosyasındaki `pass` değeri de güncellenmelidir.
- **E-posta gönderimini açın.** E-postalar `erasmusprojectankara@gmail.com` adresinden gider; bunun için Gmail'den bir **uygulama şifresi** alınır (Gmail şifresi değildir):
  1. Bu Gmail hesabıyla myaccount.google.com adresine girin. **Güvenlik** bölümünde **2 Adımlı Doğrulama** açık olmalı.
  2. Üstteki arama kutusuna **Uygulama şifreleri** yazın. Ad olarak "Destek Ağı" yazıp **Oluştur**'a basın.
  3. Gösterilen 16 harfli şifreyi uygulamada **Yönetim › Site ayarları › E-posta gönderimi › Şifre** kutusuna yapıştırıp kaydedin.
  4. **Kendime deneme e-postası gönder**'e basın.

  Bu adım yapılana kadar uygulama çalışır, yalnızca e-posta gitmez; panoda bir uyarı görürsünüz. Şifresini unutan öğretmene **Yönetim › Üyeler › İşlemler › Şifre yenileme bağlantısı oluştur** ile bağlantı verebilirsiniz.
- **Aydınlatma metnini gözden geçirin.** Kayıt ekranında onaylatılan metin bir taslaktır. **Yönetim › Site ayarları** bölümünden kurumunuzun bilgileriyle düzenleyin.
- **Yedek alın.** **Yönetim › Site ayarları › Yedeği indir** ile ayda bir yedek alıp güvenli bir yerde saklayın.
- **Bağlantı verin.** Yenimahalle İlçe MEM sitesindeki **AR-GE › eTwinning** menüsüne `https://etwinning.temasal.com` bağlantısını ekletin.

## 4. Öğretmenler uygulamayı telefona nasıl kurar?

- **Android (Chrome):** Siteyi açınca çıkan **Kur** düğmesine basın ya da menüden **Uygulamayı yükle**'yi seçin.
- **iPhone (Safari):** Alttaki **Paylaş** simgesine, sonra **Ana Ekrana Ekle**'ye basın.

Uygulama ana ekranda kendi simgesiyle açılır. Bildirimler, uygulama içindeki **Bildirimler** sayfasından açılır. iPhone'da bildirimler yalnızca ana ekrana eklenmiş uygulamada çalışır.

## 5. Güncelleme

Kurulumdan sonra güncellemeler kendiliğinden gelir; FileZilla'ya bir daha gerek kalmaz.

- Yeni sürüm GitHub'daki `emressmn/etwinning-destek-agi` deposuna yayımlanır.
- Sunucu bu depoyu yarım saatte bir denetler. Yeni sürüm varsa yalnızca değişen dosyaları indirir ve her birinin doğruluğunu denetler.
- Değişecek dosyaların yedeğini alır, yenilerini yerine koyar ve sitenin açıldığını kendisi sınar. Site açılmazsa önceki sürüme kendiliğinden döner.
- `app/config.php` ve veritabanındaki kayıtlar hiçbir zaman silinmez. Gerekirse veritabanına yeni tablo ya da sütun eklenir.
- Telefonlardaki ve bilgisayarlardaki uygulama yeni sürümü kendiliğinden alır. Uygulama arka plandayken ya da kullanıcı sayfa değiştirdiğinde sessizce yenilenir. Yazılmakta olan bir metin varsa beklenir.

**Yönetim › Güncelleme** sekmesinde şunları yapabilirsiniz:

- kurulu ve en son sürümü görmek,
- **Şimdi denetle** ve **Şimdi güncelle** ile beklemeden güncellemek,
- otomatik güncellemeyi kapatıp açmak,
- **Önceki sürüme dön** ile son güncellemeyi geri almak,
- sunucu GitHub'a ulaşamıyorsa size gönderilen `.guncelleme` paketini yüklemek.

Sunucu dosyalara yazamıyorsa bu sekme uyarı gösterir. O durumda yeni sürümün `www/` klasörünü bölüm 1'deki gibi FileZilla ile yükleyip üzerine yazın.

## 6. Erasmus+ programını açmak

Erasmus+ programı kurulumda hazır ama kapalı gelir.

1. **Yönetim › Programlar** bölümünden programı açın.
2. **Program değiştir** ile Erasmus+ programına geçin.
3. **Yönetim › Program ayarları** bölümünde konu listesini, rehberi, renkleri ve logoyu düzenleyin.

Erasmus+ programının üyeleri, mentorları, talepleri ve duyuruları eTwinning'den ayrıdır. Ortak okul rehberi iki programda ortaktır.

## 7. eTwinning logosu

Üst çubukta, giriş ekranında ve menüde eTwinning logosu kullanılır. Hemen yanında şu açıklama yer alır: "eTwinning, Avrupa Komisyonu'nun Erasmus+ programı kapsamındaki bir girişimidir. Bu uygulama Yenimahalle İlçe MEM eTwinning ekibinin destek ağıdır; resmî eTwinning platformu değildir."

Telefonun ana ekranındaki uygulama simgesi bilerek uygulamanın kendi simgesidir. Resmî eTwinning uygulamasıyla karıştırılmasın diye logo orada kullanılmaz.

Logo, logo yanındaki yazı ve açıklama **Yönetim › Program ayarları › Görünüm** bölümünden değiştirilebilir ya da kaldırılabilir.
