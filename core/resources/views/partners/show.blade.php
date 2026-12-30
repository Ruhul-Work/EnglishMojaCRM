@extends('layouts.app')
@section('title', $p->name)
@php
  $u = auth()->user(); $money = $u->can('orders.view');
  $cst = $T && $s->courtesy ? ($s->orders === 0 ? ['শুধু সৌজন্য নিয়েছেন', 'red'] : (($s->copies / max(1, $s->courtesy)) < 5 ? ['নজর দিন', 'orange'] : ['ভালো সাড়া', 'green'])) : null;
  $back = $T ? route('teachers.index') : route('libraries.index');
@endphp
@section('content')
<a class="back-link" href="{{ $back }}">{!! icon('prev') !!}{{ $T ? 'শিক্ষক তালিকা' : 'লাইব্রেরি তালিকা' }}</a>

<div class="card prof-card">
  <div class="prof-top">
    <div class="prof-av {{ $T ? '' : 'lib' }}">{{ initials($p->name) }}</div>
    <div style="min-width:0;flex:1">
      <h1 class="prof-name">{{ $p->name }} {!! pill('kind', $p->kind, false) !!}@if($cst) <span class="pill st {{ $cst[1] }}" title="সৌজন্য বনাম কেনা">{{ $cst[0] }}</span>@endif @if(is_new_partner($p)) <span class="pill orange st">নতুন যুক্ত</span>@endif</h1>
      <div class="prof-meta"><a class="en link" href="tel:{{ $p->phone }}">{{ $p->phone }}</a><span>{{ $p->institution }}</span>@if($p->class_level)<span>{{ $p->class_level }}</span>@endif<span>{{ geo_line($p, true) }}</span></div>
      <div class="prof-meta">যুক্ত করেছেন {{ $p->addedBy?->name ?? '—' }}, {{ bdate($p->created_at) }} · শেষ যোগাযোগ {{ $s->last ? bdate($s->last) : '—' }}</div>
    </div>
  </div>
  <div class="prof-actions">
    <a class="btn btn-sm btn-line" href="tel:{{ $p->phone }}">{!! icon('phone') !!}কল করুন</a>
    <button type="button" class="btn btn-sm btn-line" data-modal="{{ route('partners.whatsapp', $p) }}">{!! icon('chat') !!}WhatsApp</button>
    @can('calls.manage')<a class="btn btn-sm btn-dark" href="{{ route('calls.index', ['partner' => $p->id]) }}">{!! icon('edit') !!}কল লগ লিখুন</a>@endcan
    @can('intake.create')<button type="button" class="btn btn-sm btn-lime" data-modal="{{ route('intakes.create', ['partner' => $p->id]) }}">{!! icon('inbox') !!}অর্ডার রিসিভ</button>@endcan
    @can('orders.create')<a class="btn btn-sm btn-line" href="{{ route('orders.create', ['partner' => $p->id]) }}">{!! icon('cart') !!}নতুন অর্ডার</a>@endcan
    @if ($T && $u->can('courtesy.manage'))<button type="button" class="btn btn-sm btn-line" data-modal="{{ route('courtesy.create', ['partner' => $p->id]) }}">{!! icon('gift') !!}সৌজন্য পাঠান</button>@endif
    @can('complaints.manage')<button type="button" class="btn btn-sm btn-line" data-modal="{{ route('complaints.create', ['partner' => $p->id]) }}">{!! icon('alert') !!}অভিযোগ</button>@endcan
    @can('partners.update')<button type="button" class="btn btn-sm btn-line" data-modal="{{ route('partners.edit', [$p, 'then' => 'reload']) }}">{!! icon('edit') !!}তথ্য সম্পাদনা</button>@endcan
    <a class="btn btn-sm btn-soft" href="{{ route('partners.export-one', $p) }}">{!! icon('download') !!}সম্পূর্ণ ডাটা (CSV)</a>
  </div>
  <div class="prof-stats">
    <div><b>{{ bn($s->orders) }}</b><span>অর্ডার</span></div><div><b>{{ bn($s->copies) }}</b><span>কেনা কপি</span></div>
    @if ($money)
      <div><b>{{ money($s->amount) }}</b><span>মোট কেনা</span></div><div class="{{ $s->due ? 'due' : '' }}"><b>{{ money($s->due) }}</b><span>বকেয়া</span></div>
    @else
      <div><b>{{ bn($s->calls) }}</b><span>যোগাযোগ</span></div><div><b>{{ $s->last ? bdate($s->last) : '—' }}</b><span>শেষ যোগাযোগ</span></div>
    @endif
    @if ($T)<div><b>{{ bn($s->courtesy) }}</b><span>সৌজন্য কপি পেয়েছেন</span></div>@else<div><b>{{ bn($s->orders ? round($s->copies / $s->orders) : 0) }} কপি</b><span>গড় অর্ডার সাইজ</span></div>@endif
  </div>
</div>

<nav class="page-tabs" aria-label="প্রোফাইল">
  @foreach ($tabs as $k => $l)<a class="{{ $tab === $k ? 'on' : '' }}" href="{{ route('partners.show', [$p, 'tab' => $k === 'summary' ? null : $k]) }}" @if($tab === $k) aria-current="page" @endif>{{ $l }}</a>@endforeach
</nav>

