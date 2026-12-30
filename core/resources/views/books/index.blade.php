@extends('layouts.app')
@section('title', 'বইয়ের তালিকা')
@section('content')
<x-page-head title="বইয়ের তালিকা" sub="বই, দাম আর স্টক আসে englishmoja.com থেকে। অর্ডার বা সৌজন্য কপি দিলে ওয়েবসাইটের স্টক কাটা হয়, বাতিল বা রিটার্নে ফেরত যায়।">
  @if ($configured && auth()->user()->can('stock.sync'))
    @if ($writeEnabled)<button type="button" class="btn btn-line" data-api="POST api/stock/refresh" data-then="reload">{!! icon('refresh') !!}স্টক রিফ্রেশ</button>@endif
    <button type="button" class="btn btn-dark" data-api="POST api/stock/sync" data-then="reload" data-confirm="ওয়েবসাইট থেকে সিঙ্ক করবেন?|englishmoja.com-এর সব প্রোডাক্টের নাম, দাম, ক্যাটাগরি{{ $writeEnabled ? ' আর স্টক' : '' }} এখানে আপডেট হবে, নতুন প্রোডাক্ট যুক্ত হবে। এখানে হাতে বদলানো নাম বা দাম ওয়েবসাইটের মান দিয়ে বদলে যাবে।|সিঙ্ক করুন">{!! icon('download') !!}ওয়েবসাইট থেকে সিঙ্ক</button>
  @endif
  @can('books.manage')<button type="button" class="btn btn-line" data-modal="{{ route('books.create') }}">{!! icon('plus') !!}নতুন বই</button>@endcan
</x-page-head>

@if (! $configured)
  <div class="banner warn" style="margin-bottom:16px">{!! icon('info') !!}<div><b>ওয়েবসাইট সংযোগ নেই।</b> <span class="en">core/.env</span>-এ <span class="en">CRM_API_TOKEN</span> বসালে বই আর স্টক englishmoja.com থেকে আসবে।</div></div>
@elseif (! $writeEnabled)
  <div class="banner" style="margin-bottom:16px">{!! icon('info') !!}<div><b class="en">Live stock module disabled</b></div></div>
@endif

<div class="grid g4" style="margin-bottom:20px">
  <x-stat icon="book" label="মোট বই" :value="bn($total).'টি'" :sub="'সক্রিয় '.bn($active).'টি'" />
  <x-stat icon="link" label="ওয়েবসাইটের সাথে লিংক" :value="bn($linked).'টি'" :sub="$lastSync ? 'শেষ সিঙ্ক '.bdatetime($lastSync) : 'এখনো সিঙ্ক হয়নি'" tone="b" />
  <x-stat icon="alert" label="স্টক নেই (সক্রিয় বই)" :value="$writeEnabled ? bn($out).'টি' : '—'" :sub="$writeEnabled ? null : 'লাইভ স্টক বন্ধ'" />
  <x-stat icon="refresh" label="ব্যর্থ স্টক অপারেশন" :value="bn($failed).'টি'" :sub="$failed ? 'স্টক লগ থেকে আবার পাঠান' : 'সব ঠিক আছে'" />
</div>

<div class="seg" role="tablist" style="margin-bottom:16px">
  <a class="seg-link {{ $tab === 'list' ? 'on' : '' }}" href="{{ route('books.index') }}">{!! icon('book') !!}বইয়ের তালিকা</a>
  <a class="seg-link {{ $tab === 'ops' ? 'on' : '' }}" href="{{ route('books.index', ['tab' => 'ops']) }}">{!! icon('activity') !!}স্টক লগ@if($failed) <span class="pill red" style="margin-left:2px">{{ bn($failed) }}</span>@endif</a>
</div>

@if ($tab === 'list')
<x-table :url="route('books.table')" name="books" sort="order" dir="asc" sync>
  <x-slot:filters>
    <x-search placeholder="বইয়ের নাম বা কোড" />
    <x-select name="category" :options="array_combine($categories, $categories)" :value="request('category')" all="সব ক্যাটাগরি" />
    @if ($writeEnabled)<x-select name="stock" :options="['in' => 'স্টকে আছে', 'low' => 'কম স্টক (৫০-এর নিচে)', 'out' => 'স্টক নেই']" :value="request('stock')" all="সব স্টক" />@endif
    <x-select name="link" :options="['linked' => 'ওয়েবসাইটে লিংক আছে', 'unlinked' => 'লিংক নেই']" :value="request('link')" all="সব বই" />
    <x-select name="active" :options="['1' => 'সক্রিয়', '0' => 'বন্ধ']" :value="request('active')" all="সব অবস্থা" />
  </x-slot:filters>
</x-table>
@else
<x-table :url="route('books.operations')" name="stockops" sort="date" dir="desc" sync>
  <x-slot:filters>
    <x-search placeholder="অর্ডার নম্বর, রেফারেন্স বা ত্রুটি" />
    <x-select name="status" :options="\App\Support\Labels::options('stock_op')" :value="request('status')" all="সব ফলাফল" />
    <x-select name="reason" :options="\App\Support\Labels::options('stock_reason')" :value="request('reason')" all="সব কারণ" />
    <label class="date-filter"><span class="sm">থেকে</span><input class="input" type="date" name="from" value="{{ request('from') }}" aria-label="থেকে"></label>
    <label class="date-filter"><span class="sm">পর্যন্ত</span><input class="input" type="date" name="to" value="{{ request('to') }}" aria-label="পর্যন্ত"></label>
  </x-slot:filters>
</x-table>
@endif
@endsection
