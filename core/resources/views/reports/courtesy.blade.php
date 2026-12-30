@extends('layouts.app')
@section('title', 'সৌজন্য বনাম অর্ডার')
@section('content')
<x-page-head title="সৌজন্য বনাম অর্ডার" :sub="'কাকে কত সৌজন্য দেওয়া হলো, আর তারা কত কিনলেন (শুধু শিক্ষক) · '.$r->label()" />
@include('reports.partials.bar', ['route' => 'reports.courtesy', 'kind' => false])

<div class="grid g4" style="margin-bottom:18px">
  <x-stat icon="gift" label="মোট সৌজন্য কপি" :value="bn($rows->sum('cz'))" />
  <x-stat icon="users" label="শিক্ষক" :value="bn($rows->count()).' জন'" tone="b" />
  <x-stat icon="cart" label="তাদের কেনা কপি" :value="bn($rows->sum('paid'))" />
  <x-stat icon="alert" label="শুধু সৌজন্য নিয়েছেন" :value="bn($rows->where('orders', 0)->count()).' জন'" tone="r" />
</div>

<div class="card">
  @if ($rows->isEmpty())
    <x-empty title="এই সময়ে কোনো সৌজন্য কপি দেওয়া হয়নি" icon="gift" />
  @else
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>শিক্ষক</th><th class="r">আলাদা নমুনা</th><th class="r">অর্ডারের সাথে</th><th class="r">মোট সৌজন্য</th><th class="r">কেনা কপি</th><th>অনুপাত</th><th>অবস্থা</th></tr></thead>
    <tbody>
    @foreach ($rows as $x)
      <tr data-href="{{ route('partners.show', $x->partner) }}"><td><a class="nm" href="{{ route('partners.show', $x->partner) }}">{{ $x->partner->name }}</a><div class="sm">{{ $x->partner->institution }}</div></td>
        <td class="r">{{ bn($x->sep) }}</td><td class="r">{{ bn($x->withO) }}</td><td class="r"><b>{{ bn($x->cz) }}</b></td><td class="r">{{ bn($x->paid) }}</td>
        <td style="min-width:140px"><div style="display:flex;gap:8px;align-items:center"><div class="meter" style="flex:1"><i style="width:{{ min(100, $x->ratio * 5) }}%"></i></div><b class="en" style="font-size:13px">১:{{ bn(rtrim(rtrim(number_format($x->ratio, 1, '.', ''), '0'), '.')) }}</b></div></td>
        <td><span class="pill st {{ $x->tag[1] }}">{{ $x->tag[0] }}</span></td></tr>
    @endforeach
    </tbody>
  </table></div>
  @endif
</div>
@endsection
