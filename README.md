# eTwinning Destek Ağı

Yenimahalle İlçe MEM AR-GE eTwinning ekibinin öğretmen–mentor destek platformu. Uygulama web tabanlıdır ve telefona uygulama (PWA) olarak kurulabilir. Modüler yapıdadır; Erasmus+ gibi yeni programlar ve yeni bölümler eklenebilir.

- Canlı adres: https://etwinning.temasal.com
- Kurulum: [docs/KURULUM.md](docs/KURULUM.md)
- Geliştirici notları ve sürüm yayımlama: [docs/GELISTIRICI.md](docs/GELISTIRICI.md)

## Bu depo nasıl çalışır?

Sunucudaki uygulama `release/latest.json` dosyasını yarım saatte bir okur. Burada daha yeni bir sürüm görürse değişen dosyaları indirir ve doğrular. Ardından yedek alır, yeni dosyaları kurar ve kendini sınar. Sorun çıkarsa önceki sürüme döner.

Bu depoda şifre ya da kişisel veri yoktur. Sunucuya özel ayarlar (`app/config.php`) yalnızca sunucuda durur.

eTwinning, Avrupa Komisyonu'nun Erasmus+ programı kapsamındaki bir girişimidir. Bu proje resmî eTwinning platformu değildir.
