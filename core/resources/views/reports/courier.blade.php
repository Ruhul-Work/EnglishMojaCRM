@extends('layouts.app')
@section('title', 'কুরিয়ার রিপোর্ট')
@section('content')
<x-page-head title="কুরিয়ার রিপোর্ট" sub="পার্সেলের তালিকা — Excel নামিয়ে সরাসরি Steadfast-এর Bulk Upload-এ দিন। Amount = কুরিয়ার যত টাকা তুলবে (অর্ডারের বাকি)।" />

<x-table :url="route('reports.courier.table')" name="courier" :export="route('reports.courier.export')" sort="date" dir="desc" sync>
  <x-slot:head>
    <div class="card-head">
      <div class="ring-ic">{!! icon('truck') !!}</div>
      <div><h3>কুরিয়ারে পাঠানোর তালিকা</h3><div class="sub">তারিখ, অর্ডারের অবস্থা ও পেমেন্ট দিয়ে বাছাই করুন</div></div>
      <div class="right" style="display:flex;gap:8px;flex-wrap:wrap">@can('orders.update')<button type="button" class="btn btn-sm btn-line" data-api="POST api/courier/steadfast-sync" data-then="tables" data-confirm="Steadfast থেকে আপডেট করবেন?|গত ৯০ দিনের খোলা অর্ডারগুলো Steadfast-এ খোঁজা হবে। ডেলিভারড হলে বাকি টাকা পরিশোধিত হবে, বাতিল হলে বাতিল বা রিটার্ন হবে (শুধু অবস্থা বদলাবে, স্টক ফেরত যাবে না), বাকিগুলো “পাঠানো হয়েছে” হবে।|আপডেট করুন" title="Steadfast-এ অর্ডারের অবস্থা দেখে CRM আপডেট করুন">{!! icon('refresh') !!}Steadfast থেকে আপডেট</button>@endcan<a class="btn btn-sm btn-dark" data-export-link="courier" href="{{ route('reports.courier.export') }}">{!! icon('download') !!}Steadfast Excel</a></div>
    </div>
  </x-slot:head>
  <x-slot:filters>
    <x-search placeholder="অর্ডার নং, নাম, ফোন বা ঠিকানা" />
    <label class="sm" style="display:flex;align-items:center;gap:6px">থেকে <input class="input" type="date" name="from" value="{{ $from }}" style="min-width:150px"></label>
    <label class="sm" style="display:flex;align-items:center;gap:6px">পর্যন্ত <input class="input" type="date" name="to" value="{{ $to }}" style="min-width:150px"></label>
    <x-select name="status" :options="$statuses" :value="request('status')" all="সব অবস্থা (বাতিল/রিটার্ন ছাড়া)" label="অর্ডারের অবস্থা" />
    <x-select name="pay" :options="['due' => 'বাকি আছে (COD)', 'unpaid' => 'কিছুই পরিশোধ হয়নি', 'partial' => 'আংশিক পরিশোধিত', 'paid' => 'সম্পূর্ণ পরিশোধিত']" :value="request('pay')" all="সব পেমেন্ট" label="পেমেন্ট" />
  </x-slot:filters>
</x-table>
@endsection
