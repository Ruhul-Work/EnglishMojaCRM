@extends('layouts.app')
@section('title', 'টপ পার্টনার')
@section('content')
<x-page-head title="টপ পার্টনার" :sub="'মোট কেনার পরিমাণ অনুযায়ী সেরা শিক্ষক ও লাইব্রেরি · '.$r->label()" />
@include('reports.partials.bar', ['route' => 'reports.top', 'kind' => false, 'keep' => ['kind' => $kind]])

<div class="seg" role="tablist" style="margin-bottom:16px">
  <a class="seg-link {{ $kind === 'teacher' ? 'on' : '' }}" href="{{ route('reports.top', $r->query(['kind' => 'teacher'])) }}">{!! icon('users') !!}সেরা শিক্ষক</a>
  <a class="seg-link {{ $kind === 'library' ? 'on' : '' }}" href="{{ route('reports.top', $r->query(['kind' => 'library'])) }}">{!! icon('store') !!}সেরা লাইব্রেরি</a>
</div>

<x-table :url="route('reports.top.table', $r->query(['kind' => $kind]))" name="top" sort="amount" dir="desc" :unit="$kind === 'teacher' ? ' জন' : 'টি'" per-page="10">
  <x-slot:filters>
    <input type="hidden" name="kind" value="{{ $kind === 'library' ? 'library' : '' }}">
    <x-search placeholder="নাম, নম্বর বা প্রতিষ্ঠান" />
    <x-division-select filter :division="request('division')" :district="request('district')" :upazila="request('upazila')" />
  </x-slot:filters>
</x-table>
@endsection
