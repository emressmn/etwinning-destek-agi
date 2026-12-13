/* İyi örnekler: tamamlanan projeler ve ortak ürünler; herkes paylaşır ve yorum yazar. */
'use strict';
(function () {
  const E = window.ETD;
  const { esc, S, icon } = E;

  function postForm(p) {
    const lv = E.activeLevels();
    E.openForm({
      title: p ? 'Paylaşımı düzenle' : 'İyi örnek paylaş',
      intro: p ? '' : 'Tamamladığınız ya da sürdürdüğünüz bir projeyi meslektaşlarınızla paylaşın.',
      fields: [
        { id: 'title', label: 'Proje adı', req: true, val: p ? p.title : '', max: 200 },
        { id: 'level', label: 'Kademe', type: 'select', options: lv, val: p ? p.level : (lv[0] || {}).id },
        { id: 'area', label: 'Ders alanı', type: 'select', options: E.cfg().areas || [], blank: 'Seçiniz', val: p ? p.area : '' },
        { id: 'body', label: 'Neler yaptınız?', type: 'textarea', rows: 6, req: true, ph: 'Amaç, ortak ürünler, kullanılan araçlar, öğrencilere etkisi', val: p ? p.body : '' },
        { id: 'link', label: 'Bağlantı', type: 'url', hint: 'Ortak ürün ya da proje sayfası', ph: 'https://', val: p ? p.link : '' },
      ],
      submit: async (v) => { await E.save('posts', Object.assign({}, v, { link: E.normUrl(v.link) }), p ? p.id : ''); E.toast(p ? 'Paylaşım güncellendi.' : 'Paylaşımınız yayında.'); },
    });
  }

  E.def({
    id: 'ornekler', title: 'İyi örnekler', tabTitle: 'Örnekler', icon: 'star', order: 9,
    render() {
      const lv = S.f.olv || '';
      const l = E.col('posts').filter((p) => !lv || p.level === lv).sort((a, b) => b.createdAt - a.createdAt);
      return `${E.pageHead('İyi örnekler', 'Başarılı projeler ve ortak ürünler.', `<button class="btn pri" data-act="newPost"${E.dis()}>${icon('plus')}Örnek paylaş</button>`)}
        <div class="filters"><select data-chg="filt" data-key="olv" aria-label="Kademe">${E.opts(E.levels(), lv, 'Tüm kademeler')}</select></div>
        ${l.length ? `<div class="stack">${l.map((p) => { const u = E.safeUrl(p.link); const au = E.mem(p.author) || {}; return `<article class="card"><div class="meta"><span class="tag">${esc(E.lvName(p.level))}</span>${p.area ? `<span>${esc(p.area)}</span>` : ''}<span>· ${E.ago(p.createdAt)}</span></div>
          <h2 style="margin:8px 0">${esc(p.title)}</h2><div class="person" style="margin-bottom:10px">${E.avatar(p.author)}<span class="small">${esc(E.nm(p.author))}${au.school ? ' · ' + esc(au.school) : ''}</span></div>
          <div class="body-text">${E.txt(p.body)}</div>${u ? `<p><a href="${esc(u)}" target="_blank" rel="noopener">${icon('link')} Projeyi incele</a></p>` : ''}
          ${(p.author === E.me() || E.isAdmin()) ? `<div class="row"><button class="lnk" data-act="editPost" data-id="${esc(p.id)}">Düzenle</button><button class="lnk red" data-act="delPost" data-id="${esc(p.id)}">Sil</button></div>` : ''}
          <details${S.open['post-' + p.id] ? ' open' : ''} data-tog="post-${esc(p.id)}"><summary class="muted small" style="cursor:pointer;margin-top:10px;font-weight:600">Yorumlar (${E.replyCount('post:' + p.id)})</summary>${E.thread('post:' + p.id)}</details></article>`; }).join('')}</div>`
        : E.empty('Henüz paylaşım yok', 'İlk iyi örneği siz paylaşın.', `<button class="btn sm" data-act="newPost"${E.dis()}>Örnek paylaş</button>`)}`;
    },
    actions: {
      newPost: () => postForm(null),
      editPost: (el) => postForm(E.getDoc('posts', el.dataset.id)),
      delPost: async (el) => { if (await E.confirmSheet('Paylaşım silinsin mi?', '', 'Sil', true)) E.run(() => E.remove('posts', el.dataset.id), 'Paylaşım silindi.'); },
    },
  });
})();
