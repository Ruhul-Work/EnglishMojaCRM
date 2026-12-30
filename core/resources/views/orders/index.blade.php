@extends('layouts.app')
@section('title', 'অর্ডার তালিকা')
@section('content')
<x-page-head title="অর্ডার তালিকা" sub="সব শিক্ষক ও লাইব্রেরির অর্ডার। অবস্থা পরিবর্তন, ইনভয়েস আর ট্র্যাকিং এখান থেকে।">
  <a class="btn btn-line" data-export-link="orders" href="{{ route('orders.export') }}">{!! icon('download') !!}CSV এক্সপোর্ট</a>
  @can('orders.create')<a class="btn btn-dark" href="{{ route('orders.create') }}">{!! icon('plus') !!}নতুন অর্ডার</a>@endcan
</x-page-head>

<div class="grid g4" style="margin-bottom:18px">
  <x-stat icon="list" label="মোট অর্ডার" :value="bn($count).'টি'" />
  <x-stat icon="chart" label="মোট বিক্রি" :value="money($amount)" />
  <x-stat icon="wallet" label="বকেয়া" :value="money($due)" tone="r" :sub="bn($dueCount).'টি অর্ডারে'" :href="route('orders.index', ['pay' => 'due'])" />
  <x-stat icon="truck" label="চলমান" :value="bn($running).'টি'" tone="b" sub="ডেলিভারি বাকি" />
</div>

<x-table :url="route('orders.table')" name="orders" :export="route('orders.export')" sort="date" dir="desc" sync>
  <x-slot:filters>
    <x-search placeholder="অর্ডার নম্বর, নাম বা ফোন" />
    <x-select name="kind" :options="\App\Support\Labels::options('kind')" :value="request('kind')" all="সব পার্টনার" />
    <x-select name="status" :options="\App\Support\Labels::options('order')" :value="request('status')" all="সব অবস্থা" />
    <x-select name="pay" :options="\App\Support\Labels::options('pay')" :value="request('pay')" all="সব পেমেন্ট" />
    <x-select name="month" :options="month_options(12)" :value="request('month')" all="সব মাস" />
  </x-slot:filters>
</x-table>
@endsection
