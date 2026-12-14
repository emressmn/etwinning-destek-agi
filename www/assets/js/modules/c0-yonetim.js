/* Yönetim: üye ve mentor onayları, program ayarları, bölümler ve kademeler; site yöneticisi için site ayarları, programlar ve işlem kayıtları. */
'use strict';
(function () {
  const E = window.ETD;
  const { $, $$, esc, S, icon } = E;
  const savedTab = (() => { try { return sessionStorage.getItem('etd_adm_tab') || 'uyeler'; } catch (e) { return 'uyeler'; } })();
  const A = { tab: savedTab, members: null, q: '', settings: null, programs: null, presets: [], audit: null, upd: null, err: null };

  async function loadMembers() {
    try { const r = await E.api('admin/members', undefined, { query: { p: S.p } }); A.members = r.members; A.err = null; } catch (e) { A.err = e.message; }
    E.render();
  }
  async function loadStats() { try { S.ui.stats = await E.api('admin/stats', undefined, { query: { p: S.p } }); E.render(); } catch (e) { /* yok */ } }
  async function loadSettings() { try { A.settings = await E.api('admin/settings', {}); E.render(); } catch (e) { A.err = e.message; E.render(); } }
  async function loadPrograms() { try { const r = await E.api('admin/programs'); A.programs = r.programs; A.presets = r.presets; E.render(); } catch (e) { A.err = e.message; E.render(); } }
  async function loadAudit() { try { A.audit = (await E.api('admin/audit')).items; E.render(); } catch (e) { A.err = e.message; E.render(); } }
  async function loadUpdate(route = 'update/status', body) {
    try { A.upd = await E.api(route, body); A.err = null; E.render(); } catch (e) { if (route !== 'update/status') throw e; A.err = e.message; E.render(); }
  }
  function loadTab() {
    if (!S.online) return;
    if (A.tab === 'uyeler') { loadMembers(); loadStats(); }
    if (A.tab === 'site') loadSettings();
    if (A.tab === 'programlar') loadPrograms();
    if (A.tab === 'kayitlar') loadAudit();
    if (A.tab === 'guncelleme') loadUpdate();
  }
  async function saveProgram(config, extra = {}, msg = 'Ayarlar kaydedildi.') {
    const r = await E.api('admin/program', Object.assign({ p: S.p, config }, extra));
    S.D.program = r.program;
    E.applyTheme();
    E.saveCache();
    E.toast(msg);
    E.render();
    E.refreshMe().catch(() => {});
  }
  const cfgCopy = () => JSON.parse(JSON.stringify(E.cfg()));

  /* ---------------- Üyeler ---------------- */
  function memberTags(m) {
    return [
      m.isSuper ? '<span class="tag t-sun">Site yöneticisi</span>' : m.role === 'admin' ? '<span class="tag t-sun">Yönetici</span>' : '',
      m.mentor === 'approved' ? '<span class="tag t-eslesti">Mentor</span>' : m.mentor === 'pending' ? '<span class="tag t-acik">Mentor başvurusu</span>' : '',
      m.status === 'disabled' ? '<span class="tag t-hi">Pasif</span>' : m.status === 'pending' ? '<span class="tag t-acik">Onay bekliyor</span>' : '',
    ].join('');
  }
  function membersTab() {
    const st = S.ui.stats;
    const statsHtml = st ? `<div class="stats" style="margin-bottom:16px">
      <div class="stat"><b>${st.members}</b><span>etkin üye</span></div><div class="stat"><b>${st.mentors}</b><span>mentor</span></div>
      <div class="stat"><b>${(st.requests.acik || 0)}</b><span>açık talep</span></div><div class="stat"><b>${(st.requests.cozuldu || 0)}</b><span>çözülen talep</span></div>
      <div class="stat"><b>${st.partners}</b><span>ortak okul</span></div><div class="stat"><b>${st.pushDevices}</b><span>bildirimli cihaz</span></div></div>` : '';
    if (!A.members) return statsHtml + (A.err ? E.empty('Üyeler yüklenemedi', A.err) : '<div class="skel"></div><div class="skel"></div>');
    const pendU = A.members.filter((m) => m.status === 'pending');
    const pendM = A.members.filter((m) => m.status === 'active' && m.mentor === 'pending');
    const q = A.q.toLocaleLowerCase('tr-TR');
    const rest = A.members.filter((m) => m.status !== 'pending' && (!q || (m.name + ' ' + m.email + ' ' + m.school).toLocaleLowerCase('tr-TR').includes(q)));
    const pendCard = (m, kind) => `<div class="mrow mrow-u">${E.avatar(m.id, '', m.name)}<div><b>${esc(m.name)}</b><div class="meta">${esc(m.school)} · ${esc(m.email)}</div>${kind === 'mentor' ? `<div class="small">Uzmanlık: ${esc(((m.profile && m.profile.expertise) || []).map(E.tpName).join(', ') || '—')}</div>` : `<div class="small muted">Kayıt: ${E.ago(m.createdAt)}${m.emailVerified ? ' · e-posta doğrulandı' : ''}</div>`}</div>
      <div class="row wrap end"><button class="btn sm pri" data-act="mop" data-u="${m.id}" data-op="${kind === 'mentor' ? 'approve_mentor' : 'approve_user'}">Onayla</button><button class="btn sm ghost danger" data-act="mop" data-u="${m.id}" data-op="${kind === 'mentor' ? 'reject_mentor' : 'reject_user'}">Reddet</button></div></div>`;
    return `${statsHtml}
      ${pendU.length ? `<section class="card" style="margin-bottom:16px"><h2>Onay bekleyen kayıtlar (${pendU.length})</h2>${pendU.map((m) => pendCard(m, 'user')).join('')}</section>` : ''}
      ${pendM.length ? `<section class="card" style="margin-bottom:16px"><h2>Mentorluk başvuruları (${pendM.length})</h2>${pendM.map((m) => pendCard(m, 'mentor')).join('')}</section>` : ''}
      <section class="card"><div class="row between wrap"><h2>Üyeler (${A.members.length - pendU.length})</h2><input type="search" data-k="am-q" data-inp="amq" placeholder="Ad, e-posta, okul ara" style="max-width:260px" value="${esc(A.q)}"></div>
        <div style="margin-top:8px">${rest.map((m) => `<div class="mrow mrow-u">${E.avatar(m.id, '', m.name)}<div><b>${esc(m.name)}</b> ${memberTags(m)}<div class="meta">${esc(m.school)} · ${esc(m.email)}</div><div class="small muted">${m.lastLogin ? 'Son giriş ' + E.ago(m.lastLogin) : 'Henüz giriş yapmadı'}</div></div><button class="btn sm" data-act="memberMenu" data-u="${m.id}">İşlemler</button></div>`).join('') || '<p class="muted">Sonuç yok.</p>'}</div></section>`;
  }
  function memberMenu(uid) {
    const m = (A.members || []).find((x) => x.id === uid);
    if (!m) return;
    const self = uid === E.me();
    const ops = [];
    if (m.role !== 'admin') ops.push(['make_admin', 'shield', 'Program yöneticisi yap']);
    else if (!m.isSuper && !self) ops.push(['remove_admin', 'shield', 'Yöneticiliği kaldır']);
    if (m.mentor === 'approved') ops.push(['remove_mentor', 'users', 'Mentorluğu kaldır']);
    else ops.push(['approve_mentor', 'users', 'Mentor olarak onayla']);
    ops.push(['reset_link', 'lock', 'Şifre yenileme bağlantısı oluştur']);
    if (!self) ops.push(m.status === 'disabled' ? ['enable', 'check', 'Hesabı etkinleştir'] : ['disable', 'x', 'Hesabı pasifleştir']);
    if (!self) ops.push(['remove', 'trash', 'Programdan çıkar']);
    if (E.isSuper() && !self) ops.push(m.isSuper ? ['remove_super', 'gear', 'Site yöneticiliğini kaldır'] : ['make_super', 'gear', 'Site yöneticisi yap']);
    E.openSheet(`<div class="person" style="margin-bottom:6px">${E.avatar(m.id, 'lg', m.name)}<div><b>${esc(m.name)}</b><div class="meta">${esc(m.email)}</div><div>${memberTags(m)}</div></div></div>
      <div class="menu-list">${ops.map(([op, ic, l]) => `<button data-act="mop" data-u="${m.id}" data-op="${op}">${icon(ic)}<span>${esc(l)}</span></button>`).join('')}</div>`, { label: m.name });
  }

  /* ---------------- Program ayarları ---------------- */
  const lines = (arr, fn) => (arr || []).map(fn).join('\n');
  function programTab() {
    const c = E.cfg();
    const r = c.rehber || {};
    const prog = E.program() || {};
    return `<form data-sub="saveProgramCfg" class="stack">
      <section class="card"><h2>Görünüm</h2><div style="margin-top:12px">
        <div class="cols" style="margin-top:0;gap:0 16px"><label class="f">Program adı<input name="pc-name" value="${esc(prog.name || '')}" required maxlength="120"></label><label class="f">Kısa ad <small>Üst çubukta görünür</small><input name="pc-short" value="${esc(c.short || '')}" maxlength="40"></label></div>
        <label class="f">Alt başlık<input name="pc-tagline" value="${esc(c.tagline || '')}" maxlength="200"></label>
        <label class="f">Pano karşılama metni <small>Boş bırakılırsa pilot kademeleri yazılır</small><input name="pc-welcome" value="${esc(c.welcome || '')}" maxlength="1000"></label>
        <div class="cols" style="margin-top:0;gap:0 16px"><label class="f">Logo <small>Üst çubukta ve giriş ekranında</small><select name="pc-logo">${E.opts([{ id: '', name: 'Logo yok (yalnızca yazı)' }].concat(((S.site && S.site.logos) || []).map((id) => ({ id, name: id === 'etwinning' ? 'eTwinning logosu' : id }))), c.logo || '')}</select></label><label class="f">Logo yanındaki yazı<input name="pc-logoTitle" value="${esc(c.logoTitle || '')}" maxlength="60" placeholder="Destek Ağı"></label></div>
        <label class="f">Logo açıklaması <small>Giriş ekranında ve menü altında görünür</small><textarea name="pc-logoNote" rows="2" maxlength="400">${esc(c.logoNote || '')}</textarea></label>
        <div class="row wrap" style="gap:18px"><label class="f">Ana renk<input type="color" name="pc-brand" value="${esc((c.colors || {}).brand || '#2c286c')}" style="width:90px;padding:4px"></label><label class="f">Vurgu rengi<input type="color" name="pc-accent" value="${esc((c.colors || {}).accent || '#f3ce4c')}" style="width:90px;padding:4px"></label></div>
      </div></section>
      <section class="card"><h2>Listeler</h2><p class="muted small">Her satıra bir değer yazın.</p><div style="margin-top:12px">
        <label class="f">Talep konuları<textarea name="pc-topics" rows="7">${esc(lines(E.topics(), (t) => t.name))}</textarea></label>
        <label class="f">Ders alanları<textarea name="pc-areas" rows="6">${esc(lines(c.areas, (x) => x))}</textarea></label>
        <label class="f">Ortak ürün türleri <small>Web 2.0 araç kataloğundaki filtreler</small><textarea name="pc-products" rows="5">${esc(lines(c.products, (x) => x))}</textarea></label>
      </div></section>
      <section class="card"><h2>Platform rehberi</h2><p class="muted small">Her satır: <b>Başlık | Açıklama</b></p><div style="margin-top:12px">
        <label class="f">Adımlar<textarea name="pc-steps" rows="8">${esc(lines(r.steps, (s) => s[0] + ' | ' + s[1]))}</textarea></label>
        <label class="f">Sık sorulanlar <small>Soru | Cevap</small><textarea name="pc-faq" rows="5">${esc(lines(r.faq, (s) => s[0] + ' | ' + s[1]))}</textarea></label>
        <label class="f">Bağlantılar <small>Başlık | https://adres</small><textarea name="pc-links" rows="4">${esc(lines(r.links, (l) => l.title + ' | ' + l.url))}</textarea></label>
      </div></section>
      <div><button class="btn pri" type="submit"${E.dis()}>Program ayarlarını kaydet</button></div></form>`;
  }

  /* ---------------- Bölümler ve kademeler ---------------- */
  function sectionsTab() {
    const c = E.cfg();
    const mods = E.allMods().filter((m) => !m.bottom);
    const dis = (c.modules || {}).disabled || [];
    return `<section class="card"><h2>Bölümler</h2><p class="muted small">Kapatılan bölüm menüden kalkar, verisi silinmez. Oklarla sırayı değiştirin.</p>
        ${mods.map((m, i) => { const on = !dis.includes(m.id); return `<div class="mrow"><span style="color:var(--brand)">${icon(m.icon)}</span><div><b>${esc(m.title)}</b>${m.section ? ' <span class="tag">Özel bölüm</span>' : ''}</div><div class="row"><button class="btn sm ghost" data-act="modMove" data-id="${esc(m.id)}" data-d="-1"${i === 0 ? ' disabled' : ''} aria-label="Yukarı">↑</button><button class="btn sm ghost" data-act="modMove" data-id="${esc(m.id)}" data-d="1"${i === mods.length - 1 ? ' disabled' : ''} aria-label="Aşağı">↓</button><button class="switch" role="switch" aria-checked="${on || !!m.core}" aria-label="${esc(m.title)}" data-act="modToggle" data-id="${esc(m.id)}"${m.core ? ' disabled' : ''}></button>${m.section ? `<button class="btn sm ghost danger" data-act="delSection" data-id="${esc(m.section.id)}" aria-label="Sil">${icon('trash')}</button>` : ''}</div></div>`; }).join('')}
        <p style="margin-top:12px"><button class="btn" data-act="newSection"${E.dis()}>${icon('plus')}Yeni bölüm ekle</button></p></section>
      <section class="card" style="margin-top:16px"><h2>Kademeler</h2><p class="muted small">Pilot anaokulu ve ilkokulla başlar; ortaokul ve lise hazır olduğunda buradan açılır.</p>
        ${E.levels().map((l) => { const on = (c.activeLevels || []).includes(l.id); return `<div class="mrow"><span></span><div><b>${esc(l.name)}</b> <span class="muted small">${l.g === 1 ? 'Grup 1' : 'Grup 2'}</span></div><button class="switch" role="switch" aria-checked="${on}" aria-label="${esc(l.name)}" data-act="lvToggle" data-id="${esc(l.id)}"></button></div>`; }).join('')}</section>
      <section class="card" style="margin-top:16px"><h2>Geliştiriciler için: yeni modül</h2>
        <p class="small">Her bölüm bağımsız bir modüldür. <code>assets/js/modules/</code> klasörüne bir dosya eklemek yeni bölümü menüye, sıralamaya ve bu panele kendiliğinden ekler:</p>
<pre class="code">ETD.def({
  id: 'egitimler',
  title: 'Eğitim takvimi',
  icon: 'calendar',
  render() { return '&lt;h1&gt;Eğitim takvimi&lt;/h1&gt;'; },
});</pre>
        <p class="small muted">Sunucuda yeni veri türü gerekiyorsa <code>app/modules/</code> klasörüne erişim kurallarını tanımlayan bir dosya eklenir; tablo oluşturmak gerekmez.</p></section>`;
  }

  /* ---------------- Site ayarları ---------------- */
  function siteTab() {
    const s = A.settings;
    if (!s) return A.err ? E.empty('Ayarlar yüklenemedi', A.err) : '<div class="skel"></div>';
    const m = s.mail || {};
    return `<form data-sub="saveSite" class="stack">
      <section class="card"><h2>Genel</h2><div style="margin-top:12px">
        <div class="cols" style="margin-top:0;gap:0 16px"><label class="f">Site adı<input name="s-name" value="${esc(s.site_name)}" required></label><label class="f">Site adresi<input name="s-url" value="${esc(s.site_url)}"></label></div>
        <label class="f">Yeni kayıtlar<select name="s-reg">${E.opts([{ id: 'approval', name: 'Yönetici onayıyla açılır (önerilen)' }, { id: 'open', name: 'Hemen açılır' }], s.registration)}</select></label>
        <label class="f">İletişim ve kurtarma e-postası <small>Kayıt ekranında, aydınlatma metninde ve şifre yardımında gösterilir</small><input name="s-contact" type="email" value="${esc(s.contact_email || '')}"></label>
        <label class="f">Alt bilgi <small>Menünün ve giriş ekranının altında görünür; ör. “Designed by Ad Soyad”</small><input name="s-credit" value="${esc(s.credit || '')}" maxlength="120"></label>
        <label class="check f"><input type="checkbox" name="s-verify"${s.email_verify ? ' checked' : ''}> <span>Kayıtta e-posta doğrulaması iste <small class="muted">(e-posta gönderimi çalışıyorsa açın)</small></span></label>
      </div></section>
      <section class="card"><h2>E-posta gönderimi</h2><p class="muted small">Şifre sıfırlama, kayıt onayı ve bildirim e-postaları için.</p>
        ${s.mailProblem ? `<div class="banner warn" style="margin:12px 0 0"><span>${icon('mail')} ${esc(s.mailProblem)}</span></div>` : '<div class="banner info" style="margin:12px 0 0"><span>' + icon('check') + ' E-posta gönderimi hazır.</span></div>'}
        ${String(m.host || '').includes('gmail') ? `<details class="help" style="margin-top:12px"${s.mailProblem ? ' open' : ''}><summary>Gmail uygulama şifresi nasıl alınır?</summary><ol>
          <li><b>${esc(m.user || 'Gmail')}</b> hesabıyla <b>myaccount.google.com</b> adresine girin.</li>
          <li><b>Güvenlik</b> bölümünde <b>2 Adımlı Doğrulama</b>yı açın (açıksa geçin).</li>
          <li>Üstteki arama kutusuna <b>Uygulama şifreleri</b> yazın, açılan sayfada ad olarak “Destek Ağı” yazıp <b>Oluştur</b>’a basın.</li>
          <li>Gösterilen 16 harfli şifreyi aşağıdaki <b>Şifre</b> kutusuna yapıştırın, kaydedin ve kendinize deneme e-postası gönderin.</li></ol>
          <p class="muted small">Bu şifre yalnızca e-posta göndermek içindir; Gmail şifrenizi buraya yazmayın. İstediğiniz zaman aynı sayfadan iptal edebilirsiniz.</p></details>` : ''}
        <div style="margin-top:12px">
        <div class="row wrap" style="margin-bottom:12px"><button class="btn sm" type="button" data-act="gmailPreset">${icon('mail')}Gmail ile gönder</button></div>
        <label class="f">Yöntem<select name="m-driver">${E.opts([{ id: 'mail', name: 'Sunucunun kendi e-postası' }, { id: 'smtp', name: 'SMTP sunucusu' }], m.driver)}</select></label>
        <div class="cols" style="margin-top:0;gap:0 16px"><label class="f">Gönderen adresi<input name="m-from" type="email" value="${esc(m.from)}"></label><label class="f">Gönderen adı<input name="m-from_name" value="${esc(m.from_name)}"></label>
        <label class="f">SMTP sunucusu<input name="m-host" value="${esc(m.host)}" placeholder="smtp.ornek.com"></label><label class="f">Bağlantı noktası<input name="m-port" type="number" value="${esc(m.port)}"></label>
        <label class="f">Güvenlik<select name="m-secure">${E.opts([{ id: 'tls', name: 'STARTTLS (587)' }, { id: 'ssl', name: 'SSL (465)' }, { id: 'none', name: 'Yok' }], m.secure)}</select></label><label class="f">Kullanıcı adı<input name="m-user" value="${esc(m.user)}" autocomplete="off"></label>
        <label class="f">Şifre <small>${m.hasPass ? 'Kayıtlı; değiştirmek için yazın' : (String(m.host || '').includes('gmail') ? '16 harfli uygulama şifresi' : '')}</small><input name="m-pass" type="password" autocomplete="new-password"></label></div>
        <button class="btn sm" type="button" data-act="testMail">${icon('mail')}Kendime deneme e-postası gönder</button>
      </div></section>
      <section class="card"><h2>Aydınlatma metni</h2><p class="muted small">Kayıt ekranında onaylatılır. Taslak metni kurumunuzun yetkili birimine gözden geçirtin.</p><textarea name="s-privacy" rows="12" style="margin-top:10px">${esc(s.privacy_text)}</textarea></section>
      <div class="row wrap"><button class="btn pri" type="submit"${E.dis()}>Site ayarlarını kaydet</button></div>
      <section class="card"><h2>Yedek</h2><p class="muted small">Tüm kullanıcılar, programlar, talepler ve okul rehberi tek bir dosya olarak iner. Düzenli aralıklarla alın ve güvenli bir yerde saklayın.</p><a class="btn" href="api.php?r=admin/backup" download>${icon('install')}Yedeği indir</a>
        <p class="muted small" style="margin-top:10px">Sürüm ${esc(s.version)} · PHP ${esc(s.php)}</p></section>
    </form>`;
  }

  /* ---------------- Güncelleme ---------------- */
  function afterServerUpdate(res) {
    if (res.result === 'same') return E.toast('Kurulu dosyalar zaten bu sürümle aynı.');
    const msg = res.result === 'rolledback' ? `${res.version} sürümüne dönüldü.` : `${res.version} sürümü kuruldu${res.health === 'unknown' ? ' (sunucu kendini denetleyemedi; siteyi bir kez açıp kontrol edin)' : ''}.`;
    E.toast(msg + ' Uygulama yenileniyor…');
    setTimeout(() => { try { sessionStorage.setItem('etd_updated_from', S.boot.version || ''); } catch (e) { /* yok */ } location.reload(); }, 1600);
  }
  const UPD_KIND = { ok: ['t-ok', 'Kuruldu'], fail: ['t-hi', 'Geri dönüldü'], error: ['t-hi', 'Kurulamadı'], rollback: ['t-eslesti', 'Elle geri dönüş'] };
  function updateTab() {
    const u = A.upd;
    if (!u) return A.err ? E.empty('Güncelleme bilgisi alınamadı', A.err) : '<div class="skel"></div>';
    const L = u.latest || {};
    const state = u.newer
      ? `<div class="upd-state new">${icon('install')}<div><b>Yeni sürüm hazır: ${esc(L.version)}</b><span>${u.auto && !u.skip ? 'Otomatik güncelleme açık; kısa süre içinde kendiliğinden kurulur.' : 'Kurmak için “Şimdi güncelle”ye basın.'}</span></div></div>`
      : u.error
        ? `<div class="upd-state warn">${icon('alert')}<div><b>Kaynak denetlenemedi</b><span>${esc(u.error)}</span></div></div>`
        : `<div class="upd-state ok">${icon('check')}<div><b>Uygulama güncel</b><span>${u.checkedAt ? 'Son denetim ' + E.ago(u.checkedAt) : 'Henüz denetlenmedi'}</span></div></div>`;
    return `<div class="stack">
      <section class="card">
        <div class="upd-top"><div class="upd-ver"><span>Kurulu sürüm</span><b>${esc(u.version)}</b><span>${esc(u.date ? E.fmtD(E.pDate(u.date)) : '')}</span></div>${state}</div>
        ${u.newer && (L.notes || []).length ? `<div class="upd-notes"><h3>${esc(L.version)} sürümünde neler var</h3><ul>${L.notes.map((n) => `<li>${esc(n)}</li>`).join('')}</ul></div>` : ''}
        ${!u.writable ? `<div class="banner warn" style="margin:14px 0 0"><span>${icon('alert')} Sunucu uygulama dosyalarını değiştiremiyor; otomatik güncelleme çalışmaz. Dosya izinlerini hosting yöneticisine sorun ya da sürümleri FileZilla ile yükleyin.</span></div>` : ''}
        <div class="row wrap" style="margin-top:16px">
          ${u.newer ? `<button class="btn pri" data-act="updApply"${E.dis()}>${icon('install')}Şimdi güncelle</button>` : ''}
          <button class="btn" data-act="updCheck">${icon('refresh')}Şimdi denetle</button>
          ${u.repoUrl ? `<a class="btn ghost" href="${esc(u.repoUrl)}" target="_blank" rel="noopener">${icon('link')}${esc(u.repo)}</a>` : ''}
        </div>
      </section>
      <section class="card"><div class="row between" style="align-items:flex-start;gap:16px"><div><h2>Otomatik güncelleme</h2>
        <p class="muted small" style="max-width:62ch;margin-top:6px">Yeni sürüm yayımlandığında sunucu en geç ${Math.max(5, Math.round(u.interval / 60))} dakika içinde kendiliğinden kurar; telefon ve bilgisayarlardaki uygulama da bir sonraki açılışta yenilenir. Her güncellemeden önce yedek alınır, yeni sürüm açılmazsa önceki sürüme kendiliğinden dönülür.</p></div>
        <button class="switch" role="switch" aria-checked="${u.auto}" aria-label="Otomatik güncelleme" data-act="updAuto"${E.dis()}></button></div>
        ${u.skip ? `<p class="small" style="margin-top:10px"><span class="tag t-hi">${esc(u.skip)} atlanıyor</span> Bu sürüm kendiliğinden kurulmaz; “Şimdi güncelle” ile elle kurabilirsiniz.</p>` : ''}
      </section>
      <section class="card"><h2>Geçmiş</h2>
        ${(u.history || []).length ? `<div class="upd-hist">${u.history.map((h) => `<div class="upd-row"><span class="tag ${(UPD_KIND[h.kind] || ['', ''])[0]}">${esc((UPD_KIND[h.kind] || ['', h.kind])[1])}</span><span class="upd-msg">${esc(h.msg)}</span><time>${esc(E.fmtDT(h.at))}</time></div>`).join('')}</div>` : '<p class="muted" style="margin-top:8px">Henüz güncelleme yapılmadı.</p>'}
        ${(u.backups || []).length ? `<div class="row wrap" style="margin-top:14px"><button class="btn danger" data-act="updRollback"${E.dis()}>${icon('back')}${esc(u.backups[0].from)} sürümüne geri dön</button><span class="muted small">${u.backups.length} yedek saklanıyor</span></div>` : ''}
      </section>
      <section class="card"><h2>Elle güncelleme</h2><p class="muted small" style="margin-top:6px">Sunucu GitHub’a ulaşamıyorsa size gönderilen <b>.guncelleme</b> paketini buradan kurun. Güvenlik için şifreniz sorulur.</p>
        <form data-sub="updUpload" class="cols" style="margin-top:12px;gap:0 16px;align-items:end"><label class="f">Paket dosyası<input type="file" name="paket" accept=".guncelleme,.gz,.json" required></label><label class="f">Şifreniz<input type="password" name="password" autocomplete="current-password" required></label><div><button class="btn" type="submit"${E.dis()}>${icon('install')}Paketi kur</button></div></form>
      </section>
      <details class="help"><summary>Depo gizli tutulacaksa</summary><p class="muted small" style="margin:8px 0">Depo herkese açıksa bu alanı boş bırakın. Gizli depo için yalnızca “Contents: Read” izni olan bir GitHub erişim anahtarı girin.</p>
        <form data-sub="updToken" class="row wrap"><input name="token" type="password" autocomplete="off" placeholder="${u.hasToken ? 'Kayıtlı; değiştirmek için yazın' : 'github_pat_…'}" style="flex:1 1 18em;width:auto"><button class="btn" type="submit">Kaydet</button>${u.hasToken ? '<button class="btn ghost" type="button" data-act="updTokenClear">Kaldır</button>' : ''}</form></details>
      <p class="muted small">PHP ${esc(u.php)}${u.curl ? '' : ' · Sunucuda curl eklentisi yok; otomatik güncelleme çalışmaz.'}</p>
    </div>`;
  }

  /* ---------------- Programlar ---------------- */
  function programsTab() {
    if (!A.programs) return A.err ? E.empty('Programlar yüklenemedi', A.err) : '<div class="skel"></div>';
    return `<section class="card"><h2>Programlar</h2><p class="muted small">Kapalı program menülerde ve kayıt ekranında görünmez; verisi korunur. Her programın kendi üyeleri, mentorları, talepleri ve ayarları vardır.</p>
        ${A.programs.map((p) => `<div class="mrow"><span style="color:var(--brand)">${icon('folder')}</span><div><b>${esc(p.name)}</b> <span class="muted small">${esc(p.id)} · ${p.members} üye</span></div><div class="row"><a class="btn sm ghost" href="#/${esc(p.id)}/yonetim">Aç</a><button class="switch" role="switch" aria-checked="${p.active}" aria-label="${esc(p.name)}" data-act="progToggle" data-id="${esc(p.id)}" data-sort="${p.sort}"></button></div></div>`).join('')}</section>
      <section class="card" style="margin-top:16px"><h2>Yeni program</h2><p class="muted small">Şablon, konu listesini, rehberi ve bölümleri hazır getirir; sonra Program ayarlarından değiştirilebilir.</p>
        <form data-sub="createProgram" style="margin-top:12px"><div class="cols" style="margin-top:0;gap:0 16px">
          <label class="f">Program adı<input name="np-name" required placeholder="Örn. Erasmus+"></label>
          <label class="f">Kısa ad <small>Adreste görünür; küçük harf</small><input name="np-id" required pattern="[a-z][a-z0-9\\-]{1,31}" placeholder="erasmus"></label>
          <label class="f">Şablon<select name="np-template">${E.opts(A.presets, 'erasmus')}</select></label>
          <label class="check f" style="align-self:end"><input type="checkbox" name="np-active"> <span>Hemen kayda aç</span></label></div>
          <button class="btn pri" type="submit"${E.dis()}>Program oluştur</button></form></section>`;
  }

  function auditTab() {
    if (!A.audit) return A.err ? E.empty('Kayıtlar yüklenemedi', A.err) : '<div class="skel"></div>';
    return `<section class="card"><h2>Son işlemler</h2><div class="scroll"><table class="stack-t" style="margin-top:8px"><thead><tr><th>Zaman</th><th>Kişi</th><th>İşlem</th><th>Ayrıntı</th></tr></thead><tbody>${A.audit.map((a) => `<tr><td data-l="Zaman" class="nowrap">${esc(E.fmtDT(a.at))}</td><td data-l="Kişi">${esc(a.who || '—')}</td><td data-l="İşlem">${esc(a.action)}${a.program ? ` <span class="muted small">${esc(a.program)}</span>` : ''}</td><td data-l="Ayrıntı" style="overflow-wrap:anywhere">${esc(a.detail)}</td></tr>`).join('') || '<tr><td colspan="4" class="muted">Kayıt yok.</td></tr>'}</tbody></table></div></section>`;
  }

  E.def({
    id: 'yonetim', title: 'Yönetim', icon: 'gear', core: true, bottom: true, adminOnly: true,
    count: () => E.members().filter((m) => m.mentor === 'pending').length + ((S.ui.stats && S.ui.stats.pending) || 0),
    onShow() { A.err = null; loadTab(); },
    render() {
      if (!E.isAdmin()) return E.empty('Bu bölüm yöneticiler içindir', 'Erişim için program yöneticisine başvurun.');
      const tabs = [['uyeler', 'Üyeler'], ['program', 'Program ayarları'], ['bolumler', 'Bölümler']];
      if (E.isSuper()) tabs.push(['site', 'Site ayarları'], ['guncelleme', 'Güncelleme'], ['programlar', 'Programlar'], ['kayitlar', 'İşlem kayıtları']);
      if (!tabs.some(([id]) => id === A.tab)) A.tab = 'uyeler';
      const body = { uyeler: membersTab, program: programTab, bolumler: sectionsTab, site: siteTab, guncelleme: updateTab, programlar: programsTab, kayitlar: auditTab }[A.tab] || membersTab;
      return `${E.pageHead('Yönetim', `${E.programName()} programının ayarları ve üyeleri.`)}
        <div class="tabs" role="tablist">${tabs.map(([id, l]) => `<button role="tab" aria-selected="${A.tab === id}" data-act="admTab" data-tab="${id}">${esc(l)}</button>`).join('')}</div>${body()}${S.site && S.site.credit ? `<p class="credit adm-credit">${esc(S.site.credit)}</p>` : ''}`;
    },
    actions: {
      admTab: (el) => { A.tab = el.dataset.tab; A.err = null; try { sessionStorage.setItem('etd_adm_tab', A.tab); } catch (e) { /* yok */ } loadTab(); E.render(); },
      openTab: (el) => { A.tab = el.dataset.tab; E.go(S.p + '/yonetim'); },
      amq: (el) => { A.q = el.value; E.render(); },
      memberMenu: (el) => memberMenu(Number(el.dataset.u)),
      mop: async (el) => {
        const op = el.dataset.op;
        const uid = Number(el.dataset.u);
        const danger = { reject_user: 'Kayıt reddedilip silinsin mi?', disable: 'Hesap pasifleştirilsin mi?', remove: 'Üye programdan çıkarılsın mı?', remove_super: 'Site yöneticiliği kaldırılsın mı?', make_super: 'Bu kişi site yöneticisi yapılsın mı? Tüm programlara ve site ayarlarına erişir.' };
        if (danger[op] && !(await E.confirmSheet(danger[op], '', 'Evet', op !== 'make_super'))) return;
        E.closeSheet();
        const r = await E.run(() => E.api('admin/member', { p: S.p, user: uid, op }), op === 'reset_link' ? null : 'İşlem tamamlandı.');
        if (r && r.link) {
          E.openSheet(`<h2>Şifre yenileme bağlantısı</h2><p class="muted">Bu bağlantıyı kişiye güvenli bir yoldan iletin. 24 saat geçerlidir ve bir kez kullanılabilir.</p><textarea readonly rows="3" style="margin-top:8px">${esc(r.link)}</textarea><div class="sheet-actions"><button class="btn" data-act="copyText" data-text="${esc(r.link)}">${icon('link')}Kopyala</button><button class="btn pri" data-act="closeSheet">Tamam</button></div>`, { label: 'Şifre yenileme bağlantısı' });
        }
        if (r) { loadMembers(); loadStats(); E.sync(); }
      },
      copyText: async (el) => { try { await navigator.clipboard.writeText(el.dataset.text); E.toast('Kopyalandı.'); } catch (e) { E.toast('Kopyalanamadı; metni seçip kopyalayın.'); } },
      saveProgramCfg: async (f) => {
        const v = (n) => ($(`[name="${n}"]`, f) || {}).value || '';
        const ls = (n) => v(n).split('\n').map((x) => x.trim()).filter(Boolean);
        const pairs = (n) => ls(n).map((l) => { const i = l.indexOf('|'); return i < 0 ? [l, ''] : [l.slice(0, i).trim(), l.slice(i + 1).trim()]; });
        const old = E.topics();
        const topics = ls('pc-topics').map((name) => ({ id: (old.find((t) => t.name === name) || {}).id || '', name }));
        const config = {
          short: v('pc-short'), tagline: v('pc-tagline'), welcome: v('pc-welcome'),
          logo: v('pc-logo'), logoTitle: v('pc-logoTitle'), logoNote: v('pc-logoNote'),
          colors: { brand: v('pc-brand'), accent: v('pc-accent') },
          topics, areas: ls('pc-areas'), products: ls('pc-products'),
          rehber: { steps: pairs('pc-steps'), faq: pairs('pc-faq'), links: pairs('pc-links').map(([title, url]) => ({ title, url: E.normUrl(url) })) },
        };
        await E.run(() => saveProgram(config, { name: v('pc-name') }), null, f.querySelector('[type=submit]'));
      },
      modToggle: (el) => {
        const c = cfgCopy(); const id = el.dataset.id;
        const m = c.modules || { disabled: [], order: [], hidden: [] };
        m.disabled = (m.disabled || []).includes(id) ? m.disabled.filter((x) => x !== id) : (m.disabled || []).concat(id);
        E.run(() => saveProgram({ modules: m }, {}, 'Bölüm ayarı kaydedildi.'));
      },
      modMove: (el) => {
        const ids = E.allMods().filter((m) => !m.bottom).map((m) => m.id);
        const i = ids.indexOf(el.dataset.id); const j = i + Number(el.dataset.d);
        if (i < 0 || j < 0 || j >= ids.length) return;
        [ids[i], ids[j]] = [ids[j], ids[i]];
        const c = cfgCopy(); const m = c.modules || { disabled: [], hidden: [] };
        m.order = ids;
        E.run(() => saveProgram({ modules: m }, {}, 'Sıra kaydedildi.'));
      },
      lvToggle: (el) => {
        const c = cfgCopy(); const id = el.dataset.id;
        const l = (c.activeLevels || []).includes(id) ? c.activeLevels.filter((x) => x !== id) : (c.activeLevels || []).concat(id);
        if (!l.length) return E.toast('En az bir kademe açık kalmalı.');
        E.run(() => saveProgram({ activeLevels: E.levels().map((x) => x.id).filter((x) => l.includes(x)) }, {}, 'Kademeler güncellendi.'));
      },
      newSection: () => E.openForm({
        title: 'Yeni bölüm ekle',
        intro: 'Kod yazmadan içerik bölümü açın: örneğin “Eğitim takvimi”, “Proje fikirleri” ya da “Veli bilgilendirme”.',
        fields: [
          { id: 'title', label: 'Bölüm adı', req: true, max: 80 },
          { id: 'desc', label: 'Kısa açıklama', type: 'textarea', rows: 2 },
          { id: 'posting', label: 'Kim içerik ekleyebilir?', type: 'select', options: [{ id: 'admin', name: 'Yalnızca yöneticiler' }, { id: 'all', name: 'Tüm üyeler' }], val: 'admin' },
        ],
        submit: async (v) => {
          const c = cfgCopy();
          const id = Date.now().toString(36);
          await saveProgram({ sections: (c.sections || []).concat({ id, title: v.title, desc: v.desc, posting: v.posting }) }, {}, 'Bölüm eklendi.');
          E.go(S.p + '/b-' + id);
        },
      }),
      delSection: async (el) => {
        if (!(await E.confirmSheet('Bölüm silinsin mi?', 'Bölüm menüden kalkar. İçindeki kayıtlar veritabanında kalır.', 'Sil', true))) return;
        const c = cfgCopy();
        E.run(() => saveProgram({ sections: (c.sections || []).filter((s) => s.id !== el.dataset.id) }, {}, 'Bölüm silindi.'));
      },
      saveSite: async (f) => {
        const v = (n) => ($(`[name="${n}"]`, f) || {}).value || '';
        const body = {
          save: true, site_name: v('s-name'), site_url: v('s-url'), registration: v('s-reg'), email_verify: $('[name="s-verify"]', f).checked, privacy_text: v('s-privacy'), contact_email: v('s-contact'), credit: v('s-credit'),
          mail: { driver: v('m-driver'), from: v('m-from'), from_name: v('m-from_name'), host: v('m-host'), port: Number(v('m-port')) || 587, secure: v('m-secure'), user: v('m-user'), pass: v('m-pass') },
        };
        const r = await E.run(() => E.api('admin/settings', body), 'Site ayarları kaydedildi.', f.querySelector('[type=submit]'));
        if (r && r.site_name) { A.settings = r; E.refreshMe().then(E.render).catch(() => {}); }
      },
      updCheck: (el) => E.run(() => loadUpdate('update/check', {}), null, el),
      updApply: async (el) => {
        const v = A.upd && A.upd.latest ? A.upd.latest.version : '';
        if (!(await E.confirmSheet(`${v} sürümü kurulsun mu?`, 'Değişen dosyaların yedeği alınır. Kurulum birkaç saniye sürer; açılmazsa önceki sürüme kendiliğinden dönülür.', 'Güncelle'))) return;
        const r = await E.run(() => E.api('update/apply', {}), null, el);
        await loadUpdate();
        if (r && r.result) afterServerUpdate(r.result);
      },
      updRollback: async (el) => {
        const b = A.upd && A.upd.backups[0];
        if (!b || !(await E.confirmSheet(`${b.from} sürümüne geri dönülsün mü?`, `${A.upd.version} sürümü kaldırılır ve otomatik olarak yeniden kurulmaz. Veriler etkilenmez.`, 'Geri dön', true))) return;
        const r = await E.run(() => E.api('update/rollback', {}), null, el);
        await loadUpdate();
        if (r && r.result) afterServerUpdate(r.result);
      },
      updAuto: (el) => E.run(() => loadUpdate('update/settings', { auto: el.getAttribute('aria-checked') !== 'true' }), 'Ayar kaydedildi.'),
      updToken: async (f) => {
        const i = $('[name="token"]', f);
        if (!i.value.trim()) return E.toast('Anahtarı yazın ya da “Kaldır”a basın.');
        await E.run(() => loadUpdate('update/settings', { token: i.value.trim() }), 'Erişim anahtarı kaydedildi.', f.querySelector('[type=submit]'));
      },
      updTokenClear: () => E.run(() => loadUpdate('update/settings', { token: '' }), 'Erişim anahtarı kaldırıldı.'),
      updUpload: async (f) => {
        const fd = new FormData();
        fd.append('paket', $('[name="paket"]', f).files[0]);
        fd.append('password', $('[name="password"]', f).value);
        const btn = f.querySelector('[type=submit]');
        const r = await E.run(async () => {
          const res = await fetch('api.php?r=update/upload', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF': S.csrf || '' } });
          const j = await res.json().catch(() => ({ ok: false, message: 'Sunucu yanıtı okunamadı.' }));
          if (!j.ok) throw new Error(j.message || 'Paket kurulamadı.');
          return j;
        }, null, btn);
        f.reset();
        await loadUpdate();
        if (r && r.result) afterServerUpdate(r.result);
      },
      gmailPreset: () => {
        const f = $('form[data-sub="saveSite"]');
        if (!f) return;
        const set = (n, val) => { const i = $(`[name="${n}"]`, f); if (i) i.value = val; };
        const addr = (A.settings && A.settings.contact_email) || ($('[name="s-contact"]', f) || {}).value || '';
        set('m-driver', 'smtp'); set('m-host', 'smtp.gmail.com'); set('m-port', '587'); set('m-secure', 'tls');
        if (addr) { set('m-user', addr); set('m-from', addr); }
        E.toast('Gmail ayarları dolduruldu. Uygulama şifresini yazıp kaydedin.');
        const p = $('[name="m-pass"]', f); if (p) p.focus();
      },
      testMail: (el) => E.run(async () => { const r = await E.api('admin/test-mail', {}); E.toast(`Deneme e-postası ${r.to} adresine gönderildi.`); }, null, el),
      progToggle: (el) => E.run(async () => {
        await E.api('admin/program-state', { id: el.dataset.id, active: el.getAttribute('aria-checked') !== 'true', sort: Number(el.dataset.sort) });
        await loadPrograms(); await E.refreshMe();
      }, 'Program durumu güncellendi.'),
      createProgram: async (f) => {
        const body = { id: $('[name="np-id"]', f).value.trim(), name: $('[name="np-name"]', f).value.trim(), template: $('[name="np-template"]', f).value, active: $('[name="np-active"]', f).checked };
        const r = await E.run(() => E.api('admin/program-create', body), 'Program oluşturuldu.', f.querySelector('[type=submit]'));
        if (r) { await E.refreshMe(); await loadPrograms(); }
      },
    },
  });
})();
