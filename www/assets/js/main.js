/* Açılış, telefon uygulaması özellikleri (kurulum, çevrimdışı, güncelleme, anlık bildirim), menü ve oturum işlemleri. */
'use strict';
(function () {
  const E = window.ETD;
  const { $, esc, S, icon, ACT } = E;

  /* ---------------- Telefon uygulaması: kurulum ---------------- */
  let deferredPrompt = null;
  const isStandalone = () => window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  const isIOS = () => /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const canInstall = () => !isStandalone() && (!!deferredPrompt || isIOS());

  window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); deferredPrompt = e; E.render(); });
  window.addEventListener('appinstalled', () => { deferredPrompt = null; E.toast('Uygulama ana ekranınıza eklendi.'); E.render(); });

  async function installApp() {
    if (deferredPrompt) {
      deferredPrompt.prompt();
      try { await deferredPrompt.userChoice; } catch (e) { /* yok */ }
      deferredPrompt = null;
      E.render();
      return;
    }
    if (isIOS()) {
      E.openSheet(`<h2>iPhone’a kurulum</h2><p class="muted">Uygulamayı ana ekranınıza eklemek için Safari’de şu adımları izleyin:</p>
        <div class="ios-steps"><div>${icon('share')}<span>Ekranın altındaki <b>Paylaş</b> simgesine dokunun.</span></div><div>${icon('addbox')}<span>Listeden <b>Ana Ekrana Ekle</b>’yi seçin.</span></div><div>${icon('check')}<span>Sağ üstteki <b>Ekle</b>’ye dokunun.</span></div></div>
        <p class="muted small">Kurduktan sonra uygulamayı ana ekrandaki simgeden açın; bildirimler yalnızca bu şekilde çalışır.</p>
        <div class="sheet-actions"><button class="btn pri" data-act="closeSheet">Anladım</button></div>`, { label: 'iPhone’a kurulum' });
      return;
    }
    E.openSheet(`<h2>Uygulamayı kurun</h2><p class="muted">Tarayıcınızın menüsünden <b>Uygulamayı yükle</b> ya da <b>Ana ekrana ekle</b> seçeneğini kullanın.</p><div class="sheet-actions"><button class="btn pri" data-act="closeSheet">Tamam</button></div>`, { label: 'Uygulamayı kurun' });
  }

  /* ---------------- Anlık bildirimler ---------------- */
  const pushSupported = () => 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && !!S.vapid;
  function b64ToU8(b64) {
    const pad = '='.repeat((4 - (b64.length % 4)) % 4);
    const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(raw, (c) => c.charCodeAt(0));
  }
  async function pushState() {
    if (!pushSupported()) return isIOS() && !isStandalone() ? 'ios-install' : 'unsupported';
    if (Notification.permission === 'denied') return 'denied';
    try {
      const reg = await navigator.serviceWorker.ready;
      const sub = await reg.pushManager.getSubscription();
      return sub && Notification.permission === 'granted' ? 'on' : 'off';
    } catch (e) { return 'off'; }
  }
  async function enablePush() {
    if (!pushSupported()) throw new Error(isIOS() && !isStandalone() ? 'iPhone’da bildirimler için önce uygulamayı ana ekrana ekleyin.' : 'Bu tarayıcı bildirimleri desteklemiyor.');
    const perm = await Notification.requestPermission();
    if (perm !== 'granted') throw new Error('Bildirim izni verilmedi. Tarayıcı ayarlarından açabilirsiniz.');
    const reg = await navigator.serviceWorker.ready;
    let sub = await reg.pushManager.getSubscription();
    if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64ToU8(S.vapid) });
    await E.api('push/subscribe', { subscription: sub.toJSON() });
    S.ui.push = 'on';
  }
  async function disablePush() {
    try {
      const reg = await navigator.serviceWorker.ready;
      const sub = await reg.pushManager.getSubscription();
      if (sub) {
        await E.api('push/unsubscribe', { endpoint: sub.endpoint }).catch(() => {});
        await sub.unsubscribe();
      }
    } catch (e) { /* yok */ }
    S.ui.push = 'off';
  }
  async function refreshPushState() {
    S.ui.push = await pushState();
    // İzin verilmiş bir abonelik varsa sunucuya yeniden bildir (hesap değişimi vb.)
    if (S.ui.push === 'on' && S.user) {
      try {
        const reg = await navigator.serviceWorker.ready;
        const sub = await reg.pushManager.getSubscription();
        if (sub) await E.api('push/subscribe', { subscription: sub.toJSON() });
      } catch (e) { /* yok */ }
    }
    E.render();
  }

  /* ---------------- Servis çalışanı ve güncelleme ----------------
     Sunucuya yeni sürüm kurulunca tarayıcı yeni servis çalışanını indirir. Uygulama arka plana alındığında,
     bir sonraki açılışta ya da kullanıcı başka bir sayfaya geçtiğinde (açık form yokken) sessizce yenilenir. */
  let swReg = null;
  let lastCheck = 0;
  function checkForUpdate(force) {
    if (!swReg || (!force && Date.now() - lastCheck < 5 * 60 * 1000)) return;
    lastCheck = Date.now();
    swReg.update().catch(() => {});
  }
  E.serverVersion = (v) => {
    if (!v || v === (S.boot && S.boot.version)) return;
    if (S.ui.serverVersion === v) return;
    S.ui.serverVersion = v;
    if (swReg) checkForUpdate(true);
    else if (!('serviceWorker' in navigator)) S.ui.update = { waiting: null };
  };
  // Yazılmakta olan bir metin ya da açık bir pencere varsa yenileme ertelenir
  const busy = () => !!document.querySelector('.scrim') || [...document.querySelectorAll('textarea')].some((t) => t.value.trim() !== '');
  const markUpdated = () => { try { sessionStorage.setItem('etd_updated_from', (S.boot && S.boot.version) || ''); } catch (e) { /* yok */ } };
  function autoApply(reason) {
    const w = S.ui.update && S.ui.update.waiting;
    if (!w || (reason !== 'hidden' && busy())) return;
    markUpdated();
    w.postMessage('skipWaiting');
  }
  function registerSW() {
    if (!('serviceWorker' in navigator)) return;
    const hadController = !!navigator.serviceWorker.controller;
    navigator.serviceWorker.register('sw.php', { scope: './' }).then((reg) => {
      swReg = reg;
      const ready = () => {
        S.ui.update = reg;
        if (document.visibilityState === 'hidden') autoApply('hidden'); else E.render();
      };
      const watch = (w) => {
        if (!w) return;
        w.addEventListener('statechange', () => { if (w.state === 'installed' && navigator.serviceWorker.controller) ready(); });
      };
      if (reg.waiting && navigator.serviceWorker.controller) { S.ui.update = reg; autoApply('launch'); }
      reg.addEventListener('updatefound', () => watch(reg.installing));
      if (S.ui.serverVersion) checkForUpdate(true);
      setInterval(() => checkForUpdate(true), 30 * 60 * 1000);
      refreshPushState();
    }).catch(() => {});
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'hidden') autoApply('hidden'); else checkForUpdate(false);
    });
    window.addEventListener('hashchange', () => { if (S.ui.update) setTimeout(() => autoApply('nav'), 60); });
    let reloading = false;
    navigator.serviceWorker.addEventListener('controllerchange', () => {
      if (!hadController || reloading) return;
      reloading = true;
      location.reload();
    });
    navigator.serviceWorker.addEventListener('message', (e) => {
      if (e.data && e.data.type === 'navigate') {
        try { const u = new URL(e.data.url); location.hash = u.hash || '#/'; } catch (err) { /* yok */ }
      }
    });
  }
  function applyUpdate() {
    const w = S.ui.update && S.ui.update.waiting;
    markUpdated();
    if (w) w.postMessage('skipWaiting'); else location.reload();
  }
  function announceUpdate() {
    try {
      const from = sessionStorage.getItem('etd_updated_from');
      if (from === null) return;
      sessionStorage.removeItem('etd_updated_from');
      if (from !== S.boot.version) setTimeout(() => E.toast(`Uygulama güncellendi · sürüm ${S.boot.version}`), 700);
    } catch (e) { /* yok */ }
  }

  /* ---------------- Sayfa üstü uyarılar ---------------- */
  const dismissed = (k) => { const t = E.lsGet('etd_dismiss_' + k); return t && Date.now() - t < 30 * E.DAY; };
  function bannerHtml(mid) {
    if (S.ui.update) return `<div class="banner info"><span>${icon('refresh')} Yeni sürüm hazır. Sayfa değiştirdiğinizde kendiliğinden yenilenecek.</span><button class="btn sm pri" data-act="applyUpdate">Şimdi yenile</button></div>`;
    if (mid !== 'pano' || !S.D || !S.D.program) return '';
    const m = E.mem(E.me());
    if (m && !(m.profile && (m.profile.levels || []).length)) {
      return `<div class="banner sun"><span><b>Profilinizi tamamlayın.</b> Kademe ve alan bilgileriniz eşleştirmenin temelidir.</span><a class="btn sm" href="${E.link('profil')}">Profile git</a></div>`;
    }
    if (canInstall() && !dismissed('install')) {
      return `<div class="banner info"><span>${icon('install')} Uygulamayı telefonunuza kurun; tek dokunuşla açılsın.</span><span class="row"><button class="btn sm pri" data-act="installApp">Kur</button><button class="btn sm ghost" data-act="dismiss" data-k="install" aria-label="Kapat">${icon('x')}</button></span></div>`;
    }
    if (S.ui.push === 'off' && !dismissed('push')) {
      return `<div class="banner info"><span>${icon('bell')} Talebinize yanıt gelince haber verelim mi?</span><span class="row"><button class="btn sm pri" data-act="enablePush">Bildirimleri aç</button><button class="btn sm ghost" data-act="dismiss" data-k="push" aria-label="Kapat">${icon('x')}</button></span></div>`;
    }
    return '';
  }

  /* ---------------- Aşağı çekip yenileme (telefon) ---------------- */
  function setupPullToRefresh() {
    let y0 = null; let dy = 0; let active = false;
    window.addEventListener('touchstart', (e) => {
      if (window.scrollY > 0 || document.querySelector('.scrim') || !$('#view')) { y0 = null; return; }
      y0 = e.touches[0].clientY; dy = 0; active = false;
    }, { passive: true });
    window.addEventListener('touchmove', (e) => {
      if (y0 === null) return;
      dy = e.touches[0].clientY - y0;
      const ptr = $('#ptr');
      if (!ptr) return;
      if (dy > 10 && window.scrollY <= 0) {
        active = true;
        const d = Math.min(dy * 0.5, 80);
        ptr.style.transition = 'none';
        ptr.style.transform = `translateY(${d - 70}px) rotate(${dy * 2}deg)`;
      }
    }, { passive: true });
    window.addEventListener('touchend', async () => {
      const ptr = $('#ptr');
      if (y0 === null || !ptr) return;
      y0 = null;
      ptr.style.transition = '';
      if (active && dy > 120) {
        ptr.classList.add('spin');
        ptr.style.transform = 'translateY(10px)';
        await E.sync();
        await refreshUnread();
        ptr.classList.remove('spin');
      }
      ptr.style.transform = '';
      active = false;
    });
  }

  /* ---------------- Düzenli eşitleme ---------------- */
  async function refreshUnread() {
    if (!S.user || !S.online) return;
    try {
      const r = await E.api('notify/list');
      S.notes = r.items; S.unread = r.unread;
      E.render();
    } catch (e) { /* yok */ }
  }
  function setupTimers() {
    setInterval(() => {
      if (document.visibilityState === 'visible' && S.online && S.user) E.sync();
    }, 30000);
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible' && S.user && Date.now() - S.lastSync > 8000) E.sync();
    });
    window.addEventListener('online', () => { S.online = true; E.render(); if (S.user) { E.refreshMe().catch(() => {}); E.sync(); } });
    window.addEventListener('offline', () => { S.online = false; E.render(); });
  }

  /* ---------------- Oturum ---------------- */
  async function logout() {
    await disablePush();
    try { await E.api('auth/logout', {}, { noAuthRedirect: true }); } catch (e) { /* yok */ }
    await E.idb.clear();
    E.lsSet('etd_me', null);
    Object.assign(S, { user: null, D: null, p: null, memberships: [], unread: 0, notes: null, f: {}, open: {} });
    location.hash = '#/giris';
    E.refreshMe().catch(() => {}).finally(() => E.render());
  }
  E.onAuthLost = () => {
    if (!S.user) return;
    S.user = null;
    S.D = null;
    E.lsSet('etd_me', null);
    E.toast('Oturumunuz kapandı. Lütfen yeniden giriş yapın.');
    location.hash = '#/giris';
    E.render();
  };

  function openUserMenu() {
    const progs = S.memberships.length > 1;
    E.openSheet(`<div class="person" style="margin-bottom:8px">${E.avatar(E.me(), 'lg')}<div><b>${esc(S.user.name)}</b><span class="muted small">${esc(S.user.email)}</span></div></div>
      <div class="menu-list">
        <a href="${E.link('profil')}">${icon('user')}<span>Profilim</span></a>
        <a href="${E.link('bildirimler')}">${icon('bell')}<span>Bildirimler</span>${S.unread ? `<span class="cnt">${S.unread}</span>` : ''}</a>
        ${progs ? `<button data-act="switchProgram">${icon('switch')}<span>Program değiştir</span></button>` : ''}
        ${canInstall() ? `<button data-act="installApp">${icon('install')}<span>Uygulamayı kur</span></button>` : ''}
        <div class="menu-sep"></div>
        <button data-act="logout">${icon('logout')}<span>Çıkış yap</span></button>
      </div>`, { label: 'Hesap menüsü' });
  }

  /* ---------------- Menü sayfası (telefon) ---------------- */
  E.def({
    id: 'menu', title: 'Menü', icon: 'grid', system: true,
    render() {
      const tabs = ['pano', 'talepler', 'bildirimler'];
      const mods = E.navMods().filter((m) => !tabs.includes(m.id) && !m.bottom);
      const bottom = E.navMods().filter((m) => m.bottom);
      const p = E.program();
      return `<div class="person" style="margin:4px 0 18px">${E.avatar(E.me(), 'xl')}<div><h2>${esc(S.user.name)}</h2><span class="muted">${esc(S.user.school || S.user.email)}</span></div></div>
        <div class="card flat" style="padding:6px 8px"><div class="menu-list">${mods.map((m) => `<a href="${E.link(m.id)}">${icon(m.icon)}<span>${esc(m.title)}</span>${m.count && m.count() ? `<span class="cnt">${m.count()}</span>` : ''}</a>`).join('')}</div></div>
        <div class="card flat" style="padding:6px 8px;margin-top:12px"><div class="menu-list">
          ${bottom.map((m) => `<a href="${E.link(m.id)}">${icon(m.icon)}<span>${esc(m.title)}</span>${m.count && m.count() ? `<span class="cnt">${m.count()}</span>` : ''}</a>`).join('')}
          ${S.memberships.length > 1 ? `<button data-act="switchProgram">${icon('switch')}<span>Program değiştir</span><span class="muted small" style="margin-left:auto">${esc(E.programName())}</span></button>` : ''}
          ${canInstall() ? `<button data-act="installApp">${icon('install')}<span>Uygulamayı ana ekrana ekle</span></button>` : ''}
          <a href="tanitim">${icon('star')}<span>Tanıtım ve kullanım</span></a>
          <a href="${E.link('gizlilik')}">${icon('shield')}<span>Aydınlatma metni</span></a>
          <button data-act="logout">${icon('logout')}<span>Çıkış yap</span></button>
        </div></div>
        <div class="menu-foot">${E.logoImg(E.cfg(), 'menu-logo', 'light')}${E.cfg().logoNote ? `<p>${esc(E.cfg().logoNote)}</p>` : ''}
        <p>${esc((S.site && S.site.name) || '')} · ${esc(p ? p.name : '')} · v${esc(S.boot.version || '')}${S.lastSync ? ` · Son eşitleme ${E.ago(S.lastSync)}` : ''}</p>${S.site && S.site.credit ? `<span class="credit">${esc(S.site.credit)}</span>` : ''}</div>`;
    },
  });

  Object.assign(ACT, {
    logout: async (el) => { if (await E.confirmSheet('Çıkış yapılsın mı?', 'Bu cihazdaki kayıtlı veriler ve bildirim izni silinir.', 'Çıkış yap')) logout(); },
    installApp: () => { E.closeSheet(); installApp(); },
    enablePush: async (el) => {
      el.disabled = true;
      try { await enablePush(); E.toast('Bildirimler açıldı.'); } catch (e) { E.toast(e.message); }
      el.disabled = false;
      E.render();
    },
    disablePush: async () => { await disablePush(); E.toast('Bu cihazda bildirimler kapatıldı.'); E.render(); },
    testPush: async (el) => E.run(() => E.api('push/test', {}), 'Deneme bildirimi gönderildi.', el),
    dismiss: (el) => { E.lsSet('etd_dismiss_' + el.dataset.k, Date.now()); E.render(); },
    applyUpdate,
    reload: () => location.reload(),
  });

  Object.assign(E, { bannerHtml, openUserMenu, installApp, canInstall, isStandalone, isIOS, pushState, enablePush, disablePush, refreshPushState, refreshUnread });
  E.afterLoginHooks = () => { refreshPushState(); refreshUnread(); };

  /* ---------------- Açılış ---------------- */
  function fatal(msg) {
    $('#app').innerHTML = `<div class="auth"><main class="auth-main" style="align-content:center;min-height:100svh"><div class="auth-card status-card"><div class="big">${icon('refresh')}</div><h2>Bağlanılamadı</h2><p class="muted">${esc(msg)}</p><button class="btn pri" data-act="reload">Tekrar dene</button></div></main></div>`;
  }
  async function start() {
    try {
      await E.refreshMe();
    } catch (e) {
      const c = E.lsGet('etd_me');
      if (e.code === 'offline' && c && c.user) {
        Object.assign(S, { site: c.site, user: c.user, memberships: c.memberships || [], vapid: c.vapid, online: false });
      } else if (e.code === 'not_installed') {
        location.href = 'kurulum.php';
        return;
      } else {
        fatal(e.code === 'offline' ? 'İnternet bağlantınızı kontrol edip tekrar deneyin.' : e.message);
        return;
      }
    }
    S.ready = true;
    if (S.user && S.memberships.length) {
      const parts = E.route();
      const has = (x) => S.memberships.some((m) => m.program === x);
      const want = has(parts[0]) ? parts[0] : E.lsGet('etd_last_program');
      const p = has(want) ? want : S.memberships[0].program;
      E.loadProgram(p);
      refreshUnread();
    } else {
      E.render();
    }
    registerSW();
    announceUpdate();
    setupTimers();
    setupPullToRefresh();
  }
  start();
})();
