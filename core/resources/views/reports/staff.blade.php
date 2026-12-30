@extends('layouts.app')
@section('title', 'স্টাফ কার্যক্রম')
@section('content')
<x-page-head title="স্টাফ কার্যক্রম" :sub="'কে কতগুলো কল, অর্ডার রিসিভ, অর্ডার আর আপডেট করেছেন · '.$r->label()" />
@include('reports.partials.bar', ['route' => 'reports.staff'])

<div class="card">
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>স্টাফ</th><th class="r">যোগাযোগ</th><th class="r">অর্ডার রিসিভ</th><th class="r">রিসিভ → অর্ডার</th><th class="r">অর্ডার তৈরি</th><th class="r">অর্ডারের মূল্য</th><th class="r">সৌজন্য দিয়েছেন</th><th class="r">অভিযোগ আপডেট</th><th class="r">নতুন পার্টনার</th></tr></thead>
    <tbody>
    @foreach ($rows as $x)
      <tr><td><b>{{ $x->user->name }}</b><div class="sm">{{ $x->user->role?->name }}{{ $x->user->is_active ? '' : ' · নিষ্ক্রিয়' }}</div></td>
        <td class="r">{{ bn($x->calls) }}<div class="sm">WhatsApp {{ bn($x->wa) }}</div></td><td class="r">{{ bn($x->intakes) }}</td>
        <td class="r">@if($x->intakes){{ bn($x->placed) }} <span class="sm">({{ bn(round($x->placed / $x->intakes * 100)) }}%)</span>@else — @endif</td>
        <td class="r">{{ bn($x->orders) }}</td><td class="r amount">{{ money($x->amount) }}</td><td class="r">{{ bn($x->cz) }} কপি</td><td class="r">{{ bn($x->kup) }}</td><td class="r">{{ bn($x->added) }}</td></tr>
    @endforeach
    </tbody>
    <tfoot><tr><th>মোট</th><th class="r">{{ bn($rows->sum('calls')) }}</th><th class="r">{{ bn($rows->sum('intakes')) }}</th><th class="r">{{ bn($rows->sum('placed')) }}</th><th class="r">{{ bn($rows->sum('orders')) }}</th><th class="r">{{ money($rows->sum('amount')) }}</th><th class="r">{{ bn($rows->sum('cz')) }} কপি</th><th class="r">{{ bn($rows->sum('kup')) }}</th><th class="r">{{ bn($rows->sum('added')) }}</th></tr></tfoot>
  </table></div>
</div>
@endsection
