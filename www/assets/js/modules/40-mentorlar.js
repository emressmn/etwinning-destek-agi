/* Mentorlar: uzmanlık, kademe ve güncel iş yüküyle onaylı mentorlar; müsait olanlar önce. */
'use strict';
(function () {
  const E = window.ETD;
  const { esc, S, icon } = E;

  E.def({
    id: 'mentorlar', title: 'Mentorlar', icon: 'users', order: 4,
    render() {
      const ms = E.mentorStats().sort((a, b) => a.active - b.active || b.solved - a.solved);
      const lv = S.f.mlv || '';
      const tp = S.f.mtp || '';
      const l = ms.filter((m) => { const p = m.p.profile || {}; return (!lv || (p.levels || []).includes(lv)) && (!tp || (p.expertise || []).includes(tp)); });
      const mine = (E.mem(E.me()) || {}).mentor;
      const head = E.pageHead('Mentorlar', 'Uzmanlık alanları ve güncel iş yükleriyle onaylı mentorlar. Yük dengesi için müsait mentorlar önce gösterilir.',
        mine === 'none' ? `<a class="btn" href="${E.link('profil')}">Mentor olarak başvur</a>` : mine === 'pending' ? '<span class="tag t-acik">Başvurunuz onay bekliyor</span>' : '');
      return `${head}
        <div class="filters"><select data-chg="filt" data-key="mlv" aria-label="Kademe">${E.opts(E.activeLevels(), lv, 'Tüm kademeler')}</select><select data-chg="filt" data-key="mtp" aria-label="Uzmanlık">${E.opts(E.topics(), tp, 'Tüm uzmanlıklar')}</select></div>
        ${l.length ? `<div class="grid-cards">${l.map((m) => {
          const p = m.p.profile || {};
          const b = E.badges(m);
          return `<article class="card stack" style="gap:10px"><div class="person">${E.avatar(m.id, 'lg')}<div><h3>${esc(E.nm(m.id))}</h3><div class="meta">${esc(m.p.school || '')}</div></div></div>
            ${b.length ? `<div class="chips">${b.map((x) => `<span class="tag t-sun">${esc(x)}</span>`).join('')}</div>` : ''}
            <div class="stats" style="grid-template-columns:1fr 1fr"><div class="stat"><b>${m.active}</b><span>aktif</span></div><div class="stat"><b>${m.solved}</b><span>çözülen</span></div></div>
            <div class="meta">${(p.levels || []).map((x) => `<span class="tag">${esc(E.lvName(x))}</span>`).join('')}</div>
            <div class="small"><b>Uzmanlık:</b> ${esc((p.expertise || []).map(E.tpName).join(', ') || 'Belirtilmedi')}</div>
            ${(p.areas || []).length ? `<div class="small muted">${esc(p.areas.join(', '))}</div>` : ''}${p.bio ? `<p class="small">${esc(p.bio)}</p>` : ''}</article>`;
        }).join('')}</div>`
        : E.empty(ms.length ? 'Bu filtrede mentor yok' : 'Henüz onaylı mentor yok', 'Mentorlar Profilim sayfasından başvurur; yönetici Yönetim bölümünden onaylar.')}
        <section class="card" style="margin-top:16px"><h2>Rozetler nasıl kazanılır?</h2><p class="small muted">Rozetler yarış için değil, emeği görünür kılmak için verilir.</p>
          <div class="scroll"><table style="margin-top:8px"><tbody>
            <tr><td><span class="tag t-sun">İlk destek</span></td><td>1 çözülmüş talep</td></tr>
            <tr><td><span class="tag t-sun">Yol gösterici</span></td><td>5 çözülmüş talep</td></tr>
            <tr><td><span class="tag t-sun">Usta mentor</span></td><td>15 çözülmüş talep</td></tr>
            <tr><td><span class="tag t-sun">Çok yönlü</span></td><td>3 farklı konuda çözülmüş talep</td></tr>
          </tbody></table></div></section>`;
    },
  });
})();
