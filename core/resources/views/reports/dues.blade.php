@extends('layouts.app')
@section('title', 'পেমেন্ট ও বকেয়া')
@php $totalDue = $rows->sum('due'); @endphp
@section('content')
<x-page-head title="পেমেন্ট ও বকেয়া" :sub="'কার কাছে কত বাকি, কত দিন ধরে · '.$r->label()" />
@include('reports.partials.bar', ['route' => 'reports.dues'])

<div class="grid g4" style="margin-bottom:18px">
  <x-stat icon="file" label="মোট বিল" :value="money($billed)" />
  <x-stat icon="check" label="পরিশোধিত" :value="money($paid)" />
  <x-stat icon="wallet" label="বকেয়া" :value="money($totalDue)" tone="r" :sub="bn($due->count()).'টি অর্ডারে'" />
  <x-stat icon="chart" label="আদায়ের হার" :value="$billed ? bn(round($paid / $billed * 100)).'%' : '—'" tone="b" />
</div>
<div class="grid g4" style="margin-bottom:18px">
  @foreach ($buckets as $i => $b)
    <div class="card" style="padding:16px"><div class="label">{{ $b->label }} পুরনো</div><div class="mid" style="font-size:21px;color:{{ $i >= 2 ? 'var(--red)' : 'var(--ink)' }}">{{ money($b->amount) }}</div><div class="sm">{{ bn($b->n) }}টি অর্ডার</div></div>
  @endforeach
</div>

<div class="card">
  <div class="card-head"><div class="ring-ic">{!! icon('wallet') !!}</div><h3>কার কাছে কত বাকি</h3></div>
  @if ($rows->isEmpty())
    <x-empty title="এই সময়ের কোনো বকেয়া নেই" icon="check" />
  @else
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>নাম</th><th class="r">বকেয়া অর্ডার</th><th class="r">মোট বিল</th><th class="r">পরিশোধিত</th><th class="r">বকেয়া</th><th>সবচেয়ে পুরনো</th></tr></thead>
    <tbody>
    @foreach ($rows as $x)
      @php $days = (int) $x->oldest->startOfDay()->diffInDays(now()->startOfDay()); @endphp
      <tr data-href="{{ route('partners.show', $x->partner) }}?tab=orders"><td><a class="nm" href="{{ route('partners.show', $x->partner) }}?tab=orders">{{ $x->partner->name }}</a><div class="sm">{{ label('kind', $x->partner->kind) }} · <span class="en">{{ $x->partner->phone }}</span></div></td>
        <td class="r">{{ bn($x->n) }}</td><td class="r amount">{{ money($x->total) }}</td><td class="r amount">{{ money($x->paid) }}</td><td class="r amount" style="color:var(--red)">{{ money($x->due) }}</td>
        <td>{{ bdate($x->oldest) }}<div class="sm" style="color:{{ $days > 60 ? 'var(--red)' : 'var(--muted)' }}">{{ bn($days) }} দিন</div></td></tr>
    @endforeach
    </tbody>
    <tfoot><tr><th>মোট</th><th class="r">{{ bn($due->count()) }}</th><th class="r">{{ money($rows->sum('total')) }}</th><th class="r">{{ money($rows->sum('paid')) }}</th><th class="r">{{ money($totalDue) }}</th><th></th></tr></tfoot>
  </table></div>
  @endif
</div>
@endsection
