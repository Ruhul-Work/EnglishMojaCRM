@extends('layouts.app')
@section('title', 'ওভারভিউ')
@php
  $star = '<svg class="star" viewBox="0 0 100 100" fill="currentColor"><path d="M50 0C53 30 70 47 100 50 70 53 53 70 50 100 47 70 30 53 0 50 30 47 47 30 50 0Z"/></svg>';
  $today = now()->toDateString();
@endphp
@section('content')
<x-page-head :title="$greet.', '.$first" :sub="bdate(now()).' — আজকের কাজ, অপেক্ষমাণ অর্ডার আর ফলো-আপ এক জায়গায়।'" />

<div class="grid g-hero">
  @can('reports.view')
    <div class="card hero-card">
      <div class="row">
        <div class="seg"><button class="on" type="button">এই মাস</button><a class="seg-link" href="{{ route('reports.sales') }}">সব রিপোর্ট</a></div>
        <a class="right" href="{{ route('orders.index', ['pay' => 'due']) }}" style="text-align:right;text-decoration:none;color:inherit"><div class="label">মোট বকেয়া</div><div class="mid" style="font-size:22px;color:var(--red)">{{ money($totalDue) }}</div></a>
      </div>
      <div>
        <div class="label">{{ bmonth_label(end($months)) }} — মোট বিক্রি</div>
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap"><div class="big">{{ money($curSales) }}</div><span class="delta {{ $delta < 0 ? 'down' : '' }}">{{ $delta >= 0 ? '+' : '' }}{{ bn($delta) }}% গত মাসের তুলনায়</span></div>
      </div>
      <div class="row">
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          @can('orders.create')<a class="btn btn-dark" href="{{ route('orders.create') }}">{!! icon('cart') !!}নতুন অর্ডার</a>@endcan
          @can('calls.manage')<a class="btn btn-line" href="{{ route('calls.index') }}">{!! icon('phone') !!}কল লগ</a>@endcan
        </div>
        <a class="arrow-btn" href="{{ route('orders.index') }}" aria-label="অর্ডার তালিকা">{!! icon('arrow') !!}</a>
      </div>
    </div>
  @else
    <div class="card hero-card">
      <div class="row"><div class="seg"><button class="on" type="button">আজ</button></div></div>
      <div>
        <div class="label">আজকের যোগাযোগ</div>
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap"><div class="big">{{ bn($callsToday) }}টি</div><span class="delta">এই মাসে {{ bn($callsMonth) }}টি</span></div>
      </div>
      <div class="row">
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          @can('calls.manage')<a class="btn btn-dark" href="{{ route('calls.index') }}">{!! icon('phone') !!}নতুন কল লগ</a>@endcan
          @can('intake.create')<button class="btn btn-line" data-modal="{{ route('intakes.create') }}">{!! icon('inbox') !!}অর্ডার রিসিভ</button>@endcan
        </div>
        @can('calls.manage')<a class="arrow-btn" href="{{ route('calls.index') }}" aria-label="কল লগ">{!! icon('arrow') !!}</a>@endcan
      </div>
    </div>
  @endcan

  <div class="lime-card">{!! $star !!}
    <div style="position:relative;display:flex;justify-content:space-between;align-items:center"><span class="badge-dark">অপেক্ষমাণ কাজ <span>{{ bn($waiting + $dueFollowups) }}</span></span></div>
    <div style="position:relative;margin-top:16px">
      <div class="label" style="color:var(--forest-2)">অর্ডার রিসিভ — অ্যাডমিনের অপেক্ষায়</div>
      <div style="display:flex;align-items:center;gap:12px"><div class="big" style="font-size:46px">{{ bn($waiting) }}টি</div>@if($waiting && auth()->user()->can('intake.process'))<a class="btn btn-sm btn-dark" href="{{ route('intakes.index') }}">অর্ডার প্লেস করুন</a>@endif</div>
    </div>
    <div class="lime-tiles">
      <a class="lime-tile" href="{{ route('calls.index', ['pending' => 1]) }}"><div class="label">আজ পর্যন্ত বাকি ফলো-আপ</div><b>{{ bn($dueFollowups) }}</b></a>
      @can('orders.view')
        <a class="lime-tile" href="{{ route('orders.index', ['pay' => 'due']) }}"><div class="label">বকেয়া আছে এমন অর্ডার</div><b>{{ bn($dueOrders) }}</b></a>
      @else
        <a class="lime-tile" href="{{ route('intakes.index') }}"><div class="label">আমার পাঠানো রিসিভ</div><b>{{ bn($myIntakes) }}</b></a>
      @endcan
    </div>
  </div>
</div>

