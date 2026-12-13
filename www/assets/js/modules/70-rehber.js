/* Platform rehberi: programa özel adım adım yol haritası, sık sorulanlar ve faydalı bağlantılar (yönetici düzenler). */
'use strict';
(function () {
  const E = window.ETD;
  const { esc, icon } = E;

  E.def({
    id: 'rehber', title: 'Platform rehberi', tabTitle: 'Rehber', icon: 'book', order: 7,
    render() {
      const r = E.cfg().rehber || {};
      const steps = r.steps || [];
      const faq = r.faq || [];
      const links = r.links || [];
      const right = `${E.isAdmin() ? `<a class="btn" href="${E.link('yonetim')}" data-act="openTab" data-tab="program">${icon('edit')}Düzenle</a>` : ''}${E.modEnabled('talepler') ? `<button class="btn sun" data-act="newReq" data-topic="${esc((E.topics()[1] || {}).id || '')}"${E.dis()}>Bu konuda soru sor</button>` : ''}`;
      return `${E.pageHead('Platform rehberi', 'İlk kez başlayanlar için adım adım yol haritası.', right)}
        ${steps.length ? `<ol class="steps">${steps.map(([t, d]) => `<li><div><b>${esc(t)}</b><p>${esc(d)}</p></div></li>`).join('')}</ol>` : E.empty('Rehber henüz hazırlanmadı', 'Yönetici bu bölümü Yönetim › Program ayarları’ndan doldurabilir.')}
        <div class="cols">
          ${faq.length ? `<section class="card"><h2>Sık sorulanlar</h2>${faq.map(([q, a]) => `<details style="border-top:1px solid var(--line);padding:10px 0"><summary style="cursor:pointer;font-weight:600">${esc(q)}</summary><p class="muted">${E.txt(a)}</p></details>`).join('')}</section>` : ''}
          ${links.length ? `<section class="card"><h2>Faydalı bağlantılar</h2><div class="menu-list">${links.map((l) => { const u = E.safeUrl(l.url); return u ? `<a href="${esc(u)}" target="_blank" rel="noopener">${icon('link')}<span>${esc(l.title)}</span></a>` : ''; }).join('')}</div></section>` : ''}
        </div>`;
    },
  });
})();
