/* =========================================================
   EnglishMoja Partner CRM (v50)
   Pages are rendered by Laravel (Blade). This file adds the shared
   behaviour: AJAX tables with filters, modal forms, pickers, toasts,
   the command palette and small helpers. No framework, no build step.
   ========================================================= */
(function () {
'use strict';

/* ---------- helpers ---------- */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const CRM = JSON.parse(document.getElementById('crm-data')?.textContent || '{}');
const BASE = (CRM.base || '').replace(/\/$/, '');
const CSRF = () => $('meta[name="csrf-token"]')?.content || '';
const BN = '০১২৩৪৫৬৭৮৯';
const bn = v => String(v ?? '').replace(/\d/g, d => BN[d]);
const indian = n => { n = Math.round(Number(n) || 0); const s = String(Math.abs(n)); const r = s.length > 3 ? s.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + s.slice(-3) : s; return (n < 0 ? '-' : '') + r; };
const money = v => '৳' + bn(indian(v));
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const normPhone = p => { const d = String(p || '').replace(/[০-৯]/g, x => String(BN.indexOf(x))).replace(/\D/g, ''); return d.startsWith('880') ? d.slice(2) : d; };
const can = p => (CRM.perms || []).includes(p);
const url = path => /^https?:/.test(path) ? path : BASE + '/' + String(path).replace(/^\//, '');
const debounce = (fn, ms = 300) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };
const ICON = {
  check: '<path d="m5 12 5 5L20 7"/>', info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.5"/>', alert: '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17.5v.5"/>',
  x: '<path d="M6 6l12 12M18 6 6 18"/>', chevron: '<path d="m9 6 6 6-6 6"/>', trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
  search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>', user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
  store: '<path d="M4 9 5.5 4h13L20 9"/><path d="M4 9h16v2a3 3 0 0 1-5.3 2 3 3 0 0 1-5.4 0A3 3 0 0 1 4 11z"/><path d="M5 13v7h14v-7"/><path d="M10 20v-4h4v4"/>',
  prev: '<path d="m15 6-6 6 6 6"/>', plus: '<path d="M12 5v14M5 12h14"/>',
  refresh: '<path d="M20 11a8 8 0 0 0-14.5-4.5L4 8M4 4v4h4M4 13a8 8 0 0 0 14.5 4.5L20 16M20 20v-4h-4"/>',
  book: '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5M8 7h7"/>',
};
const ic = n => `<svg class="i" viewBox="0 0 24 24" aria-hidden="true">${ICON[n] || ''}</svg>`;

/* ---------- server calls ---------- */
let saving = false, inFlight = 0;
// JSON request to a Laravel route. Writes are serialised so a double click never saves twice.
async function api(method, path, data, opts = {}) {
  const write = method !== 'GET';
  if (write && saving && !opts.parallel) throw { handled: true };
  const o = { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF() } };
  if (data instanceof FormData) {
    if (method !== 'GET' && method !== 'POST') { data.append('_method', method); o.method = 'POST'; }
    o.body = data;
  } else if (data !== undefined && method !== 'GET') { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(data); }
  if (write) saving = true;
  busy(1);
  try {
    let r;
    try { r = await fetch(url(path), o); } catch (e) { throw { message: 'সার্ভারের সাথে সংযোগ হয়নি। ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।' }; }
    return await readResponse(r, 'json');
  } finally { if (write) saving = false; busy(-1); }
}
async function getHTML(path) {
  busy(1);
  try {
    let r;
    try { r = await fetch(url(path), { credentials: 'same-origin', headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } }); }
    catch (e) { throw { message: 'সার্ভারের সাথে সংযোগ হয়নি।' }; }
    return await readResponse(r, 'text');
  } finally { busy(-1); }
}
async function readResponse(r, kind) {
  if (r.status === 401 || r.status === 419) {
    let j = null; try { j = await r.clone().json(); } catch (e) {}
    toast(j?.message && r.status === 401 && !/Unauthenticated/i.test(j.message) ? j.message : 'সেশন শেষ হয়েছে — আবার লগইন করুন', true);
    setTimeout(() => location.href = url('login'), 1400);
    throw { handled: true };
  }
  if (r.status === 403) throw { message: 'এই কাজের অনুমতি আপনার নেই।' };
  if (r.status === 404) throw { message: 'যা খুঁজছেন তা পাওয়া যায়নি।' };
  if (r.status === 429) throw { message: 'অনেক বেশি অনুরোধ — একটু পরে আবার চেষ্টা করুন।' };
  if (kind === 'text') { if (!r.ok) throw { message: 'সার্ভারে সমস্যা হয়েছে। একটু পরে আবার চেষ্টা করুন।' }; return r.text(); }
  let j = null; try { j = await r.json(); } catch (e) {}
  if (r.status === 422) { const errs = j?.errors || {}; const k = Object.keys(errs)[0]; throw { message: (k && errs[k][0]) || j?.message || 'তথ্য সঠিক নয়', errors: errs }; }
  if (!r.ok) throw { message: j?.message && r.status < 500 ? j.message : 'সার্ভারে সমস্যা হয়েছে। একটু পরে আবার চেষ্টা করুন।' };
  return j || {};
}
function busy(d) { inFlight += d; document.documentElement.classList.toggle('busy', inFlight > 0); }

/* ---------- toast + flash across page loads ---------- */
let toastT;
function toast(msg, err = false) {
  const t = $('#toast'); if (!t) return;
  t.className = 'toast' + (err ? ' err' : ''); t.innerHTML = ic(err ? 'info' : 'check') + esc(msg);
  void t.offsetWidth; t.classList.add('show'); clearTimeout(toastT);
  toastT = setTimeout(() => t.classList.remove('show'), err ? 4200 : 2600);
}
function flash(msg, err) { try { sessionStorage.setItem('emcrm_flash', (err ? '!!' : '') + msg); } catch (e) {} }
function go(to, msg, err) { if (msg) flash(msg, err); location.href = to; }
function reload(msg, err) { if (msg) flash(msg, err); location.reload(); }
document.addEventListener('DOMContentLoaded', () => {
  let m = document.body.dataset.toast;
  try { m = sessionStorage.getItem('emcrm_flash') || m; sessionStorage.removeItem('emcrm_flash'); } catch (e) {}
  if (m) { const err = m.startsWith('!!'); setTimeout(() => toast(err ? m.slice(2) : m, err), 150); }
});

