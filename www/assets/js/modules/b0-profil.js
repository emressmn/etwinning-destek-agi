/* Profilim: hesap bilgileri, programdaki profil ve mentorluk başvurusu, güvenlik, hesabı silme. Aydınlatma metni sayfası. */
'use strict';
(function () {
  const E = window.ETD;
  const { $, $$, esc, S, icon } = E;

  E.def({
    id: 'profil', title: 'Profilim', icon: 'user', core: true, bottom: true,
    onShow() { if (!S.ui.push) E.refreshPushState(); },
    render() {
      const u = S.user;
      const m = E.mem(E.me()) || { profile: {}, mentor: 'none' };
      const p = m.profile || {};
      const ck = (k, v, arr, lab) => `<label><input type="checkbox" name="pf-${k}" value="${esc(v)}" data-k="pf-${k}-${esc(v)}"${(arr || []).includes(v) ? ' checked' : ''}> ${esc(lab)}</label>`;
      const mentorTag = m.mentor === 'approved' ? '<span class="tag t-eslesti">Onaylı mentor</span>' : m.mentor === 'pending' ? '<span class="tag t-acik">Mentorluk başvurusu onay bekliyor</span>' : '';
      return `${E.pageHead('Profilim', 'Kademe ve alan bilgileriniz eşleştirmede kullanılır.', mentorTag)}
        <div class="cols" style="margin-top:0">
        <section class="card"><h2>${esc(E.programName())} profili</h2>
          <form data-sub="saveProfile" style="margin-top:12px">
            <fieldset><legend>Kademe</legend><div class="chips">${E.activeLevels().map((l) => ck('lv', l.id, p.levels, l.name)).join('')}</div></fieldset>
            <fieldset><legend>Ders alanı</legend><div class="chips">${(E.cfg().areas || []).map((a) => ck('ar', a, p.areas, a)).join('')}</div></fieldset>
            <label class="f">Kısa tanıtım<textarea name="pf-bio" data-k="pf-bio" rows="3" placeholder="Deneyiminiz, yürüttüğünüz projeler">${esc(p.bio || '')}</textarea></label>
            <fieldset><legend>Mentorluk</legend>
              ${m.mentor === 'none' ? '<p class="muted small" style="margin-top:0">Deneyimliyseniz mentor olarak başvurabilirsiniz; yönetici onayladıktan sonra talepleri üstlenebilirsiniz.</p>' : ''}
              <p class="muted small" style="margin-top:0">${m.mentor === 'none' ? 'Uzmanlık alanlarınızı seçin:' : 'Yardımcı olabileceğiniz konular:'}</p>
              <div class="chips">${E.topics().filter((t) => t.id !== 'diger').map((t) => ck('ex', t.id, p.expertise, t.name)).join('')}</div>
              ${m.mentor === 'none' ? '<label class="check f" style="margin-top:12px"><input type="checkbox" name="pf-apply" data-k="pf-apply"> <span>Mentor olarak başvurmak istiyorum</span></label>' : ''}
            </fieldset>
            <div class="row wrap"><button class="btn pri" type="submit"${E.dis()}>Kaydet</button>${m.mentor !== 'none' ? `<button class="btn ghost danger" type="button" data-act="withdrawMentor"${E.dis()}>${m.mentor === 'pending' ? 'Başvuruyu geri çek' : 'Mentorluktan ayrıl'}</button>` : ''}</div>
          </form></section>
        <div class="stack">
          <section class="card"><h2>Hesap</h2>
            <form data-sub="saveAccount" style="margin-top:12px">
              <label class="f">Ad soyad<input name="a-name" data-k="a-name" value="${esc(u.name)}" required maxlength="120"></label>
              <label class="f">Okul<input name="a-school" data-k="a-school" value="${esc(u.school)}" required maxlength="190"></label>
              <label class="f">E-posta<input value="${esc(u.email)}" disabled></label>
              <label class="check f"><input type="checkbox" name="a-notify" data-k="a-notify"${u.notifyEmail ? ' checked' : ''}> <span>Önemli gelişmeleri e-postayla da bildir</span></label>
              <button class="btn pri" type="submit"${E.dis()}>Kaydet</button>
            </form></section>
          <section class="card"><h2>Bildirimler ve uygulama</h2><div class="menu-list" style="margin-top:6px">
            <a href="${E.link('bildirimler')}">${icon('bell')}<span>Bildirim ayarları</span><span class="muted small" style="margin-left:auto">${S.ui.push === 'on' ? 'Açık' : 'Kapalı'}</span></a>
            ${E.canInstall() ? `<button data-act="installApp">${icon('install')}<span>Uygulamayı ana ekrana ekle</span></button>` : (E.isStandalone() ? `<div class="muted small" style="padding:8px 10px">${icon('check')} Uygulama olarak kullanıyorsunuz.</div>` : '')}
          </div></section>
          <section class="card"><h2>Güvenlik</h2><div class="menu-list" style="margin-top:6px">
            <button data-act="changePw">${icon('lock')}<span>Şifre değiştir</span></button>
            <a href="${E.link('gizlilik')}">${icon('shield')}<span>Aydınlatma metni</span></a>
            <button data-act="logout">${icon('logout')}<span>Çıkış yap</span></button>
            <button data-act="deleteAccount" class="danger" style="color:var(--red)">${icon('trash')}<span>Hesabımı sil</span></button>
          </div></section>
        </div></div>`;
    },
    actions: {
      saveProfile: async (f) => {
        const g = (n) => $$(`input[name="${n}"]:checked`, f).map((i) => i.value);
        const apply = !!($('input[name="pf-apply"]', f) || {}).checked;
        const body = { p: S.p, levels: g('pf-lv'), areas: g('pf-ar'), expertise: g('pf-ex'), bio: $('[name="pf-bio"]', f).value.trim(), mentor: apply ? 'apply' : '' };
        if (apply && !body.expertise.length) return E.toast('Mentorluk için en az bir uzmanlık konusu seçin.');
        const ok = await E.run(() => E.api('member/profile', body), apply ? 'Kaydedildi. Mentorluk başvurunuz yöneticiye iletildi.' : 'Profil kaydedildi.', f.querySelector('[type=submit]'));
        if (ok) E.sync();
      },
      withdrawMentor: async () => {
        if (!(await E.confirmSheet('Mentorluktan ayrılmak istiyor musunuz?', 'Üstlendiğiniz talepler size atanmış olarak kalır; yöneticiniz gerekirse başka mentora aktarır.', 'Ayrıl', true))) return;
        const m = E.mem(E.me()) || { profile: {} };
        const p = m.profile || {};
        const ok = await E.run(() => E.api('member/profile', { p: S.p, levels: p.levels || [], areas: p.areas || [], expertise: p.expertise || [], bio: p.bio || '', mentor: 'withdraw' }), 'Mentorluk kaydınız kaldırıldı.');
        if (ok) E.sync();
      },
      saveAccount: async (f) => {
        const body = { name: $('[name="a-name"]', f).value.trim(), school: $('[name="a-school"]', f).value.trim(), notifyEmail: $('[name="a-notify"]', f).checked };
        const r = await E.run(() => E.api('auth/account', body), 'Hesap bilgileri kaydedildi.', f.querySelector('[type=submit]'));
        if (r && r.user) { S.user = r.user; E.lsSet('etd_me', Object.assign(E.lsGet('etd_me') || {}, { user: r.user })); E.sync(); }
      },
      changePw: () => E.openForm({
        title: 'Şifre değiştir',
        intro: 'Değiştirdiğinizde diğer cihazlardaki oturumlarınız kapanır.',
        fields: [
          { id: 'cur', label: 'Mevcut şifre', type: 'password', req: true },
          { id: 'pw', label: 'Yeni şifre', type: 'password', req: true, hint: 'En az 8 karakter' },
          { id: 'pw2', label: 'Yeni şifre (tekrar)', type: 'password', req: true },
        ],
        submit: async (v) => {
          if (v.pw.length < 8) throw new Error('Yeni şifre en az 8 karakter olmalı.');
          if (v.pw !== v.pw2) throw new Error('Yeni şifreler birbirini tutmuyor.');
          await E.api('auth/password', { current: v.cur, password: v.pw });
          E.toast('Şifreniz değiştirildi.');
        },
      }),
      deleteAccount: () => E.openForm({
        title: 'Hesabımı sil',
        intro: 'Adınız, e-postanız, okul bilginiz, profiliniz ve kalite etiketi değerlendirmeniz silinir. Yazdığınız talepler ve yanıtlar “Silinmiş kullanıcı” adıyla kalır. Bu işlem geri alınamaz.',
        fields: [{ id: 'pw', label: 'Onaylamak için şifreniz', type: 'password', req: true }],
        submitLabel: 'Hesabımı kalıcı olarak sil',
        submit: async (v) => {
          await E.api('auth/delete', { password: v.pw });
          await E.idb.clear();
          E.lsSet('etd_me', null);
          location.hash = '#/giris';
          location.reload();
        },
      }),
    },
  });

  E.def({
    id: 'gizlilik', title: 'Aydınlatma metni', icon: 'shield', system: true,
    render() {
      return `${E.pageHead('Aydınlatma metni', '')}<section class="card"><div class="body-text">${E.txt((S.site && S.site.privacy) || 'Aydınlatma metni henüz eklenmedi.')}</div></section>`;
    },
  });
})();
