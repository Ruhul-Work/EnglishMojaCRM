@extends('layouts.app')
@section('title', 'অভিযোগ')
@section('content')
<x-page-head title="অভিযোগ" sub="শিক্ষক ও লাইব্রেরির অভিযোগ — ছেঁড়া বই, দেরিতে ডেলিভারি, ভুল দর ইত্যাদি। সমাধান না হওয়া পর্যন্ত এখানে থাকবে।">
  <button type="button" class="btn btn-dark" data-modal="{{ route('complaints.create') }}">{!! icon('plus') !!}নতুন অভিযোগ</button>
</x-page-head>

<div class="grid g3" style="margin-bottom:20px">
  <x-stat icon="alert" label="খোলা" :value="bn($counts['open'] ?? 0).'টি'" tone="r" :href="route('complaints.index', ['tab' => 'open'])" />
  <x-stat icon="clock" label="কাজ চলছে" :value="bn($counts['progress'] ?? 0).'টি'" tone="o" :href="route('complaints.index', ['tab' => 'progress'])" />
  <x-stat icon="check" label="সমাধান হয়েছে" :value="bn($counts['resolved'] ?? 0).'টি'" :sub="$high ? 'এখন '.bn($high).'টি জরুরি অভিযোগ বাকি' : null" :href="route('complaints.index', ['tab' => 'resolved'])" />
</div>

<x-table :url="route('complaints.table')" name="complaints" sort="priority" dir="asc" sync>
  <x-slot:filters>
    <x-radio-seg name="tab" :options="['active' => 'চলমান', 'open' => 'খোলা', 'progress' => 'কাজ চলছে', 'resolved' => 'সমাধান', 'all' => 'সব']" :value="$tab" />
    <x-search placeholder="বিষয়, নাম বা নম্বর" />
    <x-select name="priority" :options="\App\Support\Labels::options('priority')" :value="request('priority')" all="সব অগ্রাধিকার" />
  </x-slot:filters>
</x-table>
@endsection
