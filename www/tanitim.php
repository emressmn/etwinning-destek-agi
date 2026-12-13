<?php
/* Herkese açık tanıtım sayfası: platformda neler yapılabileceğini video ve ekranlarla anlatır.
   Adres: /tanitim (nginx bilinmeyen yolları index.php'ye verir, o da buraya yönlendirir) ya da /tanitim.php */
declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

if (!etd_installed()) {
    header('Location: kurulum.php', true, 302);
    exit;
}

$h = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$site = (string) setting('site_name', 'Destek Ağı');
$credit = (string) setting('credit', '');
$prog = null;
foreach (qall('SELECT id, name, config FROM ' . t('programs') . ' WHERE active = 1 ORDER BY sort, name') as $r) {
    $c = json_decode($r['config'], true) ?: [];
    if ($prog === null || (!empty($c['logo']) && empty($prog['c']['logo']))) {
        $prog = ['id' => $r['id'], 'name' => $r['name'], 'c' => $c];
    }
}
$c = $prog['c'] ?? [];
$logo = preg_match('/^[a-z0-9\-]{1,40}$/', (string) ($c['logo'] ?? '')) ? (string) $c['logo'] : '';
$title = $logo ? ((string) ($c['logoTitle'] ?? '') ?: 'Destek Ağı') : $site;
$note = (string) ($c['logoNote'] ?? '');
$contact = (string) setting('contact_email', '');
$v = fn ($p) => $p . '?v=' . (is_file(__DIR__ . '/' . $p) ? substr(md5((string) filemtime(__DIR__ . '/' . $p)), 0, 8) : ETD_VERSION);