/* ---------- field errors ---------- */
function invalid(el, msg) {
  if (!el) { toast(msg, true); return; }
  if (el.type === 'hidden') el = el.closest('[data-picker]')?.querySelector('input:not([type=hidden])') || el.parentElement;
  el.classList.add('invalid');
  const host = el.closest('.field') || el.parentElement;
  host.querySelector('.err-msg')?.remove();
  const m = document.createElement('div'); m.className = 'err-msg'; m.textContent = msg; host.appendChild(m);
  try { el.focus({ preventScroll: false }); el.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (e) {}
  const clear = () => { el.classList.remove('invalid'); m.remove(); el.removeEventListener('input', clear); el.removeEventListener('change', clear); };
  el.addEventListener('input', clear); el.addEventListener('change', clear);
}
// Put a server 422 next to the matching field: "items.0.qty" → [name="items[0][qty]"].
const OOPS = 'কিছু একটা সমস্যা হয়েছে। পেজটি রিলোড করে আবার চেষ্টা করুন।';
function showErrors(form, e) {
  if (!e || e.handled) return;
  // A script bug (real Error) must never reach the user as raw English text.
  if (e instanceof Error || !(e.message || e.errors)) { console.error(e); e = { message: OOPS }; }
  const keys = Object.keys(e.errors || {});
  for (const k of keys) {
    const parts = k.split('.'); const name = parts[0] + parts.slice(1).map(p => `[${p}]`).join('');
    const el = form && (form.querySelector(`[name="${CSS.escape(name)}"]`) || form.querySelector(`[name="${CSS.escape(parts[0])}"]`) || form.querySelector(`[name="${CSS.escape(parts[0])}[]"]`) || form.querySelector(`[data-error-for~="${CSS.escape(parts[0])}"]`));
    if (el) { invalid(el, e.errors[k][0]); return; }
  }
  toast(e.message, true);
}

/* ---------- modal ---------- */
function openModal(html, wide) {
  const m = $('#modal'); m.innerHTML = html;
  const root = m.firstElementChild;
  m.className = 'modal' + (wide || root?.hasAttribute('data-wide') ? ' wide' : '');
  $('#overlay').classList.add('open'); document.body.style.overflow = 'hidden'; $('#overlay').scrollTop = 0;
  runScripts(m); init(m);
  setTimeout(() => m.querySelector('[autofocus]')?.focus(), 40);
}
// <script> tags inside HTML set via innerHTML never run on their own.
function runScripts(root) { $$('script', root).forEach(s => { const n = document.createElement('script'); n.textContent = s.textContent; s.replaceWith(n); }); }
function closeModal() { $('#overlay')?.classList.remove('open'); document.body.style.overflow = ''; }
async function openRemote(path) {
  try { openModal(await getHTML(path)); } catch (e) { if (!e.handled) toast(e.message, true); }
}
$('#overlay')?.addEventListener('mousedown', e => { if (e.target.id === 'overlay') closeModal(); });

/* ---------- confirm ---------- */
let confirmFn = null, confirmCancel = null;
function askConfirm(title, msg, yes, fn) {
  confirmFn = fn; confirmCancel = null;
  $('#confirmBody').innerHTML = `<div class="cic">${ic('alert')}</div><h3>${esc(title)}</h3><p>${esc(msg)}</p><div class="modal-foot"><button class="btn btn-line" data-confirm-no>থাক</button><button class="btn btn-danger solid" id="confirmYes">${esc(yes)}</button></div>`;
  $('#confirm').classList.add('open'); setTimeout(() => $('#confirmYes')?.focus(), 30);
}
// Same dialog with a required "reason" box (EM-09: cancel / return an order). onCancel runs on "থাক".
function askReason(title, msg, yes, fn, onCancel) {
  $('#confirmBody').innerHTML = `<div class="cic">${ic('alert')}</div><h3>${esc(title)}</h3><p>${esc(msg)}</p><label class="field" style="margin-top:12px;text-align:left"><span>কারণ <em>*</em></span><textarea class="textarea" id="reasonTxt" maxlength="500" style="min-height:76px" placeholder="যেমন: ক্লায়েন্ট অর্ডার বাতিল করেছেন / পার্সেল ফেরত এসেছে"></textarea></label><div class="modal-foot"><button class="btn btn-line" data-confirm-no>থাক</button><button class="btn btn-danger solid" id="confirmYes">${esc(yes)}</button></div>`;
  confirmCancel = onCancel || null;
  confirmFn = () => { const t = $('#reasonTxt'); const v = t.value.trim(); if (!v) { invalid(t, 'কারণ লিখুন'); return false; } fn(v); };
  $('#confirm').classList.add('open'); setTimeout(() => $('#reasonTxt')?.focus(), 30);
}
function closeConfirm(cancelled) { $('#confirm').classList.remove('open'); const c = confirmCancel; confirmFn = confirmCancel = null; if (cancelled && c) c(); }
document.addEventListener('click', e => {
  if (e.target.closest('#confirmYes')) { const f = confirmFn; if (f && f() === false) return; confirmCancel = null; closeConfirm(); }
  else if (e.target.closest('[data-confirm-no]') || e.target.id === 'confirm') closeConfirm(true);
});
const confirmed = (el, fn) => {
  const c = el.dataset.confirm; if (!c) return fn();
  const [t, m, y] = c.split('|'); askConfirm(t, m || '', y || 'হ্যাঁ', fn);
};

/* ---------- what to do after a successful save ---------- */
function after(res, el, msg) {
  msg = res?.message || msg || el?.dataset.success || 'সংরক্ষণ হয়েছে';
  const then = el?.dataset.then || 'tables';
  const warn = !!res?.warn;
  if (res?.redirect) return go(res.redirect, msg, warn);
  if (then === 'reload') return reload(msg, warn);
  if (then.startsWith('go:')) return go(then.slice(3), msg, warn);
  if (then.startsWith('modal:')) { toast(msg); return openRemote(then.slice(6)); } // e.g. re-open an edit form after removing a file
  if (el?.closest('#modal')) closeModal();
  toast(msg, warn);
  if (then === 'tables' || then === 'panel') reloadTables();
  document.dispatchEvent(new CustomEvent('crm:saved', { detail: { res, el } }));
}

/* ---------- AJAX forms: <form data-ajax action method> ---------- */
document.addEventListener('submit', async e => {
  const form = e.target.closest('form[data-ajax]'); if (!form) return;
  e.preventDefault();
  for (const m of $$('[data-match]', form)) {
    const o = form.querySelector(`[name="${m.dataset.match}"]`);
    if (o && o.value !== m.value) { invalid(m, m.dataset.matchMsg || 'দুটো মান মেলেনি'); return; }
  }
  for (const f of $$('input[type=file]', form)) {
    const max = Number(f.dataset.maxKb || 0) * 1024; const big = max && [...f.files].find(x => x.size > max);
    if (big) { invalid(f, `${big.name} — ফাইলটি অনেক বড় (সর্বোচ্চ ${bn(Math.round(max / 1048576))} MB)`); return; }
  }
  // A new class category is typed but not added yet: add it first, then save the form.
  for (const box of $$('.cls-new:not([hidden])', form)) {
    if (box.parentElement.closest('[hidden]')) clsBoxClose(box); // e.g. switched from teacher to library
    else if (!(await clsBoxSave(box))) return;
  }
  for (const box of $$('.upz-new:not([hidden])', form)) if (!(await upzBoxSave(box))) return; // same for a new থানা / উপজেলা
  const fd = new FormData(form);
  $$('input[type=file]', form).forEach(f => { if (!f.files.length) fd.delete(f.name); }); // no empty file parts
  const hook = form.dataset.before && window[form.dataset.before];
  if (hook && hook(form, fd) === false) return;
  const method = (form.dataset.method || form.getAttribute('method') || 'POST').toUpperCase();
  const btn = form.querySelector('button:not([type=button])'); btn?.classList.add('loading');
  try { after(await api(method, form.getAttribute('action'), fd), form); }
  catch (err) { showErrors(form, err); }
  finally { btn?.classList.remove('loading'); }
});

/* ---------- one-click actions: <button data-api="PATCH api/calls/5/done"> ---------- */
document.addEventListener('click', e => {
  const b = e.target.closest('[data-api]'); if (!b || b.tagName === 'SELECT') return;
  e.preventDefault();
  const [method, path] = b.dataset.api.split(' ');
  const run = async extra => {
    b.classList.add('loading');
    const body = b.dataset.body ? JSON.parse(b.dataset.body) : undefined;
    try { after(await api(method, path, extra ? { ...(body || {}), ...extra } : body), b); }
    catch (err) { showErrors(null, err); }
    finally { b.classList.remove('loading'); }
  };
  // data-reason="title|message|button": ask for a reason first and send it as "reason".
  if (b.dataset.reason) { const [t, m, y] = b.dataset.reason.split('|'); return askReason(t, m || '', y || 'হ্যাঁ', reason => run({ reason })); }
  confirmed(b, () => run());
});
// <select data-api-change="PATCH api/orders/EM-1/status" name="status">
document.addEventListener('change', async e => {
  const s = e.target.closest('select[data-api-change]'); if (!s) return;
  const [method, path] = s.dataset.apiChange.split(' ');
  const prev = s.dataset.value ?? s.defaultValue ?? '';
  const revert = () => [...s.options].forEach(o => o.selected = o.value === prev);
  const send = async extra => {
    try { const r = await api(method, path, { [s.name]: s.value, ...extra }); s.dataset.value = s.value; toast(r.message || s.dataset.success || 'আপডেট হয়েছে', !!r.warn); if (s.dataset.then === 'reload') reload(r.warn ? r.message : null, r.warn); else if (s.dataset.then === 'tables') reloadTables(); }
    catch (err) { revert(); showErrors(null, err); }
  };
  // <option data-reason="title|message|button">: this choice needs a written reason (EM-09).
  const ask = s.selectedOptions[0]?.dataset.reason;
  if (!ask) return send({});
  const [t, m, y] = ask.split('|');
  askReason(t, m || '', y || 'হ্যাঁ', reason => send({ reason }), revert);
});
document.addEventListener('focusin', e => { const s = e.target.closest('select[data-api-change]'); if (s && s.dataset.value === undefined) s.dataset.value = s.value; });

/* ---------- report filter bar (EM-12): a date or type change reloads the report; a typed date drops the preset ---------- */
document.addEventListener('change', e => {
  const f = e.target.closest('form[data-report-bar]'); if (!f) return;
  if (e.target.type === 'date') f.preset.value = '';
  f.submit();
});

/* ---------- links that carry the current filters: <a data-keep-query href="/teachers/whatsapp"> ---------- */
document.addEventListener('click', e => {
  const a = e.target.closest('a[data-keep-query]'); if (!a) return;
  const keep = (a.dataset.keepQuery || '').split(',').filter(Boolean); const src = new URLSearchParams(location.search); const q = new URLSearchParams();
  src.forEach((v, k) => { if (!keep.length || keep.includes(k)) q.set(k, v); });
  a.href = a.href.split('?')[0] + (q.toString() ? '?' + q : '');
});

/* ---------- modal triggers ---------- */
document.addEventListener('click', e => {
  const t = e.target.closest('[data-modal]'); if (!t) return;
  e.preventDefault(); closePanels(); openRemote(t.dataset.modal);
});
document.addEventListener('click', e => { if (e.target.closest('[data-close]')) { e.preventDefault(); closeModal(); } });

/* =========================================================
   CLASS CATEGORIES (EM-07 / EM-08)
   <select data-cls [data-cls-add]> with "+ নতুন ক্যাটাগরি" inline box,
   [data-cls-edit] opens the editor in a second modal layer (#overlay2)
   so a half-filled teacher form underneath is kept.
   ========================================================= */
function closeModal2() { $('#overlay2')?.classList.remove('open'); if (!$('#overlay').classList.contains('open')) document.body.style.overflow = ''; }
document.addEventListener('mousedown', e => { if (e.target.id === 'overlay2') closeModal2(); });
document.addEventListener('click', e => { if (e.target.closest('[data-close2]')) { e.preventDefault(); closeModal2(); } });

function refreshClassSelects(map = {}) {
  $$('select[data-cls]').forEach(sel => {
    const prev = sel.dataset.prev || sel.value;
    const cur = map[prev] ?? (sel.value === '__new' ? prev : sel.value);
    const keep = CRM.classes.includes(cur) ? cur : CRM.classes[0];
    sel.innerHTML = CRM.classes.map(c => `<option value="${esc(c)}">${esc(c)}</option>`).join('') + (sel.hasAttribute('data-cls-add') ? '<option value="__new">+ নতুন ক্যাটাগরি যুক্ত করুন…</option>' : '');
    sel.value = keep; sel.dataset.prev = keep;
  });
}
const clsBoxClose = box => { const sel = box.previousElementSibling; box.hidden = true; sel.hidden = false; sel.value = sel.dataset.prev || CRM.classes[0]; $('input', box).classList.remove('invalid'); box.parentElement.querySelector('.err-msg')?.remove(); };
// Resolves to true when the category was added.
async function clsBoxSave(box) {
  const inp = $('input', box); const v = inp.value.trim();
  if (!v) return invalid(inp, 'ক্যাটাগরির নাম লিখুন');
  if (CRM.classes.some(c => c.toLowerCase() === v.toLowerCase())) return invalid(inp, 'এই নামে ক্যাটাগরি আগেই আছে');
  try {
    const r = await api('POST', 'api/class-categories', { name: v });
    CRM.classes = r.classes; refreshClassSelects();
    box.previousElementSibling.dataset.prev = r.name; clsBoxClose(box);
    toast(r.message);
    return true;
  } catch (err) { if (err instanceof Error) showErrors(null, err); else if (!err.handled) invalid(inp, err.message); }
}
document.addEventListener('change', e => {
  const sel = e.target.closest('select[data-cls]'); if (!sel) return;
  if (sel.value !== '__new') { sel.dataset.prev = sel.value; return; }
  const box = sel.nextElementSibling; sel.hidden = true; box.hidden = false; const inp = $('input', box); inp.value = ''; inp.focus();
});
document.addEventListener('click', e => {
  const save = e.target.closest('[data-cls-save]'), cancel = e.target.closest('[data-cls-cancel]');
  if (save) { e.preventDefault(); clsBoxSave(save.closest('.cls-new')); }
  else if (cancel) { e.preventDefault(); clsBoxClose(cancel.closest('.cls-new')); }
});
document.addEventListener('keydown', e => {
  const box = e.target.closest?.('.cls-new'); if (!box) return;
  if (e.key === 'Enter') { e.preventDefault(); clsBoxSave(box); }
  else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); clsBoxClose(box); }
}, true);

