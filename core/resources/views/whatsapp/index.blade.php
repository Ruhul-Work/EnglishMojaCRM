@extends('layouts.app')
@section('title', 'WhatsApp বার্তা')
@php $tpl = config('crm.wa_templates'); @endphp
@section('content')
<x-page-head title="শিক্ষক তালিকা" sub="ক্লাস অনুযায়ী শিক্ষকদের বেছে WhatsApp-এ একসাথে বার্তা পাঠান — নতুন বই, অফার বা যেকোনো খবর।" />
@include('partners.teacher-tabs', ['on' => 'wa'])

<div class="banner">{!! icon('info') !!}<div class="grow"><b>বার্তা যাবে আপনাদের WhatsApp নম্বর থেকে</b><span>যে ফোন বা কম্পিউটারে English Moja-এর WhatsApp খোলা আছে, সেখান থেকে এই পেজ ব্যবহার করুন। প্রতিটি শিক্ষকের জন্য বার্তা লেখা অবস্থায় WhatsApp খুলবে, শুধু Send চাপবেন।</span></div></div>

<form id="waForm" data-ajax action="api/broadcasts" autocomplete="off" data-audience="{{ route('whatsapp.audience') }}">
  <div class="grid g-side">
    <div style="display:grid;gap:18px;min-width:0">
      <div class="card">
        <div class="card-head"><div class="ring-ic">{!! icon('users') !!}</div><div><h3>কাকে পাঠাবেন</h3><div class="sub">এক বা একাধিক ক্লাস বেছে নিন</div></div></div>
        <div class="chips" data-radio="classes" data-multi style="margin-bottom:12px">
          <button type="button" class="chip {{ $classes ? '' : 'on' }}" data-value="">সব শিক্ষক <span class="muted">{{ bn($teachers) }}</span></button>
          @foreach (\App\Models\ClassCategory::names() as $c)<button type="button" class="chip {{ in_array($c, $classes, true) ? 'on' : '' }}" data-value="{{ $c }}">{{ $c }} <span style="opacity:.7">{{ bn($counts[$c] ?? 0) }}</span></button>@endforeach
          <input type="hidden" name="classes" value="{{ implode(',', $classes) }}">
        </div>
        <div class="toolbar" data-geo>
          <x-division-select filter :division="request('division')" :district="request('district')" :upazila="request('upazila')" />
          <span class="spacer"></span><span class="label" id="waCount"></span>
        </div>
        <div class="rcpt" id="waList" data-error-for="recipients"><div class="skel-rows"><i></i><i></i><i></i></div></div>
      </div>

      <div class="card">
        <div class="card-head"><div class="ring-ic">{!! icon('edit') !!}</div><div><h3>বার্তা লিখুন</h3><div class="sub">{নাম} আর {প্রতিষ্ঠান} প্রত্যেকের জন্য নিজে থেকে বসে যাবে</div></div></div>
        <div style="display:grid;gap:14px">
          <label class="field"><span>বার্তার শিরোনাম (নিজেদের রেকর্ডের জন্য)</span><input class="input" name="title" maxlength="200" placeholder="যেমন: নতুন বই — Sure 60 SSC"></label>
          <div class="field"><span>টেমপ্লেট</span>
            <div class="seg" data-wa-tpl>@foreach ($tpl as $k => [$label, $text])<button type="button" class="{{ $k === 'newbook' ? 'on' : '' }}" data-text="{{ $text }}">{{ $label }}</button>@endforeach</div>
          </div>
          <label class="field"><span>বার্তা <em>*</em></span><textarea class="textarea" name="message" style="min-height:190px" maxlength="4000">{{ $tpl['newbook'][1] }}</textarea></label>
          <div class="ph-btns">
            <button type="button" class="btn btn-sm btn-soft" data-insert="{নাম}">{!! icon('plus') !!}{নাম}</button>
            <button type="button" class="btn btn-sm btn-soft" data-insert="{প্রতিষ্ঠান}">{!! icon('plus') !!}{প্রতিষ্ঠান}</button>
            <select class="select" style="height:30px;width:auto;font-size:13px;border-radius:10px" data-insert-book aria-label="বই যুক্ত করুন"><option value="">+ বইয়ের নাম যুক্ত করুন</option>@foreach ($books as $b)<option value="{{ $b->title }} — {{ money($b->price) }}">{{ $b->title }}</option>@endforeach</select>
          </div>
        </div>
      </div>
    </div>

    <div>
      <div class="card summary">
        <div class="card-head"><div class="ring-ic">{!! icon('chat') !!}</div><h3>যেমন দেখাবে</h3></div>
        <div class="wa-screen"><div class="wa-top" id="waTo"></div><div class="wa-bubble" id="waPrev"></div></div>
        <div class="sum-row" style="margin-top:14px"><span>প্রাপক</span><b id="waSel">—</b></div>
        <button class="btn btn-wa" style="width:100%;height:46px;margin-top:10px">{!! icon('chat') !!}পাঠানো শুরু করুন</button>
        <p class="label" style="margin-top:10px;text-align:center">পাঠাচ্ছেন: {{ auth()->user()->name }}</p>
      </div>
    </div>
  </div>