$features = [
    ['yeni_talep', 'Takıldığınız yeri yazın', 'Pano’daki “Destek iste” düğmesine dokunun. Konuyu ve kademeyi seçip sorunuzu yazın; uygun mentorlara haber gider.'],
    ['talep', 'Uygun mentor üstlensin', 'Bir mentor talebinizi üstlenir, yazışma talebin altında ilerler. Yanıt gelince telefonunuza bildirim gelir.'],
    ['ortaklar', 'Proje ortağınızı bulun', 'Ülkeye, kademeye ve okul türüne göre süzün. İtalya’dan Polonya’ya, yurt dışından ve Türkiye’den okul rehberi.'],
    ['duyurular', 'Duyuruları kaçırmayın', 'İlçedeki toplantı, atölye ve etkinlikler tarihleri ve yerleriyle burada. Yenisi eklenince haber verilir.'],
    ['kalite', 'Kalite etiketine adım adım', 'Projenizi beş kritere göre değerlendirin. Zayıf görünen kriter için tek dokunuşla mentordan destek isteyin.'],
    ['araclar', 'Web 2.0 araçları, iyi örnekler', 'Hangi ortak ürün için hangi araç? Kademenize uygun araçlar ve ilçemizden iyi proje örnekleri.'],
];

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; media-src 'self'; font-src 'self'; frame-ancestors 'self' https://*.meb.gov.tr; base-uri 'self'; form-action 'self'; object-src 'none'");
header('Cache-Control: no-cache');
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= $h($title) ?> · Tanıtım</title>
<meta name="description" content="<?= $h($site) ?>: öğretmenler sorusunu yazar, mentorlar üstlenir. Ortak okul rehberi, duyurular, kalite etiketi rehberi ve Web 2.0 araçları.">
<meta name="theme-color" content="#2c286c">
<meta property="og:title" content="<?= $h($site) ?>">
<meta property="og:description" content="Takıldığınız yeri yazın, uygun mentor üstlensin. Telefonunuza uygulama olarak ekleyin.">
<meta property="og:image" content="<?= $h(base_url()) ?>/assets/tanitim/poster.webp">
<link rel="icon" href="assets/icons/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
<link rel="stylesheet" href="<?= $h($v('assets/css/app.css')) ?>">
<style>
body{background:var(--bg)}
.wrap{max-width:1120px;margin:0 auto;padding-left:max(var(--gut),var(--safe-l));padding-right:max(var(--gut),var(--safe-r))}
.t-hero{background:var(--bar);color:#fff;padding:calc(var(--safe-t) + 34px) 0 44px;position:relative;overflow:hidden;isolation:isolate}
.t-hero .wrap{display:grid;gap:32px;align-items:center}
.t-hero .logo{height:46px;width:auto;display:block}
.t-hero h1{color:#fff;font-size:clamp(40px,7vw,64px);margin-top:18px;letter-spacing:-.03em}
.t-hero h1 span{color:var(--accent)}
.t-hero .pitch{font-size:clamp(18px,2.4vw,21px);line-height:1.5;opacity:.92;max-width:34ch;margin-top:12px}
.t-cta{display:flex;flex-wrap:wrap;gap:12px;margin-top:24px}
.t-cta .btn{min-height:52px;padding:0 24px;font-size:17px;border-radius:14px}
.t-cta .ghost-w{background:transparent;border-color:rgb(255 255 255 / .55);color:#fff}
.t-video{justify-self:center;width:min(100%,330px);aspect-ratio:9/16;border-radius:32px;background:#121027;padding:10px;box-shadow:0 30px 70px rgb(8 6 30 / .5)}
.t-video video{width:100%;height:100%;border-radius:24px;display:block;background:#2c286c;object-fit:cover}
.t-stars{position:absolute;right:-40px;bottom:-60px;width:420px;height:auto;z-index:-1;opacity:.5}
@media (min-width:860px){.t-hero{padding:64px 0 72px}.t-hero .wrap{grid-template-columns:minmax(0,1.1fr) minmax(0,.9fr)}.t-hero .logo{height:58px}}
.t-sec{padding:56px 0}
.t-sec>.wrap>h2{font-size:clamp(28px,4vw,40px);letter-spacing:-.025em;max-width:22ch}
.t-sec>.wrap>p.lede{color:var(--mut);font-size:18px;margin-top:8px;max-width:56ch}
.feats{display:grid;gap:22px;margin-top:30px}
.feat{display:grid;grid-template-columns:minmax(0,1fr);gap:18px;align-items:center;background:var(--card);border:1px solid var(--line);border-radius:24px;padding:24px;overflow:hidden}
.feat .n{display:inline-grid;place-items:center;width:44px;height:44px;border-radius:50%;background:var(--accent);color:var(--accent-ink);font:700 20px Lexend,sans-serif}
.feat h3{font-size:clamp(22px,3vw,28px);margin-top:12px;letter-spacing:-.02em}
.feat p{color:var(--mut);font-size:17px;margin-top:6px;max-width:40ch}
.feat .shot{justify-self:center;width:min(100%,250px);border-radius:28px;background:#121027;padding:8px;box-shadow:0 16px 40px rgb(27 24 64 / .18)}
.feat .shot img{display:block;width:100%;height:auto;border-radius:21px}
@media (min-width:760px){.feats{grid-template-columns:repeat(2,minmax(0,1fr))}.feat{grid-template-columns:minmax(0,1fr) 200px;padding:28px}.feat .shot{width:200px;margin-bottom:-60px;align-self:start}}
.inst{display:grid;gap:16px;margin-top:26px}
@media (min-width:760px){.inst{grid-template-columns:repeat(2,minmax(0,1fr))}}
.inst .card h3{display:flex;gap:12px;align-items:center;font-size:21px}
.inst .card h3 i{display:inline-grid;place-items:center;width:40px;height:40px;border-radius:12px;background:var(--brand);color:var(--accent);font:700 19px Lexend;font-style:normal}
.inst ol{margin:14px 0 0;padding-left:22px;display:grid;gap:8px;font-size:17px}
.t-band{background:var(--bar);color:#fff;padding:48px 0;text-align:center}
.t-band h2{color:#fff;font-size:clamp(28px,4.4vw,44px)}
.t-band .url{display:inline-block;margin-top:16px;background:var(--accent);color:var(--accent-ink);font:700 clamp(20px,3.4vw,30px) Lexend,sans-serif;padding:14px 28px;border-radius:999px;text-decoration:none;overflow-wrap:anywhere}
.t-foot{padding:36px 0 calc(40px + var(--safe-b));color:var(--mut);font-size:14px;line-height:1.55}
.t-foot .wrap{display:grid;gap:10px;justify-items:start}
.t-foot img{height:38px;width:auto}
.t-foot p{margin:0;max-width:72ch}
</style>
</head>
<body>
<header class="t-hero">
  <svg class="t-stars" viewBox="0 0 400 300" aria-hidden="true"><circle cx="330" cy="310" r="210" fill="none" stroke="#8279a1" stroke-width="26" opacity=".5"/><g fill="#f3ce4c"><polygon points="110,52 116,64 129,66 119,75 122,88 110,81 98,88 101,75 91,66 104,64"/><polygon points="262,58 270,74 288,77 275,89 278,107 262,98 246,107 249,89 236,77 254,74"/><polygon points="318,138 323,147 333,149 326,156 327,166 318,161 309,166 310,156 303,149 313,147"/></g></svg>
  <div class="wrap">
    <div>
      <?php if ($logo): ?><img class="logo" src="assets/brand/<?= $h($logo) ?>-logo-dark.png" alt="<?= $h($c['short'] ?? 'eTwinning') ?>"><?php endif; ?>
      <h1><?= $h($title) ?></h1>
      <p class="pitch">Takıldığınız yeri yazın, <span style="color:var(--accent);font-weight:600">uygun mentor üstlensin.</span> Yenimahalle öğretmenlerinin eTwinning yardım masası; telefonunuzda bir uygulama gibi çalışır.</p>
      <div class="t-cta"><a class="btn sun" href="./#/kayit">Kayıt olun</a><a class="btn ghost-w" href="./#/giris">Giriş yapın</a></div>
    </div>
    <div class="t-video"><video controls playsinline muted preload="metadata" poster="<?= $h($v('assets/tanitim/poster.webp')) ?>" aria-label="Tanıtım videosu"><source src="<?= $h($v('assets/tanitim/tanitim.mp4')) ?>" type="video/mp4"></video></div>
  </div>
</header>

<main>
  <section class="t-sec">
    <div class="wrap">
      <h2>Neler yapabilirsiniz?</h2>
      <p class="lede">Altı bölüm, tek uygulama. Hepsi telefonunuzda, bildirimleriyle birlikte.</p>
      <div class="feats">
        <?php foreach ($features as $i => [$img, $ft, $fp]): ?>
        <article class="feat">
          <div><span class="n"><?= $i + 1 ?></span><h3><?= $h($ft) ?></h3><p><?= $h($fp) ?></p></div>
          <div class="shot"><img src="<?= $h($v('assets/tanitim/' . $img . '.webp')) ?>" alt="<?= $h($ft) ?> ekranı" loading="lazy" width="780" height="1688"></div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="t-sec" style="padding-top:0">
    <div class="wrap">
      <h2>Telefonunuza ekleyin</h2>
      <p class="lede">Mağazadan indirmeye gerek yok. Bir kez ekleyin; ana ekranınızda kendi simgesiyle açılır, güncellemeler kendiliğinden gelir.</p>
      <div class="inst">
        <div class="card"><h3><i>A</i>Android · Chrome</h3><ol><li>Adresi Chrome’da açın.</li><li>Sağ üstteki <b>⋮</b> menüsüne dokunun.</li><li><b>Uygulamayı yükle</b> ya da <b>Ana ekrana ekle</b>’yi seçin.</li></ol></div>
        <div class="card"><h3><i>i</i>iPhone · Safari</h3><ol><li>Adresi mutlaka Safari’de açın.</li><li>Alttaki <b>Paylaş</b> düğmesine dokunun.</li><li><b>Ana Ekrana Ekle</b> › <b>Ekle</b>. Bildirimleri uygulamanın içinden açın.</li></ol></div>
      </div>
    </div>
  </section>

  <section class="t-band">
    <div class="wrap"><h2>Hemen katılın</h2><a class="url" href="./#/kayit"><?= $h(preg_replace('~^https?://~', '', base_url())) ?></a>
      <p style="margin-top:14px;opacity:.85">“Kayıt olun”a dokunun · onaylanınca giriş yapın · ilk talebinizi yazın</p></div>
  </section>
</main>

<footer class="t-foot">
  <div class="wrap">
    <?php if ($logo): ?><picture><source srcset="assets/brand/<?= $h($logo) ?>-logo-dark.png" media="(prefers-color-scheme: dark)"><img src="assets/brand/<?= $h($logo) ?>-logo.png" alt="<?= $h($c['short'] ?? 'eTwinning') ?>"></picture><?php endif; ?>
    <?php if ($note !== ''): ?><p><?= $h($note) ?></p><?php endif; ?>
    <p><?= $h($site) ?> · v<?= $h(ETD_VERSION) ?><?= $credit !== '' ? ' · ' . $h($credit) : '' ?><?= $contact !== '' ? ' · ' . $h($contact) : '' ?></p>
    <p>Ekranlardaki bilgiler örnektir.</p>
  </div>
</footer>
</body>
</html>