let catDraft = [], catKey = 0, catThen = '';
document.addEventListener('click', async e => {
  const t = e.target.closest('[data-cls-edit]'); if (!t) return;
  e.preventDefault();
  let r; try { r = await api('GET', 'class-categories'); } catch (err) { return showErrors(null, err); }
  catDraft = r.categories.map(c => ({ k: ++catKey, id: c.id, name: c.name, count: c.count, del: false, moveTo: null }));
  catThen = t.dataset.then || '';
  drawCat();
  $('#overlay2').classList.add('open'); document.body.style.overflow = 'hidden';
});
function catSync() { $$('#catList .cat-row').forEach((row, i) => { const inp = $('input', row); if (catDraft[i] && !catDraft[i].del) catDraft[i].name = inp.value; }); }
function drawCat() {
  const live = catDraft.filter(r => !r.del);
  const rows = catDraft.map((r, i) => `<div class="cat-row ${r.del ? 'del' : ''}">
    <button type="button" class="del-btn" data-cat="up" data-i="${i}" ${i === 0 ? 'disabled' : ''} aria-label="উপরে নিন" title="উপরে নিন">▲</button>
    <button type="button" class="del-btn" data-cat="down" data-i="${i}" ${i === catDraft.length - 1 ? 'disabled' : ''} aria-label="নিচে নিন" title="নিচে নিন">▼</button>
    <input class="input" value="${esc(r.name)}" ${r.del ? 'disabled' : ''} maxlength="40" aria-label="ক্যাটাগরির নাম">
    <span class="cnt">${r.id ? `${bn(r.count)} জন শিক্ষক` : '<span class="pill lime">নতুন</span>'}</span>
    <button type="button" class="del-btn" data-cat="${r.del ? 'undo' : 'del'}" data-i="${i}" title="${r.del ? 'ফিরিয়ে আনুন' : 'মুছুন'}" aria-label="${r.del ? 'ফিরিয়ে আনুন' : 'মুছুন'}">${ic(r.del ? 'refresh' : 'trash')}</button>
    ${r.del && r.count ? `<div class="cat-move">${ic('alert')}<span>এই ${bn(r.count)} জন শিক্ষককে সরাবেন:</span><select class="select" data-cat-move="${i}">${live.map(x => `<option value="${x.k}" ${r.moveTo === x.k ? 'selected' : ''}>${esc(x.name || '(নাম নেই)')}</option>`).join('')}</select></div>` : ''}
  </div>`).join('');
  $('#modal2').innerHTML = `<div class="modal-head"><div><h2>ক্লাস ক্যাটাগরি</h2><p>নাম বদলালে ওই ক্যাটাগরির সব শিক্ষক নিজে থেকে নতুন নামে চলে যাবেন।</p></div><button type="button" class="icon-btn" data-close2 aria-label="বন্ধ করুন">${ic('x')}</button></div>
    <div id="catList">${rows}</div>
    <div class="cat-add"><input class="input" id="catNew" placeholder="নতুন ক্যাটাগরি, যেমন: ক্লাস ৩-৫ বা Spoken English" maxlength="40"><button type="button" class="btn btn-line" style="height:42px" data-cat="add">${ic('plus')}যুক্ত করুন</button></div>
    <p class="sm" style="margin-top:10px">মুছে ফেলা ক্যাটাগরির শিক্ষকরা তালিকা থেকে মুছবেন না, আপনার বাছাই করা ক্যাটাগরিতে চলে যাবেন। পুরনো WhatsApp বার্তার রেকর্ডেও নাম আপডেট হবে।</p>
    <div class="modal-foot"><button type="button" class="btn btn-line" data-close2>বাতিল</button><button type="button" class="btn btn-dark" data-cat="save">${ic('check')}সংরক্ষণ করুন</button></div>`;
}
document.addEventListener('change', e => {
  const m = e.target.closest('[data-cat-move]'); if (!m) return;
  catDraft[Number(m.dataset.catMove)].moveTo = Number(m.value);
});
document.addEventListener('keydown', e => { if (e.target.id === 'catNew' && e.key === 'Enter') { e.preventDefault(); catAct('add'); } });
document.addEventListener('click', e => {
  const b = e.target.closest('#modal2 [data-cat]'); if (!b) return;
  e.preventDefault(); catAct(b.dataset.cat, Number(b.dataset.i));
});
async function catAct(act, i) {
  catSync();
  if (act === 'up' || act === 'down') {
    const j = act === 'up' ? i - 1 : i + 1; if (j < 0 || j >= catDraft.length) return;
    [catDraft[i], catDraft[j]] = [catDraft[j], catDraft[i]]; return drawCat();
  }
  if (act === 'del') {
    if (catDraft.filter(x => !x.del).length <= 1) return toast('অন্তত একটি ক্যাটাগরি রাখতে হবে', true);
    if (!catDraft[i].id) { catDraft.splice(i, 1); return drawCat(); }
    catDraft[i].del = true;
    catDraft[i].moveTo = catDraft.find(x => !x.del)?.k ?? null;
    catDraft.forEach(x => { if (x.del && x.moveTo === catDraft[i].k) x.moveTo = catDraft.find(y => !y.del)?.k ?? null; });
    return drawCat();
  }
  if (act === 'undo') { catDraft[i].del = false; catDraft[i].moveTo = null; return drawCat(); }
  if (act === 'add') {
    const el = $('#catNew'); const v = el.value.trim();
    if (!v) return invalid(el, 'ক্যাটাগরির নাম লিখুন');
    if (catDraft.some(r => !r.del && r.name.trim().toLowerCase() === v.toLowerCase())) return invalid(el, 'এই নামে ক্যাটাগরি আগেই আছে');
    catDraft.push({ k: ++catKey, id: null, name: v, count: 0, del: false, moveTo: null }); drawCat(); $('#catNew')?.focus(); return;
  }
  if (act === 'save') {
    // A name typed in the "new" box but not added yet counts too.
    if ($('#catNew').value.trim()) { const n = catDraft.length; await catAct('add'); if (catDraft.length === n) return; }
    const rows = $$('#catList .cat-row');
    for (const [n, r] of catDraft.entries()) {
      if (r.del) continue;
      if (!r.name.trim()) return invalid($('input', rows[n]), 'নাম খালি রাখা যাবে না');
      if (catDraft.some((x, m) => m !== n && !x.del && x.name.trim().toLowerCase() === r.name.trim().toLowerCase())) return invalid($('input', rows[n]), 'একই নামে দুটি ক্যাটাগরি রাখা যাবে না');
    }
    const body = { rows: catDraft.map(r => ({ id: r.id, name: r.name, del: r.del, moveTo: r.del ? catDraft.findIndex(x => x.k === r.moveTo) : null })) };
    try {
      const res = await api('PUT', 'api/class-categories', body);
      CRM.classes = res.classes; refreshClassSelects(res.map || {}); closeModal2();
      if (catThen === 'reload') return reload(res.message);
      toast(res.message);
    } catch (err) { showErrors(null, err); }
  }
}

