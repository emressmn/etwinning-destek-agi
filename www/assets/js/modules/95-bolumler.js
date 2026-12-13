/* Yöneticinin kod yazmadan açtığı özel bölümler (ör. Eğitim takvimi, Proje fikirleri). */
'use strict';
(function () {
  const E = window.ETD;
  const { esc, icon } = E;

  function itemForm(section, it) {
    E.openForm({
      title: it ? 'İçeriği düzenle' : `${section.title}: yeni içerik`,
      fields: [
        { id: 'title', label: 'Başlık', req: true, val: it ? it.title : '', max: 200 },
        { id: 'level', label: 'Kademe', type: 'select', options: E.levels(), blank: 'Tümü', val: it ? it.level : '' },
        { id: 'date', label: 'Tarih', type: 'date', hint: 'İsteğe bağlı', val: it ? it.date : '' },
        { id: 'body', label: 'Metin', type: 'textarea', rows: 6, req: true, val: it ? it.body : '' },
        { id: 'link', label: 'Bağlantı', type: 'url', ph: 'https://', val: it ? it.link : '' },
      ],
      submit: async (v) => { await E.save('items', Object.assign({ section: section.id }, v, { link: E.normUrl(v.link) }), it ? it.id : ''); E.toast(it ? 'İçerik güncellendi.' : 'İçerik eklendi.'); },
    });
  }

  E.renderSection = function (s) {
    const l = E.col('items').filter((i) => i.section === s.id).sort((a, b) => (E.pDate(b.date) || b.createdAt) - (E.pDate(a.date) || a.createdAt));
    const can = E.isAdmin() || s.posting === 'all';
    return `${E.pageHead(s.title, s.desc || '', can ? `<button class="btn pri" data-act="newItem" data-s="${esc(s.id)}"${E.dis()}>${icon('plus')}Ekle</button>` : '')}
      ${l.length ? `<div class="stack">${l.map((i) => { const u = E.safeUrl(i.link); return `<article class="card"><div class="meta">${i.date ? `<span class="tag t-sun">${icon('calendar')} ${esc(E.fmtD(E.pDate(i.date)))}</span>` : ''}${i.level ? `<span class="tag">${esc(E.lvName(i.level))}</span>` : ''}<span>${esc(E.nm(i.author))}</span><span>· ${E.ago(i.createdAt)}</span></div>
        <h2 style="margin:8px 0">${esc(i.title)}</h2><div class="body-text">${E.txt(i.body)}</div>${u ? `<p><a href="${esc(u)}" target="_blank" rel="noopener">${icon('link')} Bağlantıyı aç</a></p>` : ''}
        ${(i.author === E.me() || E.isAdmin()) ? `<div class="row"><button class="lnk" data-act="editItem" data-id="${esc(i.id)}">Düzenle</button><button class="lnk red" data-act="delItem" data-id="${esc(i.id)}">Sil</button></div>` : ''}</article>`; }).join('')}</div>`
      : E.empty('Bu bölüm henüz boş', can ? 'İlk içeriği “Ekle” ile paylaşın.' : 'İçerik eklendiğinde burada görünecek.')}`;
  };

  Object.assign(E.ACT, {
    newItem: (el) => { const s = (E.cfg().sections || []).find((x) => x.id === el.dataset.s); if (s) itemForm(s, null); },
    editItem: (el) => { const it = E.getDoc('items', el.dataset.id); const s = it && (E.cfg().sections || []).find((x) => x.id === it.section); if (s) itemForm(s, it); },
    delItem: async (el) => { if (await E.confirmSheet('İçerik silinsin mi?', '', 'Sil', true)) E.run(() => E.remove('items', el.dataset.id), 'İçerik silindi.'); },
  });
})();
