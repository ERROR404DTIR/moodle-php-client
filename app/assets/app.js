/* Moodle web app UI — vanilla JS, no build step. Talks only to api.php (the token never reaches the browser). */
(() => {
const A = window.APP;
const $ = (s, e = document) => e.querySelector(s);
const $$ = (s, e = document) => [...e.querySelectorAll(s)];
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/* ---------- i18n ---------- */
const T = {
  en: { welcome: 'Welcome back', signin_sub: 'Sign in with your Moodle username and password.', site: 'Moodle site', username: 'Username', password: 'Password', signin: 'Sign in', show: 'Show password',
    hello: 'Hello', hello_sub: 'Here is what is going on in your courses.', my_courses: 'My courses', upcoming: 'Upcoming', nothing: 'Nothing here yet', dash: 'Home', assignments: 'Assignments', grades: 'Grades', messages: 'Messages', calendar: 'Calendar', notifications: 'Notifications', profile: 'Profile',
    general: 'General', open_moodle: 'Open in Moodle', due: 'Due', no_due: 'No due date', overdue: 'Overdue', all: 'All', pending: 'Upcoming', past: 'Past', submit_text: 'Online text', add_files: 'Files', submit_final: 'Submit for grading (final)', submit: 'Save submission', saved: 'Saved',
    status: 'Status', st_new: 'Not started', st_draft: 'Draft', st_submitted: 'Submitted', st_reopened: 'Reopened', graded: 'Graded', notgraded: 'Not graded', feedback: 'Feedback', total: 'Total', grade: 'Grade', range: 'Range', percent: 'Percent', item: 'Item',
    type_msg: 'Write a message…', send: 'Send', no_conv: 'No conversations', mark_read: 'Mark all as read', logout: 'Sign out', language: 'Language', theme: 'Theme', auto: 'Auto', light: 'Light', dark: 'Dark', version: 'Moodle version', error: 'Something went wrong', retry: 'Retry', course_grades: 'Course grades', back: 'Back', more: 'More', sections: 'Sections' },
  fa: { welcome: 'خوش آمدید', signin_sub: 'با نام کاربری و رمز عبور مودل وارد شوید.', site: 'آدرس مودل', username: 'نام کاربری', password: 'رمز عبور', signin: 'ورود', show: 'نمایش رمز',
    hello: 'سلام', hello_sub: 'اتفاق‌های امروز درس‌هایتان اینجاست.', my_courses: 'درس‌های من', upcoming: 'پیش رو', nothing: 'هنوز چیزی نیست', dash: 'خانه', assignments: 'تکالیف', grades: 'نمرات', messages: 'پیام‌ها', calendar: 'تقویم', notifications: 'اعلان‌ها', profile: 'پروفایل',
    general: 'عمومی', open_moodle: 'باز کردن در مودل', due: 'مهلت', no_due: 'بدون مهلت', overdue: 'گذشته', all: 'همه', pending: 'پیش رو', past: 'گذشته', submit_text: 'متن آنلاین', add_files: 'فایل‌ها', submit_final: 'ارسال نهایی برای تصحیح', submit: 'ذخیره پاسخ', saved: 'ذخیره شد',
    status: 'وضعیت', st_new: 'شروع نشده', st_draft: 'پیش‌نویس', st_submitted: 'ارسال شده', st_reopened: 'بازگشایی شده', graded: 'نمره داده شده', notgraded: 'بدون نمره', feedback: 'بازخورد', total: 'مجموع', grade: 'نمره', range: 'بازه', percent: 'درصد', item: 'مورد',
    type_msg: 'پیامی بنویسید…', send: 'ارسال', no_conv: 'گفتگویی نیست', mark_read: 'همه را خوانده کن', logout: 'خروج', language: 'زبان', theme: 'پوسته', auto: 'خودکار', light: 'روشن', dark: 'تیره', version: 'نسخه مودل', error: 'مشکلی پیش آمد', retry: 'تلاش دوباره', course_grades: 'نمرات درس', back: 'بازگشت', more: 'بیشتر', sections: 'بخش‌ها' },
};
let lang = localStorage.lang || (/^fa/i.test(navigator.language) ? 'fa' : 'en');
const t = k => (T[lang] && T[lang][k]) || T.en[k] || k;
const loc = () => (lang === 'fa' ? 'fa-IR' : 'en-GB');
function applyLang() {
  document.documentElement.lang = lang;
  document.documentElement.dir = lang === 'fa' ? 'rtl' : 'ltr';
  $$('[data-i]').forEach(e => { e.textContent = t(e.dataset.i); });
  const b = $('#langbtn'); if (b) b.textContent = lang === 'fa' ? 'English' : 'فارسی';
}
function setLang(l) { lang = l; localStorage.lang = l; applyLang(); if (A.page === 'app') route(); }
const setTheme = m => { localStorage.theme = m; if (m === 'auto') document.documentElement.removeAttribute('data-theme'); else document.documentElement.dataset.theme = m; };
if (localStorage.theme && localStorage.theme !== 'auto') document.documentElement.dataset.theme = localStorage.theme;

/* ---------- icons ---------- */
const P = {
  dash: '<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
  assign: '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/>',
  grades: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
  messages: '<path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
  calendar: '<rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/>',
  notifications: '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
  profile: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
  down: '<path d="M6 9l6 6 6-6"/>', file: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
  ext: '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3"/>', send: '<path d="M22 2L11 13M22 2l-7 20-4-9-9-4z"/>',
  eye: '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>', x: '<path d="M18 6L6 18M6 6l12 12"/>',
  logo: '<path d="M4 18V8l8 6 8-6v10"/>', out: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
};
const ic = n => `<svg class="i" viewBox="0 0 24 24">${P[n] || ''}</svg>`;

/* ---------- helpers ---------- */
const fmt = (ts, o = { dateStyle: 'medium', timeStyle: 'short' }) => ts ? new Date(ts * 1000).toLocaleString(loc(), o) : '';
const pic = u => 'api.php?a=file&u=' + encodeURIComponent(u);
const plain = h => { const d = new DOMParser().parseFromString(h || '', 'text/html'); return (d.body.textContent || '').trim(); };
const hue = id => (id * 47) % 360;
const initials = s => (s || '?').trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase();
function clean(html) {
  const d = new DOMParser().parseFromString(html || '', 'text/html');
  const ok = new Set('P BR B STRONG I EM U UL OL LI A H3 H4 H5 SPAN DIV TABLE TR TD TH TBODY THEAD CODE PRE IMG BLOCKQUOTE'.split(' '));
  (function walk(n) {
    [...n.childNodes].forEach(c => {
      if (c.nodeType === 3) return;
      if (c.nodeType !== 1 || ['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'FORM'].includes(c.tagName)) { c.remove(); return; }
      if (!ok.has(c.tagName)) { walk(c); c.replaceWith(...c.childNodes); return; }
      [...c.attributes].forEach(a => {
        const keep = (c.tagName === 'A' && a.name === 'href' && /^https?:/i.test(a.value)) || (c.tagName === 'IMG' && ['src', 'alt'].includes(a.name) && (a.name === 'alt' || /^https?:/i.test(a.value)));
        if (!keep) c.removeAttribute(a.name);
      });
      if (c.tagName === 'A') { c.target = '_blank'; c.rel = 'noopener noreferrer'; }
      if (c.tagName === 'IMG') { if (c.getAttribute('src')) c.src = pic(c.getAttribute('src')); else c.remove(); }
      walk(c);
    });
  })(d.body);
  return d.body.innerHTML;
}
function toast(msg) { const e = document.createElement('div'); e.className = 'toast'; e.textContent = msg; document.body.append(e); setTimeout(() => e.remove(), 2800); }
async function api(a, p = {}, post = false) {
  let url = 'api.php?a=' + a; const init = { headers: { 'X-CSRF': A.csrf } };
  if (post) { init.method = 'POST'; if (p instanceof FormData) init.body = p; else { init.body = new FormData(); for (const k in p) init.body.append(k, p[k]); } }
  else for (const k in p) url += '&' + k + '=' + encodeURIComponent(p[k]);
  const r = await fetch(url, init); let j;
  try { j = await r.json(); } catch (e) { throw new Error(t('error')); }
  if (!j.ok) {
    if (j.code === 'invalidtoken' || r.status === 401) { location.href = './?logout=1&csrf=' + encodeURIComponent(A.csrf); }
    const e = new Error(j.error || t('error')); e.hint = j.hint; throw e;
  }
  return j.data;
}
const cache = {};
const getCourses = async () => cache.courses || (cache.courses = await api('courses'));
function hydrate(root = document) {
  $$('[data-bg]', root).forEach(e => { e.style.backgroundImage = `url("${e.dataset.bg}")`; });
  $$('img[data-src]', root).forEach(e => { e.src = e.dataset.src; });
}
function openMoodle(url) {
  const w = window.open('about:blank', '_blank');
  api('autologin', url ? { to: url } : {}).then(d => { if (w) w.location = d.url; else location.href = d.url; }).catch(e => { if (w) w.close(); toast(e.message); });
}
const ring = p => `<span class="ring">${Math.round(p)}%</span>`;
const emptyBox = () => `<div class="empty">${t('nothing')}</div>`;
const avatar = (url, name, cls = '') => url ? `<img class="av ${cls}" alt="" data-src="${esc(pic(url))}">` : `<span class="av ${cls}">${esc(initials(name))}</span>`;

/* ---------- login page ---------- */
if (A.page === 'login') {
  applyLang();
  const pw = $('#pw'), b = $('#pwt');
  b.innerHTML = ic('eye'); b.title = t('show');
  b.onclick = () => { pw.type = pw.type === 'password' ? 'text' : 'password'; };
  $('#langbtn').onclick = () => setLang(lang === 'fa' ? 'en' : 'fa');
  return;
}

/* ---------- shell ---------- */
const NAV = ['dash', 'assign', 'grades', 'messages', 'calendar', 'notifications'];
const LABEL = { dash: 'dash', assign: 'assignments', grades: 'grades', messages: 'messages', calendar: 'calendar', notifications: 'notifications' };
const HREF = { dash: '#/', assign: '#/assign', grades: '#/grades', messages: '#/messages', calendar: '#/calendar', notifications: '#/notifications', me: '#/profile' };
const TAB = ['dash', 'assign', 'grades', 'messages', 'me'];
let main, timer;
function shell() {
  const me = A.me;
  $('#app').innerHTML = `<div class="shell"><aside class="side">
    <div class="brand"><b>${ic('logo')}</b><span>${esc(me.site || 'Moodle')}</span></div>
    <nav class="nav">${NAV.map(k => `<a data-k="${k}" href="${HREF[k]}">${ic(k === 'dash' ? 'dash' : k)}<span data-l="${LABEL[k]}"></span>${k === 'notifications' ? '<i class="dot" id="ndot" hidden></i>' : ''}</a>`).join('')}</nav>
    <a class="me" data-k="me" href="#/profile">${avatar(me.pic, me.name)}<div><b>${esc(me.name)}</b><span class="small muted">@${esc(me.username)}</span></div></a></aside>
    <main id="main"></main></div>
    <nav class="tab-bar">${TAB.map(k => `<a data-k="${k}" href="${HREF[k]}">${ic(k === 'me' ? 'profile' : k)}<span data-l="${k === 'me' ? 'more' : LABEL[k]}"></span></a>`).join('')}</nav>`;
  main = $('#main');
  document.body.addEventListener('click', e => {
    const o = e.target.closest('[data-open]'); if (o) { e.preventDefault(); openMoodle(o.dataset.open === '1' ? '' : o.dataset.open); }
  });
  api('notifs').then(n => { const u = n.filter(x => !x.read).length; const d = $('#ndot'); if (d && u) { d.hidden = false; d.textContent = u; } }).catch(() => {});
}
function labels() { $$('[data-l]').forEach(e => { e.textContent = t(e.dataset.l); }); }
const setActive = k => $$('[data-k]').forEach(e => e.classList.toggle('on', e.dataset.k === k));
const skeleton = () => '<div class="grid">' + '<div class="sk"></div>'.repeat(6) + '</div>';
const errBox = e => `<div class="card pad empty"><p><b>${esc(e.message)}</b></p><p class="small">${esc(e.hint || '')}</p><button class="btn sm" onclick="location.reload()">${t('retry')}</button></div>`;

/* ---------- views ---------- */
function courseCard(c) {
  const h = hue(c.id), real = c.courseimage && !/^data:/.test(c.courseimage);
  return `<a class="card course" href="#/course/${c.id}"><div class="cover" ${real ? `data-bg="${esc(pic(c.courseimage))}"` : `style="background:linear-gradient(135deg,hsl(${h} 80% 55%),hsl(${(h + 40) % 360} 75% 42%))"`}>${real ? '' : esc(initials(c.shortname || c.fullname))}${c.hasprogress ? ring(c.progress || 0) : ''}</div>
  <div class="pad"><h3>${esc(c.fullname)}</h3><div class="small muted">${esc(c.coursecategory || '')}</div>${c.hasprogress ? `<div class="bar"><i style="width:${Math.round(c.progress || 0)}%"></i></div>` : ''}</div></a>`;
}
function dueChip(ts) {
  if (!ts) return `<span class="chip">${t('no_due')}</span>`;
  const left = ts - Date.now() / 1000;
  return `<span class="chip ${left < 0 ? 'bad' : left < 172800 ? 'warn' : 'vio'}">${left < 0 ? t('overdue') : t('due')} · ${fmt(ts)}</span>`;
}
const evRow = e => `<a href="#/calendar"><div class="grow"><div class="t">${esc(e.name)}</div><div class="small muted">${esc(e.course ? e.course.fullname : '')} · ${fmt(e.timesort)}</div></div>${e.overdue ? `<span class="chip bad">${t('overdue')}</span>` : ''}</a>`;

async function viewDash() {
  const [courses, events] = await Promise.all([getCourses(), api('events').catch(() => [])]);
  main.innerHTML = `<div class="head"><div><h1>${t('hello')}, ${esc((A.me.name || '').split(' ')[0])}</h1><p class="muted">${t('hello_sub')}</p></div></div>
  <div class="two"><section><h2>${t('my_courses')}</h2><div class="grid">${courses.map(courseCard).join('') || emptyBox()}</div></section>
  <aside><h2>${t('upcoming')}</h2><div class="card list">${events.slice(0, 8).map(evRow).join('') || emptyBox()}</div></aside></div>`;
  hydrate(main); labels();
}

const MOD = { assign: 'assignments' };
function modRow(m) {
  const cs = m.contents || [], files = cs.filter(x => x.type === 'file'), link = cs.find(x => x.type === 'url');
  const label = m.modname === 'label';
  const actions = [];
  if (link) actions.push(`<a class="btn sm" href="${esc(link.fileurl)}" target="_blank" rel="noopener noreferrer">${ic('ext')} ${t('open_moodle').replace(/Moodle|مودل/, '')}</a>`);
  if (m.modname === 'assign') actions.push(`<a class="btn sm" href="#/assign">${t('assignments')}</a>`);
  else if (!link && !label && m.url) actions.push(`<a class="btn sm" href="${esc(m.url)}" data-open="${esc(m.url)}">${ic('ext')} ${t('open_moodle')}</a>`);
  return `<div class="mod"><div class="row">${label ? '' : `<span class="chip vio">${esc(m.modname)}</span><b>${esc(m.name)}</b>`}${m.visible === 0 ? '<span class="chip warn">hidden</span>' : ''}</div>
  ${m.description ? `<div class="prose">${clean(m.description)}</div>` : ''}
  ${files.length ? `<div class="files">${files.map(f => `<a href="api.php?a=file&dl=1&n=${encodeURIComponent(f.filename)}&u=${encodeURIComponent(f.fileurl)}">${ic('file')} ${esc(f.filename)} <span class="muted small">${Math.max(1, Math.round((f.filesize || 0) / 1024))} KB</span></a>`).join('')}</div>` : ''}
  ${actions.length ? `<div class="row">${actions.join('')}</div>` : ''}</div>`;
}
async function viewCourse(id) {
  const [secs, courses] = await Promise.all([api('course', { id }), getCourses().catch(() => [])]);
  const c = courses.find(x => String(x.id) === String(id)) || { fullname: 'Course' };
  const open = secs.findIndex(s => (s.modules || []).length);
  main.innerHTML = `<div class="head"><div><a class="small" href="#/">← ${t('dash')}</a><h1>${esc(c.fullname)}</h1></div>${c.hasprogress ? `<span class="chip ok">${Math.round(c.progress || 0)}%</span>` : ''}</div>
  ${secs.map((s, i) => `<details class="card sec" ${i === open ? 'open' : ''}><summary>${esc(s.name || t('general'))}<span>${ic('down')}</span></summary>
    ${s.summary ? `<div class="prose pad">${clean(s.summary)}</div>` : ''}${(s.modules || []).map(modRow).join('')}</details>`).join('')}`;
  hydrate(main);
}

let aFilter = 'pending';
async function viewAssign() {
  const list = await api('assignments'), now = Date.now() / 1000;
  const show = list.filter(a => aFilter === 'all' || (aFilter === 'pending' ? !a.duedate || a.duedate >= now : a.duedate && a.duedate < now));
  main.innerHTML = `<div class="head"><h1>${t('assignments')}</h1></div>
  <div class="tabs">${['pending', 'past', 'all'].map(k => `<button data-f="${k}" class="${aFilter === k ? 'on' : ''}">${t(k)}</button>`).join('')}</div>
  <div class="card list">${show.map(a => `<a href="#" data-a="${a.id}"><div class="grow"><div class="t">${esc(a.name)}</div><div class="small muted">${esc(a.course.name)}</div></div>${dueChip(a.duedate)}</a>`).join('') || emptyBox()}</div>`;
  $$('[data-f]', main).forEach(b => { b.onclick = () => { aFilter = b.dataset.f; viewAssign(); }; });
  $$('[data-a]', main).forEach(r => { r.onclick = e => { e.preventDefault(); openAssign(list.find(x => String(x.id) === r.dataset.a)); }; });
}
async function openAssign(a) {
  const m = document.createElement('div'); m.className = 'modal';
  m.innerHTML = `<div class="card"><div class="pad"><div class="head"><h2>${esc(a.name)}</h2><button class="ghost" data-x>${ic('x')}</button></div>
  <div class="small muted">${esc(a.course.name)} · ${dueChip(a.duedate)}</div>
  <div class="prose">${clean(a.intro)}</div>${a.files.length ? `<div class="files">${a.files.map(f => `<a href="api.php?a=file&dl=1&n=${encodeURIComponent(f.filename)}&u=${encodeURIComponent(f.fileurl)}">${ic('file')} ${esc(f.filename)}</a>`).join('')}</div>` : ''}
  <div id="ast" class="row" style="margin:1rem 0"><span class="sk" style="height:28px;width:160px"></span></div>
  ${(a.canText || a.canFile) ? `<form id="sf" style="display:grid;gap:.8rem">
    ${a.canText ? `<label class="small muted">${t('submit_text')}<textarea name="text" rows="5"></textarea></label>` : ''}
    ${a.canFile ? `<label class="small muted">${t('add_files')}<input type="file" name="files[]" multiple></label>` : ''}
    <label class="small"><input type="checkbox" name="final" value="1"> ${t('submit_final')}</label>
    <button class="btn primary" type="submit">${t('submit')}</button></form>` : ''}
  <div class="row" style="margin-top:1rem"><a class="btn sm" href="#" data-open="${esc('')}" id="om">${ic('ext')} ${t('open_moodle')}</a></div></div></div>`;
  document.body.append(m); hydrate(m);
  const close = () => m.remove();
  m.onclick = e => { if (e.target === m || e.target.closest('[data-x]')) close(); };
  $('#om', m).removeAttribute('data-open'); $('#om', m).onclick = e => { e.preventDefault(); openMoodle(`${A.site}/mod/assign/view.php?id=${a.cmid}`); };
  api('assign_status', { id: a.id }).then(s => {
    const la = s.lastattempt || {}, sub = la.submission || {}, st = sub.status || 'new';
    const fb = s.feedback || {}, comment = ((fb.plugins || []).find(p => p.type === 'comments') || {}).editorfields;
    $('#ast', m).innerHTML = `<span class="chip ${st === 'submitted' ? 'ok' : st === 'draft' ? 'warn' : ''}">${t('st_' + st)}</span>
      <span class="chip ${fb.gradefordisplay ? 'ok' : ''}">${fb.gradefordisplay ? t('grade') + ': ' + esc(plain(fb.gradefordisplay)) : t('notgraded')}</span>
      ${comment && comment[0] && comment[0].text ? `<div class="prose" style="flex-basis:100%"><b>${t('feedback')}:</b> ${clean(comment[0].text)}</div>` : ''}`;
    if (la.canedit === false && $('#sf', m)) $('#sf', m).remove();
  }).catch(e => { $('#ast', m).textContent = e.message; });
  const f = $('#sf', m);
  if (f) f.onsubmit = async e => {
    e.preventDefault(); const btn = $('button[type=submit]', f); btn.disabled = true;
    const fd = new FormData(f); fd.append('id', a.id);
    try { await api('assign_submit', fd, true); toast(t('saved')); close(); viewAssign(); } catch (er) { toast(er.message); btn.disabled = false; }
  };
}

async function viewGrades(id) {
  const courses = await getCourses();
  if (id) {
    const g = await api('grade_items', { id }), c = courses.find(x => String(x.id) === String(id));
    const items = (g && g.gradeitems) || [];
    main.innerHTML = `<div class="head"><div><a class="small" href="#/grades">← ${t('grades')}</a><h1>${esc(c ? c.fullname : t('course_grades'))}</h1></div></div>
    <div class="card" style="overflow:auto"><table><thead><tr><th>${t('item')}</th><th>${t('grade')}</th><th>${t('range')}</th><th>${t('percent')}</th></tr></thead><tbody>
    ${items.map(i => `<tr><td>${esc(i.itemname || t('total'))}${i.feedback ? `<div class="prose">${clean(i.feedback)}</div>` : ''}</td><td><b>${esc(plain(i.gradeformatted || '-'))}</b></td><td class="muted">${esc(plain(i.rangeformatted || ''))}</td><td class="muted">${esc(plain(i.percentageformatted || ''))}</td></tr>`).join('') || `<tr><td colspan="4">${t('nothing')}</td></tr>`}</tbody></table></div>`;
    return;
  }
  const g = await api('grades');
  main.innerHTML = `<div class="head"><h1>${t('grades')}</h1></div><div class="card list">${g.map(r => { const c = courses.find(x => x.id === r.courseid) || { fullname: '#' + r.courseid };
    return `<a href="#/grades/${r.courseid}"><div class="grow"><div class="t">${esc(c.fullname)}</div></div><span class="chip ${r.grade && r.grade !== '-' ? 'ok' : ''}">${esc(plain(r.grade || '-'))}</span></a>`; }).join('') || emptyBox()}</div>`;
}

async function viewMsg(id) {
  const convs = await api('convs');
  const name = c => c.name || (c.members.find(m => m.id !== A.me.id) || {}).fullname || '—';
  main.innerHTML = `<div class="head"><h1>${t('messages')}</h1></div><div class="card msgs ${id ? 'open' : ''}">
  <div class="conv list">${convs.map(c => `<a class="${String(c.id) === String(id) ? 'on' : ''}" href="#/messages/${c.id}">${avatar(c.imageurl, name(c))}<div class="grow"><div class="t">${esc(name(c))}</div><div class="small muted" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(plain((c.messages[0] || {}).text))}</div></div>${c.unreadcount ? `<span class="chip bad">${c.unreadcount}</span>` : ''}</a>`).join('') || `<div class="empty">${t('no_conv')}</div>`}</div>
  <div class="chat">${id ? `<div class="log" id="log"></div><form class="compose" id="cf"><input type="text" name="text" placeholder="${t('type_msg')}" autocomplete="off"><button class="btn primary" aria-label="${t('send')}">${ic('send')}</button></form>` : ''}</div></div>`;
  hydrate(main);
  if (!id) return;
  const log = $('#log');
  const load = async () => {
    const d = await api('conv', { id });
    const stick = log.scrollTop + log.clientHeight >= log.scrollHeight - 40;
    log.innerHTML = d.messages.map(m => `<div class="bub ${m.useridfrom === A.me.id ? 'me' : ''}">${esc(plain(m.text))}<small>${fmt(m.timecreated, { timeStyle: 'short', dateStyle: 'short' })}</small></div>`).join('');
    if (stick || !log.dataset.init) { log.scrollTop = log.scrollHeight; log.dataset.init = 1; }
  };
  await load();
  timer = setInterval(() => load().catch(() => {}), 12000);
  $('#cf').onsubmit = async e => {
    e.preventDefault(); const inp = e.target.text, v = inp.value.trim(); if (!v) return; inp.value = '';
    try { await api('send', { id, text: v }, true); await load(); log.scrollTop = log.scrollHeight; } catch (er) { toast(er.message); inp.value = v; }
  };
}

async function viewCal() {
  const ev = await api('events'), days = {};
  ev.forEach(e => { const k = fmt(e.timesort, { dateStyle: 'full' }); (days[k] = days[k] || []).push(e); });
  main.innerHTML = `<div class="head"><h1>${t('calendar')}</h1></div>` + (Object.keys(days).map(k => `<h3 class="muted" style="margin-top:1.2rem">${esc(k)}</h3><div class="card list">${days[k].map(e => `<a href="${esc(e.url || '#')}" data-open="${esc(e.url || '1')}"><div class="grow"><div class="t">${esc(e.name)}</div><div class="small muted">${esc(e.course ? e.course.fullname : '')} · ${fmt(e.timesort, { timeStyle: 'short' })}</div></div>${e.overdue ? `<span class="chip bad">${t('overdue')}</span>` : ''}</a>`).join('')}</div>`).join('') || `<div class="card">${emptyBox()}</div>`);
}

async function viewNotif() {
  const n = await api('notifs');
  main.innerHTML = `<div class="head"><h1>${t('notifications')}</h1><button class="btn sm" id="mr">${t('mark_read')}</button></div>
  <div class="card list">${n.map(x => `<a href="${esc(x.contexturl || '#')}" ${x.contexturl ? `data-open="${esc(x.contexturl)}"` : ''}><div class="grow"><div class="t">${esc(plain(x.subject))}</div><div class="small muted">${esc(plain(x.smallmessage || x.fullmessage).slice(0, 160))} · ${fmt(x.timecreated)}</div></div>${x.read ? '' : '<span class="chip bad">•</span>'}</a>`).join('') || emptyBox()}</div>`;
  $('#mr').onclick = async () => { await api('notifs_read', {}, true); const d = $('#ndot'); if (d) d.hidden = true; viewNotif(); };
}

function viewMe() {
  const m = A.me, mode = localStorage.theme || 'auto';
  main.innerHTML = `<div class="head"><h1>${t('profile')}</h1></div><div class="card pad" style="display:grid;gap:1.2rem;max-width:560px">
  <div class="row" style="display:flex;gap:1rem;align-items:center">${avatar(m.pic, m.name, '')}<div><b>${esc(m.name)}</b><div class="muted small">@${esc(m.username)} · ${esc(A.site.replace(/^https?:\/\//, ''))}</div><div class="small muted">${t('version')}: ${esc(m.release)}</div></div></div>
  <div><div class="small muted">${t('language')}</div><div class="tabs"><button data-lg="en" class="${lang === 'en' ? 'on' : ''}">English</button><button data-lg="fa" class="${lang === 'fa' ? 'on' : ''}">فارسی</button></div></div>
  <div><div class="small muted">${t('theme')}</div><div class="tabs">${['auto', 'light', 'dark'].map(k => `<button data-th="${k}" class="${mode === k ? 'on' : ''}">${t(k)}</button>`).join('')}</div></div>
  <div class="row" style="display:flex;gap:.6rem;flex-wrap:wrap"><a class="btn" href="#/calendar">${t('calendar')}</a><a class="btn" href="#/notifications">${t('notifications')}</a><a class="btn" href="#" data-open="1">${ic('ext')} ${t('open_moodle')}</a>
  <a class="btn" href="./?logout=1&csrf=${encodeURIComponent(A.csrf)}">${ic('out')} ${t('logout')}</a></div></div>`;
  hydrate(main);
  $$('[data-lg]', main).forEach(b => { b.onclick = () => setLang(b.dataset.lg); });
  $$('[data-th]', main).forEach(b => { b.onclick = () => { setTheme(b.dataset.th); viewMe(); }; });
}

/* ---------- router ---------- */
const routes = [
  ['dash', /^\/?$/, viewDash], ['dash', /^\/course\/(\d+)/, viewCourse], ['assign', /^\/assign/, viewAssign],
  ['grades', /^\/grades\/?(\d+)?/, viewGrades], ['messages', /^\/messages\/?(\d+)?/, viewMsg], ['calendar', /^\/calendar/, viewCal],
  ['notifications', /^\/notifications/, viewNotif], ['me', /^\/profile/, viewMe],
];
async function route() {
  clearInterval(timer);
  const h = location.hash.slice(1);
  for (const [k, re, fn] of routes) {
    const m = h.match(re);
    if (!m) continue;
    setActive(k); labels(); main.innerHTML = skeleton();
    try { await fn(...m.slice(1)); } catch (e) { main.innerHTML = errBox(e); }
    labels(); window.scrollTo(0, 0);
    return;
  }
  location.hash = '#/';
}

applyLang(); shell(); labels();
window.addEventListener('hashchange', route);
route();
})();
