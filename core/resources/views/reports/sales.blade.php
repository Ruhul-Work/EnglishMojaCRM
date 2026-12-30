@extends('layouts.app')
@section('title', 'মাসিক সেল')
@php
  $showT = $r->kind !== 'library'; $showL = $r->kind !== 'teacher';
  $sum = fn ($f) => array_sum(array_map($f, $data));
  $tT = $sum(fn ($d) => $d['t']['amt']); $tL = $sum(fn ($d) => $d['l']['amt']);
  $oN = $sum(fn ($d) => $d['t']['n'] + $d['l']['n']);
  $mx = max(1, collect($data)->max(fn ($d) => max($d['t']['amt'], $d['l']['amt'])));
@endphp
@section('content')
<x-page-head title="মাসিক সেল" :sub="'মাস অনুযায়ী বিক্রি, শিক্ষক ও লাইব্রেরি আলাদা · '.$r->label()" />
@include('reports.partials.bar', ['route' => 'reports.sales'])

<div class="grid g4" style="margin-bottom:18px">
  <x-stat icon="chart" label="মোট বিক্রি" :value="money($tT + $tL)" />
  <x-stat icon="users" label="শিক্ষকদের কাছে" :value="money($tT)" tone="b" />
  <x-stat icon="store" label="লাইব্রেরিতে" :value="money($tL)" />
  <x-stat icon="list" label="অর্ডার" :value="bn($oN).'টি'" :sub="'গড় '.money($oN ? ($tT + $tL) / $oN : 0)" tone="o" />
</div>

@if (count($data) <= 14)
<div class="card">
  <div class="card-head"><div class="ring-ic">{!! icon('chart') !!}</div><h3>মাসভিত্তিক বিক্রি</h3><div class="right legend">@if($showT)<span><i style="background:var(--forest)"></i>শিক্ষক</span>@endif @if($showL)<span><i style="background:var(--lime)"></i>লাইব্রেরি</span>@endif</div></div>
  <div class="gbars">
    @foreach ($data as $d)
      <div class="gbar-col"><div class="gbar-pair">@if($showT)<div class="gbar t" style="height:{{ max(2, $d['t']['amt'] / $mx * 100) }}%" title="শিক্ষক {{ money($d['t']['amt']) }}"></div>@endif @if($showL)<div class="gbar l" style="height:{{ max(2, $d['l']['amt'] / $mx * 100) }}%" title="লাইব্রেরি {{ money($d['l']['amt']) }}"></div>@endif</div><span class="label">{{ mb_substr(bmonth((int) substr($d['k'], 5)), 0, 3) }}</span></div>
    @endforeach
  </div>
</div>
@endif

<div class="card mt">
  <div class="card-head"><div class="ring-ic">{!! icon('list') !!}</div><h3>মাসিক হিসাব</h3></div>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>মাস</th>
      @if($showT)<th class="r">শিক্ষক অর্ডার</th><th class="r">কেনা কপি</th><th class="r">সৌজন্য</th><th class="r">শিক্ষক বিক্রি</th>@endif
      @if($showL)<th class="r">লাইব্রেরি অর্ডার</th><th class="r">কেনা কপি</th><th class="r">সৌজন্য</th><th class="r">লাইব্রেরি বিক্রি</th>@endif
      <th class="r">মোট</th></tr></thead>
    <tbody>
    @foreach (array_reverse($data) as $d)
      <tr><td><a class="link" href="{{ route('orders.index', ['month' => $d['k']]) }}">{{ bmonth_label($d['k']) }}</a></td>
        @foreach (array_filter(['t' => $showT, 'l' => $showL]) as $g => $on)<td class="r">{{ bn($d[$g]['n']) }}</td><td class="r">{{ bn($d[$g]['pc']) }}</td><td class="r">{{ bn($d[$g]['cz']) }}</td><td class="r amount">{{ money($d[$g]['amt']) }}</td>@endforeach
        <td class="r amount">{{ money($d['t']['amt'] + $d['l']['amt']) }}</td></tr>
    @endforeach
    </tbody>
    <tfoot><tr><th>মোট</th>
      @foreach (array_filter(['t' => $showT, 'l' => $showL]) as $g => $on)<th class="r">{{ bn($sum(fn ($d) => $d[$g]['n'])) }}</th><th class="r">{{ bn($sum(fn ($d) => $d[$g]['pc'])) }}</th><th class="r">{{ bn($sum(fn ($d) => $d[$g]['cz'])) }}</th><th class="r">{{ money($sum(fn ($d) => $d[$g]['amt'])) }}</th>@endforeach
      <th class="r">{{ money($tT + $tL) }}</th></tr></tfoot>
  </table></div>
</div>
@endsection
