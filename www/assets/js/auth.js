/* Giriş, kayıt, şifre yenileme ve e-posta doğrulama ekranları. */
'use strict';
(function () {
  const E = window.ETD;
  const { $, esc, S, icon } = E;

  const siteName = () => (S.site && S.site.name) || (S.boot && S.boot.site) || 'Destek Ağı';
  const activePrograms = () => ((S.site && S.site.programs) || []).filter((p) => p.active);

  /* Logodaki yıldızlardan esinlenen arka plan: birkaç sarı yıldız ve lavanta bir yay. */
  function stars() {
    const star = (cx, cy, R, rot = -18) => {
      const pts = [];
      for (let i = 0; i < 10; i++) {
        const a = (Math.PI / 5) * i + (rot * Math.PI) / 180 - Math.PI / 2;
        const rr = i % 2 ? R * 0.5 : R;
        pts.push((cx + rr * Math.cos(a)).toFixed(1) + ',' + (cy + rr * Math.sin(a)).toFixed(1));
      }
      return `<polygon points="${pts.join(' ')}" stroke-linejoin="round" stroke-width="${(R * 0.18).toFixed(1)}"/>`;
    };
    return `<svg class="bg" viewBox="0 0 400 300" aria-hidden="true" preserveAspectRatio="xMaxYMax meet">
      <circle cx="330" cy="310" r="210" fill="none" stroke="#8279a1" stroke-width="26" opacity=".3"/>
      <g fill="var(--accent)" stroke="var(--accent)" opacity=".92">${star(110, 70, 18)}${star(190, 34, 11, 8)}${star(262, 82, 24, -30)}${star(318, 150, 14, 12)}${star(352, 236, 20, -8)}${star(214, 150, 8)}</g></svg>`;
  }
  function hero() {
    const p = activePrograms()[0] || {};
    const logo = E.logoImg(p, 'hero-logo');
    return `<section class="auth-hero">
      ${stars()}
      ${logo || `<svg class="mark" viewBox="0 0 46 34" aria-hidden="true"><circle cx="17" cy="17" r="13" fill="none" stroke="var(--accent)" stroke-width="4"/><circle cx="29" cy="17" r="13" fill="none" stroke="#fff" stroke-width="4"/></svg>`}
      <h1>${esc(logo ? (p.logoTitle || 'Destek Ağı') : siteName())}</h1>
      <p>${esc(p.tagline || 'Öğretmen ve mentor buluşma noktası')}</p>
      <ul>
        <li>${icon('chat')}<span>Takıldığınız konuyu yazın, uygun mentor üstlensin.</span></li>
        <li>${icon('globe')}<span>Yabancı ve Türkiye’den ortak okul bulun.</span></li>
        <li>${icon('award')}<span>Kalite etiketi başvurunuzu adım adım hazırlayın.</span></li>
        <li>${icon('install')}<span>Telefonunuza uygulama olarak kurun, bildirimleri kaçırmayın.</span></li>
      </ul>
      <a class="hero-tour" href="tanitim">${icon('right')}<span>Neler yapabilirsiniz? Tanıtımı izleyin</span></a>
      ${p.logoNote || credit() ? `<p class="hero-note only-desk">${esc(p.logoNote || '')}${credit() ? `<span class="credit">${esc(credit())}</span>` : ''}</p>` : ''}
    </section>`;
  }
  function credit() { return (S.site && S.site.credit) || ''; }
  function note() {
    const p = activePrograms()[0] || {};
    return p.logoNote || credit() ? `<p class="auth-note only-phone">${esc(p.logoNote || '')}${credit() ? `<span class="credit">${esc(credit())}</span>` : ''}</p>` : '';
  }

  const pwField = (id, label, auto, hint = '') => `<label class="f" for="${id}">${esc(label)}${hint ? ` <small>${esc(hint)}</small>` : ''}<span class="pw-wrap"><input id="${id}" type="password" autocomplete="${auto}" required minlength="8"><button type="button" data-act="togglePw" data-for="${id}" aria-label="Şifreyi göster">${icon('eye')}</button></span></label>`;

  function shell(app, inner) {
    app.innerHTML = `<div class="auth">${hero()}<main class="auth-main"><div class="auth-card">${inner}</div>${note()}</main></div>`;
    applyAuthTheme();
    const f = $('form', app);
    if (f && window.matchMedia('(min-width:900px)').matches) { const i = $('input', f); if (i) i.focus(); }
  }
  function applyAuthTheme() {
    const p = activePrograms()[0];
    const c = (p && p.colors) || {};
    if (c.brand) document.documentElement.style.setProperty('--brand-base', c.brand);
    if (c.accent) document.documentElement.style.setProperty('--accent', c.accent);
  }
  function status(app, ic, title, text, extra = '') {
    shell(app, `<div class="status-card"><div class="big">${icon(ic)}</div><h2>${esc(title)}</h2><p class="muted">${esc(text)}</p>${extra}</div>`);
  }
  const errBox = '<p class="ferr" hidden role="alert"></p>';
  function showErr(form, msg) { const e = $('.ferr', form); e.textContent = msg; e.hidden = false; }

  function renderAuth(app, parts) {
    const [page, arg] = parts;
    document.title = siteName();
    if (page === 'kayit') return registerView(app);
    if (page === 'sifre-unuttum') return forgotView(app);
    if (page === 'sifre-yenile') return resetView(app, arg || '');
    if (page === 'dogrulama') return verifyView(app, arg || '');
    if (page === 'gizlilik') return privacyView(app);
    return loginView(app);
  }

  function loginView(app) {
    const prev = S.ui.loginEmail || '';
    shell(app, `<h2>Giriş yapın</h2><p class="sub">Hesabınızla devam edin.</p>
      <form data-sub="login" novalidate>
        <label class="f" for="l_email">E-posta<input id="l_email" type="email" inputmode="email" autocomplete="username" autocapitalize="off" value="${esc(prev)}" required></label>
        ${pwField('l_pw', 'Şifre', 'current-password')}
        <div class="row between" style="margin:-4px 0 14px"><label class="check"><input type="checkbox" id="l_rem" checked> <span>Beni hatırla</span></label><a href="#/sifre-unuttum">Şifremi unuttum</a></div>
        ${errBox}
        <button class="btn pri block" type="submit">Giriş yap</button>
      </form>
      <p class="auth-alt">Hesabınız yok mu? <a href="#/kayit">Kayıt olun</a></p>`);
  }

  function registerView(app) {
    const progs = activePrograms();
    const one = progs.length === 1;
    shell(app, `<h2>Kayıt olun</h2><p class="sub">${S.site && S.site.registration === 'open' ? 'Kaydınız hemen açılır.' : 'Kaydınız yönetici onayından sonra açılır.'}</p>
      <form data-sub="register" novalidate>
        <label class="f" for="r_name">Ad soyad<input id="r_name" autocomplete="name" required maxlength="120"></label>
        <label class="f" for="r_email">E-posta<input id="r_email" type="email" inputmode="email" autocomplete="email" autocapitalize="off" required></label>
        <label class="f" for="r_school">Görev yaptığınız okul<input id="r_school" autocomplete="organization" required maxlength="190"></label>
        ${one ? `<input type="hidden" id="r_prog" value="${esc(progs[0].id)}">` : `<label class="f" for="r_prog">Program<select id="r_prog">${E.opts(progs.map((p) => ({ id: p.id, name: p.short || p.name })), '')}</select></label>`}
        ${pwField('r_pw', 'Şifre', 'new-password', 'En az 8 karakter')}
        <label class="check f"><input type="checkbox" id="r_consent"> <span><a href="#/gizlilik">Aydınlatma metnini</a> okudum ve kişisel verilerimin bu kapsamda işlenmesini kabul ediyorum.</span></label>
        ${errBox}
        <button class="btn pri block" type="submit">Kayıt ol</button>
      </form>
      <p class="auth-alt">Zaten hesabınız var mı? <a href="#/giris">Giriş yapın</a></p>`);
  }

  function forgotView(app) {
    shell(app, `<h2>Şifrenizi mi unuttunuz?</h2><p class="sub">E-posta adresinizi yazın; yeni şifre belirleme bağlantısı gönderelim.</p>
      <form data-sub="forgot" novalidate>
        <label class="f" for="fg_email">E-posta<input id="fg_email" type="email" inputmode="email" autocomplete="username" autocapitalize="off" value="${esc(S.ui.loginEmail || '')}" required></label>
        ${errBox}
        <button class="btn pri block" type="submit">Bağlantı gönder</button>
      </form>
      <p class="auth-alt"><a href="#/giris">Girişe dön</a></p>`);
  }

  function resetView(app, token) {
    shell(app, `<h2>Yeni şifre belirleyin</h2><p class="sub">Yeni şifreniz en az 8 karakter olmalı.</p>
      <form data-sub="reset" data-token="${esc(token)}" novalidate>
        ${pwField('rs_pw', 'Yeni şifre', 'new-password')}
        ${pwField('rs_pw2', 'Yeni şifre (tekrar)', 'new-password')}
        ${errBox}
        <button class="btn pri block" type="submit">Şifreyi kaydet</button>
      </form>`);
  }

  function verifyView(app, state) {
    if (state === 'tamam') return status(app, 'check', 'E-postanız doğrulandı', 'Artık giriş yapabilirsiniz.', '<a class="btn pri" href="#/giris">Giriş yap</a>');
    if (state === 'onay') return status(app, 'hourglass', 'E-postanız doğrulandı', 'Hesabınız yönetici onayından sonra açılacak. Onaylanınca e-posta ile haber vereceğiz.', '<a class="btn" href="#/giris">Girişe dön</a>');
    return status(app, 'x', 'Bağlantı geçersiz', 'Doğrulama bağlantısının süresi dolmuş ya da daha önce kullanılmış.', '<a class="btn" href="#/giris">Girişe dön</a>');
  }

  function privacyView(app) {
    const t = (S.site && S.site.privacy) || 'Aydınlatma metni henüz eklenmedi.';
    shell(app, `<a class="back" href="#/${S.user ? '' : 'kayit'}">${icon('back')}<span>Geri</span></a><h2>Aydınlatma metni</h2><div class="body-text small" style="margin-top:12px">${E.txt(t)}</div>`);
  }

  /** Hiçbir programa üye olmayan kullanıcı için. */
  function renderJoin(app) {
    const progs = activePrograms();
    app.innerHTML = `<div class="auth">${hero()}<main class="auth-main"><div class="auth-card">
      <h2>Bir programa katılın</h2><p class="sub">Hesabınız açık ama henüz bir programa üye değilsiniz.</p>
      <div class="menu-list">${progs.map((p) => `<button data-act="joinProgram" data-id="${esc(p.id)}">${icon('plus')}<span>${esc(p.short || p.name)}${p.tagline ? `<br><small class="muted" style="font-weight:400">${esc(p.tagline)}</small>` : ''}</span></button>`).join('') || '<p class="muted">Şu an katılıma açık program yok.</p>'}</div>
      <p class="auth-alt"><button class="lnk" data-act="logout">Çıkış yap</button></p></div></main></div>`;
  }

  /* ---- İşlemler ---- */
  async function afterLogin() {
    await E.refreshMe();
    const want = E.lsGet('etd_last_program');
    const p = S.memberships.some((m) => m.program === want) ? want : (S.memberships[0] || {}).program;
    if (p) { await E.loadProgram(p); E.go(p + '/pano'); } else E.render();
    E.afterLoginHooks && E.afterLoginHooks();
  }

  Object.assign(E.ACT, {
    togglePw: (el) => {
      const i = document.getElementById(el.dataset.for);
      if (!i) return;
      const show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      el.innerHTML = icon(show ? 'eyeoff' : 'eye');
      el.setAttribute('aria-label', show ? 'Şifreyi gizle' : 'Şifreyi göster');
    },
    login: async (f) => {
      const email = $('#l_email', f).value.trim();
      const password = $('#l_pw', f).value;
      S.ui.loginEmail = email;
      if (!email || !password) return showErr(f, 'E-posta ve şifrenizi yazın.');
      const b = $('[type=submit]', f); b.disabled = true;
      try {
        if (!S.csrf) await E.refreshMe();
        await E.api('auth/login', { email, password, remember: $('#l_rem', f).checked }, { noAuthRedirect: true });
        await afterLogin();
      } catch (e) {
        showErr(f, e.message);
      } finally { if (b.isConnected) b.disabled = false; }
    },
    register: async (f) => {
      const v = { name: $('#r_name', f).value.trim(), email: $('#r_email', f).value.trim(), school: $('#r_school', f).value.trim(), program: $('#r_prog', f).value, password: $('#r_pw', f).value, consent: $('#r_consent', f).checked };
      if (!v.name || !v.email || !v.school) return showErr(f, 'Ad soyad, e-posta ve okul bilgisi gerekli.');
      if (v.password.length < 8) return showErr(f, 'Şifre en az 8 karakter olmalı.');
      if (!v.consent) return showErr(f, 'Devam etmek için aydınlatma metnini onaylayın.');
      const b = $('[type=submit]', f); b.disabled = true;
      try {
        const r = await E.api('auth/register', v, { noAuthRedirect: true });
        S.ui.loginEmail = v.email;
        const app = $('#app');
        if (r.status === 'active') return afterLogin();
        if (r.status === 'verify') return status(app, 'mail', 'E-postanızı kontrol edin', `${v.email} adresine bir doğrulama bağlantısı gönderdik. Bağlantıya tıklayınca kaydınız tamamlanır.`, `<button class="btn" data-act="resendVerify" data-email="${esc(v.email)}">Bağlantıyı yeniden gönder</button>`);
        return status(app, 'hourglass', 'Kaydınız alındı', 'Hesabınız yönetici onayından sonra açılacak. Onaylanınca e-posta ile haber vereceğiz.', '<a class="btn" href="#/giris">Girişe dön</a>');
      } catch (e) {
        showErr(f, e.message);
      } finally { if (b.isConnected) b.disabled = false; }
    },
    resendVerify: async (el) => {
      try { await E.api('auth/resend-verify', { email: el.dataset.email }); E.toast('Bağlantı yeniden gönderildi.'); } catch (e) { E.toast(e.message); }
    },
    forgot: async (f) => {
      const email = $('#fg_email', f).value.trim();
      if (!email) return showErr(f, 'E-posta adresinizi yazın.');
      const b = $('[type=submit]', f); b.disabled = true;
      try {
        const r = await E.api('auth/forgot', { email }, { noAuthRedirect: true });
        if (r.mail === false) return status($('#app'), 'mail', 'E-posta gönderimi henüz açık değil', `Şifre yenileme bağlantısını şimdilik yöneticiniz oluşturabilir. Yöneticinize${S.site && S.site.contact ? ' (' + S.site.contact + ')' : ''} yazın; size tek kullanımlık bir bağlantı iletsin.`, '<a class="btn" href="#/giris">Girişe dön</a>');
        status($('#app'), 'mail', 'E-postanızı kontrol edin', 'Bu adrese kayıtlı bir hesap varsa şifre yenileme bağlantısı gönderdik. Bağlantı 2 saat geçerlidir. E-posta gelmezse yöneticinizden şifre yenileme bağlantısı isteyebilirsiniz.', '<a class="btn" href="#/giris">Girişe dön</a>');
      } catch (e) { showErr(f, e.message); } finally { if (b.isConnected) b.disabled = false; }
    },
    reset: async (f) => {
      const a = $('#rs_pw', f).value;
      const b2 = $('#rs_pw2', f).value;
      if (a.length < 8) return showErr(f, 'Şifre en az 8 karakter olmalı.');
      if (a !== b2) return showErr(f, 'Şifreler birbirini tutmuyor.');
      const b = $('[type=submit]', f); b.disabled = true;
      try {
        const r = await E.api('auth/reset', { token: f.dataset.token, password: a }, { noAuthRedirect: true });
        if (r.status === 'active') { E.toast('Şifreniz değiştirildi.'); return afterLogin(); }
        status($('#app'), 'check', 'Şifreniz değiştirildi', 'Hesabınız onaylandığında yeni şifrenizle giriş yapabilirsiniz.', '<a class="btn" href="#/giris">Girişe dön</a>');
      } catch (e) { showErr(f, e.message); } finally { if (b.isConnected) b.disabled = false; }
    },
  });

  Object.assign(E, { renderAuth, renderJoin, afterLogin });
})();