/* =========================================================
   AJAX TABLES
   <div data-table="url"> with <form data-filters> and [data-body] [data-foot]
   ========================================================= */
const tables = new Map();
class AjaxTable {
  constructor(el) {
    this.el = el; this.form = $('[data-filters]', el); this.body = $('[data-body]', el); this.foot = $('[data-foot]', el);
    this.src = el.dataset.table; this.sync = el.hasAttribute('data-sync'); this.unit = el.dataset.unit || 'টি'; this.req = 0;
    const deb = debounce(() => this.load(1), 320);
    this.form.addEventListener('input', e => { if (e.target.matches('input[type=search],input[type=text]')) deb(); });
    this.form.addEventListener('change', e => { if (!e.target.matches('input[type=search],input[type=text]')) this.load(1); });
    this.form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('input')) { e.preventDefault(); this.load(1); } });
    el.addEventListener('click', e => {
      const th = e.target.closest('th[data-sort],[data-sort-key]');
      if (th && this.body.contains(th)) {
        const s = this.field('sort'), d = this.field('dir'); const k = th.dataset.sort || th.dataset.sortKey;
        if (s.value === k) d.value = d.value === 'asc' ? 'desc' : 'asc'; else { s.value = k; d.value = th.classList.contains('r') || /last|amount|due|orders|copies|courtesy|date|at|total/.test(k) ? 'desc' : 'asc'; }
        return this.load(1);
      }
      const pg = e.target.closest('[data-page]'); if (pg && this.foot.contains(pg)) { this.load(Number(pg.dataset.page)); this.el.scrollIntoView({ block: 'start', behavior: 'smooth' }); }
      const row = e.target.closest('tr[data-href]');
      if (row && this.body.contains(row) && !e.target.closest('a,button,select,input,label,.nm')) { if (e.ctrlKey || e.metaKey) window.open(row.dataset.href); else location.href = row.dataset.href; }
    });
    this.foot.addEventListener('change', e => { if (e.target.name === 'per_page') { this.field('per_page').value = e.target.value; this.load(1); } });
    this.load(Number(this.field('page')?.value) || 1, true);
  }
  field(n) { return this.form.querySelector(`[name="${n}"]`); }
  params(page) {
    if (page) this.field('page').value = page;
    const p = new URLSearchParams();
    for (const [k, v] of new FormData(this.form)) if (v !== '' && !(k === 'page' && v === '1')) p.append(k, v);
    return p;
  }
  async load(page, first) {
    const p = this.params(page); const id = ++this.req;
    this.el.classList.add('loading');
    try {
      const r = await api('GET', this.src + (this.src.includes('?') ? '&' : '?') + p.toString());
      if (id !== this.req) return;
      this.body.innerHTML = r.html; this.drawFoot(r);
      if (r.page !== Number(this.field('page').value)) this.field('page').value = r.page;
      if (this.sync) history.replaceState(null, '', location.pathname + (p.toString() ? '?' + this.params().toString() : '') + location.hash);
      const ex = this.el.dataset.export; if (ex) $$('[data-export-link="' + this.el.dataset.name + '"]').forEach(a => { const q = this.params(); q.delete('page'); q.delete('per_page'); a.href = ex + (q.toString() ? (ex.includes('?') ? '&' : '?') + q : ''); });
      init(this.body);
      this.el.dispatchEvent(new CustomEvent('table:loaded', { detail: r, bubbles: true }));
    } catch (e) {
      if (id === this.req && !e.handled) { this.body.innerHTML = `<div class="empty"><div class="eic">${ic('alert')}</div><b>লোড করা যায়নি</b>${esc(e.message || '')}<div style="margin-top:12px"><button type="button" class="btn btn-sm btn-line" data-retry>আবার চেষ্টা করুন</button></div></div>`; $('[data-retry]', this.body).onclick = () => this.load(); }
    } finally { if (id === this.req) this.el.classList.remove('loading'); }
  }
  drawFoot(r) {
    if (!r.total) { this.foot.innerHTML = ''; return; }
    const per = this.field('per_page').value; const cur = r.page, last = r.pages;
    const nums = []; const add = n => nums.push(n);
    for (let n = 1; n <= last; n++) { if (n === 1 || n === last || Math.abs(n - cur) <= 1) add(n); else if (nums[nums.length - 1] !== '…') add('…'); }
    const btn = (n, label, dis, on) => `<button type="button" class="${on ? 'on' : ''}" ${dis ? 'disabled' : `data-page="${n}"`} ${on ? 'aria-current="page"' : ''} aria-label="${label}">${typeof n === 'number' && !label.includes('পাতা') ? bn(n) : label}</button>`;
    this.foot.innerHTML = `<span class="label">মোট ${bn(r.total)}${this.unit}-এর মধ্যে ${bn(r.from)}–${bn(r.to)}</span>
      <span class="tbl-tools"><label class="per"><span class="sm">প্রতি পাতায়</span><select class="select" name="per_page" aria-label="প্রতি পাতায়">${[10, 20, 50, 100].map(n => `<option value="${n}" ${String(n) === per ? 'selected' : ''}>${bn(n)}</option>`).join('')}</select></label>
      ${last > 1 ? `<nav class="pager" aria-label="পাতা">${`<button type="button" ${cur <= 1 ? 'disabled' : `data-page="${cur - 1}"`} aria-label="আগের পাতা">${ic('prev')}</button>`}${nums.map(n => n === '…' ? '<span class="gap">…</span>' : btn(n, String(n), false, n === cur)).join('')}${`<button type="button" ${cur >= last ? 'disabled' : `data-page="${cur + 1}"`} aria-label="পরের পাতা">${ic('chevron')}</button>`}</nav>` : ''}</span>`;
  }
}
function reloadTables(name) { tables.forEach((t, el) => { if (!el.isConnected) tables.delete(el); else if (!name || el.dataset.name === name) t.load(); }); }

