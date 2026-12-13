/* Web 2.0 araçları: hangi ortak ürün için hangi araç? Ürün türüne ve kademeye göre katalog. */
'use strict';
(function () {
  const E = window.ETD;
  const { esc, S, icon } = E;

  function toolForm(t) {
    E.openForm({
      title: t ? 'Aracı düzenle' : 'Araç ekle',
      fields: [
        { id: 'name', label: 'Araç adı', req: true, val: t ? t.name : '', max: 100 },
        { id: 'use', label: 'Ne işe yarar?', type: 'textarea', rows: 3, req: true, val: t ? t.use : '' },
        { id: 'products', label: 'Hangi ortak ürün için?', type: 'multi', options: E.cfg().products || [], req: true, val: t ? t.products : [] },
        { id: 'levels', label: 'Kademe', type: 'multi', options: E.levels(), val: t ? t.levels : ['ilkokul'] },
        { id: 'link', label: 'Bağlantı', type: 'url', ph: 'https://', val: t ? t.link : '' },
        { id: 'cost', label: 'Ücret', type: 'select', options: ['Ücretsiz', 'Ücretsiz sürümü var', 'Ücretli'], val: t ? t.cost : 'Ücretsiz sürümü var' },
        { id: 'tip', label: 'Öğretmene ipucu', type: 'textarea', rows: 2, val: t ? t.tip : '' },
      ],
      submit: async (v) => { await E.save('tools', Object.assign({}, v, { link: E.normUrl(v.link) }), t ? t.id : ''); E.toast(t ? 'Araç güncellendi.' : 'Araç eklendi.'); },
    });
  }

  E.def({
    id: 'araclar', title: 'Web 2.0 araçları', tabTitle: 'Araçlar', icon: 'tool', order: 8,
    render() {
      const pr = S.f.tpr || '';
      const lv = S.f.tlv || '';
      const all = E.col('tools');
      const l = all.filter((t) => (!pr || (t.products || []).includes(pr)) && (!lv || (t.levels || []).includes(lv))).sort((a, b) => String(a.name).localeCompare(String(b.name), 'tr'));
      const right = `${E.isAdmin() ? `<button class="btn pri" data-act="newTool"${E.dis()}>${icon('plus')}Araç ekle</button>` : ''}${E.modEnabled('talepler') ? `<button class="btn sun" data-act="newReq" data-topic="web2"${E.dis()}>Araç önerisi iste</button>` : ''}`;
      return `${E.pageHead('Web 2.0 araçları', 'Hangi ortak ürün için hangi araç? Önce ürünü seçin, sonra kademenize uygun aracı bulun.', right)}
        <div class="scroller" role="group" aria-label="Ürün türü">${[''].concat(E.cfg().products || []).map((p) => `<button class="chip" data-act="setf" data-key="tpr" data-val="${esc(p)}" aria-pressed="${pr === p}">${esc(p || 'Tüm ürünler')}</button>`).join('')}</div>
        <div class="filters"><select data-chg="filt" data-key="tlv" aria-label="Kademe">${E.opts(E.levels(), lv, 'Tüm kademeler')}</select><span class="muted small">${l.length} araç</span></div>
        ${l.length ? `<div class="grid-cards">${l.map((t) => { const u = E.safeUrl(t.link); return `<article class="card stack" style="gap:8px"><div class="row between"><h3>${u ? `<a href="${esc(u)}" target="_blank" rel="noopener">${esc(t.name)}</a>` : esc(t.name)}</h3>${t.cost ? `<span class="tag">${esc(t.cost)}</span>` : ''}</div><p class="small" style="margin:0">${esc(t.use)}</p>${t.tip ? `<p class="small muted" style="margin:0">İpucu: ${esc(t.tip)}</p>` : ''}<div class="meta">${(t.levels || []).map((x) => `<span class="tag">${esc(E.lvName(x))}</span>`).join('')}</div><div class="small muted">${esc((t.products || []).join(' · '))}</div>${E.isAdmin() ? `<div class="row"><button class="lnk" data-act="editTool" data-id="${esc(t.id)}">Düzenle</button><button class="lnk red" data-act="delTool" data-id="${esc(t.id)}">Sil</button></div>` : ''}</article>`; }).join('')}</div>`
        : E.empty(all.length ? 'Bu filtrede araç yok' : 'Araç kataloğu boş', 'Yönetici araçları “Araç ekle” ile kataloğa ekler.')}`;
    },
    actions: {
      newTool: () => toolForm(null),
      editTool: (el) => toolForm(E.getDoc('tools', el.dataset.id)),
      delTool: async (el) => { if (await E.confirmSheet('Araç silinsin mi?', '', 'Sil', true)) E.run(() => E.remove('tools', el.dataset.id), 'Araç silindi.'); },
    },
  });
})();
