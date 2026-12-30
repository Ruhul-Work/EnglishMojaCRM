@extends('layouts.app')
@section('title', 'বই অনুযায়ী বিক্রি')
@php $live = app(\App\Services\Inventory::class)->writeEnabled(); @endphp
@section('content')
<x-page-head title="বই অনুযায়ী বিক্রি" :sub="'কোন বই কত কপি গেছে, কত টাকার — কেনা ও সৌজন্য আলাদা · '.$r->label()" />
@include('reports.partials.bar', ['route' => 'reports.books'])

<div class="card">
  @if ($rows->isEmpty())
    <x-empty title="এই সময়ে কোনো বিক্রি নেই" sub="তারিখ বদলে দেখুন।" icon="book" />
  @else
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>বই</th><th class="r">অর্ডার</th><th class="r">শিক্ষক (কেনা)</th><th class="r">লাইব্রেরি (কেনা)</th><th class="r">সৌজন্য</th><th class="r">বিক্রি</th><th>অংশ</th><th class="r">স্টক</th></tr></thead>
    <tbody>
    @foreach ($rows as $x)
      <tr><td><b>{{ $x->book->title }}</b><div class="sm">{{ money($x->book->price) }}</div></td><td class="r">{{ bn($x->n) }}</td><td class="r">{{ bn($x->tq) }}</td><td class="r">{{ bn($x->lq) }}</td><td class="r">{{ bn($x->cz) }}</td><td class="r amount">{{ money($x->amount) }}</td>
        <td style="min-width:110px"><div class="meter"><i style="width:{{ $x->amount / $total * 100 }}%"></i></div></td><td class="r sm">{{ ! $live ? 'স্টকে আছে' : ($x->book->stock === null ? '—' : bn($x->book->stock)) }}</td></tr>
    @endforeach
    </tbody>
    <tfoot><tr><th>মোট</th><th></th><th class="r">{{ bn($rows->sum('tq')) }}</th><th class="r">{{ bn($rows->sum('lq')) }}</th><th class="r">{{ bn($rows->sum('cz')) }}</th><th class="r">{{ money($rows->sum('amount')) }}</th><th></th><th></th></tr></tfoot>
  </table></div>
  @endif
</div>
@endsection