/* =========================================================
   FORM WIDGETS
   ========================================================= */
// Segmented buttons / chips that fill a hidden input: <div data-radio="status">
document.addEventListener('click', e => {
  const b = e.target.closest('[data-radio] > button, [data-radio] > .chip'); if (!b) return;
  const g = b.parentElement; const inp = g.querySelector('input[type=hidden]');
  if (g.hasAttribute('data-multi')) {
    b.classList.toggle('on');
    const on = $$('button.on', g).map(x => x.dataset.value).filter(v => v !== '');
    if (b.dataset.value === '') { $$('button', g).forEach(x => x.classList.toggle('on', x === b)); }
    else { const all = g.querySelector('button[data-value=""]'); all?.classList.toggle('on', !on.length); }
    inp.value = $$('button.on', g).map(x => x.dataset.value).filter(Boolean).join(',');
  } else {
    const off = g.hasAttribute('data-toggle') && b.classList.contains('on'); // a lone chip switches on/off
    $$('button', g).forEach(x => { const on = x === b && !off; x.classList.toggle('on', on); x.setAttribute('aria-checked', on ? 'true' : 'false'); });
    inp.value = off ? '' : b.dataset.value;
  }
  inp.dispatchEvent(new Event('change', { bubbles: true }));
});

// Division → district → থানা / উপজেলা selects
const geoScope = el => el.closest('[data-geo], .form-grid, .toolbar, form') || document;
function fillUpazilas(scope, keep) {
  const dist = scope.querySelector('select[data-district]'), u = scope.querySelector('select[data-upazila]'); if (!dist || !u) return;
  const box = u.nextElementSibling?.classList.contains('upz-new') ? u.nextElementSibling : null;
  if (box && !box.hidden) upzBoxClose(box);
  const list = (CRM.upazilas || {})[dist.value] || []; const all = u.dataset.all;
  u.innerHTML = `<option value="">${esc(all || 'থানা / উপজেলা বাছুন')}</option>` + list.map(x => `<option>${esc(x)}</option>`).join('')
    + (u.hasAttribute('data-upz-add') && dist.value ? '<option value="__new">+ তালিকায় নেই — যুক্ত করুন…</option>' : '');
  u.value = keep && list.includes(keep) ? keep : '';
  u.disabled = !!all && !dist.value;
}
document.addEventListener('change', e => {
  const d = e.target.closest('select[data-division]'); if (!d) return;
  const scope = geoScope(d);
  const dist = scope.querySelector('select[data-district]'); if (!dist) return;
  const all = dist.dataset.all; const list = (CRM.divisions || {})[d.value] || [];
  dist.innerHTML = (all ? `<option value="">${esc(all)}</option>` : '') + list.map(x => `<option>${esc(x)}</option>`).join('');
  dist.disabled = !!all && !d.value;
  fillUpazilas(scope);
});
document.addEventListener('change', e => { const t = e.target.closest('select[data-district]'); if (t) fillUpazilas(geoScope(t)); });
function setDivision(scope, division, district, upazila) {
  const d = scope.querySelector('select[data-division]'); const t = scope.querySelector('select[data-district]'); if (!d || !t || !division) return;
  d.value = division; d.dispatchEvent(new Event('change', { bubbles: true }));
  if (district) { t.value = district; fillUpazilas(scope, upazila); }
}
// "+ তালিকায় নেই": type a missing থানা / উপজেলা; it is added to the list for everyone.
const upzBoxClose = box => { const sel = box.previousElementSibling; box.hidden = true; sel.hidden = false; if (sel.value === '__new') sel.value = ''; $('input', box).classList.remove('invalid'); box.parentElement.querySelector('.err-msg')?.remove(); };
async function upzBoxSave(box) { // true when added
  const inp = $('input', box); const v = inp.value.trim(); const sel = box.previousElementSibling; const scope = geoScope(sel);
  if (!v) { invalid(inp, 'থানা / উপজেলার নাম লিখুন'); return false; }
  const division = scope.querySelector('select[data-division]')?.value, district = scope.querySelector('select[data-district]')?.value;
  try {
    const r = await api('POST', 'api/upazilas', { division, district, name: v });
    (CRM.upazilas ||= {})[r.district] = r.list;
    $$('select[data-upazila]').forEach(u => { const s = geoScope(u); if (u !== sel && s.querySelector('select[data-district]')?.value === r.district) fillUpazilas(s, u.value); });
    upzBoxClose(box); fillUpazilas(scope, r.name); toast(r.message);
    return true;
  } catch (err) { if (err instanceof Error) showErrors(null, err); else if (!err.handled) invalid(inp, err.message); return false; }
}
document.addEventListener('change', e => {
  const sel = e.target.closest('select[data-upazila]'); if (!sel || sel.value !== '__new') return;
  const box = sel.nextElementSibling; if (!box?.classList.contains('upz-new')) return;
  sel.hidden = true; box.hidden = false; const inp = $('input', box); inp.value = ''; inp.focus();
});
document.addEventListener('click', e => {
  const save = e.target.closest('[data-upz-save]'), cancel = e.target.closest('[data-upz-cancel]');
  if (save) { e.preventDefault(); upzBoxSave(save.closest('.upz-new')); }
  else if (cancel) { e.preventDefault(); upzBoxClose(cancel.closest('.upz-new')); }
});
document.addEventListener('keydown', e => {
  const box = e.target.closest?.('.upz-new'); if (!box) return;
  if (e.key === 'Enter') { e.preventDefault(); upzBoxSave(box); }
  else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); upzBoxClose(box); }
}, true);

