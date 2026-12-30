@extends('layouts.app')
@section('title', 'সৌজন্য ট্র্যাকিং')
@section('content')
<x-page-head title="সৌজন্য ট্র্যাকিং" sub="কোন শিক্ষককে কবে কোন বই কত কপি দেওয়া হলো, আর তারা পরে অর্ডার করলেন কি না।">
  @can('courtesy.manage')<button type="button" class="btn btn-dark" data-modal="{{ route('courtesy.create') }}">{!! icon('gift') !!}সৌজন্য কপি পাঠান</button>@endcan
</x-page-head>

<div class="banner">{!! icon('info') !!}<div class="grow"><b>সৌজন্য কপি যেখান থেকেই দিন, এখানে নিজে থেকে যুক্ত হবে</b><span>নতুন অর্ডার পেজে “সৌজন্য কপি” বেছে, কল লগে শিক্ষককে বেছে “সৌজন্য কপি দিন”, শিক্ষকের প্রোফাইল থেকে, অথবা এই পেজের বাটন থেকে।</span></div></div>

<div class="grid g3" style="margin-bottom:20px">
  <x-stat icon="gift" label="মোট সৌজন্য কপি" :value="bn($total).' কপি'" />
  <x-stat icon="users" label="যত শিক্ষক পেয়েছেন" :value="bn($teachers).' জন'" />
  <div class="lime-card" style="padding:22px">
    <svg class="star" viewBox="0 0 100 100" fill="currentColor"><path d="M50 0C53 30 70 47 100 50 70 53 53 70 50 100 47 70 30 53 0 50 30 47 47 30 50 0Z"/></svg>
    <div style="position:relative"><div class="label" style="color:var(--forest-2)">পেয়েছেন কিন্তু এখনো অর্ডার নেই</div><div class="mid">{{ bn($onlyCourtesy) }} জন</div>
      @if($onlyCourtesy)<a class="btn btn-sm btn-dark" style="margin-top:8px" href="{{ route('courtesy.index', ['tab' => 'ratio', 'tag' => 'only']) }}">তালিকা দেখুন</a>@endif</div>
  </div>
</div>

<div class="seg" role="tablist" style="margin-bottom:14px">
  <a class="seg-link {{ $tab === 'list' ? 'on' : '' }}" href="{{ route('courtesy.index') }}" role="tab" aria-selected="{{ $tab === 'list' ? 'true' : 'false' }}">পাঠানোর তালিকা</a>
  <a class="seg-link {{ $tab === 'ratio' ? 'on' : '' }}" href="{{ route('courtesy.index', ['tab' => 'ratio']) }}" role="tab" aria-selected="{{ $tab === 'ratio' ? 'true' : 'false' }}">সৌজন্য বনাম অর্ডার</a>
</div>

@if ($tab === 'list')
  <x-table :url="route('courtesy.table')" name="courtesy" sort="date" dir="desc" sync>
    <x-slot:filters>
      <x-search placeholder="শিক্ষক বা বইয়ের নাম" />
      <x-select name="status" :options="\App\Support\Labels::options('courtesy')" :value="request('status')" all="সব অবস্থা" />
      <x-select name="source" :options="['separate' => 'আলাদা নমুনা', 'order' => 'অর্ডারের সাথে']" :value="request('source')" all="সব উৎস" />
      <x-select name="month" :options="month_options(12)" :value="request('month')" all="সব মাস" />
    </x-slot:filters>
  </x-table>
@else
  <x-table :url="route('courtesy.ratio')" name="ratio" sort="ratio" dir="asc" unit=" জন" sync>
    <x-slot:head><p class="label" style="margin-bottom:12px">প্রতি ১ সৌজন্য কপির বিপরীতে কত কপি কেনা হয়েছে। সবচেয়ে কম অনুপাত উপরে, যাতে আগে তাদের সাথে যোগাযোগ করা যায়।</p></x-slot:head>
    <x-slot:filters>
      <input type="hidden" name="tab" value="ratio">
      <x-search placeholder="নাম, নম্বর বা প্রতিষ্ঠান" />
      <x-radio-seg name="tag" :options="['' => 'সব', 'only' => 'শুধু সৌজন্য', 'watch' => 'নজর দিন', 'good' => 'ভালো সাড়া']" :value="request('tag', '')" chips />
    </x-slot:filters>
  </x-table>
@endif
@endsection
