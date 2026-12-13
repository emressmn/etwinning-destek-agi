/* Kalite etiketi (eTwinning): 5 kriter ve 11 alt kriterle öz değerlendirme, başvuru öncesi kontrol listesi.
   Değerlendirme yalnızca sahibine görünür. Kaynak: eTwinning Türkiye 2026 başvuru süreci ve ESEP kalite etiketi kriterleri. */
'use strict';
(function () {
  const E = window.ETD;
  const { esc, S, icon } = E;

  const KRIT = [
    { n: 'Ortak okullar arası işbirliği', s: [['1a', 'Öğretmenler arası koordinasyon', 'Ortak çalışma planı, görev dağılımı ve düzenli iletişim var.'], ['1b', 'Öğrenciler arası çevrim içi işbirliği', 'Farklı okulların öğrencileri birlikte üretiyor, birbirine geri bildirim veriyor.', 1], ['1c', 'Ortak ürünler', 'Okulların katkıları birleşerek gerçek bir ortak ürün oluşturuyor.']] },
    { n: 'Teknoloji kullanımı', s: [['2a', 'Araç seçimi ve kullanımı', 'Araçlar yaşa uygun ve öğrenme hedefine hizmet ediyor.', 1], ['2b', 'TwinSpace yönetimi', 'Sayfalar düzenli; tüm ortaklar erişiyor ve paylaşım yapıyor.'], ['2c', 'Veri gizliliği, telif ve e-güvenlik', 'Öğrenci verisi korunuyor; kaynaklar ve izinler belirtiliyor.', 1]] },
    { n: 'Pedagojik yaklaşımlar', s: [['3a', 'Öğrenme kazanımları', 'Hedefler açık ve değerlendiriliyor.'], ['3b', 'Öğretim tasarımı', 'Öğrenciler karar alıyor, etkin rol üstleniyor.']] },
    { n: 'Öğretim programına uyum', s: [['4a', 'Müfredat bağlantısı', 'Etkinlikler derslerin kazanımlarıyla ilişkilendirilmiş.'], ['4b', 'Disiplinler arası yaklaşım', 'Birden fazla ders alanı birlikte işleniyor.'], ['4c', 'Temel yeterlilikler', 'Etkinlikler anahtar yeterlilikleri geliştiriyor.']] },
    { n: 'Sonuçlar, etki ve belgeleme', s: [['5a', 'Hedeflere ulaşma', 'Planlanan etkinlik ve çıktılar tamamlandı.'], ['5b', 'Proje değerlendirmesi', 'Sonuçlar analiz edilip yorumlandı; anket sonuçları olduğu gibi aktarılmadı.'], ['5c', 'Yaygınlaştırma', 'Proje veliler, okul ve kamuoyuyla paylaşıldı.']] },
  ];
  const KCHK = ['Avrupa projesi: kurucular iki farklı ülkeden', 'Proje ana sayfasında Türkiye’den en fazla 10 üye görünüyor', 'Bu dönemde en fazla 4 projeyle başvuruyorum', 'TwinSpace sayfaları oluşturuldu ve içerikle dolu', 'Katkılarımı ad, soyad ve okul adıyla paylaştım', 'Projeye özel bir öğrenci hesabı açtım; bilgilerini “Description” alanına yazacağım', 'Branşımı “Description” alanına yazacağım', 'Başvuru metnini kendim yazdım; ortaklarımınkiyle aynı değil', 'Proje, dönemin istediği tarih aralığında oluşturuldu'];

  let local = null;
  let saveT = 0;
  const mineDoc = () => E.getDoc('kalite', String(E.me()));
  function state() {
    if (!local) { const d = mineDoc() || {}; local = { project: d.project || '', scores: Object.assign({}, d.scores || {}), checks: Object.assign({}, d.checks || {}) }; }
    return local;
  }
  function queueSave() {
    clearTimeout(saveT);
    saveT = setTimeout(async () => {
      if (!S.online) return;
      try { await E.save('kalite', JSON.parse(JSON.stringify(local)), String(E.me())); } catch (e) { E.toast('Öz değerlendirme kaydedilemedi: ' + e.message); }
    }, 700);
  }

  E.def({
    id: 'kalite', title: 'Kalite etiketi', icon: 'award', order: 6,
    onShow() { local = null; },
    render() {
      const k = state();
      const sc = k.scores;
      const crit = KRIT.map((c) => {
        const v = c.s.map((x) => sc[x[0]] || 0);
        const done = v.filter(Boolean).length;
        const avg = done ? v.reduce((a, b) => a + b, 0) / done : 0;
        const low = c.s.some((x) => x[3] && sc[x[0]] && sc[x[0]] < 3);
        return Object.assign({}, c, { avg, done, low });
      });
      const total = crit.reduce((a, c) => a + c.avg, 0);
      const chkN = KCHK.filter((_, i) => k.checks['c' + i]).length;
      return `${E.pageHead('Kalite etiketi', 'Başvuruyu yazmadan önce projenizi beş kritere göre değerlendirin; zayıf görünen kriter için mentordan destek isteyin. Değerlendirmeniz yalnızca size görünür.', E.modEnabled('talepler') ? `<button class="btn sun" data-act="newReq" data-topic="kalite"${E.dis()}>Mentordan destek iste</button>` : '')}
        <section class="card"><div class="score-head"><h2>Öz değerlendirme özeti</h2><div><span class="score-big">${total.toFixed(1)}</span><span class="muted"> / 25</span></div></div>
          <label class="f" style="margin:12px 0 16px">Proje adı<input data-k="kq-proj" data-inp="kqProj" value="${esc(k.project)}" placeholder="Değerlendirdiğiniz proje"></label>
          <div class="kq">${crit.map((c, i) => { const col = !c.done ? 'var(--line)' : (c.low || c.avg < 3) ? 'var(--amber)' : 'var(--green)'; return `<div class="kr"><div><b>${i + 1}. ${esc(c.n)}</b>${c.low ? '<div class="small" style="color:var(--amber)">En az 3 puan gereken alt kriter düşük</div>' : ''}</div><div class="kb" role="img" aria-label="${c.avg.toFixed(1)} / 5"><i style="width:${(c.avg / 5) * 100}%;background:${col}"></i><span class="t3" title="3 puan eşiği"></span></div><div class="kv">${c.done ? c.avg.toFixed(1) : '—'}</div></div>`; }).join('')}</div>
          <p class="muted small" style="margin-top:10px">Çizgi 3 puan eşiğini gösterir. Değerlendirilmemiş kriterler gri görünür.</p></section>
        <div class="stack" style="margin-top:16px">${KRIT.map((c, i) => `<section class="card"><h2>${i + 1}. ${esc(c.n)}</h2>${c.s.map(([id, t, d, req]) => `<div class="sub-c"><div><b>${id.toUpperCase()} · ${esc(t)}</b>${req ? ' <span class="tag t-acik">En az 3</span>' : ''}<p>${esc(d)}</p></div><div class="score" role="group" aria-label="${esc(t)} puanı">${[1, 2, 3, 4, 5].map((n) => `<button data-act="kq" data-c="${id}" data-v="${n}" aria-pressed="${sc[id] === n}">${n}</button>`).join('')}</div></div>`).join('')}</section>`).join('')}</div>
        <div class="cols">
          <section class="card"><h2>Başvuru öncesi kontrol</h2><p class="muted small">${chkN} / ${KCHK.length} madde tamam</p><ul class="checks">${KCHK.map((t, i) => `<li><label><input type="checkbox" data-act="kc" data-i="${i}"${k.checks['c' + i] ? ' checked' : ''}> <span>${esc(t)}</span></label></li>`).join('')}</ul></section>
          <section class="card"><h2>Başvuru adımları</h2><ol class="steps" style="margin-top:10px"><li><div><b>ESEP’e giriş yapın</b><p>Profilim sayfasında Projeler sekmesini açın.</p></div></li><li><div><b>Projeyi seçin</b><p>“Kalite etiketine başvur” düğmesine basın.</p></div></li><li><div><b>Formu eksiksiz doldurun</b><p>Gerekirse taslak kaydedin; taslaklar değerlendirilmez.</p></div></li><li><div><b>Kontrol edip teslim edin</b><p>Teslimden sonra form değiştirilemez.</p></div></li></ol>
          <p class="small muted" style="margin-top:10px">2026 döneminde son başvuru 1 Temmuz 2026’ydı. Yeni dönemin takvimi açıklanınca güncel tarihi eTwinning Türkiye’den kontrol edin.</p></section>
        </div>
        <p class="small muted" style="margin-top:14px">Kaynaklar: <a href="https://etwinning.meb.gov.tr/wp-content/uploads/2026/02/2026_Kalite_Etiketi_Basvuru_Sureci_TR_Ozel_Odulleri.pdf" target="_blank" rel="noopener">eTwinning Türkiye, 2026 Kalite Etiketi Başvuru Süreci</a> · <a href="https://bursaarge.meb.gov.tr/meb_iys_dosyalar/2023_09/26153001_eTwinningBursa_ESEP_KE__2023_.pdf" target="_blank" rel="noopener">eTwinning Bursa, ESEP Kalite Etiketi kriterleri</a>. Bu öz değerlendirme resmî puanlama değildir.</p>`;
    },
    actions: {
      kq: (el) => { const k = state(); const c = el.dataset.c; const v = Number(el.dataset.v); k.scores[c] = k.scores[c] === v ? 0 : v; E.render(); queueSave(); },
      kc: (el) => { const k = state(); k.checks['c' + el.dataset.i] = el.checked; E.render(); queueSave(); },
      kqProj: (el) => { state().project = el.value; queueSave(); },
    },
  });
})();