/* ---------- partner picker: <div data-picker data-kind="teacher"> ---------- */
const partnerRow = p => `<button type="button" data-pick='${esc(JSON.stringify(p))}'><div class="mini-av ${p.kind === 'library' ? 'lib' : ''}">${esc(p.initial)}</div><div><div class="t">${esc(p.name)} <span class="pill ${p.kind === 'library' ? 'lime' : ''}">${p.kind === 'library' ? 'লাইব্রেরি' : 'শিক্ষক'}</span></div><div class="s"><span class="en">${esc(p.phone)}</span> · ${esc(p.institution)} · ${esc(p.district)}</div></div></button>`;
function pickedHTML(p) {
  return `<div class="picked"><div class="mini-av ${p.kind === 'library' ? 'lib' : ''}">${esc(p.initial)}</div><div class="grow"><b>${esc(p.name)}</b> <span class="pill ${p.kind === 'library' ? 'lime' : ''}">${p.kind === 'library' ? 'লাইব্রেরি' : 'শিক্ষক'}</span><div class="sm muted"><span class="en">${esc(p.phone)}</span> · ${esc(p.institution)} · ${esc(p.district)}</div></div><button type="button" class="btn btn-sm btn-line" data-unpick>পরিবর্তন</button></div>`;
}
function initPicker(el) {
  if (el._picker) return; el._picker = true;
  const hidden = el.querySelector('input[type=hidden]'); const view = el.querySelector('[data-picker-view]');
  const draw = p => {
    if (p) { view.innerHTML = pickedHTML(p); hidden.value = p.id; }
    else { hidden.value = ''; view.innerHTML = `<div class="picker"><input class="input" placeholder="নাম বা মোবাইল নম্বর লিখুন" autocomplete="off" aria-label="পার্টনার খুঁজুন"><div class="drop"></div></div>`; }
    el._partner = p || null;
  };
  const search = debounce(async (q, drop) => {
    try {
      const r = await api('GET', `search/partners?kind=${encodeURIComponent(el.dataset.kind || '')}&q=${encodeURIComponent(q)}`);
      drop.innerHTML = r.items.length ? r.items.map(partnerRow).join('') : '<div class="none">কাউকে পাওয়া যায়নি</div>';
      drop.classList.add('open'); el.closest('.card')?.classList.add('raise');
    } catch (e) { if (!e.handled) toast(e.message, true); }
  }, 220);
  el.addEventListener('input', e => { if (e.target.matches('.picker input')) search(e.target.value, e.target.nextElementSibling); });
  el.addEventListener('focusin', e => { if (e.target.matches('.picker input')) search(e.target.value, e.target.nextElementSibling); });
  el.addEventListener('click', e => {
    const b = e.target.closest('[data-pick]');
    if (b) { const p = JSON.parse(b.dataset.pick); draw(p); el.closest('.card')?.classList.remove('raise'); el.dispatchEvent(new CustomEvent('picker:change', { detail: p, bubbles: true })); return; }
    if (e.target.closest('[data-unpick]')) { draw(null); el.dispatchEvent(new CustomEvent('picker:change', { detail: null, bubbles: true })); setTimeout(() => el.querySelector('.picker input')?.focus(), 20); }
  });
  const pre = el.dataset.selected ? JSON.parse(el.dataset.selected) : null; draw(pre);
}
document.addEventListener('click', e => { $$('.picker .drop.open').forEach(d => { if (!d.parentElement.contains(e.target)) { d.classList.remove('open'); d.closest('.card')?.classList.remove('raise'); } }); });

const BOOKS = CRM.books || [];
const bookById = id => BOOKS.find(b => b.id === id) || { id, title: id, cat: '', price: 0 };
const bookLabel = b => `${b.title} — ${money(b.price)}`;
const reEsc = s => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

/* ---------- book lines: <div data-lines data-mode="order|intake|simple" data-name="items">
   order : book · price · paid copies (qty) · courtesy copies (free, on top) · line total
   intake: book · paid copies · courtesy copies asked for
   simple: book · copies (courtesy shipments)
   The book cell is a searchable picker (type any part of the title or category). ---------- */