@can('reports.view')
  @php
    $mx = max(array_values($sales) ?: [1]) ?: 1;
    $tp = $curSales ? (int) round($teacherSales / $curSales * 100) : 0;
  @endphp
  <div class="grid g3 mt">
    <div class="card">
      <div class="card-head"><div class="ring-ic">{!! icon('chart') !!}</div><h3>মাসিক বিক্রি</h3><div class="right"><a class="btn btn-sm btn-line" href="{{ route('reports.sales') }}">রিপোর্ট</a></div></div>
      <div class="bars">
        @foreach ($months as $i => $k)
          <div class="bar-col"><div class="bar {{ $loop->last ? 'hl' : '' }}" style="height:{{ max(4, $sales[$k] / $mx * 100) }}%">@if($loop->last)<span class="tip">{{ money($sales[$k]) }}</span>@endif</div><span class="x">{{ mb_substr(bmonth((int) substr($k, 5)), 0, 3) }}</span></div>
        @endforeach
      </div>
    </div>
    <div class="card">
      <div class="card-head"><div class="ring-ic">{!! icon('users') !!}</div><h3>শিক্ষক বনাম লাইব্রেরি</h3></div>
      <div class="donut" style="background:conic-gradient(var(--forest) 0 {{ $tp }}%,var(--lime) {{ $tp }}% 100%)"><div><div><b>{{ money($curSales) }}</b><span class="label">এই মাস</span></div></div></div>
      <div class="split-row"><span><i class="swatch" style="background:var(--forest)"></i>শিক্ষক</span><b class="amount">{{ money($teacherSales) }} · {{ bn($tp) }}%</b></div>
      <div class="split-row"><span><i class="swatch" style="background:var(--lime)"></i>লাইব্রেরি</span><b class="amount">{{ money($curSales - $teacherSales) }} · {{ bn(100 - $tp) }}%</b></div>
      <div class="split-row muted"><span>এই মাসে সৌজন্য কপি</span><b>{{ bn($courtesyMonth) }} কপি</b></div>
    </div>
    <div class="card">
      <div class="card-head"><div class="ring-ic">{!! icon('list') !!}</div><h3>সাম্প্রতিক অর্ডার</h3><div class="right"><a class="icon-btn" href="{{ route('orders.index') }}" aria-label="সব অর্ডার">{!! icon('arrow') !!}</a></div></div>
      @forelse ($recentOrders as $o)
        <a class="list-row row-link" href="{{ route('orders.show', $o) }}"><div class="mini-av {{ $o->partner?->kind === 'library' ? 'lib' : '' }}">{{ initials($o->partner?->name) }}</div><div class="grow"><div class="t">{{ $o->partner?->name }}</div><div class="s"><span class="en">{{ $o->order_no }}</span> · {{ bdate($o->created_at) }}</div></div><div class="right"><div class="amount">{{ money($o->total) }}</div>{!! pill('order', $o->status) !!}</div></a>
      @empty
        <x-empty title="এখনো কোনো অর্ডার নেই" />
      @endforelse
    </div>
  </div>
@endcan

<div class="grid g2 mt">
  <div class="card">
    <div class="card-head"><div class="ring-ic">{!! icon('clock') !!}</div><div><h3>ফলো-আপ</h3><div class="sub">যাদের সাথে আবার যোগাযোগ করার কথা</div></div>@can('calls.manage')<div class="right"><a class="btn btn-sm btn-line" href="{{ route('calls.index', ['pending' => 1]) }}">সব দেখুন</a></div>@endcan</div>
    @forelse ($followups as $c)
      @php $over = $c->follow_up_on->toDateString() < $today; $isToday = $c->follow_up_on->toDateString() === $today; @endphp
      <div class="list-row">
        <div class="mini-av {{ $c->partner?->kind === 'library' ? 'lib' : '' }}">{{ initials($c->partner?->name) }}</div>
        <div class="grow"><a class="t nm" href="{{ route('partners.show', $c->partner_id) }}">{{ $c->partner?->name }}</a><div class="s">{{ \Illuminate\Support\Str::limit($c->note, 70) }}</div></div>
        <div class="right"><span class="pill {{ $over ? 'red' : ($isToday ? 'orange' : '') }}">{{ $over ? 'সময় পার' : ($isToday ? 'আজ' : bdate($c->follow_up_on)) }}</span>
          @can('calls.manage')<div style="margin-top:6px"><button class="btn btn-sm btn-soft" data-api="PATCH api/calls/{{ $c->id }}/done" data-success="ফলো-আপ সম্পন্ন" data-then="reload">{!! icon('check') !!}সম্পন্ন</button></div>@endcan
        </div>
      </div>
    @empty
      <x-empty title="কোনো ফলো-আপ বাকি নেই" sub="নতুন কল লগে ফলো-আপের তারিখ দিলে এখানে দেখাবে।" />
    @endforelse
  </div>
  <div class="card">
    <div class="card-head"><div class="ring-ic">{!! icon('phone') !!}</div><div><h3>সাম্প্রতিক যোগাযোগ</h3><div class="sub">কল, WhatsApp ও SMS</div></div>@can('calls.manage')<div class="right"><a class="btn btn-sm btn-line" href="{{ route('calls.index') }}">কল লগ</a></div>@endcan</div>
    @forelse ($recentCalls as $c)
      <div class="list-row"><div class="ring-ic">{!! icon($c->channel === 'whatsapp' ? 'chat' : ($c->channel === 'email' ? 'mail' : 'phone')) !!}</div><div class="grow"><a class="t nm" href="{{ route('partners.show', $c->partner_id) }}">{{ $c->partner?->name }}</a><div class="s">{{ label('channel', $c->channel) }} · {{ label('direction', $c->direction) }} · {{ $c->user?->name ?? '—' }}</div></div><div class="s right">{{ bdatetime($c->created_at) }}</div></div>
    @empty
      <x-empty title="এখনো কোনো যোগাযোগ নেই" />
    @endforelse
  </div>
</div>
@endsection
