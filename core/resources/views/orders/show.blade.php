@extends('layouts.app')
@section('title', $o->order_no)
@php
  $p = $o->partner; $full = auth()->user()->can('orders.update');
  $due = $o->dueAmount(); $paid = $o->paidAmount(); $czQty = $o->courtesyCopies();
@endphp
@section('content')
<a class="back-link" href="{{ route('orders.index') }}">{!! icon('prev') !!}অর্ডার তালিকা</a>
<div class="page-head">
  <div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><h1 class="en">{{ $o->order_no }}</h1>{!! pill('order', $o->status) !!}{!! pill('pay', $o->payState()) !!}@if($o->revision)<span class="pill orange">সংশোধিত ({{ bn($o->revision) }})</span>@endif</div>
    <p>{{ bdatetime($o->created_at) }} · তৈরি করেছেন {{ $o->user?->name ?? '—' }}{{ $o->intake_id ? ' · অর্ডার রিসিভ থেকে' : '' }}@if($o->parent) · <a class="link en" href="{{ route('orders.show', $o->parent) }}">{{ $o->parent->order_no }}</a>-এর সাথে অতিরিক্ত@endif @if($o->complaint) · অভিযোগ #{{ $o->complaint_id }}-এর বদলি@endif</p>
  </div>
  <div class="head-actions">
    @if ($full && $o->editable())
      <a class="btn btn-lime" href="{{ route('orders.edit', $o) }}">{!! icon('edit') !!}সম্পাদনা</a>
    @elseif ($full && in_array($o->status, ['shipped', 'delivered'], true) && auth()->user()->can('orders.create'))
      <a class="btn btn-lime" href="{{ route('orders.create', ['parent' => $o->order_no]) }}">{!! icon('plus') !!}আরও বই পাঠান</a>
    @endif
    <a class="btn btn-line" href="{{ route('orders.invoice', $o) }}?print=1" target="_blank" rel="noopener">{!! icon('printer') !!}প্রিন্ট</a>
    <a class="btn btn-dark" href="{{ route('orders.invoice', $o) }}">{!! icon('file') !!}ইনভয়েস</a>
  </div>
</div>

