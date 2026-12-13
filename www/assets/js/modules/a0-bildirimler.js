/* Bildirimler: uygulama içi bildirim kutusu ve bu cihaz için anlık bildirim ayarı. */
'use strict';
(function () {
  const E = window.ETD;
  const { esc, S, icon } = E;
  const KIND_ICON = { request: 'chat', reply: 'chat', claim: 'check', assign: 'users', solve: 'check', release: 'refresh', reopen: 'refresh', announcement: 'megaphone', comment: 'chat', signup: 'user', mentor_apply: 'users', mentor: 'award', role: 'shield' };

  function pushCard() {
    const st = S.ui.push;
    let body = '';
    if (st === 'on') body = `<p class="muted">Bu cihazda bildirimler açık. Talebinize yanıt geldiğinde, talep size atandığında ve yeni duyurularda haber verilir.</p><div class="row wrap"><button class="btn sm" data-act="testPush">Deneme bildirimi gönder</button><button class="btn sm ghost" data-act="disablePush">Bu cihazda kapat</button></div>`;
    else if (st === 'off') body = `<p class="muted">Yanıt ve duyuruları kaçırmamak için bu cihazda bildirimleri açın.</p><button class="btn pri" data-act="enablePush">${icon('bell')}Bildirimleri aç</button>`;
    else if (st === 'denied') body = '<p class="muted">Bildirim izni tarayıcıda engellenmiş. Tarayıcı ya da telefon ayarlarından bu site için bildirimlere izin verin.</p>';
    else if (st === 'ios-install') body = `<p class="muted">iPhone’da bildirim alabilmek için önce uygulamayı ana ekrana ekleyin ve oradan açın.</p><button class="btn pri" data-act="installApp">${icon('install')}Nasıl eklenir?</button>`;
    else body = '<p class="muted">Bu tarayıcı anlık bildirimleri desteklemiyor. Bildirimleri yine de bu sayfadan ve e-postayla takip edebilirsiniz.</p>';
    return `<section class="card" style="margin-bottom:16px"><h2>Bu cihazda bildirimler</h2><div style="margin-top:8px">${body}</div></section>`;
  }

  E.def({
    id: 'bildirimler', title: 'Bildirimler', icon: 'bell', system: true,
    onShow() { E.refreshUnread(); if (!S.ui.push) E.refreshPushState(); },
    render() {
      const items = S.notes;
      const list = items == null ? '<div class="skel"></div>'
        : items.length ? `<div class="card" style="padding:4px 14px"><div class="nlist">${items.map((n) => `<a class="nitem${n.read ? '' : ' unread'}" href="${esc(n.link || '#/')}" data-act="openNote" data-id="${n.id}" data-link="${esc(n.link || '')}"><span class="ni">${icon(KIND_ICON[n.kind] || 'bell')}</span><span><b>${esc(n.title)}</b>${n.body ? `<span class="muted small" style="display:block">${esc(n.body)}</span>` : ''}</span><time>${E.ago(n.createdAt)}</time></a>`).join('')}</div></div>`
          : E.empty('Bildirim yok', 'Talepleriniz, mentorluk ve duyurularla ilgili gelişmeler burada görünür.');
      return `${E.pageHead('Bildirimler', '', S.unread ? `<button class="btn sm" data-act="readAll">${icon('check')}Tümünü okundu say</button>` : '')}${pushCard()}${list}`;
    },
    actions: {
      openNote: async (el) => {
        const id = Number(el.dataset.id);
        const n = (S.notes || []).find((x) => x.id === id);
        if (n && !n.read && S.online) {
          n.read = true;
          S.unread = Math.max(0, S.unread - 1);
          E.api('notify/read', { ids: [id] }).then((r) => { S.unread = r.unread; E.render(); }).catch(() => {});
        }
        const link = el.dataset.link;
        if (link && link.startsWith('#/')) location.hash = link; else E.render();
      },
      readAll: async () => {
        const ok = await E.run(() => E.api('notify/read', { all: true }));
        if (ok) { (S.notes || []).forEach((n) => { n.read = true; }); S.unread = 0; E.render(); }
      },
    },
  });
})();
