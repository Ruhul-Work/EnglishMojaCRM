@extends('layouts.app')
@php $T = $kind === 'teacher'; @endphp
@section('title', $T ? 'শিক্ষক তালিকা' : 'লাইব্রেরি তালিকা')
@section('content')
<x-page-head :title="$T ? 'শিক্ষক তালিকা' : 'লাইব্রেরি তালিকা'" :sub="$T ? 'অ্যাডমিন যুক্ত করা সব শিক্ষক। নামে ক্লিক করলে যোগাযোগ, অর্ডার আর সৌজন্য কপির পুরো ইতিহাস দেখাবে।' : 'অ্যাডমিন যুক্ত করা সব লাইব্রেরি। নামে ক্লিক করলে বিস্তারিত ও ইনভয়েস দেখাবে।'">
  <a class="btn btn-line" data-export-link="partners" href="{{ route('partners.export', ['kind' => $kind]) }}">{!! icon('download') !!}CSV</a>
  @can('partners.create')<button type="button" class="btn btn-dark" data-modal="{{ route('partners.create', ['kind' => $kind]) }}">{!! icon('plus') !!}{{ $T ? 'নতুন শিক্ষক' : 'নতুন লাইব্রেরি' }}</button>@endcan
</x-page-head>

@if ($T)@include('partners.teacher-tabs', ['on' => 'list'])@endif

<div class="grid g3" style="margin-bottom:20px">
  @foreach ($stats as [$ic, $label, $value, $tone])<x-stat :icon="$ic" :label="$label" :value="$value" :tone="$tone" />@endforeach
</div>

<x-table :url="route('partners.table', ['kind' => $kind])" name="partners" :export="route('partners.export', ['kind' => $kind])" sort="added" dir="desc" :unit="$T ? ' জন' : 'টি'" sync>
  <x-slot:filters>
    @if ($T)
      <div style="flex-basis:100%"><x-radio-seg name="class" :options="['' => 'সব ক্লাস'] + array_combine(\App\Models\ClassCategory::names(), \App\Models\ClassCategory::names())" :value="request('class', '')" :counts="$classCounts->all()" chips />@can('partners.update')<button type="button" class="chip" data-cls-edit data-then="reload" title="ক্লাস ক্যাটাগরি সম্পাদনা">{!! icon('edit') !!} ক্যাটাগরি</button>@endcan</div>
    @endif
    <x-search placeholder="নাম, নম্বর বা প্রতিষ্ঠান" />
    <x-division-select filter :division="request('division')" :district="request('district')" :upazila="request('upazila')" />
  </x-slot:filters>
</x-table>
@endsection
