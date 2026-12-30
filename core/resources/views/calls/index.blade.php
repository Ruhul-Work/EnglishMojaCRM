@extends('layouts.app')
@section('title', 'কল লগ')
@section('content')
<x-page-head title="কল লগ" sub="নম্বর দিয়ে খুঁজুন। তালিকায় থাকলে যোগাযোগ লিখে রাখুন, না থাকলে নতুন পার্টনার হিসেবে যুক্ত করুন।" />

<div class="grid g-calls" id="callDesk" data-lookup="{{ route('calls.lookup') }}" data-panel="{{ url('calls/panel') }}">
  <div class="card">
    <div class="card-head">
      <div class="ring-ic">{!! icon('search') !!}</div>
      <div><h3>কে কল দিয়েছেন?</h3><div class="sub">নম্বর লিখে তালিকায় খুঁজুন</div></div>
      @can('partners.create')<div class="right"><button type="button" class="btn btn-sm btn-line" data-new-caller title="তালিকায় নেই এমন কাউকে যুক্ত করুন">{!! icon('plus') !!}নতুন কলার</button></div>@endcan
    </div>
    <div class="guide"><span><b>১</b>নম্বর লিখুন</span><span><b>২</b>তালিকায় থাকলে বেছে নিন</span><span><b>৩</b>না থাকলে নতুন শিক্ষক বা লাইব্রেরি হিসেবে যুক্ত করুন</span></div>
    <div style="margin-bottom:14px"><x-radio-seg name="ckind" :options="['' => 'সব', 'teacher' => 'শিক্ষক', 'library' => 'লাইব্রেরি']" value="" /></div>
    <div class="big-search">{!! icon('phone') !!}<input class="input" id="callSearch" type="tel" inputmode="tel" placeholder="01XXXXXXXXX" value="{{ $partner?->phone }}" autocomplete="off" aria-label="মোবাইল নম্বর"></div>
    <p class="label" style="margin:8px 4px 14px">৩টি সংখ্যা লিখলেই মিল দেখাবে। পুরো নম্বর না মিললে এখানেই নতুন হিসেবে যুক্ত করার ফর্ম আসবে।</p>
    <div id="matches" aria-live="polite"><div class="skel-rows"><i></i><i></i><i></i></div></div>
  </div>

  <div class="card" id="callPanel">
    @if ($panel)
      @include('calls.panel', $panel)
    @else
      @include('calls.panel-empty')
    @endif
  </div>
</div>

<x-table :url="route('calls.table')" name="calls" :export="route('calls.export')" unit="টি" sort="date" dir="desc" class="mt" sync>
  <x-slot:head>
    <div class="card-head">
      <div class="ring-ic">{!! icon('list') !!}</div>
      <div><h3>যোগাযোগের ইতিহাস</h3><div class="sub">সব কল, WhatsApp, SMS ও ইমেইল</div></div>
      <div class="right"><a class="btn btn-sm btn-line" data-export-link="calls" href="{{ route('calls.export') }}">{!! icon('download') !!}CSV</a></div>
    </div>
  </x-slot:head>
  <x-slot:filters>
    <x-search placeholder="নাম, নম্বর বা নোট" />
    <x-select name="kind" :options="\App\Support\Labels::options('kind')" :value="request('kind')" all="সব ধরন" />
    <x-select name="channel" :options="\App\Support\Labels::options('channel')" :value="request('channel')" all="সব মাধ্যম" />
    <x-select name="month" :options="month_options(12)" :value="request('month')" all="সব মাস" />
    <x-radio-seg name="pending" :options="['1' => 'বাকি ফলো-আপ']" :value="request('pending')" chips data-toggle />
  </x-slot:filters>
</x-table>
@endsection

@push('scripts')
<script>
(() => {
  const { $, api, getHTML, debounce, toast, reloadTables, init, normPhone } = CRMjs;
  const desk = $('#callDesk'), input = $('#callSearch'), matches = $('#matches'), panel = $('#callPanel');
  const kind = () => desk.querySelector('input[name=ckind]').value;
  let selected = {{ $partner ? (int) $partner->id : 'null' }}, req = 0;

  async function lookup(force) {
    const id = ++req;
    try {
      const html = await getHTML(desk.dataset.lookup + '?q=' + encodeURIComponent(input.value.trim()) + '&kind=' + kind() + (force ? '&new=1' : ''));
      if (id !== req) return;
      matches.innerHTML = html; mark(); init(matches);
    } catch (e) { if (!e.handled) toast(e.message, true); }
  }
  const mark = () => matches.querySelectorAll('[data-caller]').forEach(b => b.classList.toggle('on', Number(b.dataset.caller) === selected));

  async function loadPanel(pid, focusNote) {
    selected = Number(pid); mark();
    try {
      panel.innerHTML = await getHTML(desk.dataset.panel + '/' + pid); init(panel);
      history.replaceState(null, '', CRMjs.url('calls') + '?' + new URLSearchParams({ ...Object.fromEntries(new URLSearchParams(location.search)), partner: pid }));
      if (window.innerWidth < 1180) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
      if (focusNote) setTimeout(() => { const t = panel.querySelector('textarea[name=note]'); t?.focus(); t?.scrollIntoView({ block: 'center', behavior: 'smooth' }); }, 60);
    } catch (e) { if (!e.handled) toast(e.message, true); }
  }

  input.addEventListener('input', debounce(() => lookup(), 220));
  desk.addEventListener('change', e => { if (e.target.name === 'ckind') lookup(); });
  matches.addEventListener('click', e => {
    const b = e.target.closest('[data-caller]'); if (b) return loadPanel(b.dataset.caller);
    if (e.target.closest('[data-show-quick]')) lookup(true);
  });
  desk.querySelector('[data-new-caller]')?.addEventListener('click', () => {
    const q = input.value.trim();
    if (!/^[\d\s+০-৯-]+$/.test(q) || normPhone(q).length < 3) input.value = '';
    lookup(true); setTimeout(() => $('#matches [name=phone]')?.focus(), 250);
  });
  // Quick-add (kind segment switches the labels)
  matches.addEventListener('change', e => {
    if (e.target.name !== 'kind') return;
    const t = e.target.value === 'teacher', f = e.target.form || matches;
    f.querySelector('[data-l=name]').innerHTML = (t ? 'শিক্ষকের নাম' : 'মালিক / যোগাযোগকারীর নাম') + ' <em>*</em>';
    f.querySelector('[data-l=inst]').innerHTML = (t ? 'প্রতিষ্ঠানের নাম' : 'লাইব্রেরির নাম') + ' <em>*</em>';
    f.querySelector('[data-class-field]').hidden = !t;
  });
  matches.addEventListener('click', e => {
    const b = e.target.closest('[data-full-form]'); if (!b) return;
    const f = b.closest('form');
    CRMjs.openRemote('partners/create?from=call&kind=' + f.kind.value + '&phone=' + encodeURIComponent(f.phone.value));
  });

  // A partner was just added (quick-add or the full form): open their call form.
  document.addEventListener('crm:saved', e => {
    const r = e.detail.res || {};
    if (r.partner && !r.call) { input.value = r.partner.phone; lookup().then(() => loadPanel(r.partner.id, true)); }
    if (r.call && e.detail.el?.closest('#callPanel')) { loadPanel(selected); lookup(); }
  });

  lookup();
})();
</script>
@endpush