<div class="detail-grid">
  <div style="display:grid;gap:20px;min-width:0">
    <a class="card picked link-card" href="{{ route('partners.show', $p) }}" style="text-decoration:none;color:inherit">
      <div class="mini-av {{ $p->kind === 'library' ? 'lib' : '' }}">{{ initials($p->name) }}</div>
      <div class="grow"><b>{{ $p->name }}</b> {!! pill('kind', $p->kind, false) !!}<div class="sm"><span class="en">{{ $o->phone ?: $p->phone }}</span> · {{ $p->institution }}</div></div>
      {!! icon('chevron') !!}
    </a>

    <div class="card">
      <div class="card-head"><div class="ring-ic">{!! icon('book') !!}</div><h3>বই</h3></div>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>বই</th><th class="r">দর</th><th class="r">কেনা কপি</th><th class="r">মোট</th></tr></thead>
        <tbody>
        @foreach ($o->items as $i)
          <tr><td>{{ $i->book->title ?? '?' }}@if($i->courtesy_qty)<div class="sm">+ সৌজন্য {{ bn($i->courtesy_qty) }} কপি (বিনামূল্যে)</div>@endif</td><td class="r">{{ money($i->unit_price) }}</td><td class="r">{{ bn($i->qty) }}</td><td class="r amount">{{ money($i->line_total) }}</td></tr>
        @endforeach
        </tbody>
      </table></div>
      <div style="margin-top:10px">
        <div class="sum-row"><span>বইয়ের দাম ({{ bn($o->copies()) }} কেনা কপি)</span><b class="amount">{{ money($o->subtotal) }}</b></div>
        @if ($czQty)<div class="sum-row"><span>সৌজন্য কপি (বিনামূল্যে)</span><b>{{ bn($czQty) }}টি</b></div>@endif
        @if ((float) $o->extra_discount)<div class="sum-row"><span>অতিরিক্ত ছাড়</span><b class="amount">− {{ money($o->extra_discount) }}</b></div>@endif
        <div class="sum-row"><span>পরিশোধযোগ্য</span><b class="amount">{{ money($o->total) }}</b></div>
        <div class="sum-row"><span>পরিশোধিত</span><b class="amount" style="color:var(--green)">{{ money($paid) }}</b></div>
        <div class="sum-row total"><span>বকেয়া</span><b style="color:{{ $due ? 'var(--red)' : 'var(--green)' }}">{{ money($due) }}</b></div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="ring-ic">{!! icon('wallet') !!}</div><h3>পেমেন্ট</h3></div>
      @if ($o->refundDue() > 0)
        <div class="banner warn" style="margin-bottom:12px">{!! icon('wallet') !!}<div class="grow"><b>{{ money($o->refundDue()) }} ফেরতযোগ্য</b><span>অর্ডার {{ label('order', $o->status) }} — ক্লায়েন্টকে টাকা ফেরত দিন, তারপর এখানে চিহ্নিত করুন।</span></div>
          @if ($full)<button type="button" class="btn btn-sm btn-dark" data-api="POST api/orders/{{ $o->order_no }}/refund" data-then="reload" data-confirm="{{ money($o->refundDue()) }} ফেরত দেওয়া হয়েছে?|পেমেন্টের ইতিহাসে ফেরত হিসেবে লেখা থাকবে।|হ্যাঁ, ফেরত দেওয়া হয়েছে">ফেরত দেওয়া হয়েছে</button>@endif
        </div>
      @endif
      @forelse ($o->payments->sortByDesc('paid_at') as $x)
        <div class="list-row"><div class="ring-ic">{!! icon('wallet') !!}</div><div class="grow"><div class="t amount">{{ money($x->amount) }}</div><div class="s">{{ label('payment', $x->method) }} · {{ bdatetime($x->paid_at) }} · {{ $x->user?->name ?? '—' }}{{ $x->note ? ' · '.$x->note : '' }}</div></div></div>
      @empty
        <p class="sm">এখনো কোনো পেমেন্ট নেই।</p>
      @endforelse
      @if ($full && $due > 0)
        <form data-ajax action="api/orders/{{ $o->order_no }}/payments" data-then="reload" data-success="পেমেন্ট যুক্ত হয়েছে" class="form-grid three" style="margin-top:14px;align-items:end">
          <label class="field"><span>টাকা</span><input class="input en" type="number" min="1" step="0.01" max="{{ $due }}" name="amount" value="{{ $due + 0 }}" required></label>
          <label class="field"><span>মাধ্যম</span><x-select name="method" :options="\App\Support\Labels::options('payment')" :value="$o->payment_method" /></label>
          <button class="btn btn-dark">{!! icon('plus') !!}পেমেন্ট যুক্ত</button>
        </form>
      @endif
    </div>
  </div>

  <div style="display:grid;gap:20px;min-width:0;align-content:start">
    <div class="card">
      <div class="card-head"><div class="ring-ic">{!! icon('activity') !!}</div><h3>অবস্থা</h3></div>
      @if ($full && ! $o->isDead())
        <div style="margin-bottom:16px">@include('orders.partials.status-select', ['then' => 'reload', 'style' => 'width:100%'])</div>
      @endif
      @include('orders.timeline')
    </div>

    @if ($o->parent || $o->addons->isNotEmpty())
    <div class="card">
      <div class="card-head"><div class="ring-ic">{!! icon('link') !!}</div><h3>সংযুক্ত অর্ডার</h3></div>
      @if ($o->parent)
        <a class="list-row link-row" href="{{ route('orders.show', $o->parent) }}"><div class="ring-ic">{!! icon('link') !!}</div><div class="grow"><div class="t">মূল অর্ডার: <span class="en">{{ $o->parent->order_no }}</span></div><div class="s">{{ bdate($o->parent->created_at) }} · {{ money($o->parent->total) }} · {{ label('order', $o->parent->status) }}</div></div>{!! icon('chevron') !!}</a>
      @endif
      @foreach ($o->addons as $k)
        <a class="list-row link-row" href="{{ route('orders.show', $k) }}"><div class="ring-ic">{!! icon('plus') !!}</div><div class="grow"><div class="t">অতিরিক্ত বই: <span class="en">{{ $k->order_no }}</span></div><div class="s">{{ bdate($k->created_at) }} · {{ money($k->total) }} · {{ label('order', $k->status) }}</div></div>{!! icon('chevron') !!}</a>
      @endforeach
    </div>
    @endif

    @if ($o->revisions->isNotEmpty())
    <div class="card">
      <div class="card-head"><div class="ring-ic">{!! icon('edit') !!}</div><h3>সংশোধনের ইতিহাস</h3></div>
      @foreach ($o->revisions->sortByDesc('id') as $r)
        <div class="list-row"><div class="ring-ic">{!! icon('edit') !!}</div><div class="grow"><div class="t wrap">{{ $r->summary }}</div><div class="s">{{ bdatetime($r->created_at) }} · {{ $r->user?->name ?? '—' }} · মোট {{ money($r->old_total) }} → {{ money($r->new_total) }}</div></div></div>
      @endforeach
    </div>
    @endif

    @if ($o->stock_state !== 'none' || $ops->isNotEmpty())
    <div class="card stock-ops">
      <div class="card-head"><div class="ring-ic">{!! icon('book') !!}</div><div><h3>ওয়েবসাইটের স্টক</h3><div class="sub">englishmoja.com</div></div><div style="margin-left:auto">{!! pill('stock', $o->stock_state) !!}</div></div>
      @foreach ($ops as $op)
        <div class="list-row">
          <div class="grow">
            <div class="t">{{ label('stock_reason', $op->reason) }} {!! pill('stock_op', $op->status) !!}</div>
            <div class="s">{{ bdatetime($op->created_at) }} · {{ $op->user?->name ?? 'সিস্টেম' }}@if($op->items) · {{ bn($op->copies()) }} কপি@endif</div>
            @if ($op->message)<div @class(['s', 'bad' => $op->status === 'failed'])>{{ $op->message }}</div>@endif
          </div>
          @if ($op->status === 'failed' && $full && $writeEnabled)
            <button type="button" class="btn btn-sm btn-dark" data-api="POST api/stock/operations/{{ $op->id }}/retry" data-then="reload">{!! icon('refresh') !!}আবার পাঠান</button>
          @endif
        </div>
      @endforeach
      @if ($full && $writeEnabled && $o->stock_state === 'deducted' && $returnable > 0)
        <button type="button" class="btn btn-sm btn-line" style="margin-top:12px" data-modal="{{ route('orders.return', $o) }}">{!! icon('inc') !!}রিটার্ন গ্রহণ (বই ফেরত এসেছে)</button>
      @endif
    </div>
    @endif

    <div class="card">
      <div class="card-head"><div class="ring-ic">{!! icon('truck') !!}</div><h3>ডেলিভারি</h3></div>
      <dl class="kv"><dt>ঠিকানা</dt><dd>{{ $o->address }}, {{ geo_line($o, true) }}</dd><dt>ফোন</dt><dd class="en">{{ $o->phone ?: $p->phone }}</dd><dt>ধরন</dt><dd>{{ label('delivery', $o->delivery_type) }}</dd><dt>পেমেন্ট</dt><dd>{{ label('payment', $o->payment_method) }}</dd></dl>
      @if ($full && ! $o->isDead())
        @php $couriers = \App\Http\Controllers\Api\OrderController::COURIERS; $other = $o->courier && ! in_array($o->courier, $couriers, true); @endphp
        <form data-ajax action="api/orders/{{ $o->order_no }}/courier" data-method="PATCH" data-then="reload" style="margin-top:14px">
          <div class="form-grid">
            <label class="field"><span>কুরিয়ার</span>
              <select class="select" name="courier" data-courier-select required>
                <option value="">বাছাই করুন</option>
                @foreach ($couriers as $c)<option @selected($o->courier === $c)>{{ $c }}</option>@endforeach
                <option value="__other" @selected($other)>অন্যান্য…</option>
              </select>
              <input class="input" name="courierOther" style="margin-top:6px" maxlength="120" placeholder="কুরিয়ারের নাম লিখুন" value="{{ $other ? $o->courier : '' }}" @unless($other) hidden @endunless>
            </label>
            <label class="field"><span>ট্র্যাকিং নম্বর</span><input class="input en" name="tracking" value="{{ $o->tracking_no }}" maxlength="120"></label>
          </div>
          @if (in_array($o->status, ['new', 'processing'], true))
            <label style="display:flex;gap:8px;align-items:center;margin-top:10px;font-size:13.5px;cursor:pointer"><input type="checkbox" name="ship" value="1" checked style="width:16px;height:16px;accent-color:var(--forest)">সংরক্ষণের সাথে অবস্থা “পাঠানো হয়েছে” করুন</label>
          @endif
          <button class="btn btn-sm btn-line" style="margin-top:10px">কুরিয়ার তথ্য সংরক্ষণ</button>
        </form>
      @elseif ($o->courier || $o->tracking_no)
        <p class="sm" style="margin-top:6px">{{ $o->courier }}@if($o->tracking_no) · <span class="en">{{ $o->tracking_no }}</span>@endif</p>
      @endif
    </div>

    @if ($o->note)
      <div class="card"><div class="card-head"><div class="ring-ic">{!! icon('edit') !!}</div><h3>নোট</h3></div><p>{{ $o->note }}</p></div>
    @endif
  </div>
</div>
@endsection

@push('scripts')
<script>
  // EM-11: "অন্যান্য…" shows a box for the courier's name.
  document.querySelector('[data-courier-select]')?.addEventListener('change', e => {
    const box = e.target.form.courierOther; box.hidden = e.target.value !== '__other'; if (!box.hidden) box.focus();
  });
</script>
@endpush
