/* Arayüz: simgeler, ortak bileşenler (sayfa, form penceresi, bildirim), uygulama kabuğu ve olay bağlama. */
'use strict';
(function () {
  const E = window.ETD;
  const { $, $$, esc, S, ACT } = E;

  /* ---------------- Simgeler ---------------- */
  const IC = {
    home: 'M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z',
    megaphone: 'M3 10v4h3l7 4V6l-7 4H3zM17 9a4 4 0 0 1 0 6',
    chat: 'M4 5h16v11H9l-5 4z',
    users: 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21c0-4 3-6 7-6s7 2 7 6M17 3.5a4 4 0 0 1 0 7.5M19 15c2 .8 3 2.6 3 6',
    globe: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM3 12h18M12 3c3 3.2 3 14.8 0 18M12 3c-3 3.2-3 14.8 0 18',
    award: 'M12 15a6 6 0 1 0 0-12 6 6 0 0 0 0 12zM8.5 13.5 7 22l5-3 5 3-1.5-8.5',
    book: 'M4 4h6a3 3 0 0 1 3 3v14a2 2 0 0 0-2-2H4zM20 4h-6a3 3 0 0 0-3 3v14a2 2 0 0 1 2-2h7z',
    tool: 'M14.7 6.3a4 4 0 0 0 5 5L22 14l-8 8-2.3-2.3a4 4 0 0 0-5-5L4 12l8-8zM6 18l-3 3',
    star: 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z',
    user: 'M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9zM4 21c0-4.4 3.6-7 8-7s8 2.6 8 7',
    gear: 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 14a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 10 3.1V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 21 10h.1a2 2 0 1 1 0 4H21a1.7 1.7 0 0 0-1.6 1z',
    folder: 'M3 6a1 1 0 0 1 1-1h5l2 2h9a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z',
    bell: 'M6 16V11a6 6 0 1 1 12 0v5l2 2H4zM10 21a2 2 0 0 0 4 0',
    menu: 'M4 6h16M4 12h16M4 18h16',
    grid: 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
    back: 'M15 5l-7 7 7 7',
    right: 'M9 5l7 7-7 7',
    plus: 'M12 5v14M5 12h14',
    search: 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4',
    check: 'M5 12.5l4.5 4.5L19 7',
    x: 'M6 6l12 12M18 6 6 18',
    eye: 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
    eyeoff: 'M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.6 6.6C3.8 8.4 2 12 2 12s3.6 7 10 7a9.6 9.6 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2',
    refresh: 'M20 12a8 8 0 1 1-2.3-5.6M20 4v5h-5',
    logout: 'M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 17l-5-5 5-5M5 12h11',
    install: 'M12 3v12M7 10l5 5 5-5M5 21h14',
    share: 'M12 3v12M8 7l4-4 4 4M5 11v9a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-9',
    addbox: 'M4 4h16v16H4zM12 8v8M8 12h8',
    mail: 'M3 5h18v14H3zM3 6l9 7 9-7',
    lock: 'M6 11h12v10H6zM8 11V8a4 4 0 0 1 8 0v3',
    shield: 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z',
    switch: 'M7 7h13l-4-4M17 17H4l4 4',
    calendar: 'M4 5h16v16H4zM4 10h16M9 3v4M15 3v4',
    link: 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1',
    trash: 'M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14',
    edit: 'M4 20h4L20 8l-4-4L4 16zM14 6l4 4',
    hourglass: 'M6 3h12M6 21h12M7 3c0 5 10 5 10 9s-10 4-10 9M17 3c0 5-10 5-10 9',
    send: 'M4 12l16-8-6 16-2-6z',
    alert: 'M12 3.5l9.5 16.5h-19zM12 10v4.5M12 17.4v.1',
  };
  const icon = (k, cls = 'i') => `<svg class="${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${IC[k] || IC.folder}"/></svg>`;
  const mark = (cls = 'tb-mark') => `<svg class="${cls}" viewBox="0 0 46 34" aria-hidden="true"><circle cx="17" cy="17" r="13" fill="none" stroke="var(--accent)" stroke-width="4"/><circle cx="29" cy="17" r="13" fill="none" stroke="#fff" stroke-width="4"/></svg>`;
  /* Program logosu: koyu zemin (üst çubuk, giriş) için beyaz sürüm; açık zeminde tema durumuna göre ikisi. */
  const logoId = (c) => (c && /^[a-z0-9\-]{1,40}$/.test(c.logo || '') ? c.logo : '');
  function logoImg(c, cls, where = 'dark') {
    const id = logoId(c);
    if (!id) return '';
    const src = (d) => `assets/brand/${id}-logo${d ? '-dark' : ''}.png`;
    const alt = esc((c && c.short) || id);
    if (where === 'dark') return `<img class="${cls}" src="${src(true)}" alt="${alt}" decoding="async">`;
    return `<picture><source srcset="${src(true)}" media="(prefers-color-scheme: dark)"><img class="${cls}" src="${src(false)}" alt="${alt}" decoding="async"></picture>`;
  }

  /* ---------------- Küçük bileşenler ---------------- */
  const PAL = ['#3b3592', '#0b7a4b', '#b04a0c', '#7b3fb8', '#b8336a', '#0b7285', '#5b6b0e', '#8a5a2b'];
  function avatar(id, size = '', name = '') {
    const n = name || E.nm(id);
    const h = [...String(id)].reduce((a, c) => (a * 31 + c.charCodeAt(0)) >>> 0, 7);
    const ini = n.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('');
    return `<span class="av ${size}" style="background:${PAL[h % PAL.length]}" aria-hidden="true">${esc(E.upTR(ini) || '?')}</span>`;
  }
  const empty = (h, p, extra = '') => `<div class="empty"><h3>${esc(h)}</h3><p>${esc(p)}</p>${extra}</div>`;
  function opts(arr, sel, blank) {
    return (blank !== undefined ? `<option value="">${esc(blank)}</option>` : '') + arr.map((o) => {
      const v = typeof o === 'string' ? o : o.id;
      const l = typeof o === 'string' ? o : o.name;
      return `<option value="${esc(v)}"${String(v) === String(sel) ? ' selected' : ''}>${esc(l)}</option>`;
    }).join('');
  }
  const pageHead = (title, lede, right = '') => `<div class="ph"><div><h1>${esc(title)}</h1>${lede ? `<p class="lede">${esc(lede)}</p>` : ''}</div>${right ? `<div class="row wrap">${right}</div>` : ''}</div>`;
  const canWrite = () => S.online;
  const dis = () => (S.online ? '' : ' disabled title="Çevrimdışıyken kullanılamaz"');

  /* ---------------- Bildirim balonu ---------------- */
  let toastT = 0;
  function toast(msg, action) {
    let t = $('#toast');
    if (!t) { t = document.createElement('div'); t.id = 'toast'; t.className = 'toast'; t.setAttribute('role', 'status'); document.body.appendChild(t); }
    t.innerHTML = `<span>${esc(msg)}</span>${action ? `<button class="lnk" type="button">${esc(action.label)}</button>` : ''}`;
    t.hidden = false;
    if (action) t.querySelector('button').onclick = () => { t.hidden = true; action.fn(); };
    clearTimeout(toastT);
    toastT = setTimeout(() => { t.hidden = true; }, action ? 7000 : 3400);
  }

  /** Bir yazma işlemini çalıştırır; hatayı kullanıcıya anlaşılır biçimde gösterir. */
  async function run(fn, okMsg, btn) {
    if (!S.online) { toast('Çevrimdışısınız. Bağlantı gelince tekrar deneyin.'); return false; }
    if (btn) btn.disabled = true;
    try {
      const r = await fn();
      if (okMsg) toast(okMsg);
      return r === undefined ? true : r;
    } catch (e) {
      toast(e && e.message ? e.message : 'İşlem tamamlanamadı.');
      return false;
    } finally {
      if (btn && btn.isConnected) btn.disabled = false;
    }
  }

  /* ---------------- Alt sayfa / pencere ---------------- */
  let sheetStack = [];
  function openSheet(html, { onMount, label = 'Pencere', onClose } = {}) {
    const scrim = document.createElement('div');
    scrim.className = 'scrim';
    scrim.innerHTML = `<div class="sheet" role="dialog" aria-modal="true" aria-label="${esc(label)}"><div class="grab"></div>${html}</div>`;
    document.body.appendChild(scrim);
    document.body.style.overflow = 'hidden';
    const sheet = scrim.firstElementChild;
    const close = () => {
      scrim.remove();
      sheetStack = sheetStack.filter((s) => s.scrim !== scrim);
      if (!sheetStack.length) document.body.style.overflow = '';
      onClose && onClose();
    };
    sheetStack.push({ scrim, close });
    scrim.addEventListener('click', (e) => { if (e.target === scrim) close(); });
    // Aşağı kaydırarak kapatma (telefon)
    let y0 = null;
    sheet.addEventListener('touchstart', (e) => { if (sheet.scrollTop <= 0) y0 = e.touches[0].clientY; }, { passive: true });
    sheet.addEventListener('touchmove', (e) => {
      if (y0 === null) return;
      const dy = e.touches[0].clientY - y0;
      if (dy > 0 && sheet.scrollTop <= 0) sheet.style.transform = `translateY(${dy}px)`;
    }, { passive: true });
    sheet.addEventListener('touchend', (e) => {
      if (y0 === null) return;
      const dy = (e.changedTouches[0].clientY - y0);
      y0 = null;
      if (dy > 110) close(); else sheet.style.transform = '';
    });
    onMount && onMount(sheet, close);
    setTimeout(() => {
      const f = sheet.querySelector('[autofocus], input:not([type=checkbox]):not([type=radio]):not([type=hidden]), select, textarea');
      if (f && window.matchMedia('(min-width:700px)').matches) f.focus();
    }, 60);
    return { sheet, close };
  }
  const closeSheet = () => { const s = sheetStack[sheetStack.length - 1]; if (s) s.close(); };

  function fieldHtml(f) {
    const id = 'f_' + f.id;
    const v = f.val ?? '';
    if (f.type === 'note') return `<p class="muted small">${esc(f.label)}</p>`;
    if (f.type === 'html') return f.html;
    if (f.type === 'multi') {
      return `<fieldset><legend>${esc(f.label)}${f.req ? ' *' : ''}</legend><div class="chips">${f.options.map((o) => {
        const ov = typeof o === 'string' ? o : o.id;
        const ol = typeof o === 'string' ? o : o.name;
        return `<label><input type="checkbox" name="${id}" value="${esc(ov)}"${(v || []).includes(ov) ? ' checked' : ''}> ${esc(ol)}</label>`;
      }).join('')}</div></fieldset>`;
    }
    if (f.type === 'check') return `<label class="check f"><input type="checkbox" id="${id}"${v ? ' checked' : ''}> <span>${esc(f.label)}</span></label>`;
    const lab = `${esc(f.label)}${f.req ? ' *' : ''}${f.hint ? ` <small>${esc(f.hint)}</small>` : ''}`;
    if (f.type === 'textarea') return `<label class="f" for="${id}">${lab}<textarea id="${id}" rows="${f.rows || 4}" placeholder="${esc(f.ph || '')}"${f.max ? ` maxlength="${f.max}"` : ''}>${esc(v)}</textarea></label>`;
    if (f.type === 'select') return `<label class="f" for="${id}">${lab}<select id="${id}">${opts(f.options, v, f.blank)}</select></label>`;
    return `<label class="f" for="${id}">${lab}<input id="${id}" type="${f.type || 'text'}" value="${esc(v)}" placeholder="${esc(f.ph || '')}"${f.type === 'email' ? ' inputmode="email" autocapitalize="off"' : ''}${f.type === 'url' ? ' inputmode="url" autocapitalize="off"' : ''}${f.max ? ` maxlength="${f.max}"` : ''}></label>`;
  }
  function readForm(fields, root) {
    const v = {};
    fields.forEach((x) => {
      if (x.type === 'note' || x.type === 'html') return;
      if (x.type === 'multi') v[x.id] = $$(`input[name="f_${x.id}"]:checked`, root).map((i) => i.value);
      else if (x.type === 'check') v[x.id] = !!($('#f_' + x.id, root) || {}).checked;
      else { const el = $('#f_' + x.id, root); v[x.id] = el ? el.value.trim() : ''; }
    });
    return v;
  }
  /** Form penceresi: alan tanımlarından form üretir, gönderimde submit(v) çağırır. */
  function openForm(o) {
    const html = `<form id="mf" novalidate><h2>${esc(o.title)}</h2>${o.intro ? `<p class="muted">${esc(o.intro)}</p>` : ''}
      ${o.fields.map(fieldHtml).join('')}
      <p class="ferr" hidden role="alert"></p><p class="prog" hidden></p>
      <div class="sheet-actions"><button type="button" class="btn ghost" data-close>Vazgeç</button><button class="btn pri" type="submit">${esc(o.submitLabel || 'Kaydet')}</button></div></form>`;
    return openSheet(html, {
      label: o.title,
      onMount: (sheet, close) => {
        const f = $('#mf', sheet);
        $('[data-close]', f).onclick = close;
        f.onsubmit = async (e) => {
          e.preventDefault();
          const v = readForm(o.fields, f);
          const miss = o.fields.find((x) => x.req && (Array.isArray(v[x.id]) ? !v[x.id].length : !v[x.id]));
          const er = $('.ferr', f);
          if (miss) { er.textContent = `“${miss.label}” alanını doldurun.`; er.hidden = false; return; }
          er.hidden = true;
          const b = f.querySelector('[type=submit]');
          b.disabled = true;
          try {
            if (!S.online) throw new Error('Çevrimdışısınız. Bağlantı gelince tekrar deneyin.');
            const ok = await o.submit(v, $('.prog', f));
            if (ok !== false) close();
          } catch (err) {
            er.textContent = err.message || 'Kaydedilemedi.';
            er.hidden = false;
          } finally {
            if (b.isConnected) b.disabled = false;
          }
        };
        o.onMount && o.onMount(f);
      },
    });
  }
  /** Onay penceresi; true/false döner. */
  function confirmSheet(title, text, okLabel = 'Evet', danger = false) {
    return new Promise((resolve) => {
      let done = false;
      openSheet(`<h2>${esc(title)}</h2>${text ? `<p class="muted">${esc(text)}</p>` : ''}<div class="sheet-actions"><button class="btn ghost" data-no>Vazgeç</button><button class="btn ${danger ? 'pri danger-pri' : 'pri'}" data-yes>${esc(okLabel)}</button></div>`, {
        label: title,
        onMount: (sheet, close) => {
          $('[data-no]', sheet).onclick = () => { done = true; close(); resolve(false); };
          $('[data-yes]', sheet).onclick = () => { done = true; close(); resolve(true); };
        },
        onClose: () => { if (!done) resolve(false); },
      });
    });
  }

  /* ---------------- Alan bilgisine bağlı yardımcılar ---------------- */
  const STATUS = { acik: 'Açık', eslesti: 'Mentorla eşleşti', cozuldu: 'Çözüldü' };
  const statusTag = (s) => `<span class="tag t-${esc(s)}">${esc(STATUS[s] || s)}</span>`;
  function mentorStats() {
    const m = {};
    E.members().filter((x) => x.mentor === 'approved').forEach((x) => { m[x.id] = { id: x.id, p: x, active: 0, solved: 0, topics: new Set() }; });
    E.col('requests').forEach((r) => {
      const x = r.mentor && m[r.mentor];
      if (!x) return;
      if (r.status === 'eslesti') x.active++;
      if (r.status === 'cozuldu') { x.solved++; x.topics.add(r.topic); }
    });
    return Object.values(m);
  }
  function badges(s) {
    const b = [];
    if (s.solved >= 1) b.push('İlk destek');
    if (s.solved >= 5) b.push('Yol gösterici');
    if (s.solved >= 15) b.push('Usta mentor');
    if (s.topics.size >= 3) b.push('Çok yönlü');
    return b;
  }
  /** Talep için en uygun 3 mentor: konu > kademe > alan; eşitlikte iş yükü az olan önce. */
  function suggest(r) {
    const L = E.levels().find((l) => l.id === r.level);
    return mentorStats().filter((m) => m.id !== r.author).map((m) => {
      const p = m.p.profile || {};
      let sc = 0;
      if ((p.expertise || []).includes(r.topic)) sc += 3;
      if ((p.levels || []).includes(r.level)) sc += 2;
      else if (L && (p.levels || []).some((x) => (E.levels().find((l) => l.id === x) || {}).g === L.g)) sc += 1;
      if (r.area && (p.areas || []).includes(r.area)) sc += 1;
      return Object.assign({}, m, { sc });
    }).sort((a, b) => b.sc - a.sc || a.active - b.active).slice(0, 3);
  }
  const replies = (parent) => E.col('replies').filter((r) => r.parent === parent).sort((a, b) => a.createdAt - b.createdAt);
  const replyCount = (parent) => replies(parent).length;
  function thread(parent, canReply = true) {
    const rs = replies(parent);
    return `<div class="thread">${rs.map((r) => `<div class="msg">${avatar(r.author)}<div><div class="mh"><b>${esc(E.nm(r.author))}</b>${E.isMentor(r.author) ? '<span class="tag t-eslesti">Mentor</span>' : ''}<span class="muted">${E.ago(r.createdAt)}</span>${(r.author === E.me() || E.isAdmin()) ? `<button class="lnk red" data-act="delReply" data-id="${esc(r.id)}">Sil</button>` : ''}</div><p>${E.txt(r.body)}</p></div></div>`).join('')}
      ${canReply ? `<form class="compose" data-sub="reply" data-p="${esc(parent)}"><textarea data-k="rep-${esc(parent)}" name="body" rows="1" placeholder="Yanıt yazın" aria-label="Yanıt"></textarea><button class="btn pri" type="submit" aria-label="Gönder"${dis()}>${icon('send')}</button></form>` : ''}</div>`;
  }
  function reqCard(r) {
    return `<a class="item" href="${E.link('talepler', r.id)}"><div class="meta">${statusTag(r.status)}<span>${esc(E.tpName(r.topic))}</span><span>· ${esc(E.lvName(r.level))}</span>${r.area ? `<span>· ${esc(r.area)}</span>` : ''}</div>
      <h3>${esc(r.title)}</h3><div class="meta"><span>${esc(E.nm(r.author))}</span><span>${E.ago(r.createdAt)}</span>${r.mentor ? `<span>· Mentor: ${esc(E.nm(r.mentor))}</span>` : ''}<span>· ${replyCount('req:' + r.id)} yanıt</span></div></a>`;
  }

  /* ---------------- Tema (program rengi) ---------------- */
  function mixHex(a, b, w) {
    const p = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16));
    const [x, y] = [p(a), p(b)];
    return '#' + x.map((v, i) => Math.round(v * w + y[i] * (1 - w)).toString(16).padStart(2, '0')).join('');
  }
  function applyTheme() {
    const c = (E.cfg().colors) || {};
    const brand = /^#[0-9a-f]{6}$/i.test(c.brand || '') ? c.brand : '#2c286c';
    const accent = /^#[0-9a-f]{6}$/i.test(c.accent || '') ? c.accent : '#f3ce4c';
    const root = document.documentElement;
    root.style.setProperty('--brand-base', brand);
    root.style.setProperty('--accent', accent);
    const meta = $('#meta-theme');
    if (meta) meta.setAttribute('content', window.matchMedia('(prefers-color-scheme: dark)').matches ? mixHex(brand, '#0a0918', 0.62) : brand);
  }

  /* ---------------- Uygulama kabuğu ---------------- */
  function tabsFor(mods) {
    const has = (id) => mods.some((m) => m.id === id);
    const third = ['ortaklar', 'duyurular', 'mentorlar', 'rehber'].find(has);
    return [
      { id: 'pano', title: 'Pano', icon: 'home' },
      has('talepler') ? { id: 'talepler', title: 'Talepler', icon: 'chat' } : null,
      third ? { id: third, title: (mods.find((m) => m.id === third) || {}).tabTitle || (mods.find((m) => m.id === third) || {}).title, icon: (mods.find((m) => m.id === third) || {}).icon } : null,
      { id: 'bildirimler', title: 'Bildirimler', icon: 'bell' },
      { id: 'menu', title: 'Menü', icon: 'grid' },
    ].filter(Boolean);
  }

  function ensureShell(app) {
    if ($('#view', app)) return;
    app.innerHTML = `<div class="shell">
      <header class="topbar" id="topbar"></header>
      <div class="offline-bar" id="offline" hidden>Çevrimdışısınız · kayıtlı veriler gösteriliyor</div>
      <div class="body"><nav class="rail" id="rail" aria-label="Bölümler"></nav><main class="view" id="view" tabindex="-1"></main></div>
      <nav class="tabbar" id="tabbar" aria-label="Ana sekmeler"></nav>
      <button class="fab" id="fab" type="button" hidden data-act="newReq">${icon('plus')}<span>Destek iste</span></button>
      <div class="ptr" id="ptr">${icon('refresh')}</div>
    </div>`;
  }

  let lastKey = '';
  function renderNow() {
    const app = $('#app');
    if (!S.ready) return;
    const parts = E.route();
    if (!S.user || ['sifre-yenile', 'dogrulama', 'gizlilik'].includes(parts[0])) {
      if (!S.user || parts[0] !== 'gizlilik') { lastKey = ''; return E.renderAuth(app, parts); }
    }
    if (!S.memberships.length) { lastKey = ''; return E.renderJoin(app); }
    if (parts[0] === 'yeni-talep') { E.go(S.p + '/talepler'); setTimeout(() => ACT.newReq && ACT.newReq({ dataset: {} }), 80); return; }
    if (parts[0] === 'bildirimler' || parts[0] === 'gizlilik') { E.go(S.p + '/' + parts[0]); return; }
    let [pid, mid, sub] = parts;
    const valid = (x) => S.memberships.some((m) => m.program === x);
    if (!pid || !valid(pid)) { E.go((valid(S.p) ? S.p : S.memberships[0].program) + '/pano'); return; }
    if (pid !== S.p || !S.D) { E.loadProgram(pid); return; }
    ensureShell(app);

    const mods = E.navMods();
    const special = ['bildirimler', 'menu', 'gizlilik'];
    let m = special.includes(mid) ? E.modById(mid) : mods.find((x) => x.id === mid);
    if (!m) { if (mid && S.D.program) { E.go(S.p + '/pano'); return; } m = mods[0]; mid = m && m.id; }
    if (!m) return;

    // Üst çubuk
    const progs = S.memberships.length > 1;
    const title = sub && m.detailTitle ? m.detailTitle : m.title;
    const pname = E.programName() || (S.site && S.site.name) || '';
    const c = E.cfg();
    const logo = logoImg(c, 'tb-logo');
    const ltitle = c.logoTitle || 'Destek Ağı';
    const tagline = c.tagline || (S.site && S.site.name) || '';
    const titleBlock = logo
      ? `<div class="tb-title tb-brand${mid === 'pano' ? '' : ' only-desk'}">${logo}<span class="tb-div" aria-hidden="true"></span><div style="min-width:0"><b>${esc(ltitle)}</b><small class="only-desk">${esc(tagline)}</small></div></div>
         ${mid === 'pano' ? '' : `<div class="tb-title only-phone"><div style="min-width:0"><b>${esc(title)}</b></div></div>`}`
      : `<div class="tb-title">${sub ? '' : mark()}
        <div style="min-width:0"><b class="only-phone">${esc(mid === 'pano' ? pname : title)}</b><b class="only-desk">${esc(pname)}</b><small class="only-desk">${esc(tagline)}</small>${mid === 'pano' ? `<small class="only-phone">${esc(c.tagline || '')}</small>` : ''}</div>
      </div>`;
    $('#topbar').innerHTML = `
      ${sub ? `<a class="ibtn only-phone" href="${E.link(m.id)}" aria-label="Geri">${icon('back')}</a>` : ''}
      ${titleBlock}
      ${progs ? `<button class="prog-switch only-desk" data-act="switchProgram">${icon('switch')}<span>Program değiştir</span></button>` : ''}
      <a class="ibtn only-desk" href="${E.link('bildirimler')}" aria-label="Bildirimler${S.unread ? ', ' + S.unread + ' okunmamış' : ''}">${icon('bell')}${S.unread ? `<span class="dot">${S.unread > 99 ? '99+' : S.unread}</span>` : ''}</a>
      <button class="me-btn only-desk" data-act="userMenu" aria-label="Hesap menüsü">${avatar(E.me())}<span>${esc(S.user.name.split(' ')[0])}</span>${E.isAdmin() ? '<span class="role-pill">Yönetici</span>' : E.isMentor(E.me()) ? '<span class="role-pill">Mentor</span>' : ''}</button>
      ${mid === 'pano' && progs ? `<button class="ibtn only-phone" data-act="switchProgram" aria-label="Program değiştir">${icon('switch')}</button>` : ''}`;

    // Yan menü (masaüstü)
    $('#rail').innerHTML = mods.map((x, i) => {
      const n = x.count ? x.count() : 0;
      const sep = x.bottom && i > 0 && !mods[i - 1].bottom ? '<div class="sep"></div>' : '';
      return `${sep}<a href="${E.link(x.id)}"${x.id === mid ? ' aria-current="page"' : ''}>${icon(x.icon)}<span>${esc(x.title)}</span>${n ? `<span class="cnt">${n}</span>` : ''}</a>`;
    }).join('') + `<div class="rail-foot">${c.logoNote ? `<p>${esc(c.logoNote)}</p>` : ''}<span>${esc((S.site && S.site.name) || '')} · v${esc(S.boot.version || '')}</span><a href="tanitim">Tanıtımı izleyin</a>${S.site && S.site.credit ? `<span class="credit" style="margin-top:10px">${esc(S.site.credit)}</span>` : ''}</div>`;

    // Alt sekmeler (telefon)
    const tabs = tabsFor(mods);
    const cur = tabs.some((t) => t.id === mid) ? mid : 'menu';
    $('#tabbar').innerHTML = tabs.map((t) => {
      const n = t.id === 'bildirimler' ? S.unread : t.id === 'talepler' ? (E.modById('talepler').count || (() => 0))() : 0;
      return `<a href="${E.link(t.id)}"${t.id === cur ? ' aria-current="page"' : ''}><span class="ti">${icon(t.icon)}</span><span>${esc(t.title)}</span>${n ? `<span class="tdot">${n > 99 ? '99+' : n}</span>` : ''}</a>`;
    }).join('');
    document.documentElement.style.setProperty('--tabs', tabs.length);
    $('#tabbar').style.gridTemplateColumns = `repeat(${tabs.length},minmax(0,1fr))`;

    // Yüzen düğme
    const fab = $('#fab');
    fab.hidden = !(E.modEnabled('talepler') && !sub && (mid === 'pano' || mid === 'talepler'));
    $('#offline').hidden = S.online;

    // İçerik
    const view = $('#view');
    const key = parts.join('/');
    const routeChanged = key !== lastKey;
    lastKey = key;
    const keep = {};
    if (!routeChanged) $$('[data-k]', view).forEach((el) => { keep[el.dataset.k] = (el.type === 'checkbox' || el.type === 'radio') ? el.checked : el.value; });
    const ae = document.activeElement;
    const fk = !routeChanged && ae && view.contains(ae) && ae.dataset ? ae.dataset.k : null;
    let sel = null;
    try { if (fk) sel = [ae.selectionStart, ae.selectionEnd]; } catch (e) { /* yok */ }
    let html;
    const loading = !S.D.program;
    if (loading) html = '<div class="skel"></div><div class="skel"></div><div class="skel" style="height:220px"></div>';
    else {
      try { html = m.render(sub || ''); } catch (err) { console.error(err); html = empty('Bu bölüm açılamadı', 'Sayfayı yenileyip tekrar deneyin.'); }
    }
    const banner = E.bannerHtml ? E.bannerHtml(mid) : '';
    view.innerHTML = banner + html;
    $$('[data-k]', view).forEach((el) => {
      const k = el.dataset.k;
      if (!(k in keep)) return;
      if (el.type === 'checkbox' || el.type === 'radio') el.checked = keep[k]; else el.value = keep[k];
    });
    if (fk) {
      const el = view.querySelector(`[data-k="${CSS.escape(fk)}"]`);
      if (el) { el.focus(); try { if (sel && sel[0] != null) el.setSelectionRange(sel[0], sel[1]); } catch (e) { /* yok */ } }
    }
    if (routeChanged) {
      window.scrollTo(0, 0);
      document.title = `${title} · ${(S.site && S.site.name) || ''}`;
      if (m.onShow) m.onShow(sub || '');
    }
  }

  /* ---------------- Olaylar ---------------- */
  document.addEventListener('click', (e) => {
    const el = e.target.closest('[data-act]');
    if (!el || el.disabled) return;
    const fn = ACT[el.dataset.act];
    if (!fn) return;
    if (el.type !== 'checkbox' && el.type !== 'radio') e.preventDefault();
    fn(el, e);
  });
  document.addEventListener('change', (e) => { const el = e.target.closest('[data-chg]'); if (el && ACT[el.dataset.chg]) ACT[el.dataset.chg](el, e); });
  document.addEventListener('input', (e) => { const el = e.target.closest('[data-inp]'); if (el && ACT[el.dataset.inp]) ACT[el.dataset.inp](el, e); });
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.dataset && f.dataset.sub && ACT[f.dataset.sub]) { e.preventDefault(); ACT[f.dataset.sub](f, e); }
  });
  document.addEventListener('toggle', (e) => { const d = e.target; if (d.dataset && d.dataset.tog) S.open[d.dataset.tog] = d.open; }, true);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && sheetStack.length) closeSheet();
    // Yanıt kutusunda Ctrl/Cmd+Enter gönderir
    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && e.target.closest('form.compose')) { e.preventDefault(); e.target.closest('form').requestSubmit(); }
  });
  window.addEventListener('hashchange', () => { if (sheetStack.length) sheetStack.slice().forEach((s) => s.close()); E.render(); });

  /* ---------------- Ortak işlemler ---------------- */
  Object.assign(ACT, {
    closeSheet,
    setf: (el) => { S.f[el.dataset.key] = el.dataset.val; E.render(); },
    filt: (el) => { S.f[el.dataset.key] = el.value; E.render(); },
    reply: async (f) => {
      const t = f.querySelector('textarea');
      const v = t.value.trim();
      if (!v) return;
      const ok = await run(() => E.save('replies', { parent: f.dataset.p, body: v }), null, f.querySelector('button'));
      if (ok) {
        const t2 = document.querySelector(`[data-k="${CSS.escape(t.dataset.k)}"]`);
        if (t2) t2.value = '';
      }
    },
    delReply: async (el) => {
      if (await confirmSheet('Yanıt silinsin mi?', 'Bu işlem geri alınamaz.', 'Sil', true)) run(() => E.remove('replies', el.dataset.id), 'Yanıt silindi.');
    },
    switchProgram: () => {
      const all = (S.site && S.site.programs) || [];
      const mine = S.memberships.map((m) => all.find((p) => p.id === m.program) || { id: m.program, name: m.program, short: m.program });
      openSheet(`<h2>Program seçin</h2><div class="menu-list">${mine.map((p) => `<a href="#/${esc(p.id)}/pano"${p.id === S.p ? ' aria-current="page"' : ''}>${icon(p.id === S.p ? 'check' : 'right')}<span>${esc(p.short || p.name)}${p.tagline ? `<br><small class="muted" style="font-weight:400">${esc(p.tagline)}</small>` : ''}</span></a>`).join('')}</div>
        ${all.filter((p) => p.active && !S.memberships.some((m) => m.program === p.id)).length ? `<div class="menu-sep"></div><p class="muted small">Katılabileceğiniz programlar</p><div class="menu-list">${all.filter((p) => p.active && !S.memberships.some((m) => m.program === p.id)).map((p) => `<button data-act="joinProgram" data-id="${esc(p.id)}">${icon('plus')}<span>${esc(p.short || p.name)}</span></button>`).join('')}</div>` : ''}`, { label: 'Program seçin' });
    },
    joinProgram: async (el) => {
      const ok = await run(async () => { await E.api('member/join', { p: el.dataset.id }); await E.refreshMe(); }, 'Programa katıldınız.', el);
      if (ok) { closeSheet(); E.go(el.dataset.id + '/pano'); }
    },
    userMenu: () => E.openUserMenu && E.openUserMenu(),
  });

  Object.assign(E, {
    IC, icon, mark, avatar, empty, opts, pageHead, toast, run, openSheet, closeSheet, openForm, confirmSheet, fieldHtml, readForm,
    STATUS, statusTag, logoImg, logoId, mixHex, mentorStats, badges, suggest, replies, replyCount, thread, reqCard, applyTheme, renderNow, canWrite, dis,
  });
})();
