@extends('layouts.app')
@section('title', 'অর্ডার রিসিভ')
@section('content')
<x-page-head title="অর্ডার রিসিভ" :sub="auth()->user()->can('intake.process') ? 'কমিউনিকেশন টিম শিক্ষক ও লাইব্রেরির কাছ থেকে অর্ডার নিয়ে এখানে পাঠায়। যাচাই করে অর্ডার প্লেস করুন।' : 'শিক্ষক বা লাইব্রেরি কোন বই কত কপি চাইলেন তা লিখে অ্যাডমিনকে পাঠান। অ্যাডমিন অর্ডার প্লেস করবেন।'">
  @can('intake.create')<button type="button" class="btn btn-dark" data-modal="{{ route('intakes.create') }}">{!! icon('plus') !!}নতুন অর্ডার রিসিভ</button>@endcan
</x-page-head>

<x-table :url="route('intakes.table')" name="intakes" sort="date" dir="desc" sync>
  <x-slot:filters>
    <x-radio-seg name="status" :options="['waiting' => 'অপেক্ষায়', 'placed' => 'অর্ডার হয়েছে', 'rejected' => 'বাতিল', 'all' => 'সব']" :value="$status" :counts="$counts" />
    <x-search placeholder="নাম, নম্বর বা নোট" />
  </x-slot:filters>
</x-table>
@endsection