</form>

<x-table :url="route('whatsapp.history')" name="broadcasts" sort="date" dir="desc" class="mt" per-page="10">
  <x-slot:head><div class="card-head"><div class="ring-ic">{!! icon('clock') !!}</div><div><h3>আগে পাঠানো বার্তা</h3><div class="sub">কোন বার্তা কবে কতজনকে গেছে</div></div></div></x-slot:head>
  <x-slot:filters><x-search placeholder="শিরোনাম বা বার্তা" /></x-slot:filters>
</x-table>
@endsection

@push('scripts')
<script>
(() => {
  const { $, $$, getHTML, bn, esc, toast, invalid, debounce } = CRMjs;
  const form = $('#waForm'), list = $('#waList'), ta = form.message;
  const fill = (t, p) => String(t).replace(/\{নাম\}/g, p.name).replace(/\{প্রতিষ্ঠান\}/g, p.institution);
  const boxes = () => $$('input[name="recipients[]"]', list);
  const picked = () => boxes().filter(b => b.checked);
  const pad = n => String(n).padStart(2, '0');

  function preview() {
    const b = picked()[0]; const p = b ? { name: b.dataset.name, institution: b.dataset.inst, phone: b.dataset.phone } : { name: 'শিক্ষকের নাম', institution: 'প্রতিষ্ঠান' };
    const d = new Date();
    $('#waTo').innerHTML = `<div class="mini-av">${esc(p.name.trim().slice(0, 1))}</div><div><b>${esc(p.name)}</b><div class="sm">${p.phone ? esc(p.phone) : 'নমুনা'}</div></div>`;
    $('#waPrev').innerHTML = esc(fill(ta.value, p)) + `<span class="tm">${bn(pad(d.getHours()))}:${bn(pad(d.getMinutes()))}</span>`;
  }
  function count() {
    const all = boxes().length, n = picked().length;
    $('#waCount').textContent = `${bn(all)} জনের মধ্যে ${bn(n)} জন নির্বাচিত`; $('#waSel').textContent = `${bn(n)} জন শিক্ষক`;
    const a = $('[data-all]', list); if (a) a.checked = n === all;
    preview();
  }
  let req = 0;
  async function audience() {
    const id = ++req; const q = new URLSearchParams({ classes: form.classes.value, division: form.division.value, district: form.district.value, upazila: form.upazila?.value || '' });
    try { const html = await getHTML(form.dataset.audience + '?' + q); if (id !== req) return; list.innerHTML = html; count(); }
    catch (e) { if (!e.handled) toast(e.message, true); }
  }
  form.addEventListener('change', e => {
    if (['classes', 'division', 'district', 'upazila'].includes(e.target.name)) return audience();
    if (e.target.matches('[data-all]')) boxes().forEach(b => b.checked = e.target.checked);
    if (e.target.closest('#waList')) count();
  });
  const insert = t => { const a = ta.selectionStart ?? ta.value.length, b = ta.selectionEnd ?? a; ta.value = ta.value.slice(0, a) + t + ta.value.slice(b); ta.focus(); ta.selectionStart = ta.selectionEnd = a + t.length; preview(); };
  form.addEventListener('click', e => {
    const t = e.target.closest('[data-wa-tpl] button'); if (t) { $$('[data-wa-tpl] button', form).forEach(x => x.classList.toggle('on', x === t)); ta.value = t.dataset.text; preview(); }
    const i = e.target.closest('[data-insert]'); if (i) insert(i.dataset.insert);
  });
  $('[data-insert-book]', form).addEventListener('change', e => { if (e.target.value) { insert(e.target.value); e.target.value = ''; } });
  ta.addEventListener('input', debounce(preview, 80));

  window.waBefore = (f, fd) => {
    const msg = ta.value.trim();
    if (!picked().length) { toast('অন্তত একজন শিক্ষক বেছে নিন', true); return false; }
    if (!msg) { invalid(ta, 'বার্তা লিখুন'); return false; }
    if (/\[বইয়ের নাম\]|\[অফারের বিবরণ\]/.test(msg)) { invalid(ta, 'বন্ধনীর [ ] জায়গায় আসল বইয়ের নাম বা অফার লিখুন'); return false; }
    if (!fd.get('title').trim()) fd.set('title', (msg.split('\n').find(l => l.trim() && !l.includes('{নাম}')) || 'WhatsApp বার্তা').slice(0, 50));
    const cls = fd.get('classes'); fd.delete('classes'); (cls ? cls.split(',') : []).forEach(c => fd.append('classes[]', c));
    fd.delete('division'); fd.delete('district'); fd.delete('upazila');
  };
  form.dataset.before = 'waBefore';
  audience();
})();
</script>
@endpush
