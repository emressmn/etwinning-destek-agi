/* Pano: talep akışı, mentor iş yükü, duyurular, kişiye özel talepler ve son iyi örnekler. */
'use strict';
(function () {
  const E = window.ETD;
  const { esc, S, icon } = E;

  function workload() {
    const ms = E.mentorStats().sort((a, b) => b.active - a.active || b.solved - a.solved);
    if (!ms.length) return E.empty('Henüz onaylı mentor yok', 'Mentorlar Profilim sayfasından başvurur, yönetici Yönetim bölümünden onaylar.');
    const avg = ms.reduce((s, m) => s + m.active, 0) / ms.length;
    const mx = Math.max(1, ...ms.map((m) => m.active + m.solved));
    return `<div class="wl">${ms.slice(0, 8).map((m) => {
      const tag = m.active > avg + 1.5 ? '<span class="tag t-hi">Yoğun</span>' : m.active === 0 ? '<span class="tag t-ok">Müsait</span>' : '';
      return `<div class="wr"><div class="wn">${E.avatar(m.id)}<span>${esc(E.nm(m.id))}</span>${tag}</div><div class="wb" role="img" aria-label="${m.active} aktif, ${m.solved} çözülen"><i class="a" style="width:${(m.active / mx) * 100}%"></i><i class="s" style="width:${(m.solved / mx) * 100}%"></i></div><div class="wv"><b>${m.active}</b> aktif · ${m.solved} çözülen</div></div>`;
    }).join('')}</div>
    <div class="legend"><span><i style="background:var(--brand)"></i>Aktif talep</span><span><i style="background:color-mix(in srgb,var(--green) 55%,transparent)"></i>Çözülen</span><span>Ortalama aktif: ${avg.toFixed(1)}</span></div>`;
  }

  function annMini() {
    if (!E.modEnabled('duyurular')) return '';
    const t = E.todayT();
    const ann = E.col('announcements');
    const ev = ann.filter((a) => a.kind === 'etkinlik' && E.pDate(a.date) >= t).sort((a, b) => E.pDate(a.date) - E.pDate(b.date));
    const rest = ann.filter((a) => !(a.kind === 'etkinlik' && E.pDate(a.date) >= t)).sort((a, b) => (b.pinned ? 1 : 0) - (a.pinned ? 1 : 0) || b.createdAt - a.createdAt);
    const list = ev.slice(0, 2).concat(rest).slice(0, 4);
    const body = list.length ? `<div class="list">${list.map((a) => `<a class="item${a.pinned ? ' pin' : ''}" href="${E.link('duyurular')}"><div class="meta">${a.kind === 'etkinlik' ? `<span class="tag t-sun">${icon('calendar')} ${a.date ? esc(E.fmtD(E.pDate(a.date))) : 'Etkinlik'}</span>` : '<span class="tag">Duyuru</span>'}${a.pinned ? '<span>Sabitlendi</span>' : ''}</div><h3>${esc(a.title)}</h3></a>`).join('')}</div>`
      : E.empty('Duyuru yok', 'Yönetici duyuru ve etkinlikleri buradan paylaşır.');
    return `<section class="card"><div class="row between"><h2>Duyurular ve etkinlikler</h2><a class="lnk" href="${E.link('duyurular')}">Tümü</a></div><div style="margin-top:12px">${body}</div></section>`;
  }

  function levelText() {
    const act = E.activeLevels();
    if (act.length === E.levels().length) return 'Tüm kademeler';
    const names = act.map((l) => l.name.toLocaleLowerCase('tr-TR'));
    let list = names.join(', ');
    try { list = new Intl.ListFormat('tr', { type: 'conjunction' }).format(names); } catch (e) { /* eski tarayıcı */ }
    return 'Pilot: ' + list;
  }

  E.def({
    id: 'pano', title: 'Pano', icon: 'home', core: true, order: 1,
    onShow() {
      if (E.isAdmin() && S.online) {
        E.api('admin/stats', undefined, { query: { p: S.p } }).then((r) => { S.ui.stats = r; E.render(); }).catch(() => {});
      }
    },
    render() {
      const R = E.col('requests');
      const c = { acik: 0, eslesti: 0, cozuldu: 0 };
      R.forEach((r) => { if (c[r.status] != null) c[r.status]++; });
      const open = R.filter((r) => r.status === 'acik').sort((a, b) => a.createdAt - b.createdAt);
      const oldest = open[0] ? Math.floor((E.now() - open[0].createdAt) / E.DAY) : 0;
      const mx = Math.max(1, c.acik, c.eslesti, c.cozuldu);
      const st = (k, l, d) => `<a class="stage st-${k}" href="${E.link('talepler')}" data-act="goReqs" data-val="${k}"><div class="sn">${c[k]}</div><div class="sl">${l}</div><div class="sd">${d}</div><div class="sbar"><i style="width:${Math.round((c[k] / mx) * 100)}%"></i></div></a>`;
      const arr = '<svg class="arr" viewBox="0 0 34 22" aria-hidden="true"><path d="M3 11h26M22 4l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
      const me = E.me();
      const mentor = E.isMentor(me);
      let mine = mentor ? open.filter((r) => r.author !== me && E.suggest(r).some((m) => m.id === me && m.sc > 0)) : R.filter((r) => r.author === me && r.status !== 'cozuldu');
      if (mentor && !mine.length) mine = open.filter((r) => r.author !== me);
      if (mentor) mine = R.filter((r) => r.mentor === me && r.status === 'eslesti').concat(mine);
      const cfg = E.cfg();
      const first = (S.user.name || '').split(' ')[0];
      const stats = S.ui.stats;
      const pendUsers = E.isAdmin() && stats ? stats.pending : 0;
      const pendMentors = E.isAdmin() ? E.members().filter((m) => m.mentor === 'pending').length : 0;
      const waiting = [pendUsers ? `${pendUsers} yeni kayıt` : '', pendMentors ? `${pendMentors} mentorluk başvurusu` : ''].filter(Boolean).join(' ve ');
      const adminNote = waiting ? `<div class="banner warn"><span>${icon('users')} ${waiting} onayınızı bekliyor.</span><a class="btn sm" href="${E.link('yonetim')}">İncele</a></div>` : '';
      const mailNote = E.isSuper() && S.mailProblem ? `<div class="banner warn"><span>${icon('mail')} E-posta gönderimi kapalı: ${esc(S.mailProblem)}</span><button class="btn sm" data-act="openTab" data-tab="site">Ayarla</button></div>` : '';
      const mentorNote = '';
      const posts = E.col('posts').sort((a, b) => b.createdAt - a.createdAt).slice(0, 3);

      return `${adminNote}${mailNote}${mentorNote}
        <div class="ph"><div><h1>Merhaba ${esc(first)}</h1><p class="lede">${esc(cfg.welcome || levelText())} · ${E.mentorStats().length} onaylı mentor</p></div>
        ${E.modEnabled('talepler') ? `<button class="btn sun only-desk" data-act="newReq"${E.dis()}>${icon('plus')}Destek iste</button>` : ''}</div>
        ${E.modEnabled('talepler') ? `<section class="flow" aria-label="Talep akışı">${st('acik', 'Açık talep', open.length ? (oldest ? `Mentor bekliyor · en eskisi ${oldest} gündür` : 'Mentor bekliyor · bugün açıldı') : 'Bekleyen talep yok')}${arr}${st('eslesti', 'Eşleşti', 'Mentorla çalışılıyor')}${arr}${st('cozuldu', 'Çözüldü', 'Tamamlanan destek')}</section>` : ''}
        <div class="cols">
          ${E.modEnabled('talepler') ? `<section class="card"><div class="row between"><h2>${mentor ? 'Size uygun talepler' : 'Taleplerim'}</h2><a class="lnk" href="${E.link('talepler')}">Tümü</a></div><div style="margin-top:12px">${mine.length ? `<div class="list">${mine.slice(0, 4).map(E.reqCard).join('')}</div>` : E.empty(mentor ? 'Açık talep yok' : 'Henüz talebiniz yok', mentor ? 'Yeni talepler geldiğinde burada görünür.' : 'Takıldığınız konuyu yazın; uygun mentor üstlensin.', mentor ? '' : `<button class="btn sm" data-act="newReq"${E.dis()}>Talep oluştur</button>`)}</div></section>` : ''}
          ${annMini()}
        </div>
        <div class="cols">
          ${E.modEnabled('mentorlar') ? `<section class="card"><div class="row between"><h2>Mentor iş yükü</h2><a class="lnk" href="${E.link('mentorlar')}">Mentorlar</a></div><div style="margin-top:12px">${workload()}</div></section>` : ''}
          ${E.modEnabled('ornekler') ? `<section class="card"><div class="row between"><h2>Son iyi örnekler</h2><a class="lnk" href="${E.link('ornekler')}">Tümü</a></div><div style="margin-top:12px">${posts.length ? `<div class="list">${posts.map((p) => `<a class="item" href="${E.link('ornekler')}"><div class="meta"><span class="tag">${esc(E.lvName(p.level))}</span>${p.area ? `<span>${esc(p.area)}</span>` : ''}</div><h3>${esc(p.title)}</h3><div class="meta">${esc(E.nm(p.author))} · ${E.ago(p.createdAt)}</div></a>`).join('')}</div>` : E.empty('Henüz paylaşım yok', 'Tamamlanan projeler İyi örnekler bölümünde paylaşılır.')}</div></section>` : ''}
        </div>`;
    },
  });
})();
