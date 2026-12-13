/* Duyurular ve etkinlikler: yönetici paylaşır, sabitlenenler en üstte; herkes yorum yazar. */
'use strict';
(function () {
  const E = window.ETD;
  const { esc, S, icon } = E;

  const sortAnn = (l) => l.slice().sort((a, b) => (b.pinned ? 1 : 0) - (a.pinned ? 1 : 0) || b.createdAt - a.createdAt);

  function annForm(a) {
    E.openForm({
      title: a ? 'Duyuruyu düzenle' : 'Yeni duyuru ya da etkinlik',
      fields: [
        { id: 'kind', label: 'Tür', type: 'select', options: [{ id: 'duyuru', name: 'Duyuru' }, { id: 'etkinlik', name: 'Etkinlik' }], val: a ? a.kind : 'duyuru' },
        { id: 'title', label: 'Başlık', req: true, val: a ? a.title : '', max: 200 },
        { id: 'body', label: 'Metin', type: 'textarea', req: true, rows: 7, val: a ? a.body : '' },
        { id: 'date', label: 'Etkinlik tarihi', type: 'date', hint: 'Yalnızca etkinlikler için', val: a ? a.date : '' },
        { id: 'time', label: 'Saat', type: 'time', val: a ? a.time : '' },
        { id: 'place', label: 'Yer', val: a ? a.place : '', max: 300 },
        { id: 'link', label: 'Bağlantı', type: 'url', ph: 'https://', val: a ? a.link : '' },
        { id: 'pinned', label: 'En üstte sabitle', type: 'check', val: a ? a.pinned : false },
        a ? null : { id: 'notify', label: 'Tüm üyelere bildirim gönder', type: 'check', val: true },
      ].filter(Boolean),
      submitLabel: a ? 'Kaydet' : 'Yayımla',
      submit: async (v) => {
        const d = { kind: v.kind, title: v.title, body: v.body, date: v.date || '', time: v.time || '', place: v.place || '', link: E.normUrl(v.link), pinned: !!v.pinned };
        if (!a) d.notify = !!v.notify;
        await E.save('announcements', d, a ? a.id : '');
        E.toast(a ? 'Duyuru güncellendi.' : 'Duyuru yayımlandı.');
      },
    });
  }

  E.def({
    id: 'duyurular', title: 'Duyurular', icon: 'megaphone', order: 2,
    render() {
      const k = S.f.ak || 'hepsi';
      const t = E.todayT();
      let l = E.col('announcements');
      if (k === 'etkinlik') l = l.filter((a) => a.kind === 'etkinlik');
      if (k === 'duyuru') l = l.filter((a) => a.kind !== 'etkinlik');
      return `${E.pageHead('Duyurular ve etkinlikler', 'İlçenin duyuruları ve etkinlikleri. Sabitlenen duyurular en üstte görünür; herkes yorum yazabilir.', E.isAdmin() ? `<button class="btn pri" data-act="newAnn"${E.dis()}>${icon('plus')}Duyuru ekle</button>` : '')}
        <div class="filters"><div class="seg" role="group" aria-label="Tür">${[['hepsi', 'Tümü'], ['duyuru', 'Duyurular'], ['etkinlik', 'Etkinlikler']].map(([v, l2]) => `<button data-act="setf" data-key="ak" data-val="${v}" aria-pressed="${k === v}">${l2}</button>`).join('')}</div></div>
        ${l.length ? `<div class="stack">${sortAnn(l).map((a) => {
          const past = a.kind === 'etkinlik' && a.date && E.pDate(a.date) < t;
          const u = E.safeUrl(a.link);
          return `<article class="card${a.pinned ? ' pin' : ''}"><div class="meta">${a.kind === 'etkinlik' ? `<span class="tag ${past ? '' : 't-sun'}">${icon('calendar')} Etkinlik${a.date ? ' · ' + esc(E.fmtD(E.pDate(a.date))) : ''}${a.time ? ' · ' + esc(a.time) : ''}${past ? ' · geçti' : ''}</span>` : '<span class="tag">Duyuru</span>'}${a.pinned ? '<span>Sabitlendi</span>' : ''}<span>${E.ago(a.createdAt)}</span></div>
            <h2 style="margin:8px 0">${esc(a.title)}</h2><div class="body-text">${E.txt(a.body)}</div>
            ${a.place ? `<p class="muted small">Yer: ${esc(a.place)}</p>` : ''}${u ? `<p><a href="${esc(u)}" target="_blank" rel="noopener">${icon('link')} Bağlantıyı aç</a></p>` : ''}
            ${E.isAdmin() ? `<div class="row wrap" style="margin-top:6px"><button class="lnk" data-act="editAnn" data-id="${esc(a.id)}">Düzenle</button><button class="lnk" data-act="pinAnn" data-id="${esc(a.id)}">${a.pinned ? 'Sabitlemeyi kaldır' : 'Sabitle'}</button><button class="lnk red" data-act="delAnn" data-id="${esc(a.id)}">Sil</button></div>` : ''}
            <details${S.open['ann-' + a.id] ? ' open' : ''} data-tog="ann-${esc(a.id)}"><summary class="muted small" style="cursor:pointer;margin-top:10px;font-weight:600">Yorumlar (${E.replyCount('ann:' + a.id)})</summary>${E.thread('ann:' + a.id)}</details></article>`;
        }).join('')}</div>`
        : E.empty('Henüz duyuru yok', E.isAdmin() ? 'İlk duyuruyu “Duyuru ekle” ile paylaşın.' : 'Yönetici paylaştığında burada görünecek.')}`;
    },
    actions: {
      newAnn: () => annForm(null),
      editAnn: (el) => annForm(E.getDoc('announcements', el.dataset.id)),
      pinAnn: (el) => { const a = E.getDoc('announcements', el.dataset.id); if (a) E.run(() => E.patch('announcements', a.id, { pinned: !a.pinned })); },
      delAnn: async (el) => { if (await E.confirmSheet('Duyuru silinsin mi?', 'Duyuru ve altındaki yorumlar görünmez olur.', 'Sil', true)) E.run(() => E.remove('announcements', el.dataset.id), 'Duyuru silindi.'); },
    },
  });
})();
