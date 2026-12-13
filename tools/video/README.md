# Tanıtım videosu

Dikey (1080×1920), 30 fps, sessiz tanıtım videosu ve uygulamadaki `/tanitim` sayfasının görselleri bu araçlarla üretilir.

1. Yerel deneme ortamını kurun ve örnek verileri yükleyin: `tools/test/serve.sh`, `tools/test/reset.sh`, `python3 tools/test/seed.py`.
2. Ekranları çekin: `python3 capture.py`, ardından `capture3.py` (kalite etiketi ve ortak bul) ve `capture4.py` (kaydırılan uzun ekranlar). Çıktılar `shots/` klasörüne gelir.
3. `a/` klasörüne yazı tiplerini (`www/assets/fonts`), `etwinning-logo-dark.png`, `icon-512.png` ve `shots/*.png` dosyalarını kopyalayın.
4. `python3 render.py preview` ile sahnelerden birer kare alıp kontrol edin. `python3 render.py` sahneleri `scenes/` klasörüne kodlar.
5. Sahneleri ffmpeg concat ile birleştirin. Web için 720×1280 kopyayı `www/assets/tanitim/tanitim.mp4` olarak koyun.

Metinler `film.html` içindedir. Kapanış ekranındaki açıklama notu ve tasarım satırı, uygulamadaki ayarlarla aynı tutulmalıdır.
