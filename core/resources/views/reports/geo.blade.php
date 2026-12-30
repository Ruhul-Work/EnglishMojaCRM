@extends('layouts.app')
@section('title', 'ভৌগোলিক বিশ্লেষণ')
@php $T = $kind === 'teacher'; $top = $divisions->first(); @endphp
@section('content')
<x-page-head title="বিভাগ ও জেলা" :sub="'কোন এলাকা থেকে কত বিক্রি · '.$r->label()" />
@include('reports.partials.bar', ['route' => 'reports.geo', 'kind' => false, 'keep' => ['kind' => $kind]])

<div class="seg" role="tablist" style="margin-bottom:20px">
  <a class="seg-link {{ $T ? 'on' : '' }}" href="{{ route('reports.geo', $r->query(['kind' => 'teacher'])) }}">শিক্ষক</a>
  <a class="seg-link {{ $T ? '' : 'on' }}" href="{{ route('reports.geo', $r->query(['kind' => 'library'])) }}">লাইব্রেরি</a>
</div>

<div class="grid g3" style="margin-bottom:20px">
  <x-stat icon="map" label="শীর্ষ বিভাগ" :value="$top && $top->amount ? $top->name : '—'" />
  <x-stat icon="map" label="শীর্ষ জেলা" :value="$topDistrict ?? '—'" tone="b" />
  <x-stat icon="chart" label="যত জেলায় বিক্রি হয়েছে" :value="bn($covered).' / '.bn($districtCount)" />
</div>

<div class="grid g2">
  <div class="card">
    <div class="card-head"><div class="ring-ic">{!! icon('map') !!}</div><h3>বিভাগ অনুযায়ী</h3></div>
    @foreach ($divisions as $dv)
      <div style="padding:9px 0;border-bottom:1px solid var(--line)">
        <div style="display:flex;justify-content:space-between;gap:10px;margin-bottom:6px;flex-wrap:wrap">
          <span><b>{{ $dv->name }}</b> <span class="sm muted">{{ bn($dv->partners) }} {{ label('kind', $kind) }} · {{ bn($dv->n) }} অর্ডার</span></span>
          <span class="amount">{{ money($dv->amount) }} <span class="muted" style="font-weight:400">{{ bn(round($dv->amount / $total * 100)) }}%</span></span>
        </div>
        <div class="meter {{ $T ? 'dark' : '' }}"><i style="width:{{ $dv->amount / $total * 100 }}%"></i></div>
      </div>
    @endforeach
  </div>

  <x-table :url="route('reports.geo.districts', $r->query(['kind' => $kind]))" name="districts" sort="amount" dir="desc" per-page="10">
    <x-slot:head><div class="card-head"><div class="ring-ic">{!! icon('trophy') !!}</div><h3>জেলা অনুযায়ী</h3></div></x-slot:head>
    <x-slot:filters>
      <x-search placeholder="জেলার নাম" />
      <x-select name="division" :options="array_combine(array_keys(app(\App\Support\Geo::class)->map()), array_keys(app(\App\Support\Geo::class)->map()))" all="সব বিভাগ" />
      <x-radio-seg name="empty" :options="['1' => 'বিক্রি নেই এমন জেলাও']" chips data-toggle />
    </x-slot:filters>
  </x-table>
</div>
@endsection
