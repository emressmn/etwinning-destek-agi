/* Ortak bul: yabancı ve Türkiye'den okulların rehberi. Arama sunucuda yapılır; on binlerce kayıtla çalışır. */
'use strict';
(function () {
  const E = window.ETD;
  const { esc, S, icon } = E;
  const P = { rows: [], total: 0, page: 1, loading: false, key: '', countries: [], all: 0, error: null };
  let searchT = 0;

  const filters = () => ({ q: S.f.pq || '', country: S.f.pco || '', type: S.f.pty || '', level: S.f.plv || '' });
  async function load(reset = true) {
    if (!S.online) { P.error = 'Ortak okul araması için internet bağlantısı gerekir.'; E.render(); return; }
    const f = filters();
    const key = JSON.stringify(f);
    if (reset) { P.page = 1; P.key = key; }
    P.loading = true; P.error = null; E.render();
    try {
      const r = await E.api('partners/search', undefined, { query: Object.assign({ p: S.p, page: P.page, per: 40 }, f) });
      if (P.key !== key) return;
      P.rows = reset ? r.rows : P.rows.concat(r.rows);
      P.total = r.total;
    } catch (e) { P.error = e.message; }
    P.loading = false; E.render();
  }
  async function loadCountries() {
    try { const r = await E.api('partners/countries', undefined, { query: { p: S.p } }); P.countries = r.countries; P.all = r.total; E.render(); } catch (e) { /* yok */ }
  }

  /* ---- Toplu aktarım: tablodan yapıştırılan satırları okur ---- */
  function splitRow(line, d) {
    const out = []; let cur = ''; let q = false;
    for (let i = 0; i < line.length; i++) {
      const ch = line[i];
      if (q) { if (ch === '"') { if (line[i + 1] === '"') { cur += '"'; i++; } else q = false; } else cur += ch; }
      else if (ch === '"') q = true; else if (ch === d) { out.push(cur); cur = ''; } else cur += ch;
    }
    out.push(cur);
    return out.map((s) => s.trim());
  }
  function guessLevel(s, def) {
    s = String(s || '').toLocaleLowerCase('tr-TR');
    if (/anaokul|okul ?öncesi|infanzia|kindergarten|pre-?school|nursery|maternelle/.test(s)) return 'anaokulu';
    if (/ilkokul|primary|primaria|elementary|grundschule|école primaire/.test(s)) return 'ilkokul';
    if (/ortaokul|primo grado|lower secondary|middle|collège/.test(s)) return 'ortaokul';
    if (/lise|liceo|high school|upper secondary|secondo grado|lycée|gymnasium/.test(s)) return 'lise';
    return def;
  }
  function parseCSV(t, dflt) {
    const lines = t.replace(/\r/g, '').split('\n').filter((l) => l.trim());
    if (!lines.length) return [];
    const d = [';', '\t', ','].map((c) => [c, lines[0].split(c).length]).sort((a, b) => b[1] - a[1])[0][0];
    const first = splitRow(lines[0], d).map((s) => s.toLocaleLowerCase('tr-TR'));
    const K = { name: /okul|school|kurum|istituto|scuola|^ad|name/, country: /ülke|ulke|country|paese/, city: /şehir|sehir|city|città|citta|^il$/, web: /web|site|url/, email: /e-?posta|mail/, level: /kademe|level|tipo|tür/, lang: /dil|lang/, areas: /alan|branş|subject/ };
    const hasHead = first.some((c) => Object.values(K).some((r) => r.test(c)) && !c.includes('@'));
    const map = {};
    if (hasHead) first.forEach((c, i) => { for (const k in K) if (map[k] == null && K[k].test(c)) { map[k] = i; break; } });
    return lines.slice(hasHead ? 1 : 0).map((l) => {
      const c = splitRow(l, d);
      const o = {};
      if (hasHead) { for (const k in map) o[k] = c[map[k]] || ''; }
      else {
        o.email = c.find((x) => x.includes('@')) || '';
        o.web = c.find((x) => !x.includes('@') && /^(https?:\/\/|www\.)|\.[a-z]{2,}(\/|$)/i.test(x)) || '';
        o.name = c.find((x) => x && x !== o.email && x !== o.web) || '';
      }
      return { name: o.name || o.web || o.email, country: o.country || dflt.country, city: o.city || '', web: o.web ? E.normUrl(o.web) : '', email: o.email || '', level: guessLevel(o.level || o.name, dflt.level), lang: o.lang || '', areas: o.areas ? o.areas.split(/[,/]/).map((s) => s.trim()).filter(Boolean) : [] };
    }).filter((x) => x.name);
  }

  function importForm() {
    E.openForm({
      title: 'Okul listesini toplu aktar',
      intro: 'Elektronik tablodan kopyaladığınız satırları yapıştırın. Başlık satırı varsa okul, ülke, şehir, web, e-posta ve kademe sütunları kendiliğinden tanınır; yoksa her satırda okul adı, web sitesi ve e-posta aranır. Aynı e-posta adresi ikinci kez eklenmez.',
      fields: [
        { id: 'csv', label: 'Satırlar (CSV ya da tablo)', type: 'textarea', rows: 9, req: true, ph: 'okul;web;e-posta\nIstituto Comprensivo …;www.….it;…@….it' },
        { id: 'country', label: 'Varsayılan ülke', val: 'İtalya' },
        { id: 'level', label: 'Varsayılan kademe', type: 'select', options: E.levels(), val: 'ilkokul' },
      ],
      submitLabel: 'Aktar',
      submit: async (v, prog) => {
        const rows = parseCSV(v.csv, { country: v.country || '', level: v.level });
        if (!rows.length) throw new Error('Okunabilir satır bulunamadı.');
        prog.hidden = false;
        let added = 0; let skipped = 0;
        for (let i = 0; i < rows.length; i += 1000) {
          const chunk = rows.slice(i, i + 1000);
          const r = await E.api('partners/import', { p: S.p, rows: chunk, country: v.country, level: v.level });
          added += r.added; skipped += r.skipped;
          prog.textContent = `${Math.min(i + chunk.length, rows.length)} / ${rows.length} satır işlendi`;
        }
        E.toast(`${added} okul eklendi${skipped ? `, ${skipped} tekrar ya da eksik satır atlandı` : ''}.`);
        loadCountries(); load(true);
      },
    });
  }

  function partnerForm() {
    E.openForm({
      title: 'Ortak okul ekle',
      intro: 'Yabancı ya da Türkiye’den, eTwinning ve Erasmus+ projelerine açık bir okulu rehbere ekleyin.',
      fields: [
        { id: 'name', label: 'Okul adı', req: true, max: 255 },
        { id: 'type', label: 'Tür', type: 'select', options: [{ id: 'yabanci', name: 'Yabancı okul' }, { id: 'yerli', name: 'Türkiye’den okul' }], val: 'yabanci' },
        { id: 'country', label: 'Ülke', req: true, ph: 'Örn. İtalya' },
        { id: 'city', label: 'Şehir' },
        { id: 'level', label: 'Kademe', type: 'select', options: E.levels(), val: 'ilkokul' },
        { id: 'areas', label: 'İlgi alanları', hint: 'Virgülle ayırın', ph: 'STEM, çevre, dil' },
        { id: 'web', label: 'Web sitesi', type: 'url', ph: 'https://' },
        { id: 'email', label: 'E-posta', type: 'email' },
        { id: 'lang', label: 'Çalışma dili', ph: 'İngilizce' },
        { id: 'note', label: 'Not', type: 'textarea', rows: 3, ph: 'Önceki proje deneyimi, iletişim kurulan öğretmen vb.' },
      ],
      submit: async (v) => {
        await E.api('partners/add', { p: S.p, partner: Object.assign({}, v, { areas: v.areas.split(',').map((s) => s.trim()).filter(Boolean), web: E.normUrl(v.web) }) });
        E.toast('Okul rehbere eklendi.');
        loadCountries(); load(true);
      },
    });
  }

  E.def({
    id: 'ortaklar', title: 'Ortak bul', icon: 'globe', order: 5,
    onShow() { if (!P.countries.length) loadCountries(); if (P.key !== JSON.stringify(filters()) || !P.rows.length) load(true); },
    render() {
      const f = filters();
      const right = `${E.isAdmin() ? `<button class="btn" data-act="importP"${E.dis()}>Toplu aktar</button>` : ''}<button class="btn pri" data-act="newP"${E.dis()}>${icon('plus')}Okul ekle</button>${E.modEnabled('talepler') ? `<button class="btn sun" data-act="newReq" data-topic="ortak"${E.dis()}>Mentordan ortak iste</button>` : ''}`;
      const chips = P.countries.length ? `<div class="scroller" role="group" aria-label="Ülke"><button class="chip" data-act="pco" data-val="" aria-pressed="${!f.country}">Tümü <span class="n">${P.all}</span></button>${P.countries.slice(0, 20).map((c) => `<button class="chip" data-act="pco" data-val="${esc(c.value)}" aria-pressed="${f.country === c.value && !!c.value}">${esc(c.country)} <span class="n">${c.n}</span></button>`).join('')}</div>` : '';
      const table = P.rows.length ? `<p class="muted small">${P.total.toLocaleString('tr-TR')} okul</p>
        <div class="scroll"><table class="stack-t"><thead><tr><th>Okul</th><th>Ülke / şehir</th><th>Kademe</th><th>İletişim</th><th></th></tr></thead><tbody>
        ${P.rows.map((p) => { const w = E.safeUrl(p.web); return `<tr><td data-l="Okul"><b>${esc(p.name)}</b>${p.areas.length ? `<div class="sub">${esc(p.areas.join(', '))}</div>` : ''}${p.note ? `<div class="sub">${esc(p.note)}</div>` : ''}</td>
          <td data-l="Ülke">${esc(p.country)}${p.city ? ` · ${esc(p.city)}` : ''}</td><td data-l="Kademe">${esc(E.lvName(p.level))}</td>
          <td data-l="İletişim" style="overflow-wrap:anywhere">${w ? `<a href="${esc(w)}" target="_blank" rel="noopener">Web sitesi</a>` : ''}${p.email ? `<div class="sub"><a href="mailto:${esc(p.email)}">${esc(p.email)}</a></div>` : ''}${p.lang ? `<div class="sub">${esc(p.lang)}</div>` : ''}</td>
          <td>${(p.addedBy === E.me() || E.isAdmin()) ? `<button class="lnk red" data-act="delP" data-id="${p.id}">Sil</button>` : ''}</td></tr>`; }).join('')}
        </tbody></table></div>${P.rows.length < P.total ? `<p style="margin-top:12px"><button class="btn" data-act="moreP"${P.loading ? ' disabled' : ''}>${P.loading ? 'Yükleniyor…' : `${Math.min(40, P.total - P.rows.length)} okul daha göster`}</button></p>` : ''}`
        : P.loading ? '<div class="skel"></div><div class="skel"></div>'
          : E.empty(P.error ? 'Liste yüklenemedi' : (P.all ? 'Bu filtrede okul yok' : 'Rehber henüz boş'), P.error || 'Okul ekleyin ya da yöneticiniz elindeki listeleri “Toplu aktar” ile yüklesin.');
      return `${E.pageHead('Ortak bul', 'Yabancı ve Türkiye’den okullar. Ortak çalışmalar için kademelerin yakın olmasına dikkat edin.', right)}${chips}
        <div class="filters"><input type="search" data-k="pq" data-inp="psearch" placeholder="Okul, şehir, alan ara" aria-label="Ara" value="${esc(f.q)}">
          <select data-chg="pfilt" data-key="pty" aria-label="Tür">${E.opts([{ id: 'yabanci', name: 'Yabancı okullar' }, { id: 'yerli', name: 'Türkiye’den okullar' }], f.type, 'Tüm okullar')}</select>
          <select data-chg="pfilt" data-key="plv" aria-label="Kademe">${E.opts(E.levels(), f.level, 'Tüm kademeler')}</select></div>${table}`;
    },
    actions: {
      newP: () => partnerForm(),
      importP: () => importForm(),
      moreP: () => { P.page++; load(false); },
      pco: (el) => { S.f.pco = el.dataset.val; load(true); },
      pfilt: (el) => { S.f[el.dataset.key] = el.value; load(true); },
      psearch: (el) => { S.f.pq = el.value; clearTimeout(searchT); searchT = setTimeout(() => load(true), 300); },
      delP: async (el) => {
        if (await E.confirmSheet('Okul rehberden çıkarılsın mı?', '', 'Çıkar', true)) {
          const ok = await E.run(() => E.api('partners/delete', { p: S.p, id: Number(el.dataset.id) }), 'Okul rehberden çıkarıldı.');
          if (ok) { P.rows = P.rows.filter((x) => String(x.id) !== el.dataset.id); P.total--; loadCountries(); E.render(); }
        }
      },
    },
  });
  E.partnerParse = parseCSV;
})();
