# eTwinning Destek Ağı — Claude için çalışma notları

Kullanıcı Yenimahalle (Ankara) İlçe MEM AR-GE / eTwinning ekibinden. Türkçe konuş; teknik ayrıntıyı ancak sorulursa ver.

## Canlı sistem
- Adres: https://etwinning.temasal.com. Sunucu bir arkadaşın hosting'i: nginx, PHP 8.1.2, MariaDB, yalnızca SFTP.
- Canlı sürümü görmek için `https://etwinning.temasal.com/api.php?r=health` adresini WebFetch ile aç.
- Sunucu bu depodaki `release/latest.json` dosyasını 30 dakikada bir okur ve kendini günceller. Kullanıcı Yönetim › Güncelleme › "Şimdi denetle" ile beklemeden de güncelleyebilir.
- **Sunucuya asla doğrudan bağlanma.** SFTP, Adminer ve veritabanı şifresi kullanılmaz. Değişiklik yalnızca bu depodan yayımlanır.
- `www/app/config.php` depoya hiçbir zaman girmez (`.gitignore`'da). Şifre, anahtar ya da kişisel veri commit'leme.

## Değişiklik yapıp yayımlama
1. Kodu `www/` altında değiştir. PHP 8.1 ile uyumlu kal: `readonly class`, `json_validate`, tipli sınıf sabitleri gibi 8.2+ özellikleri kullanma.
2. Veritabanı değişikliği gerekirse `www/app/migrations.php`ye sürüm anahtarıyla, tekrar çalıştırılabilir ve yalnızca ekleme yapan bir adım yaz.
3. `www/app/version.php` içindeki sürümü artır (x.y.z) ve tarihi güncelle. `release/notlar/<sürüm>.txt` dosyasına kullanıcıya dönük maddeleri yaz (her satır bir madde, Türkçe, sade).
4. Yerel denemeleri çalıştır (bkz. docs/GELISTIRICI.md › Yerel deneme): `tools/test/reset.sh`, `api_test.py`, `update_test.py`, gerekirse `e2e*.py`. Hepsi geçmeden yayımlama.
5. `python3 tools/release.py` → commit ("Sürüm x.y.z") → push. Commit kimliğini al: `git rev-parse HEAD`.
6. `python3 tools/release.py --ref <commit-kimliği>` → `release/latest.json` → commit ("Sürüm x.y.z yayımlandı") → push.
7. Birkaç dakika sonra health adresinden sürümü doğrula ve kullanıcıya ne değiştiğini kısaca anlat.

Kullanıcı ilk kurulum paketi ya da elle güncelleme paketi isterse `release.py --zip` / `--paket` kullan ve `dist/` altındaki dosyayı gönder.

## Tasarım
- Renkler eTwinning logosundan: lacivert `#2c286c`, sarı `#f3ce4c`, lavanta `#8279a1`. Yazı tipleri Lexend (başlık) ve Source Sans 3 (metin); ikisi de `www/assets/fonts` içinde.
- Ana ekran simgesi uygulamanın kendi simgesidir (iki halka). eTwinning logosu yalnızca uygulamanın içinde, açıklama notuyla kullanılır.