@if ($tab === 'summary')
  <div class="grid {{ $T ? 'g2' : '' }}" style="gap:18px">
    <div class="card">
      <div class="card-head"><div class="ring-ic">{!! icon('book') !!}</div><div><h3>কেনা বই — সারাংশ</h3><div class="sub">কোন বই কত কপি কিনেছেন</div></div></div>
      @forelse ($bought as $r)
        <div class="list-row"><div class="grow"><div class="t">{{ $r->book->title ?? '?' }}</div><div class="s">শেষ কেনা {{ bdate($r->last) }}</div></div><div class="right"><div class="amount">{{ bn($r->qty) }} কপি</div>@if($money)<div class="s">{{ money($r->amount) }}</div>@endif</div></div>
        @if ($loop->last)<div class="sum-row total" style="font-size:14px"><span>মোট</span><span class="amount">{{ bn($bought->sum('qty')) }} কপি{{ $money ? ' · '.money($bought->sum('amount')) : '' }}</span></div>@endif
      @empty
        <x-empty title="এখনো কোনো বই কেনেননি" icon="book" />
      @endforelse
    </div>
    @if ($T)
      <div class="card">
        <div class="card-head"><div class="ring-ic">{!! icon('gift') !!}</div><div><h3>সৌজন্য বই — সারাংশ</h3><div class="sub">কোন বই সৌজন্য হিসেবে পেয়েছেন</div></div></div>
        @forelse ($given as $r)
          <div class="list-row"><div class="grow"><div class="t">{{ $r->book->title ?? '?' }}</div><div class="s">শেষ দেওয়া {{ bdate($r->last) }}{{ $r->times > 1 ? ' · '.bn($r->times).' বার' : '' }}{{ $r->with_order ? ' · '.bn($r->with_order).' কপি অর্ডারের সাথে' : '' }}</div></div><div class="amount">{{ bn($r->qty) }} কপি</div></div>
          @if ($loop->last)<div class="sum-row total" style="font-size:14px"><span>মোট</span><span class="amount">{{ bn($given->sum('qty')) }} কপি</span></div>@endif
        @empty
          <x-empty title="কোনো সৌজন্য বই দেওয়া হয়নি" icon="gift" />
        @endforelse
      </div>
    @endif
  </div>
  <div class="grid g2 mt" style="gap:18px">
    <div class="card" style="padding:16px 18px">
      <div class="label">সর্বশেষ অর্ডার</div>
      @if ($lastOrder)
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:4px"><span><b class="en">{{ $lastOrder->order_no }}</b> · {{ bdate($lastOrder->created_at) }}</span>{!! pill('order', $lastOrder->status) !!}</div>
        @if($money)<a class="link sm" href="{{ route('partners.show', [$p, 'tab' => 'orders']) }}">সব অর্ডার ও ইনভয়েস দেখুন</a>@endif
      @else<div class="sm">নেই</div>@endif
    </div>
    <div class="card" style="padding:16px 18px">
      <div class="label">সর্বশেষ যোগাযোগ</div>
      @if ($lastCall)
        <div style="margin-top:4px"><span class="pill">{{ label('channel', $lastCall->channel) }}</span> <span class="sm">{{ bdatetime($lastCall->created_at) }}</span></div>
        <div class="sm cell-note clip" style="color:var(--ink-2)">{{ $lastCall->note }}</div>
        <a class="link sm" href="{{ route('partners.show', [$p, 'tab' => 'calls']) }}">সব যোগাযোগ দেখুন</a>
      @else<div class="sm">নেই</div>@endif
    </div>
  </div>
@elseif ($tab === 'orders')
  <x-table :url="route('partners.orders', $p)" name="porders" sort="date" dir="desc" />
@elseif ($tab === 'courtesy')
  <x-table :url="route('partners.courtesy', $p)" name="pcourtesy" sort="date" dir="desc" />
@elseif ($tab === 'calls')
  <x-table :url="route('partners.calls', $p)" name="pcalls" sort="date" dir="desc">
    <x-slot:filters>
      <x-search placeholder="নোটে খুঁজুন" />
      <x-select name="channel" :options="\App\Support\Labels::options('channel')" all="সব মাধ্যম" />
      <x-radio-seg name="pending" :options="['1' => 'বাকি ফলো-আপ']" chips data-toggle />
    </x-slot:filters>
  </x-table>
@else
  <div class="card">
    <dl class="kv kv-wide">
      <dt>ঠিকানা</dt><dd>{{ $p->address ?: '—' }}</dd>
      <dt>ইমেইল</dt><dd class="en">{{ $p->email ?: '—' }}</dd>
      @if ($T)<dt>ক্লাস লেভেল</dt><dd>{{ $p->class_level ?: '—' }}</dd><dt>আনুমানিক শিক্ষার্থী</dt><dd>{{ bn($p->students) }}</dd>@endif
      <dt>কাগজপত্র</dt><dd>
        @forelse ($p->documents as $d)
          <span class="pill" style="margin:2px"><a href="{{ route('partners.documents.show', [$p, $d]) }}" target="_blank" rel="noopener" style="display:inline-flex;gap:6px;align-items:center;text-decoration:none">{!! icon('file') !!}{{ $d->original_name }}</a></span>
        @empty — @endforelse
      </dd>
      <dt>নোট</dt><dd style="white-space:pre-line">{{ $p->note ?: '—' }}</dd>
      <dt>উৎস</dt><dd>{{ $p->source === 'call' ? 'কল লগ থেকে যুক্ত' : 'ম্যানুয়াল' }}</dd>
    </dl>
    @can('partners.update')<div class="modal-foot"><button type="button" class="btn btn-line" data-modal="{{ route('partners.edit', [$p, 'then' => 'reload']) }}">{!! icon('edit') !!}তথ্য সম্পাদনা</button></div>@endcan
  </div>
@endif
@endsection
