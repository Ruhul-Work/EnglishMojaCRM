@extends('layouts.app')
@php
  $cz = $mode === 'courtesy';
  $edit ??= null; $parent ??= null; $complaint ??= null; $pre ??= [];
  $title = $edit ? $edit->order_no.' সম্পাদনা' : ($cz ? 'সৌজন্য কপি পাঠান' : ($complaint ? 'বদলি অর্ডার' : ($parent ? 'আরও বই পাঠান' : 'নতুন অর্ডার')));
  $sub = $edit ? 'বই যোগ করুন, কপি বা দর বদলান। অর্ডার নম্বর একই থাকবে, ইনভয়েসে “সংশোধিত” লেখা থাকবে।'
    : ($cz ? 'শিক্ষককে বিনামূল্যে বই দিন। এখান থেকে পাঠালে “সৌজন্য ট্র্যাকিং”-এ নিজে থেকেই যুক্ত হবে।' : 'বইয়ের দর, কেনা কপি, সৌজন্য কপি আর ছাড় আপনি ঠিক করবেন। সৌজন্য কপি কেনা কপির বাইরে বিনামূল্যে যায়।');
  $val = fn ($k, $d = null) => array_key_exists($k, $pre) ? $pre[$k] : $d;
@endphp
@section('title', $title)
@section('content')
@if ($edit)<a class="back-link" href="{{ route('orders.show', $edit) }}">{!! icon('prev') !!}{{ $edit->order_no }}</a>@endif
<x-page-head :title="$title" :sub="$sub">
  @if ($both)
    <div class="seg" role="tablist" aria-label="ধরন">
      <a class="seg-link {{ $cz ? '' : 'on' }}" href="{{ route('orders.create', array_filter(['partner' => $partner?->id])) }}" role="tab" aria-selected="{{ $cz ? 'false' : 'true' }}">{!! icon('cart') !!}বিক্রয় অর্ডার</a>
      <a class="seg-link {{ $cz ? 'on' : '' }}" href="{{ route('orders.create', array_filter(['mode' => 'courtesy', 'partner' => $partner?->kind === 'teacher' ? $partner->id : null])) }}" role="tab" aria-selected="{{ $cz ? 'true' : 'false' }}">{!! icon('gift') !!}সৌজন্য কপি</a>
    </div>
  @endif
</x-page-head>

@if ($cz)
  <div class="banner">{!! icon('gift') !!}<div class="grow"><b>সৌজন্য কপি — বিনামূল্যে</b><span>কোনো দাম বা পেমেন্ট লাগবে না। পাঠানোর তারিখ, বই আর কপি সংখ্যা সৌজন্য ট্র্যাকিং ও শিক্ষকের প্রোফাইলে দেখাবে।</span></div></div>
@endif
@if ($edit)
  <div class="banner warn">{!! icon('edit') !!}<div class="grow"><b>অর্ডার এখনো পাঠানো হয়নি, তাই একই মেমোতে বই যোগ করা যাবে</b><span>{{ $edit->partner->name }} · মূল অর্ডার {{ bdatetime($edit->created_at) }} · আগের মোট {{ money($edit->total) }}@if($edit->paidAmount()) · ইতিমধ্যে পরিশোধিত {{ money($edit->paidAmount()) }}@endif</span></div></div>
@elseif ($complaint)
  <div class="banner warn">{!! icon('alert') !!}<div class="grow"><b>অভিযোগ #{{ $complaint->id }}: {{ $complaint->subject }}</b><span>বদলি বই বিনামূল্যে (দর ০)।@if($parent) মূল অর্ডার {{ $parent->order_no }}-এর সাথে যুক্ত থাকবে।@endif অর্ডার হলে অভিযোগের টাইমলাইনে লেখা থাকবে।</span></div></div>
@elseif ($parent)
  <div class="banner">{!! icon('plus') !!}<div class="grow"><b>{{ $parent->order_no }}-এর সাথে অতিরিক্ত বই</b><span>মূল অর্ডারটি {{ label('order', $parent->status) }} — তাই নতুন অর্ডার নম্বর হবে, দুটো অর্ডার একে অপরের সাথে যুক্ত থাকবে।</span></div></div>
@endif
@if ($intake)
  <div class="banner">{!! icon('inbox') !!}<div class="grow"><b>অর্ডার রিসিভ থেকে তৈরি হচ্ছে</b><span>{{ $intake->user?->name }} পাঠিয়েছেন, {{ bdatetime($intake->created_at) }}। {{ $intake->note }}@if($czAsk = $intake->items->sum('courtesy_qty')) <b style="display:inline">সৌজন্য চাওয়া হয়েছে {{ bn($czAsk) }} কপি — “সৌজন্য কপি” ঘরে বসানো আছে, প্রয়োজনে কমান বা ০ করুন।</b>@endif</span></div></div>
@endif

