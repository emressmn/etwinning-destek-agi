/* Çekirdek: yardımcılar, sunucu bağlantısı, çevrimdışı önbellek, eşitleme, modül kaydı ve yönlendirme.
   Modüller window.ETD üzerinden bu işlevleri kullanır. */
'use strict';
(function () {
  const ETD = (window.ETD = window.ETD || {});
  const boot = (() => { try { return JSON.parse(document.getElementById('etd-boot').textContent || '{}'); } catch (e) { return {}; } })();

  /* ---------------- Yardımcılar ---------------- */
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const safeUrl = (u) => (/^https:\/\/[^\s"'<>]+$/i.test(String(u || '')) ? String(u) : null);
  function txt(s) {
    return esc(s)
      .replace(/https:\/\/[^\s<]+/g, (m) => {
        const trail = (m.match(/[.,;:!?)]+$/) || [''])[0];
        const u = trail ? m.slice(0, -trail.length) : m;
        return `<a href="${u}" target="_blank" rel="noopener">${u}</a>${trail}`;
      })
      .replace(/\n/g, '<br>');
  }
  const DAY = 864e5;
  const now = () => Date.now();
  const fmtD = (t) => new Date(t).toLocaleDateString('tr-TR', { day: 'numeric', month: 'long', year: 'numeric' });
  const fmtDT = (t) => new Date(t).toLocaleString('tr-TR', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' });
  const pDate = (s) => { if (!s) return null; const [y, m, d] = String(s).split('-').map(Number); return y ? new Date(y, (m || 1) - 1, d || 1).getTime() : null; };
  const todayT = () => { const t = new Date(); return new Date(t.getFullYear(), t.getMonth(), t.getDate()).getTime(); };
  function ago(t) {
    if (!t) return '';
    const d = now() - t;
    if (d < 6e4) return 'az önce';
    if (d < 36e5) return Math.floor(d / 6e4) + ' dk önce';
    if (d < DAY) return Math.floor(d / 36e5) + ' sa önce';
    if (d < 7 * DAY) return Math.floor(d / DAY) + ' gün önce';
    return fmtD(t);
  }
  const normUrl = (u) => { u = String(u || '').trim(); if (!u) return ''; if (/^https?:\/\//i.test(u)) return u.replace(/^http:/i, 'https:'); return 'https://' + u; };
  const upTR = (s) => String(s).toLocaleUpperCase('tr-TR');
  const lsGet = (k) => { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } };
  const lsSet = (k, v) => { try { v === null ? localStorage.removeItem(k) : localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} };

  /* ---------------- Sunucu bağlantısı ---------------- */
  class ApiError extends Error {
    constructor(code, message, status) { super(message); this.code = code; this.status = status; }
  }
  async function api(route, body, opts = {}) {
    const post = body !== undefined || opts.post;
    let url = 'api.php?r=' + route;
    if (!post && opts.query) url += '&' + new URLSearchParams(opts.query).toString();
    let res;
    try {
      res = await fetch(url, {
        method: post ? 'POST' : 'GET',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: post ? { 'Content-Type': 'application/json', 'X-CSRF': S.csrf } : {},
        body: post ? JSON.stringify(body || {}) : undefined,
      });
    } catch (e) {
      throw new ApiError('offline', 'İnternet bağlantısı yok. Bağlantınızı kontrol edip tekrar deneyin.', 0);
    }
    let data = null;
    try { data = await res.json(); } catch (e) { /* boş */ }
    if (!data) throw new ApiError('server', 'Sunucudan yanıt alınamadı. Lütfen tekrar deneyin.', res.status);
    if (!data.ok) {
      if (data.error === 'csrf' && !opts.retried) {
        await refreshMe();
        return api(route, body, Object.assign({}, opts, { retried: true }));
      }
      if (res.status === 401 && !opts.noAuthRedirect) ETD.onAuthLost && ETD.onAuthLost();
      throw new ApiError(data.error || 'error', data.message || 'İşlem tamamlanamadı.', res.status);
    }
    return data;
  }
  async function refreshMe() {
    const r = await api('auth/me');
    S.csrf = r.csrf; S.site = r.site; S.user = r.user; S.memberships = r.memberships || []; S.vapid = r.vapid; S.mailProblem = r.mailProblem || '';
    if (r.site && r.site.version) ETD.serverVersion && ETD.serverVersion(r.site.version);
    if (S.user) lsSet('etd_me', { site: r.site, user: r.user, memberships: S.memberships, vapid: r.vapid });
    return r;
  }

  /* ---------------- Cihazdaki önbellek (IndexedDB) ---------------- */
  const idb = (() => {
    let dbp = null;
    const open = () => {
      if (!dbp) {
        dbp = new Promise((res, rej) => {
          try {
            const r = indexedDB.open('etd', 1);
            r.onupgradeneeded = () => r.result.createObjectStore('kv');
            r.onsuccess = () => res(r.result);
            r.onerror = () => rej(r.error);
          } catch (e) { rej(e); }
        });
      }
      return dbp;
    };
    const tx = async (mode, fn) => {
      try {
        const db = await open();
        return await new Promise((res) => {
          const t = db.transaction('kv', mode);
          const out = fn(t.objectStore('kv'));
          t.oncomplete = () => res(out && 'result' in out ? out.result : undefined);
          t.onerror = () => res(undefined);
          t.onabort = () => res(undefined);
        });
      } catch (e) { return undefined; }
    };
    return {
      get: (k) => tx('readonly', (s) => s.get(k)),
      set: (k, v) => tx('readwrite', (s) => s.put(v, k)),
      clear: () => tx('readwrite', (s) => s.clear()),
    };
  })();

  /* ---------------- Durum ---------------- */
  const S = {
    boot, site: null, user: null, memberships: [], csrf: '', vapid: null,
    p: null, D: null, unread: 0, online: navigator.onLine, ready: false,
    syncing: false, lastSync: 0, syncError: null,
    f: {}, open: {}, ui: {},
  };
  let saveT = 0;
  function saveCache() {
    clearTimeout(saveT);
    saveT = setTimeout(() => { if (S.user && S.D) idb.set(`u${S.user.id}:${S.D.pid}`, S.D); }, 400);
  }

  /* ---------------- Eşitleme ---------------- */
  function emptyData(pid) { return { v: 3, pid, rev: 0, program: null, docs: {}, members: {}, me: null }; }

  async function loadProgram(pid) {
    S.p = pid;
    lsSet('etd_last_program', pid);
    const cached = S.user ? await idb.get(`u${S.user.id}:${pid}`) : null;
    S.D = cached && cached.v === 3 && cached.pid === pid ? cached : emptyData(pid);
    ETD.applyTheme && ETD.applyTheme();
    render();
    await sync();
  }

  function applyDoc(d) {
    const D = S.D;
    if (!D) return;
    D.docs[d.coll] = D.docs[d.coll] || {};
    if (d.deleted) delete D.docs[d.coll][d.id];
    else D.docs[d.coll][d.id] = Object.assign({ id: d.id }, d.data);
  }

  function applySync(r) {
    const D = S.D;
    for (const d of r.docs) applyDoc(d);
    for (const m of r.members) {
      if (m.removed) delete D.members[m.id];
      else D.members[m.id] = m;
    }
    if (r.program) D.program = r.program;
    D.me = r.me;
    D.rev = r.rev;
    S.unread = r.unread;
  }

  let syncAgain = false;
  async function sync() {
    if (!S.user || !S.p || !S.D) return;
    if (S.syncing) { syncAgain = true; return; }
    S.syncing = true;
    const pid = S.p;
    try {
      let more = true;
      let guard = 0;
      while (more && guard++ < 30) {
        const r = await api('sync', undefined, { query: { p: pid, since: S.D.rev } });
        if (r.v) ETD.serverVersion && ETD.serverVersion(r.v);
        if (S.p !== pid) return;
        applySync(r);
        more = r.more;
      }
      S.lastSync = now();
      S.syncError = null;
      if (S.D.program) ETD.applyTheme && ETD.applyTheme();
      saveCache();
    } catch (e) {
      S.syncError = e;
      if (e.code === 'not_member' || e.code === 'program_closed' || e.code === 'program') {
        await refreshMe().catch(() => {});
        const other = S.memberships.find((m) => m.program !== pid);
        if (other) { S.syncing = false; return loadProgram(other.program); }
      }
    } finally {
      S.syncing = false;
      render();
      if (syncAgain) { syncAgain = false; setTimeout(sync, 50); }
    }
  }

  /* ---------------- Veri erişimi ---------------- */
  const col = (name) => Object.values((S.D && S.D.docs[name]) || {});
  const getDoc = (name, id) => (S.D && S.D.docs[name] && S.D.docs[name][id]) || null;
  const me = () => (S.user ? S.user.id : 0);
  const mem = (id) => (S.D && S.D.members[id]) || null;
  const members = () => Object.values((S.D && S.D.members) || {});
  function nm(id) {
    if (!id) return '—';
    const m = mem(id);
    if (m) return m.name || 'Üye';
    if (id === me()) return S.user.name;
    return 'Eski üye';
  }
  const isAdmin = () => !!(S.D && S.D.me && S.D.me.role === 'admin');
  const isSuper = () => !!(S.user && S.user.isSuper);
  const isMentor = (id) => (mem(id) || {}).mentor === 'approved';
  const cfg = () => (S.D && S.D.program && S.D.program.config) || {};
  const levels = () => cfg().levels || [];
  const activeLevels = () => levels().filter((l) => (cfg().activeLevels || []).includes(l.id));
  const lvName = (id) => (levels().find((l) => l.id === id) || {}).name || 'Belirtilmedi';
  const topics = () => cfg().topics || [];
  const tpName = (id) => (topics().find((t) => t.id === id) || {}).name || 'Diğer';
  const program = () => (S.D && S.D.program) || null;
  const programName = () => (cfg().short || (program() && program().name) || '');

  /* Yazma işlemleri: sunucuya gönderir, dönen kaydı hemen ekrana yansıtır */
  async function save(coll, data, id) {
    const r = await api('doc/save', { p: S.p, coll, id: id || '', data });
    applyDoc(r.doc); saveCache(); render();
    return r.doc;
  }
  async function patch(coll, id, data) {
    const r = await api('doc/patch', { p: S.p, coll, id, data });
    applyDoc(r.doc); saveCache(); render();
    return r.doc;
  }
  async function remove(coll, id) {
    await api('doc/delete', { p: S.p, coll, id });
    if (S.D.docs[coll]) delete S.D.docs[coll][id];
    saveCache(); render();
  }
  async function act(route, body) {
    const r = await api(route, Object.assign({ p: S.p }, body || {}));
    if (r.doc) { applyDoc(r.doc); saveCache(); }
    render();
    return r;
  }

  /* ---------------- Modül kaydı ---------------- */
  const MODS = [];
  const ACT = {};
  function def(m) {
    MODS.push(m);
    if (m.actions) Object.assign(ACT, m.actions);
  }
  function sectionMods() {
    return (cfg().sections || []).map((s) => ({ id: 'b-' + s.id, title: s.title, icon: 'folder', section: s, render: (sub) => ETD.renderSection(s, sub) }));
  }
  /** Programdaki tüm bölümler (kapalılar dahil), yönetim sırasına göre. */
  function allMods() {
    const hidden = (cfg().modules || {}).hidden || [];
    const order = (cfg().modules || {}).order || [];
    const base = MODS.filter((m) => !m.bottom && !m.system && !hidden.includes(m.id)).concat(sectionMods());
    const rank = (m, i) => { const k = order.indexOf(m.id); return k < 0 ? 1000 + (m.order || i) : k; };
    const sorted = base.map((m, i) => [m, rank(m, i)]).sort((a, b) => a[1] - b[1]).map((x) => x[0]);
    return sorted.concat(MODS.filter((m) => m.bottom));
  }
  /** Menüde görünen bölümler. */
  function navMods() {
    const disabled = (cfg().modules || {}).disabled || [];
    return allMods().filter((m) => (m.core || !disabled.includes(m.id)) && (!m.adminOnly || isAdmin()));
  }
  const modById = (id) => MODS.find((m) => m.id === id) || sectionMods().find((m) => m.id === id) || null;
  const modEnabled = (id) => navMods().some((m) => m.id === id);

  /* ---------------- Yönlendirme ---------------- */
  function route() {
    let h = location.hash.replace(/^#\/?/, '');
    try { h = decodeURIComponent(h); } catch (e) { /* olduğu gibi */ }
    return h.split('/').filter(Boolean);
  }
  function go(path) {
    const target = '#/' + path.replace(/^#?\/?/, '');
    if (location.hash === target) render(); else location.hash = target;
  }
  const link = (mod, sub) => '#/' + S.p + '/' + mod + (sub ? '/' + sub : '');

  /* ---------------- Çizim ---------------- */
  let rq = 0;
  function render() {
    if (rq) return;
    rq = requestAnimationFrame(() => { rq = 0; ETD.renderNow && ETD.renderNow(); });
  }

  Object.assign(ETD, {
    $, $$, esc, safeUrl, txt, DAY, now, fmtD, fmtDT, pDate, todayT, ago, normUrl, upTR, lsGet, lsSet,
    ApiError, api, refreshMe, idb, S, saveCache, loadProgram, sync, applyDoc,
    col, getDoc, me, mem, members, nm, isAdmin, isSuper, isMentor, cfg, levels, activeLevels, lvName, topics, tpName, program, programName,
    save, patch, remove, act,
    MODS, ACT, def, allMods, navMods, modById, modEnabled, sectionMods,
    route, go, link, render,
  });
})();
