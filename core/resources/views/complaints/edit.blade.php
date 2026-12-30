{{-- EM-14: complaint detail — full follow-up timeline and a composer for the next update. --}}
@php
  $st = \App\Support\Labels::options('complaint');
  $tell = ['phone' => 'ফোনে', 'whatsapp' => 'WhatsApp-এ', 'sms' => 'SMS-এ'];
  $user = auth()->user();
@endphp
<div data-wide>
  <div class="modal-head"><div>
    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center"><h2>{{ $k->subject }}</h2>{!! pill('complaint', $k->status) !!}{!! pill('priority', $k->priority) !!}</div>
    <p>{{ $k->partner?->name }} · {{ bdatetime($k->created_at) }} · লিখেছেন {{ $k->user?->name ?? '—' }}@if($k->order) · <a class="en link" href="{{ route('orders.show', $k->order->order_no) }}">{{ $k->order->order_no }}</a>@endif</p>
  </div><button type="button" class="icon-btn" data-close aria-label="বন্ধ করুন">{!! icon('x') !!}</button></div>

  <h4 class="label" style="margin:4px 0 10px">পুরো ইতিহাস ({{ bn($k->updates->count()) }}টি আপডেট)</h4>
  <div class="thread">
    <div class="th-item"><div class="th-av sys">{!! icon('alert') !!}</div><div class="th-body">
      <div class="th-meta"><b>অভিযোগ নথিভুক্ত</b><span>{{ bdatetime($k->created_at) }}</span></div>
      <div class="th-bubble first">{{ $k->detail ?: $k->subject }}</div></div></div>
    @foreach ($k->updates as $u)
      <div class="th-item"><div @class(['th-av', 'ok' => $u->to_status === 'resolved'])>@if($u->to_status === 'resolved'){!! icon('check') !!}@else{{ initials($u->user?->name ?? '?') }}@endif</div><div class="th-body">
        <div class="th-meta"><b>{{ $u->user?->name ?? '—' }}</b><span>{{ bdatetime($u->created_at) }}</span>
          @if ($u->to_status)<span class="pill st {{ \App\Support\Labels::colour('complaint', $u->to_status) }}">{{ $u->from_status ? ($st[$u->from_status] ?? $u->from_status).' → ' : '' }}{{ $st[$u->to_status] ?? $u->to_status }}</span>@endif
          @if ($u->channel)<span class="pill blue">ক্লায়েন্টকে {{ $tell[$u->channel] ?? $u->channel }} জানানো হয়েছে</span>@endif
          @if ($u->order)<a class="pill en" href="{{ route('orders.show', $u->order->order_no) }}">{{ $u->order->order_no }}</a>@endif
        </div>
        <div class="th-bubble">@if($u->note !== ''){{ $u->note }}@else<span class="sm">(নোট নেই)</span>@endif</div></div></div>
    @endforeach
    @if ($k->updates->isEmpty() && $k->resolution)
      <div class="th-item"><div class="th-av ok">{!! icon('check') !!}</div><div class="th-body">
        <div class="th-meta"><b>{{ $k->resolver?->name ?? '—' }}</b><span>{{ bdatetime($k->resolved_at) }}</span></div>
        <div class="th-bubble">{{ $k->resolution }}</div></div></div>
    @endif
  </div>

  <form data-ajax action="api/complaints/{{ $k->id }}/updates" data-then="modal:{{ route('complaints.edit', $k) }}" autocomplete="off" class="composer" style="margin-top:6px;padding:14px 0 0;background:none">
    <textarea class="textarea" name="note" style="min-height:70px" maxlength="3000" placeholder="{{ $k->status === 'resolved' ? 'আবার খুলতে চাইলে কারণ লিখুন' : 'কী করা হলো, ক্লায়েন্ট কী বললেন — নতুন আপডেট লিখুন' }}"></textarea>
    <div class="row">
      <select class="select" name="status" aria-label="অবস্থা"><option value="">অবস্থা একই থাকবে</option>@foreach ($st as $key => $v)@if($key !== $k->status)<option value="{{ $key }}">অবস্থা: {{ $v }}</option>@endif @endforeach</select>
      <select class="select" name="priority" aria-label="অগ্রাধিকার">@foreach (\App\Support\Labels::options('priority') as $key => $v)<option value="{{ $key }}" @selected($k->priority === $key)>অগ্রাধিকার: {{ $v }}</option>@endforeach</select>
      <select class="select" name="channel" aria-label="ক্লায়েন্টকে জানানো"><option value="">ক্লায়েন্টকে জানানো হয়নি</option>@foreach ($tell as $key => $v)<option value="{{ $key }}">ক্লায়েন্টকে {{ $v }} জানানো হয়েছে</option>@endforeach</select>
    </div>
    <div class="row">
      @if ($k->status !== 'resolved' && $user->can('orders.create'))<a class="btn btn-line btn-sm" href="{{ route('orders.create', ['complaint' => $k->id]) }}" title="দাম ০ দিয়ে বদলি বইয়ের অর্ডার">{!! icon('refresh') !!}বদলি বই পাঠান</a>@endif
      @if ($k->partner && $user->can('calls.manage'))<a class="btn btn-line btn-sm" href="{{ route('calls.index', ['partner' => $k->partner_id]) }}">{!! icon('phone') !!}যোগাযোগ</a>@endif
      <span style="flex:1"></span>
      <button class="btn btn-dark">{!! icon('check') !!}আপডেট যোগ করুন</button>
    </div>
  </form>
</div>