<form id="orderForm" data-ajax action="{{ $edit ? 'api/orders/'.$edit->order_no : ($cz ? 'api/courtesy' : 'api/orders') }}" @if($edit) data-method="PUT" @endif @if($cz) data-then="go:{{ route('courtesy.index') }}" data-success="সৌজন্য কপি — সৌজন্য ট্র্যাকিংয়ে যুক্ত হয়েছে" @endif autocomplete="off">
  @if ($intake)<input type="hidden" name="intakeId" value="{{ $intake->id }}">@endif
  @if ($parent)<input type="hidden" name="parentId" value="{{ $parent->order_no }}">@endif
  @if ($complaint)<input type="hidden" name="complaintId" value="{{ $complaint->id }}">@endif
  <div class="grid g-side">
    <div style="display:grid;gap:20px;min-width:0">
      <div class="card">
        <div class="card-head"><div class="ring-ic">{!! icon('user') !!}</div><h3>{{ $cz ? 'কোন শিক্ষককে দিচ্ছেন' : 'কার জন্য অর্ডার' }}</h3></div>
        @if ($edit || $parent || $complaint)
          {{-- The partner of an edit / add-on / replacement cannot change. --}}
          <input type="hidden" name="partnerId" value="{{ $partner->id }}">
          <div class="picked"><div class="mini-av {{ $partner->kind === 'library' ? 'lib' : '' }}">{{ initials($partner->name) }}</div><div class="grow"><b>{{ $partner->name }}</b> {!! pill('kind', $partner->kind, false) !!}<div class="sm"><span class="en">{{ $partner->phone }}</span> · {{ $partner->institution }}</div></div></div>
        @else
        <div class="field" data-picker data-kind="{{ $cz ? 'teacher' : '' }}" @if($picked) data-selected="{{ json_encode($picked) }}" @endif>
          <input type="hidden" name="partnerId" value="{{ $partner?->id }}"><div data-picker-view></div>
        </div>
        @endif
      </div>

      <div class="card">
        <div class="card-head"><div class="ring-ic">{!! icon('book') !!}</div><div><h3>বই</h3><div class="sub">{{ $cz ? 'কোন বই কত কপি দিচ্ছেন' : 'শিক্ষক কিনলে সাথে সৌজন্য চাইলে “সৌজন্য কপি” ঘরে লিখুন' }}</div></div></div>
        <div class="field" data-error-for="items"><div id="orderLines" data-stock="{{ $cz ? 'teacher' : ($partner?->kind ?? '') }}" data-lines="{{ json_encode($lines) }}" data-mode="{{ $cz ? 'simple' : 'order' }}" data-name="items" data-qty="{{ $cz ? 2 : 10 }}"></div></div>
        <button type="button" class="btn btn-sm btn-soft" data-add-line="#orderLines">{!! icon('plus') !!}আরেকটি বই</button>
      </div>

      <div class="card">
        <div class="card-head"><div class="ring-ic">{!! icon('truck') !!}</div><h3>{{ $cz ? 'পাঠানোর তথ্য' : 'ডেলিভারি ও পেমেন্ট' }}</h3></div>
        <div class="form-grid" id="shipFields">
          <label class="field"><span>ফোন</span><input class="input en" name="phone" type="tel" value="{{ $val('phone', $partner?->phone) }}" placeholder="01XXXXXXXXX"></label>
          <x-division-select wrap :division="$val('division', $partner?->district?->division?->name)" :district="$val('district', $partner?->district?->name)" :upazila="$val('upazila', $partner?->upazila?->name)" />
          @if ($cz)
            <label class="field"><span>পাঠানোর তারিখ</span><input class="input" type="date" name="date" value="{{ now()->toDateString() }}" required></label>
          @else
            <label class="field"><span>ডেলিভারির ধরন</span><x-select name="delivery" :options="\App\Support\Labels::options('delivery')" :value="$val('delivery', 'normal')" /></label>
          @endif
          <label class="field full"><span>ডেলিভারি ঠিকানা @unless($cz)<em>*</em>@endunless</span><textarea class="textarea" name="address" style="min-height:70px" maxlength="500" @unless($cz) required @endunless>{{ $val('address', $partner?->address) }}</textarea></label>
          @if ($cz)
            <label class="field"><span>অবস্থা</span><x-select name="status" :options="\App\Support\Labels::options('courtesy')" value="preparing" /></label>
            <label class="field"><span>কুরিয়ার ট্র্যাকিং (ঐচ্ছিক)</span><input class="input en" name="tracking" maxlength="120"></label>
          @else
            <div class="field full"><span>পেমেন্ট মাধ্যম</span>
              <div class="radio-cards">@foreach (\App\Support\Labels::options('payment') as $k => $v)<label><input type="radio" name="payment" value="{{ $k }}" @checked($val('payment') ? $val('payment') === $k : $loop->first)><span>{{ $v }}</span></label>@endforeach</div>
            </div>
          @endif
          <label class="field full"><span>নোট</span><textarea class="textarea" name="note" style="min-height:70px" maxlength="{{ $cz ? 500 : 2000 }}">{{ $val('note', $intake?->note) }}</textarea></label>
        </div>
      </div>
    </div>

    <div>
      <div class="card summary">
        <div class="card-head"><div class="ring-ic">{!! icon($cz ? 'gift' : 'file') !!}</div><h3>{{ $cz ? 'সৌজন্যের হিসাব' : 'অর্ডারের হিসাব' }}</h3></div>
        <div id="orderSummary"></div>
        @unless ($cz)
          <label class="field" style="margin-top:8px"><span>অতিরিক্ত ছাড় (৳, ঐচ্ছিক)</span><input class="input en" type="number" min="0" name="extra" value="{{ $val('extra', 0) + 0 }}"></label>
          @unless ($edit)<label class="field" style="margin-top:12px"><span>অগ্রিম পরিশোধ (৳, ঐচ্ছিক)</span><input class="input en" type="number" min="0" name="paid" value="0"></label>@endunless
        @endunless
        <button class="btn btn-dark" style="width:100%;margin-top:16px;height:46px">{!! icon($cz ? 'gift' : 'check') !!}{{ $edit ? 'সংশোধন সংরক্ষণ' : ($cz ? 'সৌজন্য কপি পাঠান' : 'অর্ডার প্লেস করুন') }}</button>
        <p class="label" style="margin-top:10px;text-align:center">{{ $cz ? 'দিচ্ছেন' : 'অর্ডার করছেন' }}: {{ auth()->user()->name }}</p>
      </div>
    </div>
  </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
  const { $, bn, money, bookById, setDivision, invalid } = CRMjs;
  const form = $('#orderForm'), linesEl = $('#orderLines'), sum = $('#orderSummary'), cz = {{ $cz ? 'true' : 'false' }};
  const row = (l, v, cls = '') => `<div class="sum-row ${cls}"><span>${l}</span><b ${cls === 'amount' ? 'class="amount"' : ''}>${v}</b></div>`;
  function draw() {
    const L = linesEl._value || [];
    if (cz) {
      const c = L.reduce((s, l) => s + (Number(l.qty) || 0), 0), v = L.reduce((s, l) => s + bookById(l.bookId).price * (Number(l.qty) || 0), 0);
      sum.innerHTML = row('বই', bn(L.length) + 'টি') + row('মোট কপি', bn(c)) + `<div class="sum-row"><span>সাইটের দামে মূল্য</span><b class="amount">${money(v)}</b></div><div class="sum-row total"><span>শিক্ষকের খরচ</span><b style="color:var(--green)">বিনামূল্যে</b></div>`;
      return;
    }
    const n = v => Number(v) || 0;
    const sub = L.reduce((s, l) => s + n(l.price) * n(l.qty), 0), fv = L.reduce((s, l) => s + n(l.price) * n(l.courtesy), 0);
    const ex = n(form.extra.value), paid = L.reduce((s, l) => s + n(l.qty), 0), czc = L.reduce((s, l) => s + n(l.courtesy), 0);
    sum.innerHTML = row('কেনা কপি', bn(paid)) + row('সৌজন্য কপি (বিনামূল্যে)', bn(czc)) + row('মোট পাঠানো হবে', bn(paid + czc) + ' কপি') +
      `<div class="sum-row"><span>বইয়ের দাম (কেনা কপি)</span><b class="amount">${money(sub)}</b></div>` +
      (czc ? `<div class="sum-row sm"><span>সৌজন্যের মূল্য (টাকা লাগবে না)</span><span class="amount">${money(fv)}</span></div>` : '') +
      (ex ? `<div class="sum-row"><span>অতিরিক্ত ছাড়</span><b class="amount">− ${money(ex)}</b></div>` : '') +
      `<div class="sum-row total"><span>পরিশোধযোগ্য</span><b>${money(Math.max(0, sub - ex))}</b></div>`;
  }
  linesEl.addEventListener('lines:change', draw);
  form.extra?.addEventListener('input', draw);
  draw();

  // Picking a partner fills the delivery details.
  form.addEventListener('picker:change', e => {
    const p = e.detail; if (!cz) linesEl._stockKind?.(p?.kind || ''); if (!p) return;
    form.phone.value = p.phone || ''; form.address.value = p.address || '';
    setDivision($('#shipFields'), p.division, p.district, p.upazila);
  });

  window.orderBefore = () => {
    if (!form.partnerId.value) { invalid(form.querySelector('[data-picker] input:not([type=hidden])') || form, cz ? 'কোন শিক্ষককে দিচ্ছেন তা নির্বাচন করুন' : 'আগে কার জন্য অর্ডার তা নির্বাচন করুন'); return false; }
  };
  form.dataset.before = 'orderBefore';
})();
</script>
@endpush
