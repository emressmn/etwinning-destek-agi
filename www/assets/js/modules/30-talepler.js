/* Destek talepleri: öğretmen sorusunu yazar, uygun mentor üstlenir; açık → eşleşti → çözüldü. */
'use strict';
(function () {
  const E = window.ETD;
  const { esc, S, icon } = E;

  function reqForm(pre = {}, existing = null) {
    const lv = E.activeLevels();
    const me = E.mem(E.me()) || {};
    const prof = me.profile || {};
    const r = existing || {};
    E.openForm({
      title: existing ? 'Talebi düzenle' : 'Destek talebi oluştur',
      intro: existing ? '' : 'Sorunuzu kısaca yazın. Konusu ve kademesi uyan mentorlara haber verilir.',
      fields: [
        { id: 'title', label: 'Başlık', req: true, ph: 'Örn. İtalya’dan ilkokul ortağı arıyorum', val: r.title || pre.title || '', max: 160 },
        { id: 'topic', label: 'Konu', type: 'select', options: E.topics(), req: true, val: r.topic || pre.topic || (E.topics()[0] || {}).id },
        { id: 'level', label: 'Kademe', type: 'select', options: lv, req: true, val: r.level || (prof.levels || [])[0] || (lv[0] || {}).id },
        { id: 'area', label: 'Ders alanı', type: 'select', options: E.cfg().areas || [], blank: 'Seçiniz', val: r.area || (prof.areas || [])[0] || '' },
        { id: 'body', label: 'Ayrıntı', type: 'textarea', req: true, rows: 6, ph: 'Ne yapmaya çalışıyorsunuz, nerede takıldınız?', val: r.body || pre.body || '' },
      ],
      submitLabel: existing ? 'Kaydet' : 'Talebi gönder',
      submit: async (v) => {
        const d = await E.save('requests', { title: v.title, topic: v.topic, level: v.level, area: v.area || '', body: v.body }, existing ? existing.id : '');
        E.toast(existing ? 'Talep güncellendi.' : 'Talebiniz alındı. Uygun mentorlara haber verildi.');
        if (!existing) E.go(S.p + '/talepler/' + d.id);
      },
    });
  }

  function detail(id) {
    const r = E.getDoc('requests', id);
    if (!r) return `<a class="back" href="${E.link('talepler')}">${icon('back')}<span>Talepler</span></a>${E.empty(S.syncing ? 'Yükleniyor' : 'Talep bulunamadı', 'Silinmiş ya da henüz yüklenmemiş olabilir.')}`;
    const me = E.me();
    const mine = r.author === me;
    const iM = r.mentor === me;
    const adm = E.isAdmin();
    const au = E.mem(r.author) || {};
    const b = [];
    const d = E.dis();
    if (r.status === 'acik' && E.isMentor(me) && !mine) b.push(`<button class="btn pri" data-act="claim" data-id="${esc(r.id)}"${d}>${icon('check')}Ben yardımcı olurum</button>`);
    if (r.status === 'eslesti' && (iM || mine || adm)) b.push(`<button class="btn pri" data-act="solve" data-id="${esc(r.id)}"${d}>${icon('check')}Çözüldü olarak işaretle</button>`);
    if (r.status === 'eslesti' && (iM || adm)) b.push(`<button class="btn" data-act="release" data-id="${esc(r.id)}"${d}>Talebi bırak</button>`);
    if (r.status === 'cozuldu' && (mine || adm)) b.push(`<button class="btn" data-act="reopen" data-id="${esc(r.id)}"${d}>Yeniden aç</button>`);
    if ((mine && r.status !== 'cozuldu') || adm) b.push(`<button class="btn ghost" data-act="editReq" data-id="${esc(r.id)}"${d}>${icon('edit')}Düzenle</button>`);
    if ((mine && r.status === 'acik') || adm) b.push(`<button class="btn ghost danger" data-act="delReq" data-id="${esc(r.id)}"${d}>${icon('trash')}Sil</button>`);
    const sug = E.suggest(r);
    const side = r.status === 'acik'
      ? `<section class="card"><h2>Önerilen mentorlar</h2>${sug.length ? `<div class="list" style="margin-top:10px">${sug.map((m) => `<div class="person">${E.avatar(m.id)}<div style="flex:1"><b>${esc(E.nm(m.id))}</b><div class="meta">${m.active} aktif talep${m.sc >= 3 ? ' · konu uzmanı' : ''}</div></div>${adm ? `<button class="btn sm" data-act="assign" data-id="${esc(r.id)}" data-m="${m.id}"${d}>Ata</button>` : ''}</div>`).join('')}</div><p class="muted small" style="margin-top:10px">Konu, kademe ve alan uyumuna göre sıralanır; eşitlikte iş yükü az olan önce gelir.</p>` : '<p class="muted">Bu talebe uygun onaylı mentor yok.</p>'}</section>`
      : `<section class="card"><h2>Mentor</h2>${r.mentor ? `<div class="person" style="margin-top:10px">${E.avatar(r.mentor, 'lg')}<div><b>${esc(E.nm(r.mentor))}</b><div class="meta">${esc((E.mem(r.mentor) || {}).school || '')}</div><div class="meta">${r.claimedAt ? 'Üstlendi: ' + E.ago(r.claimedAt) : ''}</div></div></div>` : '<p class="muted">Atanmadı</p>'}${r.solvedAt ? `<p class="muted small">Çözüldü: ${esc(E.fmtD(r.solvedAt))}</p>` : ''}</section>`;
    return `<a class="back only-desk" href="${E.link('talepler')}">${icon('back')}<span>Talepler</span></a>
      <div class="detail"><article class="card"><div class="meta">${E.statusTag(r.status)}<span>${esc(E.tpName(r.topic))}</span><span>· ${esc(E.lvName(r.level))}</span>${r.area ? `<span>· ${esc(r.area)}</span>` : ''}</div>
        <h1>${esc(r.title)}</h1>
        <div class="person" style="margin-bottom:12px">${E.avatar(r.author)}<div><b>${esc(E.nm(r.author))}</b><div class="meta">${au.school ? esc(au.school) + ' · ' : ''}${E.ago(r.createdAt)}</div></div></div>
        <div class="body-text">${E.txt(r.body)}</div>
        ${b.length ? `<div class="actions">${b.join('')}</div>` : ''}
        <h2 style="margin-top:24px">Yazışma</h2>${E.thread('req:' + r.id)}
      </article><aside>${side}</aside></div>`;
  }

  E.def({
    id: 'talepler', title: 'Destek talepleri', tabTitle: 'Talepler', detailTitle: 'Talep', icon: 'chat', order: 3,
    count: () => E.col('requests').filter((r) => r.status === 'acik').length,
    render(sub) {
      if (sub) return detail(sub);
      const st = S.f.st || 'acik';
      const tp = S.f.tp || '';
      const lv = S.f.lv || '';
      const q = (S.f.rq || '').toLocaleLowerCase('tr-TR');
      let l = E.col('requests');
      if (st === 'benim') l = l.filter((r) => r.author === E.me() || r.mentor === E.me());
      else if (st !== 'hepsi') l = l.filter((r) => r.status === st);
      if (tp) l = l.filter((r) => r.topic === tp);
      if (lv) l = l.filter((r) => r.level === lv);
      if (q) l = l.filter((r) => (r.title + ' ' + r.body).toLocaleLowerCase('tr-TR').includes(q));
      l = l.sort((a, b) => (st === 'acik' ? a.createdAt - b.createdAt : (b.updatedAt || b.createdAt) - (a.updatedAt || a.createdAt)));
      const counts = { acik: 0, eslesti: 0, cozuldu: 0 };
      E.col('requests').forEach((r) => { if (counts[r.status] != null) counts[r.status]++; });
      return `${E.pageHead('Destek talepleri', 'Öğretmen sorusunu yazar, uygun mentor üstlenir. Açık talepler en eskisi önce listelenir.', `<button class="btn sun only-desk" data-act="newReq"${E.dis()}>${icon('plus')}Destek iste</button>`)}
        <div class="scroller" role="group" aria-label="Durum">${[['acik', 'Açık'], ['eslesti', 'Eşleşti'], ['cozuldu', 'Çözüldü'], ['benim', 'Benimkiler'], ['hepsi', 'Tümü']].map(([v, t]) => `<button class="chip" data-act="setf" data-key="st" data-val="${v}" aria-pressed="${st === v}">${t}${counts[v] != null ? ` <span class="n">${counts[v]}</span>` : ''}</button>`).join('')}</div>
        <div class="filters"><input type="search" data-k="rq" data-inp="filt" data-key="rq" placeholder="Taleplerde ara" aria-label="Ara" value="${esc(S.f.rq || '')}">
          <select data-chg="filt" data-key="tp" aria-label="Konu">${E.opts(E.topics(), tp, 'Tüm konular')}</select>
          <select data-chg="filt" data-key="lv" aria-label="Kademe">${E.opts(E.activeLevels(), lv, 'Tüm kademeler')}</select></div>
        ${l.length ? `<div class="list">${l.map(E.reqCard).join('')}</div>` : E.empty('Bu filtrede talep yok', 'Filtreyi değiştirin ya da yeni bir talep oluşturun.', `<button class="btn sm" data-act="newReq"${E.dis()}>Talep oluştur</button>`)}`;
    },
    actions: {
      newReq: (el) => reqForm({ topic: (el && el.dataset && el.dataset.topic) || '' }),
      editReq: (el) => { const r = E.getDoc('requests', el.dataset.id); if (r) reqForm({}, r); },
      goReqs: (el) => { S.f.st = el.dataset.val; E.go(S.p + '/talepler'); },
      claim: (el) => E.run(() => E.act('request/claim', { id: el.dataset.id }), 'Talep size atandı. Öğretmene haber verildi.', el),
      assign: (el) => E.run(() => E.act('request/assign', { id: el.dataset.id, mentor: Number(el.dataset.m) }), 'Mentor atandı.', el),
      solve: async (el) => { if (await E.confirmSheet('Talep çözüldü mü?', 'Talep kapatılır; gerekirse sonradan yeniden açılabilir.', 'Çözüldü')) E.run(() => E.act('request/solve', { id: el.dataset.id }), 'Talep çözüldü olarak işaretlendi.'); },
      release: async (el) => { if (await E.confirmSheet('Talebi bırakmak istiyor musunuz?', 'Talep yeniden açık havuza alınır ve diğer mentorlara haber verilir.', 'Bırak')) E.run(() => E.act('request/release', { id: el.dataset.id }), 'Talep açık havuza alındı.'); },
      reopen: (el) => E.run(() => E.act('request/reopen', { id: el.dataset.id }), 'Talep yeniden açıldı.', el),
      delReq: async (el) => {
        if (await E.confirmSheet('Talep silinsin mi?', 'Talep ve yazışmalar görünmez olur. Bu işlem geri alınamaz.', 'Sil', true)) {
          const ok = await E.run(() => E.remove('requests', el.dataset.id), 'Talep silindi.');
          if (ok) E.go(S.p + '/talepler');
        }
      },
    },
  });
})();