function initLines(el) {
  if (el._lines) return; el._lines = true;
  const name = el.dataset.name || 'items';
  const mode = () => el.dataset.mode || 'simple';
  const defQty = () => Number(el.dataset.qty || 10);
  const blank = b => ({ bookId: b?.id, qty: defQty(), price: b?.price || 0, courtesy: 0 });
  let lines = JSON.parse(el.dataset.lines || '[]').map(l => ({ bookId: l.bookId, qty: Number(l.qty) || 0, price: Number(l.price ?? bookById(l.bookId).price) || 0, courtesy: Number(l.courtesy ?? l.free ?? 0) || 0 }));
  if (!lines.length && BOOKS.length) lines = [blank(BOOKS[0])];
  const total = l => (Number(l.price) || 0) * (Number(l.qty) || 0);
  const num = (i, f, v, label, min = 0) => `<input class="input en" type="number" min="${min}" name="${name}[${i}][${f}]" aria-label="${label}" value="${v}">`;
  const pick = (l, i) => `<div class="bookpick"><svg class="i bp-ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input class="input bp-in" value="${esc(bookLabel(bookById(l.bookId)))}" autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-label="বই খুঁজুন"><input type="hidden" name="${name}[${i}][bookId]" value="${esc(l.bookId || '')}"><div class="drop bp-drop" role="listbox"></div></div>`;
  const draw = () => {
    const m = mode();
    const head = m === 'order' ? `<div class="line-row line-head"><span>বই</span><span>দর (৳)</span><span>কেনা কপি</span><span>সৌজন্য কপি</span><span class="right">মোট</span><span></span></div>`
      : m === 'intake' ? `<div class="line-row intake line-head"><span>বই</span><span>কেনা কপি</span><span>সৌজন্য কপি</span><span></span></div>` : '';
    const del = `<button type="button" class="del-btn" data-del aria-label="লাইন মুছুন">${ic('trash')}</button>`;
    el.innerHTML = head + lines.map((l, i) => m === 'order'
      ? `<div class="line-row" data-i="${i}">${pick(l, i)}${num(i, 'price', l.price, 'দর')}${num(i, 'qty', l.qty, 'কেনা কপি')}<input class="input en" type="number" min="0" name="${name}[${i}][courtesy]" aria-label="সৌজন্য কপি (বিনামূল্যে)" title="বিনামূল্যে, কেনা কপির বাইরে" value="${l.courtesy}"><div class="line-total">${money(total(l))}</div>${del}</div>`
      : m === 'intake'
        ? `<div class="line-row intake" data-i="${i}">${pick(l, i)}${num(i, 'qty', l.qty, 'কেনা কপি')}<input class="input en" type="number" min="0" name="${name}[${i}][courtesy]" aria-label="সৌজন্য কপি (চাওয়া)" title="ক্লায়েন্ট কত কপি সৌজন্য চেয়েছেন — দেওয়া হবে কি না অ্যাডমিন ঠিক করবেন" value="${l.courtesy}">${del}</div>`
        : `<div class="line-row simple" data-i="${i}">${pick(l, i)}${num(i, 'qty', l.qty, 'কপি', 1)}${del}</div>`).join('');
    changed();
  };
  const changed = () => { el._value = lines; el.dispatchEvent(new CustomEvent('lines:change', { detail: lines, bubbles: true })); if (stockOn) stockLoad(); };

  /* searchable book picker */
  let sel = 0, res = [], words = [];
  const dropOf = row => row.querySelector('.bp-drop');
  const hl = t => { let out = esc(t); words.forEach(w => { out = out.replace(new RegExp('(' + reEsc(esc(w)) + ')', 'ig'), '<mark>$1</mark>'); }); return out; };
  const stockTxt = id => { const s = stock[id]; if (!s || !s.found || s.available === null) return ''; return s.available <= 0 ? ' · <span style="color:var(--red)">স্টকে নেই</span>' : ` · স্টক ${bn(s.available)}`; };
  const bpDraw = (row, q) => {
    const i = Number(row.dataset.i), cur = lines[i].bookId, d = dropOf(row);
    const used = new Set(lines.filter((_, j) => j !== i).map(l => l.bookId));
    words = String(q).trim().toLowerCase().split(/\s+/).filter(Boolean);
    res = BOOKS.filter(b => { const h = (b.title + ' ' + (b.cat || '') + ' ' + b.price).toLowerCase(); return words.every(w => h.includes(w)); });
    sel = words.length ? 0 : Math.max(0, res.findIndex(b => b.id === cur));
    d.innerHTML = res.length ? `<div class="bp-count">${bn(res.length)}টি বই</div>` + res.map((b, k) => `<button type="button" role="option" class="${k === sel ? 'sel' : ''}" data-k="${k}"><div style="flex:1;min-width:0"><div class="t">${hl(b.title)}</div><div class="s">${b.cat ? hl(b.cat) : 'বই'}${used.has(b.id) ? ' · <span style="color:var(--orange)">অন্য লাইনে যুক্ত আছে</span>' : ''}${b.id === cur ? ' · এখন নির্বাচিত' : ''}${stockTxt(b.id)}</div></div><span class="amount">${money(b.price)}</span></button>`).join('')
      : `<div class="none">“${esc(q)}” নামে কোনো বই পাওয়া যায়নি</div>`;
    d.classList.add('open'); row.querySelector('.bp-in').setAttribute('aria-expanded', 'true'); el.closest('.card')?.classList.add('raise');
    d.querySelector('button.sel')?.scrollIntoView({ block: 'nearest' });
  };
  const bpHover = (row, k) => { sel = k; $$('.bp-drop button', row).forEach(b => b.classList.toggle('sel', Number(b.dataset.k) === k)); };
  const bpClose = row => {
    const d = dropOf(row); if (!d) return; d.classList.remove('open'); el.closest('.card')?.classList.remove('raise');
    const inp = row.querySelector('.bp-in'); inp.setAttribute('aria-expanded', 'false'); inp.value = bookLabel(bookById(lines[row.dataset.i].bookId));
  };
  const bpPick = (row, id) => {
    const i = Number(row.dataset.i), l = lines[i]; l.bookId = id; if (mode() === 'order') l.price = bookById(id).price;
    draw(); setTimeout(() => { const n = el.querySelector(`[data-i="${i}"] input[name$="[qty]"]`); if (n) { n.focus(); n.select(); } }, 20);
  };
  el.addEventListener('focusin', e => { if (e.target.matches('.bp-in')) { e.target.select(); bpDraw(e.target.closest('[data-i]'), ''); } });
  el.addEventListener('focusout', e => { if (e.target.matches('.bp-in')) { const row = e.target.closest('[data-i]'); setTimeout(() => { if (row.isConnected) bpClose(row); }, 150); } });
  el.addEventListener('mousedown', e => { const b = e.target.closest('.bp-drop button'); if (b) { e.preventDefault(); bpPick(b.closest('[data-i]'), res[Number(b.dataset.k)].id); } });
  el.addEventListener('mouseover', e => { const b = e.target.closest('.bp-drop button'); if (b) bpHover(b.closest('[data-i]'), Number(b.dataset.k)); });
  el.addEventListener('keydown', e => {
    if (!e.target.matches('.bp-in')) return; const row = e.target.closest('[data-i]');
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); if (!res.length) return; bpHover(row, (sel + (e.key === 'ArrowDown' ? 1 : -1) + res.length) % res.length); row.querySelector('.bp-drop button.sel')?.scrollIntoView({ block: 'nearest' }); }
    else if (e.key === 'Enter') { e.preventDefault(); if (res[sel]) bpPick(row, res[sel].id); }
    else if (e.key === 'Escape') { e.stopPropagation(); e.target.blur(); }
  });

  /* live englishmoja.com stock under each line: <div data-lines data-stock="library|teacher|"> (the partner's switch) */
  const stockOn = el.hasAttribute('data-stock');
  let stock = {}, stockReq = 0;
  const stockPaint = () => {
    $$('.stock-hint', el).forEach(h => h.remove());
    const need = {}; lines.forEach(l => { need[l.bookId] = (need[l.bookId] || 0) + (Number(l.qty) || 0) + (Number(l.courtesy) || 0); });
    $$('[data-i]', el).forEach(row => {
      const l = lines[row.dataset.i]; const s = l && stock[l.bookId]; if (!s) return;
      let cls = '', txt;
      if (!s.linked) { cls = 'warn'; txt = 'ওয়েবসাইটের সাথে লিংক নেই'; }
      else if (!s.found) { cls = 'bad'; txt = 'ওয়েবসাইটে পাওয়া যায়নি'; }
      else if (s.available === null) txt = 'স্টক জানা যায়নি';
      else if (need[l.bookId] > s.available) { cls = 'bad'; txt = `স্টকে আছে <b>${bn(s.available)}</b> কপি — চাওয়া হয়েছে ${bn(need[l.bookId])}`; }
      else if (!s.can_order) { cls = 'bad'; txt = `স্টকে <b>${bn(s.available)}</b> কপি, কিন্তু ওয়েবসাইটে অর্ডার বন্ধ`; }
      else { cls = s.available - need[l.bookId] < 20 ? 'warn' : ''; txt = `স্টকে আছে <b>${bn(s.available)}</b> কপি`; }
      const h = document.createElement('div'); h.className = 'stock-hint ' + cls; h.innerHTML = ic('book') + txt + (s.stale ? ' <span>(শেষ জানা তথ্য)</span>' : '');
      row.after(h);
    });
  };
  const stockFetch = debounce(async () => {
    const want = [...new Set(lines.map(l => l.bookId).filter(id => id && !(id in stock)))];
    if (!want.length) return stockPaint();
    const my = ++stockReq;
    try { const r = await api('GET', 'stock/check?books=' + encodeURIComponent(want.join(',')) + (el.dataset.stock ? '&kind=' + el.dataset.stock : '')); if (my !== stockReq || !r.enabled) return; Object.assign(stock, r.items); stockPaint(); } catch (e) {}
  }, 250);
  const stockLoad = () => { stockPaint(); stockFetch(); };
  el._stockKind = k => { if (!stockOn || el.dataset.stock === k) return; el.dataset.stock = k; stock = {}; stockReq++; stockLoad(); };

  el.addEventListener('input', e => {
    const row = e.target.closest('[data-i]'); const f = (e.target.name || '').match(/\[(\w+)\]$/);
    if (e.target.matches('.bp-in')) { bpDraw(row, e.target.value); return; }
    if (!row || !f) return; const l = lines[row.dataset.i];
    l[f[1]] = Math.max(0, Number(e.target.value) || 0);
    const t = row.querySelector('.line-total'); if (t) t.textContent = money(total(l)); changed();
  });
  el.addEventListener('click', e => { if (e.target.closest('[data-del]')) { lines.splice(Number(e.target.closest('[data-i]').dataset.i), 1); if (!lines.length) lines.push(blank(BOOKS[0])); draw(); } });
  el._add = () => { const used = new Set(lines.map(l => l.bookId)); const b = BOOKS.find(x => !used.has(x.id)) || BOOKS[0]; if (b) lines.push(blank(b)); draw(); setTimeout(() => el.querySelector(`[data-i="${lines.length - 1}"] .bp-in`)?.focus(), 20); };
  el._setMode = m => { el.dataset.mode = m; draw(); };
  el._lines = lines; draw();
}
document.addEventListener('click', e => { const b = e.target.closest('[data-add-line]'); if (b) { const el = document.querySelector(b.dataset.addLine) || b.closest('.field,.card')?.querySelector('[data-lines]'); el?._add?.(); } });

/* ---------- show/hide password, generate password ---------- */
document.addEventListener('click', e => {
  const g = e.target.closest('[data-genpass]'); if (!g) return;
  const c = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789'; const a = new Uint32Array(10); crypto.getRandomValues(a);
  const inp = g.parentElement.querySelector('input'); inp.value = [...a].map(x => c[x % c.length]).join(''); inp.dispatchEvent(new Event('input'));
});

/* ---------- "read more" for long notes ---------- */
document.addEventListener('click', e => {
  const b = e.target.closest('[data-more]'); if (!b) return;
  const n = b.previousElementSibling; n.classList.toggle('clip'); b.textContent = n.classList.contains('clip') ? 'আরও দেখুন' : 'কম দেখুন';
});

/* ---------- copy text ---------- */
async function copyText(t) {
  try { await navigator.clipboard.writeText(t); }
  catch (e) { const a = document.createElement('textarea'); a.value = t; document.body.appendChild(a); a.select(); try { document.execCommand('copy'); } catch (x) {} a.remove(); }
}

/* =========================================================
   SHELL: sidebar, panels, palette, logout
   ========================================================= */
function closePanels() { $$('.notif.open').forEach(n => n.classList.remove('open')); }
document.addEventListener('click', e => {
  const t = e.target.closest('[data-toggle-panel]');
  if (t) { e.stopPropagation(); const p = $(t.dataset.togglePanel); const open = p.classList.contains('open'); closePanels(); if (!open) p.classList.add('open'); return; }
  if (!e.target.closest('.notif')) closePanels();
  if (e.target.closest('[data-nav-open]')) document.body.classList.add('nav-open');
  if (e.target.closest('[data-nav-close]')) document.body.classList.remove('nav-open');
  if (e.target.closest('[data-collapse]')) { document.body.classList.toggle('collapsed'); try { localStorage.setItem('emcrm_collapsed', document.body.classList.contains('collapsed') ? '1' : '0'); } catch (x) {} }
  if (e.target.closest('[data-logout]')) $('#logoutForm')?.submit();
  if (e.target.closest('[data-palette]')) openPalette();
});
document.addEventListener('keydown', e => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openPalette(); return; }
  if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) { e.preventDefault(); openPalette(); return; }
  if (e.key === 'Escape') {
    if ($('#confirm').classList.contains('open')) closeConfirm(true);
    else if ($('#overlay2')?.classList.contains('open')) closeModal2();
    else if ($('#palette').classList.contains('open')) closePalette();
    else if ($('#overlay').classList.contains('open')) closeModal();
    else { closePanels(); document.body.classList.remove('nav-open'); }
  }
});

/* command palette (server search) */
let palSel = 0, palItems = [], palReq = 0;
function openPalette() { closePanels(); $('#palette').classList.add('open'); const i = $('#palIn'); i.value = ''; palDraw(); setTimeout(() => i.focus(), 20); }
function closePalette() { $('#palette').classList.remove('open'); }
const palDraw = debounce(async () => {
  const q = $('#palIn').value.trim(); const id = ++palReq;
  try {
    const r = await api('GET', 'search?q=' + encodeURIComponent(q)); if (id !== palReq) return;
    palItems = r.items; palSel = 0; let g = '', html = '';
    palItems.forEach((it, i) => { if (it.group !== g) { g = it.group; html += `<div class="palette-group">${esc(g)}</div>`; } html += `<button class="palette-item ${i === 0 ? 'sel' : ''}" data-i="${i}"><div class="pi">${it.icon}</div><div class="grow"><div class="t">${esc(it.title)}</div>${it.sub ? `<div class="s">${esc(it.sub)}</div>` : ''}</div>${ic('chevron')}</button>`; });
    $('#palList').innerHTML = html || `<div class="empty"><div class="eic">${ic('search')}</div><b>কিছু পাওয়া যায়নি</b>অন্য নাম, নম্বর বা অর্ডার নম্বর লিখে দেখুন।</div>`;
  } catch (e) { if (!e.handled) $('#palList').innerHTML = `<div class="empty"><b>${esc(e.message)}</b></div>`; }
}, 160);
function palHover(i) { palSel = i; $$('.palette-item').forEach(b => b.classList.toggle('sel', Number(b.dataset.i) === i)); }
function palRun(i) { const it = palItems[i]; if (!it) return; closePalette(); if (it.modal) openRemote(it.modal); else location.href = it.url; }
$('#palIn')?.addEventListener('input', palDraw);
$('#palIn')?.addEventListener('keydown', e => {
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); if (!palItems.length) return; palHover((palSel + (e.key === 'ArrowDown' ? 1 : -1) + palItems.length) % palItems.length); $('.palette-item.sel')?.scrollIntoView({ block: 'nearest' }); }
  else if (e.key === 'Enter') { e.preventDefault(); palRun(palSel); }
});
$('#palList')?.addEventListener('mousemove', e => { const b = e.target.closest('.palette-item'); if (b && Number(b.dataset.i) !== palSel) palHover(Number(b.dataset.i)); });
$('#palList')?.addEventListener('click', e => { const b = e.target.closest('.palette-item'); if (b) palRun(Number(b.dataset.i)); });
$('#palette')?.addEventListener('mousedown', e => { if (e.target.id === 'palette') closePalette(); });

/* ---------- phones: label table cells so rows can stack as cards ---------- */
function labelTables(root = document) {
  $$('.tbl-wrap table.tbl:not([data-rt])', root).forEach(t => {
    const heads = $$('thead th', t).map(th => th.textContent.replace(/[▲▼]/g, '').trim());
    $$('tbody tr', t).forEach(tr => [...tr.children].forEach((td, i) => td.setAttribute('data-label', heads[i] || '')));
    t.setAttribute('data-rt', '1');
  });
}

/* ---------- wire up everything inside a root (page load, modal, table refresh) ---------- */
function init(root = document) {
  $$('[data-table]', root).forEach(el => { if (!tables.has(el)) tables.set(el, new AjaxTable(el)); });
  $$('[data-picker]', root).forEach(initPicker);
  $$('[data-lines]', root).forEach(initLines);
  labelTables(root);
}
init();

// public API for the small page scripts
window.CRMjs = { $, $$, api, getHTML, toast, flash, go, reload, esc, bn, money, normPhone, can, url, openModal, closeModal, openRemote, askConfirm, invalid, showErrors, reloadTables, setDivision, copyText, debounce, CRM, bookById, BOOKS, init, after };
})();
